<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use JsonException;

class SeedUsers extends Command
{
    private const LEGACY_ROLES = [
        'Super Admin',
        'super_admin',
        'Admin',
        'Developer',
        'User',
        'Viewer',
        'Kabag Datin',
        'Kasubbag Datin',
        'Analis Data',
        'Staf Datin',
        'kabag_datin',
        'kasubbag',
        'penelaah_kebijakan',
        'pengolah_data',
        'operasional',
    ];

    private const LEGACY_USER_MANAGEMENT_PERMISSIONS = [
        'manage-roles',
        'manage_roles',
        'manage-permissions',
        'manage_permissions',
    ];

    protected $signature = 'seed:users
        {--file=personnel.json : JSON file name inside storage/app/private}
        {--force : Allow importing personnel in production}';

    protected $description = 'Import personnel accounts from private local data';

    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Use --force to import personnel in production.');

            return self::FAILURE;
        }

        $password = config('seeding.users_password');

        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Set SEED_USERS_PASSWORD to a value of at least 12 characters.');

            return self::FAILURE;
        }

        $file = (string) $this->option('file');

        if (
            basename($file) !== $file
            || str_contains($file, '/')
            || str_contains($file, '\\')
            || ! preg_match('/\A[a-zA-Z0-9._-]+\.json\z/i', $file)
        ) {
            $this->error('The input must be a JSON file name inside storage/app/private.');

            return self::FAILURE;
        }

        $path = storage_path('app/private/'.$file);

        if (! is_file($path) || ! is_readable($path)) {
            $this->error('The private personnel JSON file is missing or unreadable.');

            return self::FAILURE;
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            $this->error('The private personnel JSON file could not be read.');

            return self::FAILURE;
        }

        try {
            $records = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->error('The private personnel JSON file is invalid: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! is_array($records) || ! array_is_list($records) || $records === []) {
            $this->error('The private personnel JSON file must contain a non-empty JSON array.');

            return self::FAILURE;
        }

        foreach ($records as &$record) {
            if (is_array($record) && ! array_key_exists('permissions', $record) && array_key_exists('direct_permissions', $record)) {
                $record['permissions'] = $record['direct_permissions'];
            }

            if (! is_array($record) || ! isset($record['permissions']) || ! is_array($record['permissions'])) {
                continue;
            }

            $record['permissions'] = array_map(
                fn (mixed $permission): mixed => is_string($permission)
                    && in_array($permission, self::LEGACY_USER_MANAGEMENT_PERMISSIONS, true)
                    ? 'manage_users'
                    : $permission,
                $record['permissions']
            );
        }
        unset($record);

        app(RolesAndPermissionsSeeder::class)->run();

        $validator = Validator::make($records, [
            '*' => ['required', 'array'],
            '*.name' => ['required', 'string', 'max:255'],
            '*.email' => ['required', 'email', 'max:255', 'distinct:strict'],
            '*.nrp_nip' => ['nullable', 'string', 'max:255'],
            '*.rank_grade' => ['nullable', 'string', 'max:255'],
            '*.position_title' => ['nullable', 'string', 'max:255'],
            '*.subbagian' => ['nullable', 'string', 'max:255'],
            '*.is_active' => ['sometimes', 'boolean'],
            '*.role' => ['required', 'string', Rule::in(self::LEGACY_ROLES)],
            '*.permissions' => ['present', 'array'],
            '*.permissions.*' => [
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $importedCount = DB::transaction(function () use ($records, $password): int {
            foreach ($records as $record) {
                $user = User::firstOrNew(['email' => $record['email']]);
                $isNewUser = ! $user->exists;

                $user->fill([
                    'name' => $record['name'],
                    'nrp_nip' => $record['nrp_nip'] ?? null,
                    'rank_grade' => $record['rank_grade'] ?? null,
                    'position_title' => $record['position_title'] ?? null,
                    'subbagian' => $record['subbagian'] ?? null,
                ]);
                $user->is_active = $record['is_active'] ?? ($user->is_active ?? true);

                if ($isNewUser) {
                    $user->password = $password;
                }

                $user->save();
                $user->syncRoles([$this->canonicalRole($record['role'])]);
                $user->syncPermissions($record['permissions']);
            }

            return count($records);
        });

        $this->info("Imported {$importedCount} personnel accounts.");

        return self::SUCCESS;
    }

    private function canonicalRole(string $role): string
    {
        return match (strtolower(str_replace('_', ' ', trim($role)))) {
            'super admin' => 'Super Admin',
            'admin', 'developer' => 'Admin',
            default => 'User',
        };
    }
}
