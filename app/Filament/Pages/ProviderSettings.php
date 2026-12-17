<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Domain\Identity\Services\MfaPolicyService;
use App\Domain\Identity\Services\ReauthService;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Domain\Settings\Services\ProviderConnectionTester;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;
use UnitEnum;

class ProviderSettings extends Page
{
    protected string $view = 'filament.pages.provider-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static UnitEnum|string|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Provider & Security Settings';

    protected static ?string $title = 'Provider & Security Settings';

    protected static ?int $navigationSort = 91;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->is_active
            && $user->hasRole(Role::OwnerAdmin->value)
            && $user->can(Permission::ConfigManage->value);
    }

    public function testProvider(string $group, ProviderConnectionTester $tester): void
    {
        $actor = $this->authorizeOwner();

        $rateKey = 'provider-test:'.$actor->id;
        if (RateLimiter::tooManyAttempts($rateKey, 30)) {
            Notification::make()
                ->title('Too many connection tests')
                ->body('Wait a minute before running another provider probe.')
                ->warning()
                ->send();

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $result = $tester->test($group, [], $actor);

        Notification::make()
            ->title($result['ok'] ? 'Connection test succeeded' : 'Connection test failed')
            ->body($result['message'])
            ->color($result['ok'] ? 'success' : 'danger')
            ->send();
    }

    public function revertGroup(string $group, SiteSettingsService $settingsService): void
    {
        $actor = $this->authorizeOwner();

        $keysByGroup = [
            'maps' => ['maps.provider', 'maps.api_key', 'maps.allowed_origin', 'maps.timeout_seconds'],
            'map_tiles' => ['map_tiles.provider', 'map_tiles.url', 'map_tiles.attribution', 'map_tiles.max_zoom'],
            'whatsapp' => ['whatsapp.provider', 'whatsapp.staff_alert', 'whatsapp.phone_number_id', 'whatsapp.system_user_token', 'whatsapp.api_version', 'whatsapp.support_contact'],
            'mailer' => ['mailer.provider', 'mailer.staff_alert', 'mailer.server_token', 'mailer.from_address', 'mailer.from_name'],
            'payments' => ['payments.enabled', 'payments.gateway', 'payments.payhere_merchant_id', 'payments.payhere_merchant_secret', 'payments.payhere_sandbox', 'payments.enabled_methods'],
            'analytics' => ['analytics.provider', 'analytics.plausible_domain', 'analytics.plausible_script_url'],
            'error_reporting' => ['error_reporting.sentry_dsn'],
            'backups' => ['backups.off_host_disk'],
        ];

        foreach ($keysByGroup[$group] ?? [] as $key) {
            $settingsService->clearKey($key, $actor);
        }

        Notification::make()
            ->title('Reverted to environment fallback')
            ->body("Database overrides for '{$group}' were removed.")
            ->success()
            ->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getActions(): array
    {
        $settings = app(SiteSettingsService::class);

        return [
            Action::make('configure_site')
                ->label('Configure Site & Timezone')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Site Identity & Schedule Authority')
                ->form([
                    TextInput::make('name')
                        ->label('Site / Brand Name')
                        ->default($settings->get('site.name'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('tagline')
                        ->label('Public Tagline')
                        ->default($settings->get('site.tagline'))
                        ->maxLength(180),
                    TextInput::make('base_url')
                        ->label('Canonical Base URL')
                        ->url()
                        ->default($settings->get('site.base_url'))
                        ->required(),
                    TextInput::make('timezone')
                        ->label('Schedule Authority Timezone')
                        ->default('Asia/Colombo')
                        ->disabled()
                        ->helperText('Fixed to Asia/Colombo across all scheduling, availability, and holds.'),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.site');
                    $this->persistGroup($settingsService, 'site', [
                        'site.name' => $data['name'] ?? 'LankaRide',
                        'site.tagline' => $data['tagline'] ?? '',
                        'site.base_url' => $data['base_url'] ?? 'http://localhost',
                        'site.timezone' => 'Asia/Colombo',
                    ], $actor);
                }),

            Action::make('configure_mfa_policy')
                ->label('Change MFA Policy')
                ->color('warning')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading('Global Staff Multi-Factor Authentication Policy')
                ->modalDescription('Warning: Setting MFA to Optional in production lowers staff sign-in protection. Enrolled staff accounts keep their existing TOTP setup unless individually disabled.')
                ->form([
                    Select::make('policy')
                        ->label('Staff MFA Enforcement')
                        ->options([
                            'required' => 'Required (Recommended for production & staging)',
                            'optional' => 'Optional (Permitted for local/emergency access only)',
                            'default' => 'Environment Default (Required in production, optional locally)',
                        ])
                        ->default(app(MfaPolicyService::class)->currentPolicy()['mode'])
                        ->required(),
                    TextInput::make('reason')
                        ->label('Audit Reason')
                        ->required()
                        ->minLength(5)
                        ->maxLength(255)
                        ->placeholder('Document operational justification for this security change'),
                    $this->reauthField(),
                ])
                ->action(function (array $data, MfaPolicyService $mfaPolicyService): void {
                    $actor = $this->authorizeAndReauth('security.mfa_policy');
                    $mfaPolicyService->updatePolicy(
                        (string) ($data['policy'] ?? 'required'),
                        $actor,
                        (string) ($data['reason'] ?? 'Owner policy adjustment')
                    );

                    Notification::make()
                        ->title('MFA policy updated')
                        ->body('Global staff MFA enforcement has been updated and audited.')
                        ->success()
                        ->send();
                }),

            Action::make('configure_maps')
                ->label('Configure Maps & Routes')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Maps & Routing Provider')
                ->form([
                    Select::make('provider')
                        ->label('Provider')
                        ->options([
                            'null' => 'Disabled Fallback (Null* — Approximate Connectors)',
                            'google_maps' => 'Google Maps Places & Routes v2',
                        ])
                        ->default($settings->get('maps.provider', 'null'))
                        ->required(),
                    TextInput::make('api_key')
                        ->label('Maps API Key (Encrypted at rest)')
                        ->password()
                        ->revealable(false)
                        ->placeholder('Leave blank to retain stored key')
                        ->helperText('Current status: '.$settings->describeSetting('maps.api_key')['masked']),
                    TextInput::make('allowed_origin')
                        ->label('Allowed Referer Origin (Optional)')
                        ->url()
                        ->default($settings->get('maps.allowed_origin')),
                    TextInput::make('timeout_seconds')
                        ->label('HTTP Timeout (1–10s)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10)
                        ->default($settings->getInt('maps.timeout_seconds', 5))
                        ->required(),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.maps');
                    $payload = [
                        'maps.provider' => $data['provider'] ?? 'null',
                        'maps.allowed_origin' => $data['allowed_origin'] ?? null,
                        'maps.timeout_seconds' => $data['timeout_seconds'] ?? 5,
                    ];
                    if (filled($data['api_key'] ?? null)) {
                        $payload['maps.api_key'] = $data['api_key'];
                    }
                    $this->persistGroup($settingsService, 'maps', $payload, $actor);
                }),

            Action::make('configure_map_tiles')
                ->label('Configure Map Tiles')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Base Map Tiles Configuration')
                ->form([
                    Select::make('provider')
                        ->label('Tile Provider')
                        ->options([
                            'osm_standard' => 'OpenStreetMap Standard (Best-effort fallback, no SLA)',
                            'custom' => 'Custom HTTPS Tile Provider',
                            'none' => 'Disabled (Typed itinerary & approximate schematic only)',
                        ])
                        ->default($settings->get('map_tiles.provider', 'osm_standard'))
                        ->required(),
                    TextInput::make('url')
                        ->label('Custom HTTPS Tile URL')
                        ->placeholder('https://tiles.example.com/{z}/{x}/{y}.png')
                        ->default($settings->get('map_tiles.url')),
                    TextInput::make('attribution')
                        ->label('Tile Attribution Text')
                        ->default($settings->get('map_tiles.attribution')),
                    TextInput::make('max_zoom')
                        ->label('Max Zoom (1–20)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(20)
                        ->default($settings->getInt('map_tiles.max_zoom', 19))
                        ->required(),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.map_tiles');
                    $this->persistGroup($settingsService, 'map_tiles', [
                        'map_tiles.provider' => $data['provider'] ?? 'osm_standard',
                        'map_tiles.url' => $data['url'] ?? null,
                        'map_tiles.attribution' => $data['attribution'] ?? null,
                        'map_tiles.max_zoom' => $data['max_zoom'] ?? 19,
                    ], $actor);
                }),

            Action::make('configure_whatsapp')
                ->label('Configure WhatsApp')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('WhatsApp Business Cloud API')
                ->form([
                    Select::make('provider')
                        ->label('Provider')
                        ->options([
                            'fake' => 'Disabled Fallback (Fake Outbox Log)',
                            'meta_whatsapp' => 'Meta WhatsApp Cloud API',
                        ])
                        ->default($settings->get('whatsapp.provider', 'fake'))
                        ->required(),
                    TextInput::make('phone_number_id')
                        ->label('Phone Number ID')
                        ->default($settings->get('whatsapp.phone_number_id')),
                    TextInput::make('system_user_token')
                        ->label('System User Token (Encrypted at rest)')
                        ->password()
                        ->revealable(false)
                        ->placeholder('Leave blank to retain stored token')
                        ->helperText('Current status: '.$settings->describeSetting('whatsapp.system_user_token')['masked']),
                    TextInput::make('api_version')
                        ->label('Meta Graph API Version')
                        ->default($settings->get('whatsapp.api_version', 'v21.0'))
                        ->required(),
                    TextInput::make('staff_alert')
                        ->label('Operations WhatsApp with country code')
                        ->tel()->regex('/^\+[1-9][0-9]{7,14}$/')
                        ->default($settings->get('whatsapp.staff_alert')),
                    TextInput::make('support_contact')
                        ->label('Template Support Contact Label')
                        ->default($settings->get('whatsapp.support_contact')),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.whatsapp');
                    $payload = [
                        'whatsapp.staff_alert' => $data['staff_alert'] ?? null,
                        'whatsapp.provider' => $data['provider'] ?? 'fake',
                        'whatsapp.phone_number_id' => $data['phone_number_id'] ?? null,
                        'whatsapp.api_version' => $data['api_version'] ?? 'v21.0',
                        'whatsapp.support_contact' => $data['support_contact'] ?? null,
                    ];
                    if (filled($data['system_user_token'] ?? null)) {
                        $payload['whatsapp.system_user_token'] = $data['system_user_token'];
                    }
                    $this->persistGroup($settingsService, 'whatsapp', $payload, $actor);
                }),

            Action::make('configure_mailer')
                ->label('Configure Transactional Email')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Transactional Email Settings')
                ->form([
                    Select::make('provider')
                        ->label('Provider')
                        ->options([
                            'fake' => 'Disabled / Simulated Fallback',
                            'postmark' => 'Postmark Transactional API',
                        ])
                        ->default($settings->get('mailer.provider', 'fake'))
                        ->required(),
                    TextInput::make('server_token')
                        ->label('Postmark Server Token (Encrypted at rest)')
                        ->password()
                        ->revealable(false)
                        ->placeholder('Leave blank to retain stored token')
                        ->helperText('Current status: '.$settings->describeSetting('mailer.server_token')['masked']),
                    TextInput::make('staff_alert')
                        ->label('Operations email for inquiries')
                        ->email()
                        ->default($settings->get('mailer.staff_alert')),
                    TextInput::make('from_address')
                        ->label('Sender Address')
                        ->email()
                        ->default($settings->get('mailer.from_address')),
                    TextInput::make('from_name')
                        ->label('Sender Display Name')
                        ->default($settings->get('mailer.from_name', 'LankaRide')),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.mailer');
                    $payload = [
                        'mailer.staff_alert' => $data['staff_alert'] ?? null,
                        'mailer.provider' => $data['provider'] ?? 'fake',
                        'mailer.from_address' => $data['from_address'] ?? null,
                        'mailer.from_name' => $data['from_name'] ?? 'LankaRide',
                    ];
                    if (filled($data['server_token'] ?? null)) {
                        $payload['mailer.server_token'] = $data['server_token'];
                    }
                    $this->persistGroup($settingsService, 'mailer', $payload, $actor);
                }),

            Action::make('configure_payments')
                ->label('Configure Hosted Payments')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Hosted Payment Gateway')
                ->form([
                    Toggle::make('enabled')
                        ->label('Enable online payments')
                        ->helperText('Allow PayHere checkout after proposal acceptance. Switch off to keep taking inquiries only.')
                        ->default($settings->getBool('payments.enabled', false)),
                    Select::make('gateway')
                        ->label('Gateway')
                        ->options([
                            'fake' => 'Disabled / Simulated Gateway',
                            'payhere' => 'PayHere Hosted Checkout',
                        ])
                        ->default($settings->get('payments.gateway', 'fake'))
                        ->required(),
                    TextInput::make('payhere_merchant_id')
                        ->label('PayHere Merchant ID')
                        ->default($settings->get('payments.payhere_merchant_id')),
                    TextInput::make('payhere_merchant_secret')
                        ->label('PayHere Merchant Secret (Encrypted at rest)')
                        ->password()
                        ->revealable(false)
                        ->placeholder('Leave blank to retain stored secret')
                        ->helperText('Current status: '.$settings->describeSetting('payments.payhere_merchant_secret')['masked']),
                    Toggle::make('payhere_sandbox')
                        ->label('PayHere Sandbox Mode')
                        ->default($settings->getBool('payments.payhere_sandbox', true)),
                    CheckboxList::make('enabled_methods')
                        ->label('Enabled Public Settlement Methods (Display Only)')
                        ->helperText('Controls which locally badged settlement options appear in the public footer strip. Never implies acceptance of an unconfigured gateway in production.')
                        ->options([
                            'google_pay' => 'Google Pay',
                            'apple_pay' => 'Apple Pay',
                            'paypal' => 'PayPal',
                            'stripe' => 'Stripe',
                            'paytm' => 'Paytm',
                            'bank_transfer' => 'Bank / Wire Transfer (Staff-Verified Invoice)',
                            'visa' => 'Visa (Hosted Checkout)',
                            'mastercard' => 'Mastercard (Hosted Checkout)',
                            'amex' => 'American Express (Hosted Checkout)',
                            'lankaqr' => 'LankaQR',
                            'cash_on_arrival' => 'Pay on Arrival (Approved Bookings)',
                        ])
                        ->columns(2)
                        ->default(array_values(array_filter(explode(',', (string) ($settings->get('payments.enabled_methods', '') ?? ''))))),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.payments');
                    $methods = array_values(array_filter(array_map('strval', is_array($data['enabled_methods'] ?? null) ? $data['enabled_methods'] : [])));
                    $payload = [
                        'payments.enabled' => (bool) ($data['enabled'] ?? false),
                        'payments.gateway' => $data['gateway'] ?? 'fake',
                        'payments.payhere_merchant_id' => $data['payhere_merchant_id'] ?? null,
                        'payments.payhere_sandbox' => (bool) ($data['payhere_sandbox'] ?? true),
                        'payments.enabled_methods' => implode(',', $methods),
                    ];
                    if (filled($data['payhere_merchant_secret'] ?? null)) {
                        $payload['payments.payhere_merchant_secret'] = $data['payhere_merchant_secret'];
                    }
                    if ($payload['payments.enabled'] && (
                        $payload['payments.gateway'] !== 'payhere'
                        || blank($payload['payments.payhere_merchant_id'])
                        || blank($payload['payments.payhere_merchant_secret'] ?? $settingsService->get('payments.payhere_merchant_secret'))
                        || (app()->isProduction() && $payload['payments.payhere_sandbox'])
                    )) {
                        Notification::make()->danger()->title('Configure PayHere credentials first. Production requires live mode.')->send();

                        return;
                    }
                    $this->persistGroup($settingsService, 'payments', $payload, $actor);
                }),

            Action::make('configure_analytics')
                ->label('Configure Public Analytics')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Opt-In Public Analytics')
                ->form([
                    Select::make('provider')
                        ->label('Provider')
                        ->options([
                            'none' => 'Disabled',
                            'plausible' => 'Plausible (Allowlisted public pages only)',
                        ])
                        ->default($settings->get('analytics.provider', 'none'))
                        ->required(),
                    TextInput::make('plausible_domain')
                        ->label('Plausible Domain')
                        ->default($settings->get('analytics.plausible_domain')),
                    TextInput::make('plausible_script_url')
                        ->label('Plausible Script HTTPS URL')
                        ->url()
                        ->default($settings->get('analytics.plausible_script_url', 'https://plausible.io/js/script.js')),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.analytics');
                    $this->persistGroup($settingsService, 'analytics', [
                        'analytics.provider' => $data['provider'] ?? 'none',
                        'analytics.plausible_domain' => $data['plausible_domain'] ?? null,
                        'analytics.plausible_script_url' => $data['plausible_script_url'] ?? 'https://plausible.io/js/script.js',
                    ], $actor);
                }),

            Action::make('configure_error_reporting')
                ->label('Configure Error Reporting')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Sentry Error Reporting (Secret Scrubber Always Active)')
                ->form([
                    TextInput::make('sentry_dsn')
                        ->label('Sentry DSN HTTPS URL (Encrypted at rest)')
                        ->password()
                        ->revealable(false)
                        ->placeholder('Leave blank to retain stored DSN')
                        ->helperText('Current status: '.$settings->describeSetting('error_reporting.sentry_dsn')['masked']),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.error_reporting');
                    $payload = [];
                    if (filled($data['sentry_dsn'] ?? null)) {
                        $payload['error_reporting.sentry_dsn'] = $data['sentry_dsn'];
                    }
                    $this->persistGroup($settingsService, 'error_reporting', $payload, $actor);
                }),

            Action::make('configure_backups')
                ->label('Configure Backup Disk')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Off-Host Backup Disk')
                ->form([
                    Select::make('off_host_disk')
                        ->label('Allowlisted Off-Host Disk')
                        ->options([
                            '' => 'Local Manifest Only (No off-host disk)',
                            's3' => 's3 (Deployment bucket)',
                            'backup_s3' => 'backup_s3 (Dedicated backup bucket)',
                        ])
                        ->default((string) ($settings->get('backups.off_host_disk') ?? '')),
                    $this->reauthField(),
                ])
                ->action(function (array $data, SiteSettingsService $settingsService): void {
                    $actor = $this->authorizeAndReauth('settings.backups');
                    $this->persistGroup($settingsService, 'backups', [
                        'backups.off_host_disk' => $data['off_host_disk'] ?? '',
                    ], $actor);
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $settings = app(SiteSettingsService::class);
        $readiness = app(ProviderReadinessService::class)->evaluateAll();

        $providerCards = [
            [
                'group' => 'maps',
                'title' => 'Maps & Routes',
                'action' => 'configure_maps',
                'items' => [
                    $settings->describeSetting('maps.provider'),
                    $settings->describeSetting('maps.api_key'),
                    $settings->describeSetting('maps.allowed_origin'),
                    $settings->describeSetting('maps.timeout_seconds'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Maps & Routes'),
            ],
            [
                'group' => 'map_tiles',
                'title' => 'Map Tiles',
                'action' => 'configure_map_tiles',
                'items' => [
                    $settings->describeSetting('map_tiles.provider'),
                    $settings->describeSetting('map_tiles.url'),
                    $settings->describeSetting('map_tiles.max_zoom'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Map tiles'),
            ],
            [
                'group' => 'whatsapp',
                'title' => 'WhatsApp Business',
                'action' => 'configure_whatsapp',
                'items' => [
                    $settings->describeSetting('whatsapp.provider'),
                    $settings->describeSetting('whatsapp.staff_alert'),
                    $settings->describeSetting('whatsapp.phone_number_id'),
                    $settings->describeSetting('whatsapp.system_user_token'),
                    $settings->describeSetting('whatsapp.api_version'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'WhatsApp Business'),
            ],
            [
                'group' => 'mailer',
                'title' => 'Transactional Email',
                'action' => 'configure_mailer',
                'items' => [
                    $settings->describeSetting('mailer.provider'),
                    $settings->describeSetting('mailer.staff_alert'),
                    $settings->describeSetting('mailer.server_token'),
                    $settings->describeSetting('mailer.from_address'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Transactional Email'),
            ],
            [
                'group' => 'payments',
                'title' => 'Hosted Payments',
                'action' => 'configure_payments',
                'items' => [
                    $settings->describeSetting('payments.enabled'),
                    $settings->describeSetting('payments.gateway'),
                    $settings->describeSetting('payments.payhere_merchant_id'),
                    $settings->describeSetting('payments.payhere_merchant_secret'),
                    $settings->describeSetting('payments.payhere_sandbox'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Hosted Payments'),
            ],
            [
                'group' => 'analytics',
                'title' => 'Public Analytics',
                'action' => 'configure_analytics',
                'items' => [
                    $settings->describeSetting('analytics.provider'),
                    $settings->describeSetting('analytics.plausible_domain'),
                    $settings->describeSetting('analytics.plausible_script_url'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Public Analytics'),
            ],
            [
                'group' => 'error_reporting',
                'title' => 'Error Reporting',
                'action' => 'configure_error_reporting',
                'items' => [
                    $settings->describeSetting('error_reporting.sentry_dsn'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Error Reporting'),
            ],
            [
                'group' => 'backups',
                'title' => 'Off-Host Backups',
                'action' => 'configure_backups',
                'items' => [
                    $settings->describeSetting('backups.off_host_disk'),
                ],
                'readiness' => collect($readiness)->firstWhere('capability', 'Off-Host Backups'),
            ],
        ];

        return [
            'siteItems' => [
                $settings->describeSetting('site.name'),
                $settings->describeSetting('site.tagline'),
                $settings->describeSetting('site.base_url'),
                $settings->describeSetting('site.timezone'),
            ],
            'mfaPolicy' => app(MfaPolicyService::class)->currentPolicy(),
            'providerCards' => $providerCards,
        ];
    }

    protected function reauthField(): TextInput
    {
        return TextInput::make('reauth_password')
            ->label('Owner Password (Re-authentication)')
            ->password()
            ->required()
            ->currentPassword()
            ->dehydrated(false);
    }

    protected function authorizeOwner(): User
    {
        $actor = auth()->user();
        if (! $actor instanceof User || ! $actor->is_active || ! $actor->hasRole(Role::OwnerAdmin->value) || ! $actor->can(Permission::ConfigManage->value)) {
            abort(403);
        }

        return $actor;
    }

    protected function authorizeAndReauth(string $auditKey): User
    {
        $actor = $this->authorizeOwner();

        $rateKey = 'provider-settings-save:'.$actor->id;
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            abort(429, 'Too many settings changes. Please wait before retrying.');
        }
        RateLimiter::hit($rateKey, 60);

        $reauth = app(ReauthService::class);
        $reauth->confirm($actor, $auditKey);
        $reauth->consumeConfirmation();

        return $actor;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    protected function persistGroup(SiteSettingsService $settingsService, string $group, array $values, User $actor): void
    {
        try {
            $settingsService->saveGroup($group, $values, $actor);

            Notification::make()
                ->title('Settings updated')
                ->body("Allowlisted settings for '{$group}' are saved and live.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Could not save settings')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
