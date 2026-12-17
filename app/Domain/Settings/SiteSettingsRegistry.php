<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Audit\Services\AuditService;
use InvalidArgumentException;

final class SiteSettingsRegistry
{
    public const string GROUP_SITE = 'site';

    public const string GROUP_CONTACT = 'contact';

    public const string GROUP_SECURITY = 'security';

    public const string GROUP_MAPS = 'maps';

    public const string GROUP_MAP_TILES = 'map_tiles';

    public const string GROUP_WHATSAPP = 'whatsapp';

    public const string GROUP_MAILER = 'mailer';

    public const string GROUP_PAYMENTS = 'payments';

    public const string GROUP_ANALYTICS = 'analytics';

    public const string GROUP_ERROR_REPORTING = 'error_reporting';

    public const string GROUP_BACKUPS = 'backups';

    /**
     * Allowlisted settings definitions. Keys outside this map are strictly rejected.
     *
     * @return array<string, array{
     *     group: string,
     *     label: string,
     *     is_secret: bool,
     *     show_last4: bool,
     *     type: 'string'|'bool'|'int'|'enum'|'url',
     *     config_fallback: string|null,
     *     default: string|int|bool|null,
     *     allowed_values?: list<string>,
     *     min?: int,
     *     max?: int,
     *     require_public_https?: bool,
     * }>
     */
    public static function definitions(): array
    {
        return [
            'site.name' => [
                'group' => self::GROUP_SITE,
                'label' => 'Site / Brand Name',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'app.name',
                'default' => 'LankaRide',
            ],
            'site.tagline' => [
                'group' => self::GROUP_SITE,
                'label' => 'Site Tagline',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => 'Advance-booked transport in Sri Lanka',
            ],
            'site.base_url' => [
                'group' => self::GROUP_SITE,
                'label' => 'Base Application URL',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'url',
                'config_fallback' => 'app.url',
                'default' => 'http://localhost',
            ],
            'site.timezone' => [
                'group' => self::GROUP_SITE,
                'label' => 'Schedule Authority Timezone',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['Asia/Colombo'],
                'config_fallback' => 'app.timezone',
                'default' => 'Asia/Colombo',
            ],
            'contact.whatsapp' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'Support WhatsApp Line',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.messaging.public_whatsapp',
                'default' => null,
            ],
            'contact.phone' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'Support Telephone',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => null,
            ],
            'contact.email' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'Operations Contact Email',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => null,
            ],
            'contact.address' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'Office Location / Dispatch Address',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => null,
            ],
            'contact.hours' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'Support Hours (Asia/Colombo)',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => null,
            ],
            'contact.sltda_registration' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'SLTDA Registration',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => 'SLTDA/SQA/PRO/TA/01174',
            ],
            'contact.company_registration' => [
                'group' => self::GROUP_CONTACT,
                'label' => 'Company Registration',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => 'PV00302197',
            ],
            'security.mfa_policy' => [
                'group' => self::GROUP_SECURITY,
                'label' => 'Staff MFA Policy',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['', 'default', 'required', 'optional'],
                'config_fallback' => null,
                'default' => 'default',
            ],
            'maps.provider' => [
                'group' => self::GROUP_MAPS,
                'label' => 'Maps & Routing Provider',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['', 'null', 'google_maps'],
                'config_fallback' => 'services.maps.provider',
                'default' => 'null',
            ],
            'maps.api_key' => [
                'group' => self::GROUP_MAPS,
                'label' => 'Maps API Key',
                'is_secret' => true,
                'show_last4' => true,
                'type' => 'string',
                'config_fallback' => 'services.maps.key',
                'default' => null,
            ],
            'maps.allowed_origin' => [
                'group' => self::GROUP_MAPS,
                'label' => 'Maps Allowed Origin Header',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'url',
                'config_fallback' => 'services.maps.allowed_origin',
                'default' => null,
            ],
            'maps.timeout_seconds' => [
                'group' => self::GROUP_MAPS,
                'label' => 'Maps HTTP Timeout (Seconds)',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'int',
                'min' => 1,
                'max' => 10,
                'config_fallback' => 'services.maps.timeout_seconds',
                'default' => 5,
            ],
            'map_tiles.provider' => [
                'group' => self::GROUP_MAP_TILES,
                'label' => 'Map Tiles Provider',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['osm_standard', 'custom', 'none'],
                'config_fallback' => 'services.map_tiles.provider',
                'default' => 'osm_standard',
            ],
            'map_tiles.url' => [
                'group' => self::GROUP_MAP_TILES,
                'label' => 'Map Tile Template URL',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.map_tiles.url',
                'default' => null,
            ],
            'map_tiles.attribution' => [
                'group' => self::GROUP_MAP_TILES,
                'label' => 'Map Tile Attribution HTML/Text',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.map_tiles.attribution',
                'default' => null,
            ],
            'map_tiles.max_zoom' => [
                'group' => self::GROUP_MAP_TILES,
                'label' => 'Map Max Zoom',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'int',
                'min' => 1,
                'max' => 20,
                'config_fallback' => 'services.map_tiles.max_zoom',
                'default' => 19,
            ],
            'whatsapp.provider' => [
                'group' => self::GROUP_WHATSAPP,
                'label' => 'WhatsApp Provider',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['fake', 'meta_whatsapp'],
                'config_fallback' => 'services.whatsapp.provider',
                'default' => 'fake',
            ],
            'whatsapp.phone_number_id' => [
                'group' => self::GROUP_WHATSAPP,
                'label' => 'Meta WhatsApp Phone Number ID',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.meta_whatsapp.phone_number_id',
                'default' => null,
            ],
            'whatsapp.system_user_token' => [
                'group' => self::GROUP_WHATSAPP,
                'label' => 'Meta WhatsApp System User Token',
                'is_secret' => true,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.meta_whatsapp.system_user_token',
                'default' => null,
            ],
            'whatsapp.api_version' => [
                'group' => self::GROUP_WHATSAPP,
                'label' => 'Meta Graph API Version',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.meta_whatsapp.api_version',
                'default' => 'v21.0',
            ],
            'whatsapp.staff_alert' => [
                'group' => self::GROUP_WHATSAPP,
                'label' => 'Operations WhatsApp with country code',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.messaging.staff_alert_whatsapp',
                'default' => null,
            ],
            'whatsapp.support_contact' => [
                'group' => self::GROUP_WHATSAPP,
                'label' => 'Customer Template Support Contact',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.messaging.support_contact',
                'default' => null,
            ],
            'mailer.provider' => [
                'group' => self::GROUP_MAILER,
                'label' => 'Transactional Email Provider',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['fake', 'postmark'],
                'config_fallback' => 'services.transactional_mailer.provider',
                'default' => 'fake',
            ],
            'mailer.server_token' => [
                'group' => self::GROUP_MAILER,
                'label' => 'Postmark Server Token',
                'is_secret' => true,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.postmark.server_token',
                'default' => null,
            ],
            'mailer.staff_alert' => [
                'group' => self::GROUP_MAILER,
                'label' => 'Operations email for inquiries',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.messaging.staff_alert_email',
                'default' => null,
            ],
            'mailer.from_address' => [
                'group' => self::GROUP_MAILER,
                'label' => 'Sender Email Address',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'mail.from.address',
                'default' => null,
            ],
            'mailer.from_name' => [
                'group' => self::GROUP_MAILER,
                'label' => 'Sender Display Name',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'mail.from.name',
                'default' => 'LankaRide',
            ],
            'payments.enabled' => [
                'group' => self::GROUP_PAYMENTS,
                'label' => 'Enable online payments',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'bool',
                'config_fallback' => 'services.payment.enabled',
                'default' => false,
            ],
            'payments.gateway' => [
                'group' => self::GROUP_PAYMENTS,
                'label' => 'Hosted Payment Gateway',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['fake', 'payhere'],
                'config_fallback' => 'services.payment.gateway',
                'default' => 'fake',
            ],
            'payments.payhere_merchant_id' => [
                'group' => self::GROUP_PAYMENTS,
                'label' => 'PayHere Merchant ID',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.payhere.merchant_id',
                'default' => null,
            ],
            'payments.payhere_merchant_secret' => [
                'group' => self::GROUP_PAYMENTS,
                'label' => 'PayHere Merchant Secret',
                'is_secret' => true,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.payhere.merchant_secret',
                'default' => null,
            ],
            'payments.payhere_sandbox' => [
                'group' => self::GROUP_PAYMENTS,
                'label' => 'PayHere Sandbox Mode',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'bool',
                'config_fallback' => 'services.payhere.sandbox',
                'default' => true,
            ],
            'payments.enabled_methods' => [
                'group' => self::GROUP_PAYMENTS,
                'label' => 'Publicly Displayed Payment Options (CSV)',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => null,
                'default' => '',
            ],
            'analytics.provider' => [
                'group' => self::GROUP_ANALYTICS,
                'label' => 'Public Analytics Provider',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['none', 'plausible'],
                'config_fallback' => 'services.analytics.provider',
                'default' => 'none',
            ],
            'analytics.plausible_domain' => [
                'group' => self::GROUP_ANALYTICS,
                'label' => 'Plausible Domain',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'string',
                'config_fallback' => 'services.analytics.plausible_domain',
                'default' => null,
            ],
            'analytics.plausible_script_url' => [
                'group' => self::GROUP_ANALYTICS,
                'label' => 'Plausible Script URL',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'url',
                'require_public_https' => true,
                'config_fallback' => 'services.analytics.plausible_script_url',
                'default' => 'https://plausible.io/js/script.js',
            ],
            'error_reporting.sentry_dsn' => [
                'group' => self::GROUP_ERROR_REPORTING,
                'label' => 'Sentry DSN',
                'is_secret' => true,
                'show_last4' => false,
                'type' => 'url',
                'config_fallback' => 'services.sentry.dsn',
                'default' => null,
            ],
            'backups.off_host_disk' => [
                'group' => self::GROUP_BACKUPS,
                'label' => 'Configured Off-Host Backup Disk Name',
                'is_secret' => false,
                'show_last4' => false,
                'type' => 'enum',
                'allowed_values' => ['', 's3', 'backup_s3'],
                'config_fallback' => 'services.backup.off_host_disk',
                'default' => '',
            ],
        ];
    }

    /**
     * @return array{
     *     group: string,
     *     label: string,
     *     is_secret: bool,
     *     show_last4: bool,
     *     type: 'string'|'bool'|'int'|'enum'|'url',
     *     config_fallback: string|null,
     *     default: string|int|bool|null,
     *     allowed_values?: list<string>,
     *     min?: int,
     *     max?: int,
     *     require_public_https?: bool,
     * }
     */
    public static function getDefinition(string $key): array
    {
        $definitions = self::definitions();

        if (! isset($definitions[$key])) {
            throw new InvalidArgumentException("Setting key '{$key}' is not allowlisted.");
        }

        return $definitions[$key];
    }

    public static function isAllowed(string $key): bool
    {
        return isset(self::definitions()[$key]);
    }

    /**
     * Validate and normalize a single setting value before persistence.
     */
    public static function validateValue(string $key, mixed $value): ?string
    {
        $def = self::getDefinition($key);

        if ($value === null) {
            return null;
        }

        if ($def['type'] === 'bool') {
            $bool = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            if ($bool === null) {
                throw new InvalidArgumentException("Setting '{$key}' must be a boolean value.");
            }

            return $bool ? '1' : '0';
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            if ($key === 'site.timezone') {
                throw new InvalidArgumentException('Schedule authority timezone must remain Asia/Colombo.');
            }

            return null;
        }

        if ($def['type'] === 'int') {
            if (! is_numeric($trimmed)) {
                throw new InvalidArgumentException("Setting '{$key}' must be an integer.");
            }
            $intVal = (int) $trimmed;
            $min = $def['min'] ?? PHP_INT_MIN;
            $max = $def['max'] ?? PHP_INT_MAX;
            if ($intVal < $min || $intVal > $max) {
                throw new InvalidArgumentException("Setting '{$key}' must be between {$min} and {$max}.");
            }

            return (string) $intVal;
        }

        if ($def['type'] === 'enum') {
            $allowed = $def['allowed_values'] ?? [];
            if (! in_array($trimmed, $allowed, true)) {
                throw new InvalidArgumentException("Setting '{$key}' received unsupported option '{$trimmed}'.");
            }

            return $trimmed;
        }

        if ($def['type'] === 'url') {
            if (! filter_var($trimmed, FILTER_VALIDATE_URL)) {
                throw new InvalidArgumentException("Setting '{$key}' must be a valid URL.");
            }
            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true)) {
                throw new InvalidArgumentException("Setting '{$key}' must use http or https.");
            }
            if (($def['require_public_https'] ?? false) === true && $scheme !== 'https') {
                throw new InvalidArgumentException("Setting '{$key}' requires an https:// URL.");
            }
        }

        if (mb_strlen($trimmed) > 2000) {
            throw new InvalidArgumentException("Setting '{$key}' exceeds maximum length.");
        }

        if ($key === 'payments.enabled_methods') {
            $allowedMethods = [
                'google_pay',
                'apple_pay',
                'paypal',
                'stripe',
                'paytm',
                'bank_transfer',
                'visa',
                'mastercard',
                'amex',
                'lankaqr',
                'cash_on_arrival',
            ];
            $parts = array_values(array_unique(array_filter(array_map(
                static fn (string $p): string => strtolower(trim($p)),
                explode(',', $trimmed)
            ))));

            foreach ($parts as $method) {
                if (! in_array($method, $allowedMethods, true)) {
                    throw new InvalidArgumentException("Unsupported payment option '{$method}'.");
                }
            }

            return implode(',', $parts);
        }

        return $trimmed;
    }

    /**
     * Validate a tile template URL (allows {z}/{x}/{y} placeholders) for HTTPS & public host safety.
     */
    public static function validatePublicHttpsUrl(string $url, bool $allowTilePlaceholders = false): void
    {
        $candidate = $allowTilePlaceholders
            ? str_replace(['{z}', '{x}', '{y}', '{s}'], ['1', '1', '1', 'a'], $url)
            : $url;

        if (! filter_var($candidate, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('URL format is invalid.');
        }

        $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($candidate, PHP_URL_HOST));

        if ($scheme !== 'https' || $host === '') {
            throw new InvalidArgumentException('URL must use public HTTPS with a valid hostname.');
        }

        if (
            in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            throw new InvalidArgumentException('Private or loopback hostnames are not permitted (SSRF guard).');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $isPublicIp = filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if ($isPublicIp === false) {
                throw new InvalidArgumentException('Private or reserved IP addresses are not permitted (SSRF guard).');
            }
        }
    }

    /**
     * @internal
     */
    public static function assertNoForbiddenPayload(): string
    {
        return AuditService::class;
    }
}
