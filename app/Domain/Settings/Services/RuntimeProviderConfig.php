<?php

declare(strict_types=1);

namespace App\Domain\Settings\Services;

class RuntimeProviderConfig
{
    public function __construct(
        protected SiteSettingsService $settings,
    ) {}

    public function siteName(): string
    {
        return $this->settings->get('site.name', 'LankaRide') ?: 'LankaRide';
    }

    public function siteTagline(): string
    {
        return $this->settings->get('site.tagline', 'Advance-booked transport in Sri Lanka') ?: 'Advance-booked transport in Sri Lanka';
    }

    public function baseUrl(): string
    {
        return $this->settings->get('site.base_url', 'http://localhost') ?: 'http://localhost';
    }

    public function timezone(): string
    {
        return 'Asia/Colombo';
    }

    /**
     * @return array{whatsapp: ?string, phone: ?string, email: ?string, address: ?string, hours: ?string}
     */
    public function contactInfo(): array
    {
        return [
            'whatsapp' => $this->settings->get('contact.whatsapp'),
            'phone' => $this->settings->get('contact.phone'),
            'email' => $this->settings->get('contact.email'),
            'address' => $this->settings->get('contact.address'),
            'hours' => $this->settings->get('contact.hours'),
        ];
    }

    /**
     * Normalized https://wa.me/<digits> URL built strictly from public contact.whatsapp setting
     * (never from WhatsApp Cloud API credentials or sender IDs). Returns null when unconfigured.
     */
    public function publicWhatsappUrl(): ?string
    {
        $raw = trim((string) ($this->settings->get('contact.whatsapp') ?? ''));
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return null;
        }

