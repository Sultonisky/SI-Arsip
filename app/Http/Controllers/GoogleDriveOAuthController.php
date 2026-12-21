<?php

namespace App\Http\Controllers;

use App\Models\GoogleDriveConnection;
use App\Models\GoogleDriveOAuthState;
use App\Services\GoogleDriveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use RuntimeException;
use Throwable;

class GoogleDriveOAuthController extends Controller
{
    public function redirect(Request $request, GoogleDriveService $driveService): RedirectResponse
    {
        $this->authorizeDriveManagement($request);

        abort_unless(
            $driveService->isOAuthConfigured(),
            503,
            'Konfigurasi OAuth Google Drive belum lengkap.'
        );

        GoogleDriveOAuthState::query()
            ->where('expires_at', '<=', now())
            ->delete();

        $state = Str::random(40);

        GoogleDriveOAuthState::query()->create([
            'state_hash' => hash('sha256', $state),
            'user_id' => $request->user()->id,
            'expires_at' => now()->addMinutes(10),
        ]);

        return redirect()->away($driveService->createAuthorizationUrl($state));
    }

    public function callback(Request $request, GoogleDriveService $driveService): RedirectResponse
    {
        $this->authorizeDriveManagement($request);

        $state = $request->query('state');

        abort_unless(
            is_string($state) && $state !== '' && $this->consumeState($state, (int) $request->user()->id),
            403,
            'Permintaan OAuth Google Drive tidak valid.'
        );

        if ($request->query('error')) {
            Inertia::flash('toast', [
                'message' => 'Koneksi Google Drive dibatalkan.',
                'severity' => 'error',
            ]);

            return redirect()->route('arsip.index');
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
        ]);

        try {
            $refreshToken = $driveService->exchangeAuthorizationCode($validated['code']);

            DB::transaction(function () use ($refreshToken, $request): void {
                $connection = GoogleDriveConnection::query()->lockForUpdate()->first() ?? new GoogleDriveConnection;
                $connection->fill([
                    'refresh_token' => $refreshToken,
                    'connected_by' => $request->user()->id,
                ]);
                $connection->save();
            });
        } catch (RuntimeException $exception) {
            report($exception);

            Inertia::flash('toast', [
                'message' => $exception->getMessage(),
                'severity' => 'error',
            ]);

            return redirect()->route('arsip.index');
        } catch (Throwable $exception) {
            report($exception);

            Inertia::flash('toast', [
                'message' => 'Google Drive gagal dihubungkan. Periksa penyimpanan koneksi lalu coba lagi.',
                'severity' => 'error',
            ]);

            return redirect()->route('arsip.index');
        }

        Inertia::flash('toast', [
            'message' => 'Google Drive berhasil dihubungkan.',
            'severity' => 'success',
        ]);

        return redirect()->route('arsip.index');
    }

    private function consumeState(string $state, int $userId): bool
    {
        return GoogleDriveOAuthState::query()
            ->where('state_hash', hash('sha256', $state))
            ->where('user_id', $userId)
            ->where('expires_at', '>', now())
            ->delete() === 1;
    }

    private function authorizeDriveManagement(Request $request): void
    {
        abort_unless(
            $request->user()->can('manage_archive_years') || $request->user()->can('manage-arsip'),
            403
        );
    }
}
