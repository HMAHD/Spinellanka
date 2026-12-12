<?php

namespace App\Providers;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Identity\Role;
use App\Domain\Location\Contracts\PlaceSearchContract;
use App\Domain\Location\Contracts\RouteEstimateContract;
use App\Domain\Location\Services\GoogleMapsPlaceSearchService;
use App\Domain\Location\Services\GoogleMapsRouteEstimateService;
use App\Domain\Location\Services\NullPlaceSearchService;
use App\Domain\Location\Services\NullRouteEstimateService;
use App\Domain\Media\Services\BrandMediaService;
use App\Domain\Messaging\Adapters\FakeTransactionalMailer;
use App\Domain\Messaging\Adapters\FakeWhatsAppSender;
use App\Domain\Messaging\Adapters\MetaWhatsAppSender;
use App\Domain\Messaging\Adapters\PostmarkTransactionalMailer;
use App\Domain\Messaging\Contracts\TransactionalMailer;
use App\Domain\Messaging\Contracts\WhatsAppSender;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Domain\Settings\Services\RuntimeProviderConfig;
use App\Models\AuditEvent;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NullPlaceSearchService::class);
        $this->app->singleton(NullRouteEstimateService::class);

        $this->app->bind(PlaceSearchContract::class, function ($app) {
            $runtime = $app->make(RuntimeProviderConfig::class);
            if ($runtime->mapsProvider() === 'google_maps' && filled($runtime->mapsKey())) {
                return $app->make(GoogleMapsPlaceSearchService::class);
            }

            return $app->make(NullPlaceSearchService::class);
        });

        $this->app->bind(RouteEstimateContract::class, function ($app) {
            $runtime = $app->make(RuntimeProviderConfig::class);
            if ($runtime->mapsProvider() === 'google_maps' && filled($runtime->mapsKey())) {
                return $app->make(GoogleMapsRouteEstimateService::class);
            }

            return $app->make(NullRouteEstimateService::class);
        });

        $this->app->bind(WhatsAppSender::class, function ($app) {
            $runtime = $app->make(RuntimeProviderConfig::class);
            if (
                $runtime->whatsappProvider() === 'meta_whatsapp'
                && filled($runtime->metaWhatsappPhoneNumberId())
                && filled($runtime->metaWhatsappSystemUserToken())
            ) {
                return new MetaWhatsAppSender;
            }

            return new FakeWhatsAppSender;
        });

        $this->app->bind(TransactionalMailer::class, function ($app) {
            $runtime = $app->make(RuntimeProviderConfig::class);
            if ($runtime->mailerProvider() === 'postmark' && filled($runtime->postmarkServerToken())) {
                return new PostmarkTransactionalMailer;
            }

            return new FakeTransactionalMailer;
        });
    }

    public static function registerRateLimiters(): void
    {
        RateLimiter::for('location-search', function (Request $request): Limit {
            return Limit::perMinute(30)->by('location-search:'.$request->ip());
        });

        RateLimiter::for('route-preview', function (Request $request): Limit {
            return Limit::perMinute(10)->by('route-preview:'.$request->ip());
        });

        RateLimiter::for('installer-unlock', function (Request $request): Limit {
            return Limit::perMinute(5)->by('installer-unlock:'.$request->ip());
        });

        RateLimiter::for('installer-step', function (Request $request): Limit {
            return Limit::perMinute(20)->by('installer-step:'.$request->ip());
        });
    }

    public function boot(): void
    {
        self::registerRateLimiters();

        if (request()->header('x-forwarded-proto') === 'https' || request()->server('HTTP_X_FORWARDED_PROTO') === 'https') {
            URL::forceScheme('https');
        }

        Model::shouldBeStrict(! $this->app->isProduction());

        View::composer([
            'layouts.*',
            'partials.*',
            'home',
            'services.*',
            'deals.*',
            'contact',
            'fleet.*',
            'help',
            'how-it-works',
            'legal.*',
            'documents.*',
        ], function ($view): void {
            $brandMedia = app(BrandMediaService::class)->resolveAll();
            $runtimeConfig = app(RuntimeProviderConfig::class);
            $allowDemoSample = ! app()->isProduction() && app(ProviderReadinessService::class)->hasSyntheticStagingState();
            $view->with('brandMedia', $brandMedia);
            $view->with('siteIdentity', [
                'name' => $runtimeConfig->siteName(),
                'tagline' => $runtimeConfig->siteTagline(),
                'contact' => $runtimeConfig->contactInfo(),
                'whatsapp_url' => $runtimeConfig->publicWhatsappUrl(),
                'registrations' => $runtimeConfig->legalRegistrations(),
                'paymentOptions' => $runtimeConfig->publicPaymentOptions($allowDemoSample),
            ]);
        });

        // Bounded super-admin authorization: explicitly defers for AuditEvent and self/last-owner safety
        Gate::before(function (User $user, string $ability, array $arguments = []): ?bool {
            $target = $arguments[0] ?? null;

            if ($target === AuditEvent::class || $target instanceof AuditEvent) {
                return null;
            }

            if (($target instanceof User || $target === User::class) && in_array($ability, ['delete', 'deactivate'], true)) {
                return null;
            }

            if (($target instanceof Vehicle || $target === Vehicle::class || $target instanceof Driver || $target === Driver::class) && $ability === 'delete') {
                return null;
            }

            return $user->hasRole(Role::OwnerAdmin->value) ? true : null;
        });

        // Audit authentication lifecycle events
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                app(AuditService::class)->record(
                    action: 'auth.login',
                    actor: $event->user,
                    summary: "Staff member {$event->user->email} logged in",
                    metadata: ['guard' => $event->guard],
                    auditable: $event->user
                );
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $attemptedEmail = $event->credentials['email'] ?? null;
            app(AuditService::class)->record(
                action: 'auth.failed',
                actor: $event->user instanceof User ? $event->user : null,
                summary: 'Failed login attempt',
                metadata: [
                    'guard' => $event->guard,
                    'attempted_email' => $attemptedEmail,
                ],
                auditable: $event->user instanceof User ? $event->user : null
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                app(AuditService::class)->record(
                    action: 'auth.logout',
                    actor: $event->user,
                    summary: "Staff member {$event->user->email} logged out",
                    metadata: ['guard' => $event->guard],
                    auditable: $event->user
                );
            }
        });
    }
}
