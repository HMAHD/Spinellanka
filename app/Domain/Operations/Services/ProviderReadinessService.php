<?php

declare(strict_types=1);

namespace App\Domain\Operations\Services;

use App\Domain\Configuration\Enums\PackageClassification;
use App\Domain\Settings\Services\RuntimeProviderConfig;
use App\Models\ConfigurationSnapshot;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Schema;

class ProviderReadinessService
{
    /**
     * Evaluate non-secret configuration readiness for all external integrations.
     *
     * @return array<int, array{capability: string, provider: string, state: string, missing_keys: array<int, string>, notes: string}>
     */
    public function evaluateAll(): array
    {
        $runtime = app(RuntimeProviderConfig::class);
        $mapsProvider = $runtime->mapsProvider();
        $mapsKeySet = filled($runtime->mapsKey());

        $tileConfig = $this->resolveMapTileConfig();
        $tileState = match (true) {
            $tileConfig['provider'] === 'osm_standard' && filled($tileConfig['url']) => 'Best-effort Fallback (No SLA)',
            $tileConfig['provider'] === 'custom' && filled($tileConfig['url']) && filled($tileConfig['attribution']) => 'Configured',
            default => 'Disabled',
        };
        $tileMissing = match (true) {
            $tileConfig['provider'] === 'osm_standard' => [],
            $tileConfig['provider'] === 'custom' => array_values(array_filter([
                filled($tileConfig['url']) ? null : 'MAP_TILES_URL',
                filled($tileConfig['attribution']) ? null : 'MAP_TILES_ATTRIBUTION',
            ])),
            default => ['MAP_TILES_PROVIDER'],
        };

        $whatsappProvider = $runtime->whatsappProvider();
        $metaPhoneSet = filled($runtime->metaWhatsappPhoneNumberId());
        $metaTokenSet = filled($runtime->metaWhatsappSystemUserToken());

        $mailerProvider = $runtime->mailerProvider();
        $postmarkTokenSet = filled($runtime->postmarkServerToken());

        $paymentGateway = $runtime->paymentGateway();
        $payhereIdSet = filled($runtime->payhereMerchantId());
        $payhereSecretSet = filled($runtime->payhereMerchantSecret());

        $sentrySet = filled($runtime->sentryDsn());
        $backupDisk = (string) ($runtime->backupOffHostDisk() ?? '');
        $backupConfigured = $backupDisk !== '' && filled(config("filesystems.disks.{$backupDisk}.bucket"));

        $analyticsProvider = $runtime->analyticsProvider();
        $plausibleDomainSet = filled($runtime->plausibleDomain());

        return [
            [
                'capability' => 'Maps & Routes',
                'provider' => $mapsProvider === 'google_maps' ? 'google_maps' : 'null_fallback',
                'state' => ($mapsProvider === 'google_maps' && $mapsKeySet) ? 'Sandbox/Live Ready' : 'Disabled Fallback (Null*)',
                'missing_keys' => array_values(array_filter([
                    $mapsProvider === 'google_maps' ? null : 'MAPS_PROVIDER',
                    $mapsKeySet ? null : 'MAPS_API_KEY',
                ])),
                'notes' => 'Safe fallback to NullPlaceSearchService; route errors degrade to custom quote.',
            ],
            [
                'capability' => 'Map tiles',
                'provider' => $tileConfig['provider'],
                'state' => $tileState,
                'missing_keys' => $tileMissing,
                'notes' => 'Best-effort OpenStreetMap display tiles (no routing/SLA) or configured custom URL.',
            ],
            [
                'capability' => 'WhatsApp Business',
                'provider' => $whatsappProvider,
                'state' => ($whatsappProvider === 'meta_whatsapp' && $metaPhoneSet && $metaTokenSet) ? 'Sandbox/Live Ready' : 'Disabled Fallback (Fake)',
                'missing_keys' => array_values(array_filter([
                    $whatsappProvider === 'meta_whatsapp' ? null : 'WHATSAPP_PROVIDER',
                    filled($runtime->staffWhatsapp()) ? null : 'STAFF_ALERT_WHATSAPP',
                    $metaPhoneSet ? null : 'META_WHATSAPP_PHONE_NUMBER_ID',
                    $metaTokenSet ? null : 'META_WHATSAPP_SYSTEM_USER_TOKEN',
                ])),
                'notes' => 'Canonical v1 templates; never auto-retries delivery_unknown.',
            ],
            [
                'capability' => 'Transactional Email',
                'provider' => $mailerProvider,
                'state' => ($mailerProvider === 'postmark' && $postmarkTokenSet) ? 'Sandbox/Live Ready' : 'Blocked / Disabled (Fake)',
                'missing_keys' => array_values(array_filter([
                    $mailerProvider === 'postmark' ? null : 'TRANSACTIONAL_MAILER_PROVIDER',
                    filled($runtime->staffEmail()) ? null : 'STAFF_ALERT_EMAIL',
                    $postmarkTokenSet ? null : 'POSTMARK_SERVER_TOKEN',
                ])),
                'notes' => 'Verify the Postmark sender and operations inbox before launch.',
            ],
            [
                'capability' => 'Hosted Payments',
                'provider' => $paymentGateway,
                'state' => $runtime->onlinePaymentsEnabled() ? ($runtime->payhereSandbox() ? 'Sandbox Ready' : 'Live') : 'Online payments disabled',
                'missing_keys' => array_values(array_filter([
                    $paymentGateway === 'payhere' ? null : 'PAYMENT_GATEWAY',
                    $payhereIdSet ? null : 'PAYHERE_MERCHANT_ID',
                    $payhereSecretSet ? null : 'PAYHERE_MERCHANT_SECRET',
                ])),
                'notes' => 'Webhook verification mandatory; browser return never settles.',
            ],
            [
                'capability' => 'Error Reporting',
                'provider' => $sentrySet ? 'sentry' : 'scrubber_only',
                'state' => $sentrySet ? 'DSN Configured (Scrubber Active)' : 'Blocked / Local Scrubbing Only',
                'missing_keys' => $sentrySet ? [] : ['SENTRY_LARAVEL_DSN'],
                'notes' => 'PII, private tokens, API keys, and coordinates scrubbed in bootstrap/app.php exception context.',
            ],
            [
                'capability' => 'Off-Host Backups',
                'provider' => $backupConfigured ? $backupDisk : 'local_manifest_only',
                'state' => $backupConfigured ? 'Configured' : 'Blocked (Phase 01 Gate 10)',
                'missing_keys' => $backupConfigured ? [] : ['BACKUP_OFF_HOST_DISK', 'AWS_BUCKET'],
                'notes' => 'Local backup:verify checks dump capability & SHA-256 manifest; off-host S3 unprovisioned.',
            ],
            [
                'capability' => 'Public Analytics',
                'provider' => $analyticsProvider,
                'state' => ($analyticsProvider === 'plausible' && $plausibleDomainSet) ? 'Opt-In Public Ready' : 'Disabled',
                'missing_keys' => array_values(array_filter([
                    $analyticsProvider === 'plausible' ? null : 'ANALYTICS_PROVIDER',
                    $plausibleDomainSet ? null : 'PLAUSIBLE_DOMAIN',
                ])),
                'notes' => 'Allowlisted public routes only; gated behind explicit visitor consent.',
            ],
        ];
    }

