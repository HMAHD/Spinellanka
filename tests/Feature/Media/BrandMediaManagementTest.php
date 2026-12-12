<?php

declare(strict_types=1);

use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Media\Services\BrandMediaService;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Filament\Pages\BrandMediaSettings;
use App\Models\AuditEvent;
use App\Models\ManagedMediaAsset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('brand media service validates mime types, rejects malicious svg scripts, generates responsive derivatives, and restores defaults cleanly', function (): void {
    Storage::fake('public');

    $owner = User::factory()->create(['app_authentication_secret' => 'TOTP_MEDIA']);
    $owner->assignRole(Role::OwnerAdmin->value);

    $service = app(BrandMediaService::class);

    // Reject disallowed MIME (e.g. PHP script disguised or plain text)
    $badFile = UploadedFile::fake()->create('exploit.txt', 10, 'text/plain');
    expect(fn () => $service->replaceSlot('brand.logo_light', $badFile, ['alt_text' => 'Bad'], $owner))
        ->toThrow(InvalidArgumentException::class);

    // Reject raster upload into hero with malicious SVG
    $evilSvg = UploadedFile::fake()->createWithContent(
        'evil.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="40"><script>alert(1)</script><rect width="10" height="10"/></svg>'
    );
    expect(fn () => $service->replaceSlot('brand.logo_light', $evilSvg, ['alt_text' => 'Evil SVG'], $owner))
        ->toThrow(InvalidArgumentException::class);

    // Accept valid raster upload into hero.home, generate WebP derivative, and propagate across public + Filament
    $heroPng = UploadedFile::fake()->image('custom-hero.png', 1200, 675);
    $asset = $service->replaceSlot('hero.home', $heroPng, [
        'alt_text' => 'Custom Verified Coastal Hero',
        'source_credit' => 'Spinellanka Photography Archive',
        'license_name' => 'Owner Supplied',
    ], $owner);

    expect($asset->alt_text)->toBe('Custom Verified Coastal Hero')
        ->and($asset->webp_path)->not->toBeNull();
    Storage::disk('public')->assertExists($asset->file_path);
    Storage::disk('public')->assertExists((string) $asset->webp_path);

    $resolved = $service->resolve('hero.home');
    expect($resolved['is_custom'])->toBeTrue()
        ->and($resolved['exists'])->toBeTrue()
        ->and($resolved['alt'])->toBe('Custom Verified Coastal Hero');

    // Public homepage picks up updated custom hero asset and alt text automatically
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Custom Verified Coastal Hero');

    // Missing custom file on disk degrades gracefully back to default without throwing or emitting broken asset
    Storage::disk('public')->delete($asset->file_path);
    $service->invalidateCache();
    $degraded = $service->resolve('hero.home');
    expect($degraded['is_custom'])->toBeFalse()
        ->and($degraded['exists'])->toBeTrue()
        ->and($degraded['url'])->toContain('images/hero-transport.webp');

    // Brand logo replacement propagates into both public layout and Filament admin panel
    $logoPng = UploadedFile::fake()->image('new-brand.png', 400, 120);
    $logoAsset = $service->replaceSlot('brand.logo_light', $logoPng, [
        'alt_text' => 'Updated Brand Header Mark',
    ], $owner);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Updated Brand Header Mark');

    $panel = Filament::getPanel('admin');
    expect($panel->getBrandLogo())->toContain('brand-media/brand-logo-light');

    // Restore default cleans up DB record and disk asset + writes audit event
    $service->restoreDefault('brand.logo_light', $owner);
    expect(ManagedMediaAsset::where('slot', 'brand.logo_light')->exists())->toBeFalse()
        ->and($panel->getBrandLogo())->toContain('images/brand/spinellanka_logo.png');
    Storage::disk('public')->assertMissing($logoAsset->file_path);

    expect(AuditEvent::where('action', 'media.brand_restored')->exists())->toBeTrue();
});

test('brand and media settings page is owner-only and propagates support contact updates cleanly', function (): void {
    $staff = User::factory()->create(['app_authentication_secret' => 'STAFF_TOTP']);
    $staff->assignRole(Role::Staff->value);
    $staff->givePermissionTo(Permission::BookingView->value);

    $this->actingAs($staff)
        ->get(BrandMediaSettings::getUrl())
        ->assertForbidden();

    $this->flushSession();

    $owner = User::factory()->create(['app_authentication_secret' => 'OWNER_TOTP']);
    $owner->assignRole(Role::OwnerAdmin->value);

    $this->actingAs($owner)
        ->get(BrandMediaSettings::getUrl())
        ->assertOk()
        ->assertSee('Brand & Managed Media');

    Livewire::actingAs($owner)
        ->test(BrandMediaSettings::class)
        ->fillForm([
            'whatsapp' => '+94 77 555 0199',
            'phone' => '+94 11 555 0199',
            'email' => 'reservations@spinellanka.lk',
            'address' => 'Colombo 03, Sri Lanka',
            'hours' => '06:00–22:00 Asia/Colombo',
        ])
        ->call('saveContactInfo')
        ->assertHasNoFormErrors();

    expect(app(SiteSettingsService::class)->get('contact.whatsapp'))->toBe('+94 77 555 0199');

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('+94 77 555 0199')
        ->assertSee('reservations@spinellanka.lk');
});
