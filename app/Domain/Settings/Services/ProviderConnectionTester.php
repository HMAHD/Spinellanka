<?php

declare(strict_types=1);

namespace App\Domain\Settings\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Settings\SiteSettingsRegistry;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProviderConnectionTester
{
    public function __construct(
        protected RuntimeProviderConfig $runtimeConfig,
        protected AuditService $auditService,
    ) {}

    /**
     * Test a provider integration safely without saving or persisting credentials on failure.
     *
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    public function test(string $group, array $candidateValues = [], ?User $actor = null): array
    {
        $result = match ($group) {
            SiteSettingsRegistry::GROUP_MAPS => $this->testMaps($candidateValues),
            SiteSettingsRegistry::GROUP_MAP_TILES => $this->testMapTiles($candidateValues),
            SiteSettingsRegistry::GROUP_WHATSAPP => $this->testWhatsApp($candidateValues),
            SiteSettingsRegistry::GROUP_MAILER => $this->testMailer($candidateValues),
            SiteSettingsRegistry::GROUP_PAYMENTS => $this->testPayments($candidateValues),
            SiteSettingsRegistry::GROUP_ANALYTICS => $this->testAnalytics($candidateValues),
            SiteSettingsRegistry::GROUP_ERROR_REPORTING => $this->testSentry($candidateValues),
            SiteSettingsRegistry::GROUP_BACKUPS => $this->testBackupDisk($candidateValues),
            default => ['ok' => false, 'message' => 'Unknown provider group.'],
        };

        $scrubbedMessage = $this->scrubMessage($result['message'], $candidateValues);

        $this->auditService->record(
            action: 'settings.connection_tested',
            actor: $actor,
            summary: "Tested provider connectivity for '{$group}': ".($result['ok'] ? 'OK' : 'FAILED'),
            metadata: [
                'group' => $group,
                'ok' => $result['ok'],
                'message' => $scrubbedMessage,
            ],
            actorType: $actor instanceof User ? 'staff' : 'system'
        );

        return [
            'ok' => $result['ok'],
            'message' => $scrubbedMessage,
        ];
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testMaps(array $candidateValues): array
    {
        $provider = trim((string) ($candidateValues['maps.provider'] ?? $this->runtimeConfig->mapsProvider()));
        $key = trim((string) ($candidateValues['maps.api_key'] ?? $this->runtimeConfig->mapsKey() ?? ''));

        if ($provider !== 'google_maps') {
            return ['ok' => true, 'message' => 'Maps fallback mode (Null*) active; no external API probe required.'];
        }

        if ($key === '') {
            return ['ok' => false, 'message' => 'Google Maps provider selected, but Maps API key is empty.'];
        }

        try {
            $headers = [
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'places.id,places.displayName',
            ];
            $origin = trim((string) ($candidateValues['maps.allowed_origin'] ?? $this->runtimeConfig->mapsAllowedOrigin() ?? ''));
            if ($origin !== '') {
                $headers['Referer'] = $origin;
            }

            $response = Http::withHeaders($headers)
                ->connectTimeout(2)
                ->timeout(4)
                ->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery' => 'Bandaranaike International Airport',
                    'regionCode' => 'LK',
                    'languageCode' => 'en',
                    'maxResultCount' => 1,
                ]);

            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Google Places probe succeeded cleanly.'];
            }

            return ['ok' => false, 'message' => 'Google Places API returned HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Google Places connection failed: '.$e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testMapTiles(array $candidateValues): array
    {
        $provider = strtolower(trim((string) ($candidateValues['map_tiles.provider'] ?? $this->runtimeConfig->mapTilesProvider())));

        if ($provider === 'none') {
            return ['ok' => true, 'message' => 'Tile rendering disabled intentionally; fallback connector view remains available.'];
        }

        $url = trim((string) ($candidateValues['map_tiles.url'] ?? $this->runtimeConfig->mapTilesUrl() ?? ''));
        if ($url === '') {
            if ($provider === 'custom') {
                return ['ok' => false, 'message' => 'Custom map tile provider requires a tile template URL.'];
            }

            $url = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        }

        try {
            SiteSettingsRegistry::validatePublicHttpsUrl($url, allowTilePlaceholders: true);
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $probeUrl = str_replace(['{z}', '{x}', '{y}', '{s}'], ['7', '92', '61', 'a'], $url);

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'SpinellankaConnectivityCheck/1.0',
            ])->connectTimeout(2)->timeout(4)->get($probeUrl);

            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Map tile endpoint reachable cleanly (HTTP '.$response->status().').'];
            }

            return ['ok' => false, 'message' => 'Map tile endpoint returned HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Map tile probe failed: '.$e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testWhatsApp(array $candidateValues): array
    {
        $provider = trim((string) ($candidateValues['whatsapp.provider'] ?? $this->runtimeConfig->whatsappProvider()));
        if ($provider !== 'meta_whatsapp') {
            return ['ok' => true, 'message' => 'WhatsApp simulated fallback active; no live Meta credentials required.'];
        }

        $phoneId = trim((string) ($candidateValues['whatsapp.phone_number_id'] ?? $this->runtimeConfig->metaWhatsappPhoneNumberId() ?? ''));
        $token = trim((string) ($candidateValues['whatsapp.system_user_token'] ?? $this->runtimeConfig->metaWhatsappSystemUserToken() ?? ''));
        $version = trim((string) ($candidateValues['whatsapp.api_version'] ?? $this->runtimeConfig->metaWhatsappApiVersion()));

        if ($phoneId === '' || $token === '') {
            return ['ok' => false, 'message' => 'Meta WhatsApp Phone Number ID and System User Token are both required.'];
        }

        if (! preg_match('/^v\d+(\.\d+)?$/', $version)) {
            return ['ok' => false, 'message' => 'Meta API version format is invalid.'];
        }

        try {
            $response = Http::withToken($token)
                ->connectTimeout(2)
                ->timeout(4)
                ->get("https://graph.facebook.com/{$version}/{$phoneId}", [
                    'fields' => 'id,verified_name',
                ]);

            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Meta WhatsApp Cloud API phone verification succeeded.'];
            }

            return ['ok' => false, 'message' => 'Meta Graph API returned HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Meta WhatsApp request failed: '.$e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testMailer(array $candidateValues): array
    {
        $provider = trim((string) ($candidateValues['mailer.provider'] ?? $this->runtimeConfig->mailerProvider()));
        if ($provider !== 'postmark') {
            return ['ok' => true, 'message' => 'Simulated transactional mailer active.'];
        }

        $token = trim((string) ($candidateValues['mailer.server_token'] ?? $this->runtimeConfig->postmarkServerToken() ?? ''));
        if ($token === '') {
            return ['ok' => false, 'message' => 'Postmark Server Token is required when Postmark is selected.'];
        }

        try {
            $response = Http::withHeaders([
                'X-Postmark-Server-Token' => $token,
                'Accept' => 'application/json',
            ])->connectTimeout(2)->timeout(4)->get('https://api.postmarkapp.com/server');

            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Postmark server credentials verified cleanly.'];
            }

            return ['ok' => false, 'message' => 'Postmark server check returned HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Postmark probe failed: '.$e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testPayments(array $candidateValues): array
    {
        $gateway = trim((string) ($candidateValues['payments.gateway'] ?? $this->runtimeConfig->paymentGateway()));
        if ($gateway !== 'payhere') {
            return ['ok' => true, 'message' => 'Simulated payment gateway active; no external processor credentials needed.'];
        }

        $merchantId = trim((string) ($candidateValues['payments.payhere_merchant_id'] ?? $this->runtimeConfig->payhereMerchantId() ?? ''));
        $merchantSecret = trim((string) ($candidateValues['payments.payhere_merchant_secret'] ?? $this->runtimeConfig->payhereMerchantSecret() ?? ''));
        $sandbox = filter_var($candidateValues['payments.payhere_sandbox'] ?? $this->runtimeConfig->payhereSandbox(), FILTER_VALIDATE_BOOL);

        if ($merchantId === '' || $merchantSecret === '') {
            return ['ok' => false, 'message' => 'PayHere Merchant ID and Merchant Secret are required.'];
        }

        $endpoint = $sandbox ? 'https://sandbox.payhere.lk' : 'https://www.payhere.lk';

        try {
            $response = Http::connectTimeout(2)->timeout(4)->head($endpoint);

            if ($response->status() < 500) {
                return ['ok' => true, 'message' => 'PayHere endpoint reachable and credentials formatted for '.($sandbox ? 'sandbox' : 'live').'.'];
            }

            return ['ok' => false, 'message' => 'PayHere endpoint returned HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'PayHere endpoint probe failed: '.$e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testAnalytics(array $candidateValues): array
    {
        $provider = trim((string) ($candidateValues['analytics.provider'] ?? $this->runtimeConfig->analyticsProvider()));
        if ($provider !== 'plausible') {
            return ['ok' => true, 'message' => 'Public analytics disabled intentionally.'];
        }

        $domain = trim((string) ($candidateValues['analytics.plausible_domain'] ?? $this->runtimeConfig->plausibleDomain() ?? ''));
        $scriptUrl = trim((string) ($candidateValues['analytics.plausible_script_url'] ?? $this->runtimeConfig->plausibleScriptUrl()));

        if ($domain === '') {
            return ['ok' => false, 'message' => 'Plausible domain is required when Plausible analytics is enabled.'];
        }

        try {
            SiteSettingsRegistry::validatePublicHttpsUrl($scriptUrl);
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        try {
            $response = Http::connectTimeout(2)->timeout(4)->head($scriptUrl);
            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Plausible script endpoint reachable over HTTPS.'];
            }

            return ['ok' => false, 'message' => 'Plausible script endpoint returned HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Plausible endpoint probe failed: '.$e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testSentry(array $candidateValues): array
    {
        $dsn = trim((string) ($candidateValues['error_reporting.sentry_dsn'] ?? $this->runtimeConfig->sentryDsn() ?? ''));
        if ($dsn === '') {
            return ['ok' => true, 'message' => 'Local exception scrubbing active without remote Sentry transmission.'];
        }

        try {
            SiteSettingsRegistry::validatePublicHttpsUrl($dsn);
            $parts = parse_url($dsn);
            if (empty($parts['user']) || empty($parts['path'])) {
                return ['ok' => false, 'message' => 'Sentry DSN format appears incomplete.'];
            }

            return ['ok' => true, 'message' => 'Sentry DSN structure validated (public HTTPS host).'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     * @return array{ok: bool, message: string}
     */
    protected function testBackupDisk(array $candidateValues): array
    {
        $disk = trim((string) ($candidateValues['backups.off_host_disk'] ?? $this->runtimeConfig->backupOffHostDisk() ?? ''));
        if ($disk === '') {
            return ['ok' => true, 'message' => 'Local manifest verification enabled (`php artisan backup:verify`); off-host disk optional.'];
        }

        if (! config("filesystems.disks.{$disk}")) {
            return ['ok' => false, 'message' => "Configured filesystem disk '{$disk}' is not defined in filesystems configuration."];
        }

        $bucket = config("filesystems.disks.{$disk}.bucket");
        if (blank($bucket)) {
            return ['ok' => false, 'message' => "Disk '{$disk}' is missing deployment S3 bucket configuration."];
        }

        try {
            Storage::disk($disk);

            return ['ok' => true, 'message' => "Off-host backup disk '{$disk}' resolves cleanly."];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => "Off-host disk check failed: {$e->getMessage()}"];
        }
    }

    /**
     * @param  array<string, mixed>  $candidateValues
     */
    protected function scrubMessage(string $message, array $candidateValues): string
    {
        foreach ($candidateValues as $key => $val) {
            if (! is_string($val) || trim($val) === '') {
                continue;
            }
            if (SiteSettingsRegistry::isAllowed((string) $key) && SiteSettingsRegistry::getDefinition((string) $key)['is_secret']) {
                $message = str_replace($val, '[REDACTED_SECRET]', $message);
            }
        }

        return (string) preg_replace(
            [
                '/AIza[0-9A-Za-z\-_]{10,}/',
                '/https?:\/\/[0-9a-f]{12,}@[^\/\s?]+\/\d+/i',
                '/Bearer\s+[A-Za-z0-9\-._~+\/=]+/i',
            ],
            [
                '[REDACTED_API_KEY]',
                '[REDACTED_DSN]',
                'Bearer [REDACTED_TOKEN]',
            ],
            $message
        );
    }
}
