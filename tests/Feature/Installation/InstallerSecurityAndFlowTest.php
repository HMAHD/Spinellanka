<?php

declare(strict_types=1);

use App\Domain\Identity\Role;
use App\Domain\Identity\Services\MfaPolicyService;
use App\Domain\Installation\Services\InstallationService;
use App\Domain\Settings\Services\RuntimeProviderConfig;
use App\Models\AuditEvent;
use App\Models\Booking;
use App\Models\Deal;
use App\Models\InstallationState;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->lockFile = storage_path('framework/testing/installed-'.uniqid('', true).'.lock');
    Config::set('installer.lock_path', $this->lockFile);
    Config::set('installer.enabled', true);
    Config::set('installer.token', 'Spinellanka-Install-Token-999999999999');
});

afterEach(function (): void {
    if (isset($this->lockFile) && File::exists($this->lockFile)) {
        @chmod($this->lockFile, 0644);
        File::delete($this->lockFile);
    }
});

test('installer returns 404 when disabled and 503 when APP_INSTALL_TOKEN is missing or weak', function (): void {
    Config::set('installer.enabled', false);
    $this->get('/install')->assertNotFound();

    Config::set('installer.enabled', true);
    Config::set('installer.token', 'too-short');
    $this->get('/install')->assertStatus(503);
});

