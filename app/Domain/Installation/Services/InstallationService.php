<?php

declare(strict_types=1);

namespace App\Domain\Installation\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Content\Services\StarterContentService;
use App\Domain\Identity\Role;
use App\Domain\Identity\Services\MfaPolicyService;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class InstallationService
{
    public function __construct(
        protected InstallationStateService $stateService,
        protected SiteSettingsService $settingsService,
        protected MfaPolicyService $mfaPolicyService,
        protected StarterContentService $starterContentService,
        protected AuditService $auditService,
    ) {}

    /**
     * Evaluate environment preflight gates strictly via PHP runtime inspections (no shell execution).
     *
     * @return list<array{key: string, label: string, ok: bool, blocking: bool, detail: string, remediation: ?string}>
     */
    public function runPreflightChecks(): array
    {
        $minPhp = (string) config('installer.min_php_version', '8.3.0');
        $phpOk = version_compare(PHP_VERSION, $minPhp, '>=');

        $requiredExtensions = ['pdo', 'openssl', 'mbstring', 'tokenizer', 'json', 'ctype', 'xml', 'fileinfo', 'gd'];
        $missingExtensions = array_values(array_filter(
            $requiredExtensions,
            static fn (string $ext): bool => ! extension_loaded($ext)
        ));

        $writableDirs = [
            storage_path('app'),
            storage_path('framework'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
        ];
        $unwritable = array_values(array_filter(
            $writableDirs,
            static fn (string $dir): bool => ! is_dir($dir) || ! is_writable($dir)
        ));

        $dbOk = false;
        $dbDetail = 'Not connected';
        try {
            DB::connection()->getPdo();
            $dbOk = true;
            $dbDetail = 'Connected via '.config('database.default');
        } catch (Throwable $e) {
            $dbDetail = 'Connection failed: '.$e->getMessage();
        }

        $appKeyOk = filled(config('app.key'));
        $viteBuildOk = file_exists(public_path('build/manifest.json'));
        $storageLinkOk = is_link(public_path('storage')) || is_dir(public_path('storage'));

        $queueDriver = (string) config('queue.default', 'sync');
        $mailMailer = (string) config('mail.default', 'log');

        return [
            [
                'key' => 'php',
                'label' => 'PHP Version',
                'ok' => $phpOk,
                'blocking' => true,
                'detail' => 'PHP '.PHP_VERSION." (minimum {$minPhp})",
                'remediation' => $phpOk ? null : "Upgrade hosting PHP CLI and web SAPI to PHP {$minPhp}+.",
            ],
            [
                'key' => 'extensions',
                'label' => 'PHP Extensions',
                'ok' => $missingExtensions === [],
                'blocking' => true,
                'detail' => $missingExtensions === [] ? 'All required extensions loaded' : 'Missing: '.implode(', ', $missingExtensions),
                'remediation' => $missingExtensions === [] ? null : 'Enable missing PHP extensions in hosting PHP selector.',
            ],
            [
                'key' => 'writable',
                'label' => 'Writable Storage & Cache',
                'ok' => $unwritable === [],
                'blocking' => true,
                'detail' => $unwritable === [] ? 'storage/* and bootstrap/cache are writable' : 'Not writable: '.implode(', ', $unwritable),
                'remediation' => $unwritable === [] ? null : 'Grant web user write permissions to storage/ and bootstrap/cache/.',
            ],
            [
                'key' => 'database',
                'label' => 'Database Connectivity',
                'ok' => $dbOk,
                'blocking' => true,
                'detail' => $dbDetail,
                'remediation' => $dbOk ? null : 'Update DB_* credentials in hosting environment configuration.',
            ],
            [
                'key' => 'app_key',
                'label' => 'Application Encryption Key (APP_KEY)',
                'ok' => $appKeyOk,
                'blocking' => true,
                'detail' => $appKeyOk ? 'APP_KEY present' : 'Missing APP_KEY',
                'remediation' => $appKeyOk ? null : 'Set a 32-byte base64 APP_KEY via deployment configuration before continuing.',
            ],
            [
                'key' => 'vite_build',
                'label' => 'Compiled Vite Assets',
                'ok' => $viteBuildOk,
                'blocking' => true,
                'detail' => $viteBuildOk ? 'public/build/manifest.json present' : 'Compiled build missing',
                'remediation' => $viteBuildOk ? null : 'Deploy compiled release artifacts generated with `npm run build`.',
            ],
            [
                'key' => 'storage_link',
                'label' => 'Public Storage Link',
                'ok' => $storageLinkOk,
                'blocking' => false,
                'detail' => $storageLinkOk ? 'public/storage available for managed media' : 'public/storage link missing',
                'remediation' => $storageLinkOk ? null : 'Run `php artisan storage:link` via deployment shell so uploaded Brand Media serves cleanly.',
            ],
            [
                'key' => 'queue_cron',
                'label' => 'Queue & Cron Readiness',
                'ok' => $queueDriver !== '',
                'blocking' => false,
                'detail' => "Driver: {$queueDriver} (schedule cron every minute for queues & 15-min hold expiry)",
                'remediation' => 'Ensure `php artisan schedule:run` cron job runs every minute in hosting control panel.',
            ],
            [
                'key' => 'mail',
                'label' => 'Mail Transport Readiness',
                'ok' => $mailMailer !== '',
                'blocking' => false,
                'detail' => "Laravel mailer: {$mailMailer}; transactional outbox supports Postmark override after unlock",
                'remediation' => null,
            ],
        ];
    }

    /**
     * Execute pending migrations and baseline Role/Permission seeding idempotently under an atomic lock.
     *
     * @return array{migrated: bool, message: string}
     */
    public function runMigrationsLocked(): array
    {
        $lock = Cache::lock('spinellanka:install:migrate', 120);

        if (! $lock->get()) {
            throw new RuntimeException('Installation migration lock is currently held by another request. Wait briefly and retry.');
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--class' => RoleAndPermissionSeeder::class, '--force' => true]);

            $this->stateService->recordProgress([
                'migrations_completed_at' => now()->utc()->toIso8601String(),
            ]);

            if (Schema::hasTable('audit_events')) {
                $this->auditService->record(
                    action: 'installer.migrations_completed',
                    actor: null,
                    summary: 'Installer ran database migrations and role/permission seeding under lock',
                    actorType: 'system'
                );
            }

            return [
                'migrated' => true,
                'message' => 'Migrations and baseline RBAC roles verified idempotently.',
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Create or idempotently update the initial Owner/Admin account.
     * Strictly rejects known demo credentials outside local/demo.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function createInitialOwner(array $data): User
    {
        $email = strtolower(trim($data['email']));
        $name = trim($data['name']);
        $password = $data['password'];

        if (app()->isProduction() && ($email === 'admin@gmail.com' || strtolower($password) === 'admin')) {
            throw new RuntimeException('Demo admin credentials are strictly prohibited in production.');
        }

        $owner = DB::transaction(function () use ($email, $name, $password): User {
            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                $existing->update([
                    'name' => $name,
                    'password' => Hash::make($password),
                    'is_active' => true,
                    'must_change_password' => false,
                    'is_demo_account' => false,
                ]);
                $owner = $existing;
            } else {
                $owner = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'is_active' => true,
                    'must_change_password' => false,
                    'is_demo_account' => false,
                    'token_version' => 1,
                ]);
            }

            $owner->syncRoles([Role::OwnerAdmin->value]);

            $this->stateService->recordProgress([
                'owner_email' => $owner->email,
                'owner_provisioned_at' => now()->utc()->toIso8601String(),
            ]);

            $this->auditService->record(
                action: 'installer.owner_provisioned',
                actor: $owner,
                summary: "Installer provisioned Owner/Admin account {$owner->email}",
                metadata: ['email' => $owner->email],
                auditable: $owner
            );

            return $owner;
        });

        return $owner;
    }

    /**
     * Save final site identity, Asia/Colombo schedule lock, MFA policy, optional provider settings,
     * optional starter content (marked Sample), and lock installer permanently.
     *
     * @param  array<string, mixed>  $data
     */
    public function completeInstallation(array $data, ?User $owner = null): void
    {
        if (! $owner instanceof User) {
            $progressEmail = $this->stateService->currentRecord()?->completed_steps['owner_email'] ?? null;
            if (is_string($progressEmail) && $progressEmail !== '') {
                $owner = User::query()->where('email', $progressEmail)->first();
            }
            if (! $owner instanceof User) {
                $owner = User::role(Role::OwnerAdmin->value)->where('is_active', true)->first();
            }
        }

        if (! $owner instanceof User) {
            throw new RuntimeException('Create an active Owner/Admin account before finalizing installation.');
        }

        DB::transaction(function () use ($data, $owner): void {
            $this->settingsService->saveGroup('site', [
                'site.name' => $data['site_name'] ?? 'Spinellanka',
                'site.tagline' => $data['site_tagline'] ?? 'Advance-booked transport in Sri Lanka',
                'site.base_url' => $data['base_url'] ?? config('app.url', 'http://localhost'),
                'site.timezone' => 'Asia/Colombo',
            ], $owner, 'installer.site_configured');

            $mfaPolicy = (string) ($data['mfa_policy'] ?? (app()->isProduction() ? 'required' : 'optional'));
            if (! in_array($mfaPolicy, ['required', 'optional', 'default'], true)) {
                $mfaPolicy = app()->isProduction() ? 'required' : 'optional';
            }
            $this->mfaPolicyService->updatePolicy($mfaPolicy, $owner, 'Initial site installation policy');

            if (filled($data['maps_provider'] ?? null)) {
                $mapsPayload = ['maps.provider' => (string) $data['maps_provider']];
                if (filled($data['maps_api_key'] ?? null)) {
                    $mapsPayload['maps.api_key'] = (string) $data['maps_api_key'];
                }
                $this->settingsService->saveGroup('maps', $mapsPayload, $owner, 'installer.maps_configured');
            }

            if (filled($data['map_tiles_provider'] ?? null)) {
                $this->settingsService->saveGroup('map_tiles', [
                    'map_tiles.provider' => (string) $data['map_tiles_provider'],
                ], $owner, 'installer.tiles_configured');
            }

            if (filter_var($data['install_starter_content'] ?? false, FILTER_VALIDATE_BOOL)) {
                $this->starterContentService->install($owner);
            }

            $this->stateService->markInstalled(
                $owner->email,
                (string) ($data['base_url'] ?? config('app.url'))
            );

            $this->auditService->record(
                action: 'installer.completed',
                actor: $owner,
                summary: 'Spinellanka installation completed and installer permanently locked',
                metadata: [
                    'owner_email' => $owner->email,
                    'mfa_policy' => $mfaPolicy,
                    'timezone' => 'Asia/Colombo',
                    'starter_content' => filter_var($data['install_starter_content'] ?? false, FILTER_VALIDATE_BOOL),
                ],
                auditable: $owner
            );
        });
    }
}
