<?php

namespace App\Services;

use App\Models\ArchiveYear;
use App\Models\GoogleDriveConnection;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class GoogleDriveService
{
    protected Client $client;

    protected Drive $drive;

    public function __construct()
    {
        $this->client = new Client;
        $this->client->setApplicationName('SIARSIP KUATHAN');
        $this->client->setScopes([Drive::DRIVE]);
        $this->configureOAuthClient();

        $this->drive = new Drive($this->client);
    }

    public function isOAuthConfigured(): bool
    {
        return is_string(config('services.google_drive.client_id'))
            && config('services.google_drive.client_id') !== ''
            && is_string(config('services.google_drive.client_secret'))
            && config('services.google_drive.client_secret') !== ''
            && is_string(config('services.google_drive.redirect_uri'))
            && config('services.google_drive.redirect_uri') !== '';
    }

    public function createAuthorizationUrl(string $state): string
    {
        $this->ensureOAuthConfigured();
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');
        $this->client->setState($state);

        return $this->client->createAuthUrl();
    }

    public function exchangeAuthorizationCode(string $code): string
    {
        $this->ensureOAuthConfigured();
        $token = $this->client->fetchAccessTokenWithAuthCode($code);

        if (! is_array($token) || isset($token['error'])) {
            throw new RuntimeException('Google OAuth gagal menukar kode otorisasi.');
        }

        $refreshToken = $token['refresh_token'] ?? null;

        if (! is_string($refreshToken) || $refreshToken === '') {
            throw new RuntimeException('Google tidak memberikan refresh token. Cabut akses aplikasi lalu hubungkan ulang.');
        }

        return $refreshToken;
    }

    public function hasCredentials(): bool
    {
        return $this->isOAuthConfigured()
            && GoogleDriveConnection::query()
                ->whereNotNull('refresh_token')
                ->where('refresh_token', '!=', '')
                ->exists();
    }

    /**
     * Resolve the configured parent folder ID, accepting either an ID or a Drive folder URL.
     */
    public function rootFolderId(): ?string
    {
        $rootFolderId = config('services.google_drive.root_folder_id');

        if (! is_string($rootFolderId)) {
            return null;
        }

        $rootFolderId = trim($rootFolderId);

        if ($rootFolderId === '') {
            return null;
        }

        if (preg_match('/\/folders\/([a-zA-Z0-9_-]+)/', $rootFolderId, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $rootFolderId, $matches) === 1) {
            return $matches[1];
        }

        return $rootFolderId;
    }

    /**
     * Replace a placeholder year folder ID with the matching folder under the configured Drive root.
     */
    public function resolveArchiveYearFolder(ArchiveYear $archiveYear): string
    {
        if (! str_starts_with($archiveYear->gdrive_folder_id, 'dummy_folder_id_')) {
            return $archiveYear->gdrive_folder_id;
        }

        $rootFolderId = $this->rootFolderId();

        if ($rootFolderId === null) {
            throw new RuntimeException('ID folder induk Google Drive belum dikonfigurasi.');
        }

        $folderId = $this->getOrCreateFolderPath($rootFolderId, [(string) $archiveYear->year]);
        $archiveYear->update(['gdrive_folder_id' => $folderId]);

        foreach (['Surat Masuk', 'Surat Keluar'] as $typeLabel) {
            foreach (['biasa', 'terbatas', 'rahasia'] as $classification) {
                Cache::forget("gdrive_files_{$archiveYear->id}_{$typeLabel}_{$classification}");
                Cache::forget("gdrive_files_v2_{$archiveYear->id}_{$typeLabel}_{$classification}");
            }
        }

        return $folderId;
    }

    /**
     * Get files from a specific folder with caching.
     *
     * @return array<int, array{id: ?string, name: ?string, mimeType: ?string, size: ?string, createdTime: ?string, modifiedTime: ?string, webViewLink: ?string, webContentLink: ?string}>
     */
    public function getFilesInFolder(string $folderId): array
    {
        $cacheKey = "drive_files_v2_{$folderId}";

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($folderId) {
            $this->authorize();
            $files = [];
            $pageToken = null;

            do {
                // only files, not folders
                $response = $this->drive->files->listFiles([
                    'q' => "'{$folderId}' in parents and mimeType != 'application/vnd.google-apps.folder' and trashed = false",
                    'spaces' => 'drive',
                    'supportsAllDrives' => true,
                    'includeItemsFromAllDrives' => true,
                    'pageToken' => $pageToken,
                    'pageSize' => 1000,
                    'orderBy' => 'createdTime desc',
                    'fields' => 'nextPageToken, files(id, name, mimeType, size, createdTime, modifiedTime, webViewLink, webContentLink)',
                ]);

                foreach ($response->getFiles() ?? [] as $file) {
                    $files[] = [
                        'id' => $file->getId(),
                        'name' => $file->getName(),
                        'mimeType' => $file->getMimeType(),
                        'size' => $file->getSize(),
                        'createdTime' => $file->getCreatedTime(),
                        'modifiedTime' => $file->getModifiedTime(),
                        'webViewLink' => $file->getWebViewLink(),
                        'webContentLink' => $file->getWebContentLink(),
                    ];
                }
                $pageToken = $response->getNextPageToken();
            } while ($pageToken != null);

            return $files;
        });
    }

    /**
     * Find a subfolder ID by its name inside a parent folder.
     */
    public function getFolderName(string $folderId): ?string
    {
        $cacheKey = "drive_folder_name_{$folderId}";

        return Cache::remember($cacheKey, now()->addMinutes(60), function () use ($folderId) {
            $this->authorize();

            try {
                $folder = $this->drive->files->get($folderId, [
                    'fields' => 'name',
                    'supportsAllDrives' => true,
                ]);

                return $folder->getName();
            } catch (\Exception $e) {
                return null;
            }
        });
    }

    public function getSubfolderIdByName(string $parentFolderId, string $folderName): ?string
    {
        $cacheKey = $this->subfolderCacheKey($parentFolderId, $folderName);
        $cachedFolderId = Cache::get($cacheKey);

        if (is_string($cachedFolderId) && $cachedFolderId !== '') {
            return $cachedFolderId;
        }

        $this->authorize();
        $escapedFolderName = str_replace(['\\', "'"], ['\\\\', "\\'"], $folderName);
        $response = $this->drive->files->listFiles([
            'q' => "'{$parentFolderId}' in parents and mimeType = 'application/vnd.google-apps.folder' and name = '{$escapedFolderName}' and trashed = false",
            'spaces' => 'drive',
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
            'fields' => 'files(id, name)',
            'pageSize' => 1,
        ]);

        if (count($response->files) > 0) {
            $folderId = $response->files[0]->getId();
            Cache::put($cacheKey, $folderId, now()->addMinutes(60));

            return $folderId;
        }

        return null;
    }

    /**
     * Clear cache for a specific folder.
     */
    public function clearFolderCache(string $folderId): void
    {
        Cache::forget("drive_files_{$folderId}");
        Cache::forget("drive_files_v2_{$folderId}");
    }

    /**
     * Rename a file in Google Drive.
     */
    public function renameFile(string $fileId, string $newName)
    {
        $this->authorize();
        $file = new DriveFile;
        $file->setName($newName);

        return $this->drive->files->update($fileId, $file, ['supportsAllDrives' => true]);
    }

    /**
     * Get file metadata from Google Drive.
     */
    public function getFileMetadata(string $fileId)
    {
        $this->authorize();

        return $this->drive->files->get($fileId, [
            'fields' => 'id, name, mimeType, parents',
            'supportsAllDrives' => true,
        ]);
    }

    /**
     * Get file content stream from Google Drive.
     */
    public function getFileContent(string $fileId)
    {
        $this->authorize();
        $response = $this->drive->files->get($fileId, [
            'alt' => 'media',
            'supportsAllDrives' => true,
        ]);

        return $response->getBody()->getContents();
    }

    /**
     * Delete a file from Google Drive (moves to trash or deletes permanently depending on config).
     */
    public function deleteFile(string $fileId)
    {
        $this->authorize();

        return $this->drive->files->delete($fileId, ['supportsAllDrives' => true]);
    }

    /**
     * Upload a local file to a specific Google Drive folder.
     *
     * @return string Google Drive file ID
     */
    public function uploadFileToDrive(string $folderId, string $localFilePath, string $fileName, string $mimeType): string
    {
        $this->authorize();
        $file = new DriveFile;
        $file->setName($fileName);
        $file->setParents([$folderId]);

        $result = $this->drive->files->create($file, [
            'data' => file_get_contents($localFilePath),
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id',
            'supportsAllDrives' => true,
        ]);

        return $result->id;
    }

    /**
     * Get or create a subfolder inside a parent folder by name.
     *
     * @return string folder ID
     */
    public function getOrCreateSubfolder(string $parentFolderId, string $folderName): string
    {
        $subfolderId = $this->getSubfolderIdByName($parentFolderId, $folderName);

        if ($subfolderId) {
            return $subfolderId;
        }

        $this->authorize();
        $folder = new DriveFile;
        $folder->setName($folderName);
        $folder->setMimeType('application/vnd.google-apps.folder');
        $folder->setParents([$parentFolderId]);

        $result = $this->drive->files->create($folder, [
            'fields' => 'id',
            'supportsAllDrives' => true,
        ]);

        Cache::put($this->subfolderCacheKey($parentFolderId, $folderName), $result->id, now()->addMinutes(60));

        return $result->id;
    }

    /**
     * Get or create a folder path beneath a Google Drive folder.
     *
     * @param  array<int, string>  $folderNames
     */
    public function getOrCreateFolderPath(string $parentFolderId, array $folderNames): string
    {
        foreach ($folderNames as $folderName) {
            $parentFolderId = $this->getOrCreateSubfolder($parentFolderId, $folderName);
        }

        return $parentFolderId;
    }

    private function subfolderCacheKey(string $parentFolderId, string $folderName): string
    {
        return "drive_subfolder_{$parentFolderId}_".md5($folderName);
    }

    private function configureOAuthClient(): void
    {
        $clientId = config('services.google_drive.client_id');
        $clientSecret = config('services.google_drive.client_secret');
        $redirectUri = config('services.google_drive.redirect_uri');

        if (is_string($clientId) && $clientId !== '') {
            $this->client->setClientId($clientId);
        }

        if (is_string($clientSecret) && $clientSecret !== '') {
            $this->client->setClientSecret($clientSecret);
        }

        if (is_string($redirectUri) && $redirectUri !== '') {
            $this->client->setRedirectUri($redirectUri);
        }
    }

    private function ensureOAuthConfigured(): void
    {
        if (! $this->isOAuthConfigured()) {
            throw new RuntimeException('Konfigurasi OAuth Google Drive belum lengkap.');
        }
    }

    private function authorize(): void
    {
        $this->ensureOAuthConfigured();

        $accessToken = $this->client->getAccessToken();
        if (is_array($accessToken) && ! $this->client->isAccessTokenExpired()) {
            return;
        }

        $connection = GoogleDriveConnection::query()
            ->whereNotNull('refresh_token')
            ->where('refresh_token', '!=', '')
            ->first();
        if (! $connection) {
            throw new RuntimeException('Google Drive belum dihubungkan. Hubungkan akun Google Drive terlebih dahulu.');
        }

        $token = $this->client->fetchAccessTokenWithRefreshToken($connection->refresh_token);

        if (! is_array($token) || isset($token['error'])) {
            throw new RuntimeException('Akses Google Drive kedaluwarsa. Hubungkan ulang akun Google Drive.');
        }

        if (isset($token['refresh_token']) && $token['refresh_token'] !== $connection->refresh_token) {
            $connection->update(['refresh_token' => $token['refresh_token']]);
        }
    }
}