test('installer enforces HTTPS outside local environments and rejects query-string or invalid tokens with throttling', function (): void {
    $originalEnv = app()->environment();

    try {
        app()->detectEnvironment(fn (): string => 'production');

        // Plain HTTP in production must be rejected with 403
        $this->get('http://spinellanka.example/install')
            ->assertForbidden();

        // HTTPS in production reaches unlock view and ignores query-string token
        $this->get('https://spinellanka.example/install?token=Spinellanka-Install-Token-999999999999')
            ->assertOk()
            ->assertSee('Installation Unlock')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        expect(session('installer.unlocked'))->toBeNull();

        // CSRF is enforced on POST endpoints outside testing
        $this->post('https://spinellanka.example/install/unlock', [
            'token' => 'missing-csrf',
        ])->assertStatus(419);

        // Repeated wrong tokens fail and throttle after 5 attempts
        for ($i = 0; $i < 5; $i++) {
            $this->withSession(['_token' => 'install-test-csrf'])
                ->post('https://spinellanka.example/install/unlock', [
                    '_token' => 'install-test-csrf',
                    'token' => 'wrong-token-attempt-'.$i,
                ])->assertSessionHasErrors('token');
        }

        $this->withSession(['_token' => 'install-test-csrf'])
            ->post('https://spinellanka.example/install/unlock', [
                '_token' => 'install-test-csrf',
                'token' => 'wrong-token-attempt-6',
            ])->assertStatus(429);
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});

test('installer detects migration lock contention safely without shell execution', function (): void {
    $lock = Cache::lock('spinellanka:install:migrate', 60);
    expect($lock->get())->toBeTrue();

    try {
        expect(fn () => app(InstallationService::class)->runMigrationsLocked())
            ->toThrow(RuntimeException::class, 'lock');
    } finally {
        $lock->release();
    }
});

test('installer rejects demo admin@gmail.com credentials in production and enforces strong password', function (): void {
    $this->seed();
    $originalEnv = app()->environment();

    try {
        app()->detectEnvironment(fn (): string => 'production');

        $this->withSession(['_token' => 'prod-owner-csrf'])
            ->post('https://spinellanka.example/install/unlock', [
                '_token' => 'prod-owner-csrf',
                'token' => 'Spinellanka-Install-Token-999999999999',
            ])->assertRedirect();

        $this->withSession(['_token' => 'prod-owner-csrf'])
            ->post('https://spinellanka.example/install/owner', [
                '_token' => 'prod-owner-csrf',
                'name' => 'Demo User',
                'email' => 'admin@gmail.com',
                'password' => 'admin',
                'password_confirmation' => 'admin',
            ])->assertSessionHasErrors(['email', 'password']);

        expect(User::where('email', 'admin@gmail.com')->exists())->toBeFalse();
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});

test('installer completes end-to-end idempotently, encrypts secrets, configures MFA & starter content, and permanently locks routes to 404', function (): void {
    $this->post('/install/unlock', [
        'token' => 'Spinellanka-Install-Token-999999999999',
    ])->assertRedirect(route('install.index'));

    // Preflight step renders checks
    $this->get('/install?step=preflight')
        ->assertOk()
        ->assertSee('Environment Preflight')
        ->assertSee('PHP Version');

    // Migrations step is idempotent on retry
    $this->post('/install/migrations')
        ->assertRedirect(route('install.index', ['step' => 'owner']));
    $this->post('/install/migrations')
        ->assertRedirect(route('install.index', ['step' => 'owner']));

    // Owner step creates initial Owner safely and is idempotent on retry
    $ownerPayload = [
        'name' => 'Colombo Lead Owner',
        'email' => 'owner@spinellanka.example',
        'password' => 'ColomboStrongPass!2026',
        'password_confirmation' => 'ColomboStrongPass!2026',
    ];
    $this->post('/install/owner', $ownerPayload)
        ->assertRedirect(route('install.index', ['step' => 'configure']));
    $this->post('/install/owner', $ownerPayload)
        ->assertRedirect(route('install.index', ['step' => 'configure']));

    $owner = User::where('email', 'owner@spinellanka.example')->firstOrFail();
    expect($owner->hasRole(Role::OwnerAdmin->value))->toBeTrue()
        ->and(Hash::check('ColomboStrongPass!2026', $owner->password))->toBeTrue()
        ->and(User::where('email', 'owner@spinellanka.example')->count())->toBe(1);

    // Finalize step configures site (Asia/Colombo locked), encrypted provider key, MFA required, starter content
    $this->post('/install/configure', [
        'site_name' => 'Spinellanka Verified',
        'base_url' => 'https://spinellanka.example',
        'mfa_policy' => 'required',
        'maps_provider' => 'google_maps',
        'maps_api_key' => 'AIzaInstallerEncryptedKey8888',
        'map_tiles_provider' => 'osm_standard',
        'install_starter_content' => '1',
    ])->assertRedirect(route('home'));

    expect(File::exists($this->lockFile))->toBeTrue()
        ->and(InstallationState::query()->where('status', 'installed')->exists())->toBeTrue()
        ->and(app(RuntimeProviderConfig::class)->siteName())->toBe('Spinellanka Verified')
        ->and(app(RuntimeProviderConfig::class)->timezone())->toBe('Asia/Colombo')
        ->and(app(RuntimeProviderConfig::class)->mapsKey())->toBe('AIzaInstallerEncryptedKey8888')
        ->and(app(MfaPolicyService::class)->isMfaRequired())->toBeTrue()
        ->and(Deal::where('is_sample', true)->count())->toBeGreaterThanOrEqual(4)
        ->and(Booking::count())->toBe(0)
        ->and(Vehicle::count())->toBe(0);

    $row = SiteSetting::where('key', 'maps.api_key')->firstOrFail();
    expect($row->is_secret)->toBeTrue()
        ->and($row->value_plain)->toBeNull()
        ->and($row->value_encrypted)->not->toContain('AIzaInstallerEncryptedKey8888');

    expect(AuditEvent::where('action', 'installer.completed')->exists())->toBeTrue();

    // Immediately after completion, every /install route returns 404
    $this->get('/install')->assertNotFound();
    $this->post('/install/unlock', ['token' => 'Spinellanka-Install-Token-999999999999'])->assertNotFound();
    $this->post('/install/migrations')->assertNotFound();
    $this->post('/install/owner', $ownerPayload)->assertNotFound();
    $this->post('/install/configure', [])->assertNotFound();
});

test('installer switches database session and rate-limiter cache to file on pre-migration requests', function (): void {
    Config::set('session.driver', 'database');
    Config::set('cache.default', 'database');
    Config::set('cache.limiter', 'database');

    Schema::dropIfExists('cache');
    Schema::dropIfExists('sessions');

    $limiterKey = 'installer-unlock:127.0.0.1';
    RateLimiter::clear($limiterKey);

    try {
        $this->post('/install/unlock', [
            'token' => 'wrong-token-attempt-pre-migration-0000',
        ])->assertRedirect(route('install.index'))
            ->assertSessionHasErrors('token');

        $this->post('/install/unlock', [
            'token' => 'Spinellanka-Install-Token-999999999999',
        ])->assertRedirect(route('install.index'));

        expect(session('installer.unlocked'))->toBeTrue();
    } finally {
        RateLimiter::clear($limiterKey);
    }
});