        return "https://wa.me/{$digits}";
    }

    /**
     * @return array{sltda: string, company: string}
     */
    public function legalRegistrations(): array
    {
        return [
            'sltda' => $this->settings->get('contact.sltda_registration', 'SLTDA/SQA/PRO/TA/01174') ?: 'SLTDA/SQA/PRO/TA/01174',
            'company' => $this->settings->get('contact.company_registration', 'PV00302197') ?: 'PV00302197',
        ];
    }

    public function mapsProvider(): string
    {
        return (string) ($this->settings->get('maps.provider', 'null') ?? 'null');
    }

    public function mapsKey(): ?string
    {
        return $this->settings->get('maps.api_key');
    }

    public function mapsAllowedOrigin(): ?string
    {
        return $this->settings->get('maps.allowed_origin');
    }

    public function mapsTimeoutSeconds(): int
    {
        return max(1, min(10, $this->settings->getInt('maps.timeout_seconds', 5)));
    }

    public function mapTilesProvider(): string
    {
        return strtolower(trim((string) ($this->settings->get('map_tiles.provider', 'osm_standard') ?? 'osm_standard')));
    }

    public function mapTilesUrl(): ?string
    {
        return $this->settings->get('map_tiles.url');
    }

    public function mapTilesAttribution(): ?string
    {
        return $this->settings->get('map_tiles.attribution');
    }

    public function mapTilesMaxZoom(): int
    {
        return max(1, min(20, $this->settings->getInt('map_tiles.max_zoom', 19)));
    }

    public function whatsappProvider(): string
    {
        return (string) ($this->settings->get('whatsapp.provider', 'fake') ?? 'fake');
    }

    public function metaWhatsappPhoneNumberId(): ?string
    {
        return $this->settings->get('whatsapp.phone_number_id');
    }

    public function metaWhatsappSystemUserToken(): ?string
    {
        return $this->settings->get('whatsapp.system_user_token');
    }

    public function metaWhatsappApiVersion(): string
    {
        return $this->settings->get('whatsapp.api_version', 'v21.0') ?: 'v21.0';
    }

    public function supportContactLabel(): string
    {
        return $this->settings->get('whatsapp.support_contact')
            ?: ($this->settings->get('contact.whatsapp')
            ?: ($this->settings->get('contact.email')
            ?: (string) config('booking.support_phone', 'support@lankaride.lk')));
    }

    public function mailerProvider(): string
    {
        return (string) ($this->settings->get('mailer.provider', 'fake') ?? 'fake');
    }

    public function postmarkServerToken(): ?string
    {
        return $this->settings->get('mailer.server_token');
    }

    public function mailFromAddress(): ?string
    {
        return $this->settings->get('mailer.from_address');
    }

    public function mailFromName(): string
    {
        return $this->settings->get('mailer.from_name', $this->siteName()) ?: $this->siteName();
    }

    public function staffEmail(): ?string
    {
        return $this->settings->get('mailer.staff_alert');
    }

    public function staffWhatsapp(): ?string
    {
        return $this->settings->get('whatsapp.staff_alert');
    }

    public function onlinePaymentsEnabled(): bool
    {
        return $this->settings->getBool('payments.enabled', false)
            && $this->paymentGateway() === 'payhere'
            && filled($this->payhereMerchantId())
            && filled($this->payhereMerchantSecret())
            && (! app()->isProduction() || ! $this->payhereSandbox());
    }

    public function paymentGateway(): string
    {
        return (string) ($this->settings->get('payments.gateway', 'fake') ?? 'fake');
    }

    public function payhereMerchantId(): ?string
    {
        return $this->settings->get('payments.payhere_merchant_id');
    }

    public function payhereMerchantSecret(): ?string
    {
        return $this->settings->get('payments.payhere_merchant_secret');
    }

    public function payhereSandbox(): bool
    {
        return $this->settings->getBool('payments.payhere_sandbox', true);
    }

    /**
     * @return list<string>
     */
    public function enabledPaymentMethodCodes(): array
    {
        $raw = trim((string) ($this->settings->get('payments.enabled_methods', '') ?? ''));
        if ($raw === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (string $part): string => strtolower(trim($part)),
            explode(',', $raw)
        ))));
    }

    /**
     * Verified public settlement methods filtered strictly through payments.enabled_methods allowlist,
     * with sample fallback restricted strictly to non-production demo mode.
     *
     * @return list<array{code: string, label: string, sublabel: string, svg: string, is_sample: bool}>
     */
    public function publicPaymentOptions(bool $allowDemoSample = false): array
    {
        $catalog = [
            'google_pay' => ['code' => 'google_pay', 'label' => 'Google Pay', 'sublabel' => 'Verified checkout option', 'svg' => 'images/payments/google_pay.svg'],
            'apple_pay' => ['code' => 'apple_pay', 'label' => 'Apple Pay', 'sublabel' => 'Verified checkout option', 'svg' => 'images/payments/apple_pay.svg'],
            'paypal' => ['code' => 'paypal', 'label' => 'PayPal', 'sublabel' => 'International invoice settle', 'svg' => 'images/payments/paypal.svg'],
            'stripe' => ['code' => 'stripe', 'label' => 'Stripe', 'sublabel' => 'Hosted card settlement', 'svg' => 'images/payments/stripe.svg'],
            'paytm' => ['code' => 'paytm', 'label' => 'Paytm', 'sublabel' => 'Digital wallet transfer', 'svg' => 'images/payments/paytm.svg'],
            'bank_transfer' => ['code' => 'bank_transfer', 'label' => 'Bank Transfer', 'sublabel' => 'Staff-verified remittance', 'svg' => 'images/payments/bank_transfer.svg'],
            'visa' => ['code' => 'visa', 'label' => 'Visa', 'sublabel' => 'Card settlement', 'svg' => 'images/payments/visa.svg'],
            'mastercard' => ['code' => 'mastercard', 'label' => 'Mastercard', 'sublabel' => 'Card settlement', 'svg' => 'images/payments/mastercard.svg'],
            'amex' => ['code' => 'amex', 'label' => 'American Express', 'sublabel' => 'Card settlement', 'svg' => 'images/payments/amex.svg'],
            'lankaqr' => ['code' => 'lankaqr', 'label' => 'LankaQR', 'sublabel' => 'Sri Lanka QR pay', 'svg' => 'images/payments/lankaqr.svg'],
            'cash_on_arrival' => ['code' => 'cash_on_arrival', 'label' => 'Pay on Arrival', 'sublabel' => 'Approved invoices only', 'svg' => 'images/payments/cash_on_arrival.svg'],
        ];

        $explicit = $this->enabledPaymentMethodCodes();
        $resolved = [];

        if ($explicit !== []) {
            foreach ($explicit as $code) {
                if (! isset($catalog[$code])) {
                    continue;
                }
                $resolved[] = array_merge($catalog[$code], ['is_sample' => false]);
            }

            return $resolved;
        }

        if (app()->isProduction()) {
            return [];
        }

        if ($allowDemoSample || (bool) config('installer.demo_mode', false)) {
            return array_map(
                static fn (string $code): array => array_merge($catalog[$code], ['is_sample' => true]),
                ['google_pay', 'apple_pay', 'paypal', 'stripe', 'paytm', 'bank_transfer']
            );
        }

        return [];
    }

    public function analyticsProvider(): string
    {
        return (string) ($this->settings->get('analytics.provider', 'none') ?? 'none');
    }

    public function plausibleDomain(): ?string
    {
        return $this->settings->get('analytics.plausible_domain');
    }

    public function plausibleScriptUrl(): string
    {
        return $this->settings->get('analytics.plausible_script_url', 'https://plausible.io/js/script.js')
            ?: 'https://plausible.io/js/script.js';
    }

    public function sentryDsn(): ?string
    {
        return $this->settings->get('error_reporting.sentry_dsn');
    }

    public function backupOffHostDisk(): ?string
    {
        return $this->settings->get('backups.off_host_disk');
    }
}