    /**
     * Resolve non-secret public map-tile configuration for UI components.
     *
     * @return array{provider: string, url: ?string, attribution: ?string, max_zoom: int}
     */
    public function resolveMapTileConfig(): array
    {
        $runtime = app(RuntimeProviderConfig::class);
        $provider = $runtime->mapTilesProvider();
        $rawUrl = trim((string) ($runtime->mapTilesUrl() ?? ''));
        $rawAttribution = trim((string) ($runtime->mapTilesAttribution() ?? ''));
        $maxZoom = $runtime->mapTilesMaxZoom();

        if ($provider === 'none') {
            return [
                'provider' => 'none',
                'url' => null,
                'attribution' => null,
                'max_zoom' => $maxZoom,
            ];
        }

        if ($provider === 'custom') {
            if ($rawUrl === '' || $rawAttribution === '') {
                return [
                    'provider' => 'custom',
                    'url' => null,
                    'attribution' => null,
                    'max_zoom' => $maxZoom,
                ];
            }

            return [
                'provider' => 'custom',
                'url' => $rawUrl,
                'attribution' => $rawAttribution,
                'max_zoom' => $maxZoom,
            ];
        }

        if ($provider === 'osm_standard') {
            $url = $rawUrl !== '' ? $rawUrl : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
            $attribution = $rawAttribution !== '' ? $rawAttribution : "© <a href='https://www.openstreetmap.org/copyright'>OpenStreetMap contributors</a>";

            return [
                'provider' => 'osm_standard',
                'url' => $url,
                'attribution' => $attribution,
                'max_zoom' => $maxZoom,
            ];
        }

        return [
            'provider' => $provider !== '' ? $provider : 'none',
            'url' => null,
            'attribution' => null,
            'max_zoom' => $maxZoom,
        ];
    }

    /**
     * Detect whether synthetic staging fixtures are active in the database.
     */
    public function hasSyntheticStagingState(): bool
    {
        $activeSyntheticSnapshot = Schema::hasTable('configuration_snapshots')
            && ConfigurationSnapshot::query()
                ->where('is_active', true)
                ->where('package_classification', PackageClassification::StagingSynthetic->value)
                ->exists();

        if ($activeSyntheticSnapshot) {
            return true;
        }

        return Schema::hasTable('vehicles')
            && Vehicle::query()
                ->where('internal_fleet_id', 'like', 'SYNTH-%')
                ->exists();
    }
}
