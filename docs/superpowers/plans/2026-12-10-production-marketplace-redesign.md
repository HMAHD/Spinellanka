# Spinellanka Production Marketplace Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Migrate the approved standalone client-review marketplace redesign (`docs/designs/spinellanka-client-ui-review.html`) onto Spinellanka's production Laravel modular monolith using existing domain services, server-rendered Blade templates, thin controllers, environment-guarded fixtures, and progressive Vite CSS/JS.

**Architecture:** Laravel remains a single modular monolith backed by one transactional database and existing `app/Domain/*` services (`AvailabilityService`, `RideSuitabilityService`, `RentSuitabilityService`, `AirportTransferSuitabilityService`, `AirportPickupSuitabilityService`, `PricingService`, `PromotionResolver`, `ExchangeRateService`, `DealCatalogService`, `ReviewService`, `BookingSubmissionService`, `BookingLifecycleService`, `ProviderReadinessService`). Public routes render server-side Blade views with progressive vanilla JavaScript (`resources/js/app.js`) for navigation, service switching, package quick-view `<dialog>`, client-side filter progressive disclosure, live hold countdown timers, and opt-in browser-local map positioning on active Ride status pages—with zero duplicate pricing, promotion, or availability engines in JavaScript and zero public Livewire additions (Livewire remains scoped to Filament admin). Synthetic fixtures (`SYNTH-%` vehicles/promotions, `synth-%` deals, and staging snapshots) are automatically excluded whenever `app()->isProduction()` is true.

**Tech Stack:** PHP 8.3+ (8.4 local), Laravel, Blade, existing `app/Domain/*` services, Filament (preserved admin boundary), Tailwind CSS v4 + custom CSS (`resources/css/app.css`), Vite 8, self-hosted Allo Variable font, vanilla ES module JS (`resources/js/app.js`) + `@oddbird/popover-polyfill`, Pest/PHPUnit, Laravel Pint, PHPStan.

**Approved Visual & Design References:**
- Approved standalone UI & interaction reference (frozen): `docs/designs/spinellanka-client-ui-review.html`
- Approved asset manifest & open-licence attributions: `docs/designs/spinellanka-client-ui-review-assets.md`
- Design specification: `docs/superpowers/specs/2026-12-10-client-review-marketplace-redesign-design.md`
- Product & sign-off authority: `PRODUCT.md`, `docs/planning/`, `docs/ux/08-acceptance-and-signoff.md`

---

## Global Constraints

- **Frozen reference artifact:** Do NOT modify `docs/designs/spinellanka-client-ui-review.html` unless production integration uncovers an explicit defect requiring correction.
- **Zero duplicate business-rules engine:** All availability, turnaround buffers, tied-driver checks, suitability filtering, pricing, LKR approximation, promotion resolution, 15-minute checkout holds, and booking lifecycle transitions stay inside existing `app/Domain/*` services; browser JavaScript handles progressive UI enhancement only.
- **Strict product truths preserved:** Advance bookings only (no live dispatch), `Asia/Colombo` schedule authority, exact-vehicle selection from verified fleet records, visible 15-minute checkout holds with explicit release and expiry, every submitted request marked pending until staff confirmation, and Rent eligibility verified from original documents at handover (no document file uploads).
- **Truthful absence & synthetic exclusion:** Never display invented vehicle records, fabricated prices, crossed-out prices without an active resolved promotion, unverified ratings (remove hardcoded `"★ 4.9 on Trustpilot"`), fake scarcity, countdown urgency (other than real 15-minute hold expiry), or unapproved imagery. Exclude `synth-%` deals, `SYNTH-%` promotions/vehicles, and staging banners automatically when `app()->isProduction()` is true; in non-production with synthetic fixtures active, keep visible `Demo` / `Staging Synthetic` labeling.
- **Service presentation order:** `Ride`, `Rent`, `Airport Transfer`, `Airport Pickup` on homepage/navigation presentation while keeping backend `App\Domain\Booking\ServiceType` enum values (`airport_pickup`, `airport_transfer`, `ride`, `rent`) unchanged.
- **No-JS & accessibility baseline:** Preserve WCAG 2.2 AA compliance, native HTML `<dialog closedby="any">` + pointer/Fallback, `aria-current="page"` with non-color indicator, polite `aria-live` announcements, `16px+` body text & controls, `0px` horizontal overflow (`1440px`, `768px`, `390px`, `320px`), `prefers-reduced-motion: reduce`, horizontal desktop nav without JS, and working server POST routes for filtering, deals, Ride stop editing (`handleNoJsStopAction`), hold release, and booking submission.
- **Local-only Ride device location:** Never add `navigator.geolocation`, `getCurrentPosition`, `watchPosition`, or coordinate inputs to `booking/ride/create`, `vehicles`, or `contact`. Any opt-in device marker lives strictly in `resources/views/booking/status.blade.php` inside `#ride-route-map` for active Rides (`[data-active-ride="1"]`), triggered only by explicit user button click, held in JS memory only, and never transmitted or written to `localStorage`/`sessionStorage`/cookies/hidden inputs.
- **Workflow rules:** Query `graft` before reading or searching application source; run `modern-web-guidance` before editing HTML/CSS/JS/forms/a11y; run Impeccable + browser checks on UI changes; do NOT touch Filament admin functionality except verifying compatibility; keep unrelated working-tree changes intact; defer `DESIGN.md` and `.impeccable/design.json` updates until after production implementation is approved and shipped.

---

## Review Focus

1. **Production synthetic-data leak:** Even if synthetic rows (`SYNTH-%` vehicles/promotions or `synth-%` deals) exist in a database, queries serving public routes and promotions under `app()->isProduction()` must automatically exclude them (`DealCatalogService`, `PromotionResolver`, `PublicHomeController`, `PublicServiceController`, `routes/web.php`), verified in Task 1.
2. **Untrusted / missing pricing or FX fallback:** When no verified `PricingRule` or `ExchangeRateBasis` exists (or a route cannot be priced cleanly), public cards and vehicle results must never invent USD/LKR prices or crossed-out numbers and must degrade cleanly to custom-quote or unpriced package state, verified in Tasks 3 & 4.
3. **Explicit hold release, expiry, and single-active-hold invariant:** Re-selecting a vehicle or clicking "Release hold" must release the prior `BookingHold` token via `AvailabilityService::releaseHold()`, and expired holds must redirect cleanly to fresh availability selection without permitting submission, verified in Tasks 1 & 5.
4. **No-JS regression on navigation, promotions/deals, and Ride stops:** Disabling JS must still show horizontal desktop nav links, functional deals service/promotion filters (`GET /deals`), package detail pages (`GET /deals/{slug}`), multi-stop add/up/down/remove (`handleNoJsStopAction`), and accessible text itineraries, verified in Tasks 2, 3, 5 & 7.
5. **Ride coordinate privacy isolation:** Booking creation blades (`ride/create`, `ride/vehicles`, `ride/contact`) must never invoke geolocation APIs or carry hidden lat/lng fields, and active Ride status geolocation must make zero network or `localStorage`/`sessionStorage` calls, verified in Task 6.

---

## Known Repository Risks (Tracked Separately from UI Migration)

These two pre-existing repository issues were observed directly during standalone artifact verification (`CLAUDE.md` verification gates) before any Laravel files were modified. **They are explicitly excluded from the UI migration file scope** and tracked separately so production UI verification stays honest:

1. **Risk 1 — `composer verify` (`@test`) PHP 128 MB Memory Exhaustion**
   - **Observed baseline:** `composer verify` runs `pint --test` (PASS, 535 files) and `phpstan analyse --memory-limit=1G` (PASS, 0 errors), then executes `@test` (`php artisan test`), which exits `2` during `P\Tests\Feature\Filament\OffersResourceTest::__pest_evaluable_authorized_owner_can_moderate_reviews_and_toggle_featured_status` with:
     `Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 2097152 bytes) in vendor/livewire/livewire/src/Mechanisms/ExtendBlade/ExtendedCompilerEngine.php on line 37`.
   - **UI phase handling:** During Tasks 1–8, do NOT silently edit `composer.json` or `phpunit.xml`. Run focused Pest suites for every touched feature (`php artisan test tests/Feature/...`), run `composer verify` unmodified and report its exact `pint` / `phpstan` / `@test` exit behavior, and run `php -d memory_limit=512M artisan test` to verify full-suite pass/fail status without hitting the 128 MB default cap.
   - **Separate remediation PR (requires explicit user approval):** Add `<ini name="memory_limit" value="512M"/>` to `phpunit.xml` or `php -d memory_limit=512M` to `composer.json` `@test` (matching `@analyse`'s `--memory-limit=1G`).

2. **Risk 2 — `composer audit --locked` Reported Dependency Advisories**
   - **Observed baseline:** `composer audit --locked` exits `1` reporting 38 security vulnerability advisories across 10 locked Composer packages (including `filament/actions` and `nesbot/carbon`, e.g., `PKSA-4m8w-st5d-6d84` / `CVE-2026-140253`) in the untouched `composer.lock`.
   - **UI phase handling:** Do NOT mutate `composer.lock` or upgrade PHP packages inside the Blade/CSS/JS marketplace migration. Re-run `composer audit --locked` at handoff and report its output verbatim alongside clean `npm audit --omit=dev` (`0 vulnerabilities`).
   - **Separate remediation PR (requires explicit user approval):** Upgrade affected Composer packages (`composer update` within semver/Filament constraints), re-run full Filament/Pest/PHPStan suites, and confirm `composer audit --locked` exits `0`.

---

## File Structure Map

| Responsibility | Status | Path |
|---|---|---|
| Production exclusion in deals & promotions queries | Modify | `app/Domain/Offers/Services/DealCatalogService.php` |
| Production exclusion in promotion resolver | Modify | `app/Domain/Pricing/Services/PromotionResolver.php` |
| Service presentation order & booking route helper | Modify | `app/Domain/Booking/ServiceType.php` |
| Homepage data assembly (thin controller) | Create | `app/Http/Controllers/PublicHomeController.php` |
| Service landing page controller | Create | `app/Http/Controllers/PublicServiceController.php` |
| Promotion filtering & deal catalog context | Modify | `app/Http/Controllers/DealController.php` |
| Launcher prefill sanitization & explicit `releaseHold` | Modify | `app/Http/Controllers/{Ride,Rent,AirportTransfer,AirportPickup}BookingController.php` |
| Named public routes & hold-release POST endpoints | Modify | `routes/web.php` |
| Approved brand logos & Sri Lankan destination WebPs | Create | `public/images/brand/{spinellanka_logo,logo4}.png`, `public/images/destinations/dest-*.webp` |
| Shared shell, popover nav, demo banner, footer | Modify | `resources/views/layouts/app.blade.php`, `resources/views/partials/footer.blade.php` |
| Shared marketplace cards, quick-view `<dialog>`, sticky modify bar | Create | `resources/views/partials/{package-card,promotion-card,package-dialog,modify-search-bar}.blade.php` |
| Public homepage, services, deals, fleet views | Modify | `resources/views/{home,services/show,deals/index,deals/show,fleet/index,fleet/show}.blade.php` |
| Four booking workflows (step 1 create, step 2 vehicles, step 3 contact) | Modify | `resources/views/booking/{ride,rent,airport-transfer,airport-pickup}/{create,vehicles,contact}.blade.php` |
| Active Ride local-only device marker on schematic map | Modify | `resources/views/booking/status.blade.php` |
| Token system, cards, switcher, launcher, booking workspace, maps CSS | Modify | `resources/css/app.css` |
| Progressive nav, hero launcher, filter announcements, dialog, hold timer, Ride local geolocation | Modify | `resources/js/app.js` |
| Production synthetic exclusion, hold release & prefill tests | Create | `tests/Feature/Offers/ProductionSyntheticExclusionTest.php`, `tests/Feature/Booking/HoldReleaseWebFlowTest.php`, `tests/Feature/Booking/LauncherPrefillHandoffTest.php` |
| Updated public truth & Ride privacy assertions | Modify | `tests/Feature/PublicPagesTest.php`, `tests/Feature/Offers/ReviewLifecycleTest.php`, `tests/Feature/Booking/RidePrivacyTest.php` |
| Design system docs (post-approval only) | Deferred | `DESIGN.md`, `.impeccable/design.json`, `.impeccable/surfaces/resources-views-home-blade-php.md` |

---

### Task 1: Domain Production Guards, Thin Public Controllers & Explicit Hold Release

**Files:**
- Modify: `app/Domain/Booking/ServiceType.php`
- Modify: `app/Domain/Offers/Services/DealCatalogService.php:14-119`
- Modify: `app/Domain/Pricing/Services/PromotionResolver.php:19-187`
- Create: `app/Http/Controllers/PublicHomeController.php`
- Create: `app/Http/Controllers/PublicServiceController.php`
- Modify: `app/Http/Controllers/DealController.php:13-97`
- Modify: `app/Http/Controllers/RideBookingController.php`
- Modify: `app/Http/Controllers/RentBookingController.php`
- Modify: `app/Http/Controllers/AirportTransferBookingController.php`
- Modify: `app/Http/Controllers/AirportPickupBookingController.php`
- Modify: `routes/web.php:25-177`
- Test: `tests/Feature/Offers/ProductionSyntheticExclusionTest.php`, `tests/Feature/Booking/HoldReleaseWebFlowTest.php`, `tests/Feature/Booking/LauncherPrefillHandoffTest.php`

**Interfaces:**
- Consumes: `DealCatalogService`, `PromotionResolver`, `AvailabilityService::releaseHold(string $plainToken, string $reason, ?User $actor)`, `ExchangeRateService`, `ReviewService::getFeaturedReviews()`, `ProviderReadinessService::hasSyntheticStagingState()`.
- Produces:
  - `ServiceType::displayOrder(): array` (`[Ride, Rent, AirportTransfer, AirportPickup]`) & `ServiceType::bookingRouteName(): string`
  - `DealCatalogService::getPublishedDeals(?ServiceType $serviceType = null, ?string $destination = null, ?int $promotionId = null): Collection`
  - `DealCatalogService::getActivePromotions(?ServiceType $serviceType = null, ?int $limit = null): Collection`
  - Named routes: `booking.ride.hold.release`, `booking.rent.hold.release`, `booking.airport-transfer.hold.release`, `booking.airport-pickup.hold.release`.

- [ ] **Step 1: Write failing Pest feature tests for production exclusion, explicit hold release, and launcher prefill handoff**

Create `tests/Feature/Offers/ProductionSyntheticExclusionTest.php`, `tests/Feature/Booking/HoldReleaseWebFlowTest.php`, and `tests/Feature/Booking/LauncherPrefillHandoffTest.php`:

```php
// tests/Feature/Offers/ProductionSyntheticExclusionTest.php
it('excludes synth deals and SYNTH promotions automatically when environment is production', function (): void {
    $now = Carbon::parse('2026-12-10 12:00:00', 'Asia/Colombo');
    Carbon::setTestNow($now);

    $synthPromo = Promotion::factory()->create([
        'code' => 'SYNTH-RIDE-10',
        'name' => 'Synthetic Promo',
        'scope' => PromotionScope::Service,
        'service_type' => ServiceType::Ride,
        'status' => PromotionStatus::Active,
    ]);
    $realPromo = Promotion::factory()->create([
        'code' => 'REAL-RIDE-10',
        'name' => 'Verified Promo',
        'scope' => PromotionScope::Service,
        'service_type' => ServiceType::Ride,
        'status' => PromotionStatus::Active,
    ]);

    Deal::factory()->create(['slug' => 'synth-demo-deal', 'title' => 'Synthetic Demo Package', 'service_type' => ServiceType::Ride, 'status' => DealStatus::Published, 'is_featured' => true]);
    Deal::factory()->create(['slug' => 'verified-coast-deal', 'title' => 'Verified Coast Package', 'service_type' => ServiceType::Ride, 'status' => DealStatus::Published, 'is_featured' => true]);

    app()->detectEnvironment(fn (): string => 'production');

    $catalog = app(DealCatalogService::class);
    expect($catalog->getPublishedDeals()->pluck('slug')->all())->toBe(['verified-coast-deal'])
        ->and($catalog->getFeaturedDeals()->pluck('slug')->all())->toBe(['verified-coast-deal'])
        ->and($catalog->findPublishedBySlug('synth-demo-deal'))->toBeNull()
        ->and($catalog->getActivePromotions()->pluck('code')->all())->toBe(['REAL-RIDE-10']);

    $resolved = app(PromotionResolver::class)->resolve(ServiceType::Ride, null, $now);
    expect($resolved?->promotion?->code)->toBe('REAL-RIDE-10');
});
```

```php
// tests/Feature/Booking/HoldReleaseWebFlowTest.php
it('releases active 15-minute checkout holds across all four booking services via POST hold release', function (): void {
    // Seed 1 active eligible vehicle + driver, execute hold, then POST route("booking.{$slug}.hold.release"),
    // assert BookingHold status transitions cleanly and redirect goes back to vehicles selection with status flash.
});
```

```php
// tests/Feature/Booking/LauncherPrefillHandoffTest.php
it('prefills safe route criteria from GET query parameters without bypassing validation', function (): void {
    // Verify GET booking.ride?origin=Colombo&destination=Galle+Fort pre-populates inputs cleanly,
    // ignores invalid dates, and never persists unsubmitted prefill state permanently.
});
```

- [ ] **Step 2: Run failing tests to confirm red state**

Run: `php artisan test tests/Feature/Offers/ProductionSyntheticExclusionTest.php tests/Feature/Booking/HoldReleaseWebFlowTest.php tests/Feature/Booking/LauncherPrefillHandoffTest.php`
Expected: FAIL because production filters, `getActivePromotions()`, `hold.release` routes, and controller methods are not implemented yet.

- [ ] **Step 3: Implement domain production guards, `ServiceType` ordering helpers, and promotion filters**
  - Update `ServiceType.php` to add `displayOrder(): array` (`[Ride, Rent, AirportTransfer, AirportPickup]`) and `bookingRouteName(): string`.
  - Update `DealCatalogService.php`: add `->when(app()->isProduction(), fn (Builder $q) => $q->where('slug', 'not like', 'synth-%'))` across `getPublishedDeals()`, `findPublishedBySlug()`, and `getFeaturedDeals()`; add `?int $promotionId = null` parameter filtering either `promotion_id = $promotionId` or deal-linked promotion; add `getActivePromotions(?ServiceType $serviceType = null, ?int $limit = null): Collection` excluding `code like 'SYNTH-%'` when `app()->isProduction()`.
  - Update `PromotionResolver.php` so `resolve()` and `resolveForScope()` automatically exclude `SYNTH-%` promotions when `app()->isProduction()` is true.

- [ ] **Step 4: Extract thin `PublicHomeController`, `PublicServiceController`, update `DealController`, and wire `releaseHold` + query prefill across all 4 booking controllers**
  - `PublicHomeController::__invoke(DealCatalogService, ReviewService, ExchangeRateService, ProviderReadinessService)`: loads published deals (`is_featured` / per-service), active promotions (up to 4), approved verified fleet vehicles (`VehicleStatus::Active` excluding `SYNTH-%` in prod), verified published featured reviews (without invented scores), exchange-rate basis notice if present, and `isStagingSynthetic` flag (`!app()->isProduction() && $readiness->hasSyntheticStagingState()`).
  - `PublicServiceController::__invoke(string $service, DealCatalogService, ExchangeRateService, ProviderReadinessService)`: loads up to 6 published deals (`getPublishedDeals($serviceType, limit: 6)`) and up to 2 active promotions (`getActivePromotions($serviceType, 2)`) plus booking entry URL.
  - `DealController::index()`: add optional `?promotion={id}` integer filter passed to `getPublishedDeals($serviceType, $destinationStr, $promotionId)`.
  - Each booking controller (`RideBookingController`, `RentBookingController`, `AirportTransferBookingController`, `AirportPickupBookingController`):
    - In `create(Request $request)`: when `session` criteria is null and `dealPreset` is null, accept whitelisted GET query params (`origin`, `destination`, `airport`, `date`, `pickup_date`, `return_date`, `vehicle_id`) for initial form value hydration without bypassing `search()` validation or `Asia/Colombo` advance-notice rules.
    - Add `releaseHold(Request $request): RedirectResponse`: release `plain_token` (and `return_plain_token` for Ride) from session hold via `AvailabilityService::releaseHold(..., 'traveler_released')`, forget session hold key, and redirect back to `booking.<service>.vehicles` with status notice `'Checkout hold released. Select another vehicle or adjust your search.'`.
  - Register `POST /booking/{service}/hold/release` routes in `routes/web.php` using the explicit controller method names above and point `/` + `/services/{service}` to `PublicHomeController` and `PublicServiceController`.

- [ ] **Step 5: Verify Task 1 tests and existing domain tests pass**

Run:
```bash
php artisan test tests/Feature/Offers/ProductionSyntheticExclusionTest.php tests/Feature/Booking/HoldReleaseWebFlowTest.php tests/Feature/Booking/LauncherPrefillHandoffTest.php tests/Feature/Offers/DealCatalogTest.php tests/Feature/Offers/PromotionResolverTest.php
```
Expected: ALL PASS, 0 failures.

---

### Task 2: Approved Visual Assets, Shared Public Shell, Responsive Navigation & Design System CSS

**Files:**
- Create: `public/images/brand/spinellanka_logo.png`, `public/images/brand/logo4.png`
- Create: `public/images/destinations/dest-{colombo,negombo,galle,mirissa-weligama,kandy,sigiriya-dambulla,ella-hill-country}.webp`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/partials/footer.blade.php`
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.js`
- Test: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Consumes: `docs/designs/spinellanka-client-ui-review-assets.md` open-licence attributions & verified crop dimensions (`1200x800` WebP destinations, `667x374` / `376x82` PNG brand lockups).
- Produces: Public `.site-header` with light framed logo lockup, single-line 6-link responsive nav (`Ride`, `Rent`, `Airport Transfer`, `Airport Pickup`, `Offers`, `Our Fleet` + contextual `Start request` CTA), `html.no-js` desktop horizontal nav fallback, restrained section reveal observer (`prefers-reduced-motion: reduce` safe), navy `.site-footer` with `logo4.png` and collapsible Wikimedia Commons credits when destination imagery renders.

- [ ] **Step 1: Run `modern-web-guidance` (and check `.gemini/skills/impeccable/reference/craft-floor.md`) before first Blade/CSS/JS edit**

Query `modern-web-guidance` topics: `navbar`, `dialog`, `forms`, `accessibility`, `optimize-image-priority`, `responsive-design` and apply every relevant fallback rule verbatim.

- [ ] **Step 2: Write failing assertions in `tests/Feature/PublicPagesTest.php` for approved header nav order, logo asset presence, non-prod staging banner boundary, and skip-link focus**

```php
it('renders service navigation links in approved presentation order with spinellanka_logo.png and favicon', function (): void {
    $response = $this->get(route('home'))->assertOk();
    $response->assertSeeInOrder(['Ride', 'Rent', 'Airport Transfer', 'Airport Pickup']);
    $response->assertSee('images/brand/spinellanka_logo.png', false)
        ->assertSee('favicon.svg', false);
});
```

- [ ] **Step 3: Copy verified local brand & destination assets to `public/images/brand/` and `public/images/destinations/`**
  - Copy `images/spinellanka_logo.png` -> `public/images/brand/spinellanka_logo.png` and `images/logo4.png` -> `public/images/brand/logo4.png`.
  - Copy the 7 verified open-licence WebPs from `docs/designs/review-assets/dest-*.webp` -> `public/images/destinations/dest-*.webp` (preserving attribution strings verbatim from `docs/designs/spinellanka-client-ui-review-assets.md`). Do NOT copy stylized synthetic chauffeur/vehicle SVGs into production fleet cards where unverified fleet photos must use approved empty state unless `$isStagingSynthetic` is active in non-production.

- [ ] **Step 4: Migrate shell CSS tokens & components into `resources/css/app.css` without breaking guest-status/driver/Filament views**
  - Preserve `@font-face` (`Allo`, `/fonts/allo/AlloVariable.woff2`) and Tailwind CSS import.
  - Adopt the approved light canvas palette (`--cloud: #f1f5f9`, `--cloud-step: #eef2f7`, `--navy: #0c1445`, `--navy-soft: #18235d`, `--amber: #fbbf24`, `--amber-strong: #d99700`, `--paper: #ffffff`), `16px+` running prose tokens, tonal card separation (no 1px decorative card borders, no `.hero-launcher` rest shadow, no divider hairlines), `16px` mobile page gutters at `390px`/`320px`, flush-right mobile `Menu` alignment, and `@media (min-width: 68rem) html.no-js` wide nav fallback + `html.no-js noscript` scoping.
  - Keep existing classes used by `booking/status.blade.php`, `driver/trip.blade.php`, and guest payment checkout working cleanly without regression.

- [ ] **Step 5: Update `resources/views/layouts/app.blade.php`, `resources/views/partials/footer.blade.php`, and `resources/js/app.js`**
  - `app.blade.php`: Switch `<html>` class bootstrap to add `no-js` server-side and swap `no-js -> js` synchronously in `<head>`, remove legacy geometric SVG in header brand in favor of framed `spinellanka_logo.png` (`667x374`), order top nav (`Ride`, `Rent`, `Airport Transfer`, `Airport Pickup`, `Offers -> deals.index`, `Fleet -> fleet.index` + `Start request` CTA), include `env/staging`-only synthetic indicator bar when `!app()->isProduction() && ($isStagingSynthetic ?? false)`.
  - `footer.blade.php`: Replace SVG diamond mark with `logo4.png`, list service links in `Ride / Rent / Airport Transfer / Airport Pickup` order, include verified attribution disclosure `<details>` whenever Wikimedia destination photography is rendered, preserve Plausible opt-in analytics settings trigger.
  - `app.js`: Preserve `ResizeObserver` popover nav (`setAttribute`/`removeAttribute` for `popover` + `aria-expanded` sync) and add reduced-motion-safe `IntersectionObserver` section reveal (`html.has-reveal`).

- [ ] **Step 6: Verify Vite build, format check, and `PublicPagesTest`**

Run: `npm run format:check && npm run build && php artisan test tests/Feature/PublicPagesTest.php`
Expected: Prettier clean, Vite builds compiled CSS/JS bundle, `PublicPagesTest` passes.

---

### Task 3: Homepage Marketplace Surface & Native Package Quick-View `<dialog>`

**Files:**
- Create: `resources/views/partials/package-card.blade.php`
- Create: `resources/views/partials/promotion-card.blade.php`
- Create: `resources/views/partials/package-dialog.blade.php`
- Modify: `resources/views/home.blade.php`
- Modify: `resources/js/app.js`
- Modify: `tests/Feature/PublicPagesTest.php`, `tests/Feature/Offers/ReviewLifecycleTest.php`

**Interfaces:**
- Consumes: View payload from `PublicHomeController` (`$services`, `$featuredDeals`, `$catalogDeals`, `$featuredPromotions`, `$destinations`, `$verifiedVehicles`, `$featuredReviews`, `$isStagingSynthetic`, `$fxBasisNotice`), `PromotionResolver`, `ExchangeRateService`.
- Produces: Accessible homepage matching the approved client-review layout (`Sri Lanka, driven around you.`, equal 4-service visual switcher + overlapping compact GET quick launcher with zero preselected service fields, 4 service cards, filterable curated packages up to 8, up to 4 promotions, 6 Sri Lankan destination tiles, verified fleet preview, process steps, verified review cards, native `<dialog id="package-details-dialog" closedby="any">` + inline fallback).

- [ ] **Step 1: Update `PublicPagesTest.php` and `ReviewLifecycleTest.php` to enforce the approved homepage headlines and truthful absence**
  - Update `PublicPagesTest.php` (`Transport planned ahead` -> `Sri Lanka, driven around you.`, confirm zero invented `"★ 4.9 on Trustpilot"`, zero invented prices `$` when no pricing rules/deals exist).
  - Update `ReviewLifecycleTest.php` line 164 to assert published curated review content renders cleanly without expecting hardcoded `"★ 4.9 on Trustpilot"`.

- [ ] **Step 2: Run targeted tests to confirm red state on old homepage markup**

Run: `php artisan test tests/Feature/PublicPagesTest.php tests/Feature/Offers/ReviewLifecycleTest.php tests/Feature/Offers/DealCatalogTest.php`
Expected: FAIL on updated headline / removed hardcoded Trustpilot claim.

- [ ] **Step 3: Build reusable partials (`package-card.blade.php`, `promotion-card.blade.php`, `package-dialog.blade.php`)**
  - Strict semantic DOM order inside `.package-card`: `<h3>` package title -> service & promo badges (plus `Demo` badge strictly for `str_starts_with($deal->slug, 'synth-') && !app()->isProduction()`) -> summary & preset metadata -> conditional `.price-box` ONLY if server resolved verified quote/rule rate (crossed-out price + saving badge strictly when `PromotionResolver` returns an active non-stacking discount) -> two equal action buttons (`Details` triggering modal/link to `deals.show` + `Start request` linking/posting prefill). Never render client-computed fallback USD/LKR math.
  - `promotion-card.blade.php`: shows promotion explanation, discount value, `starts_at`/`ends_at`, and CTA linking to `route('deals.index', ['service' => ..., 'promotion' => $promotion->id])` (or filtered anchor).
  - `package-dialog.blade.php`: `<dialog id="package-details-dialog" class="package-dialog" closedby="any" aria-labelledby="dialog-pkg-title">` + pointer bounding-box light-dismiss fallback + keyboard Escape & focus restoration + `<section id="package-details-fallback" hidden>` graceful fallback when `HTMLDialogElement.prototype.showModal` is unavailable; full `/deals/{slug}` URL works natively with JS disabled.

- [ ] **Step 4: Refactor `resources/views/home.blade.php` and add progressive launcher/filter/dialog JS in `resources/js/app.js`**
  - Keep hero clean: no autoplay carousel; clicking any of the 4 service switcher buttons swaps the hero editorial image (with safe bottom caption clearance above `.hero-launcher`) and reveals tailored GET form inputs submitting cleanly to `booking.<service>` with query prefill. No preselected service on load, and `<noscript>` fallback links when JS is off.
  - Omit verified fleet, packages, promotions, or traveler review sections cleanly (or render honest verification-in-progress state) when production has zero published/verified records rather than inventing data.
  - Client-side homepage package filter chips narrow visible cards and update a single centralized `<p role="status" aria-live="polite">` announcement while keeping all links bookmarkable.

- [ ] **Step 5: Verify homepage tests**

Run:
```bash
php artisan test tests/Feature/PublicPagesTest.php tests/Feature/Offers/ReviewLifecycleTest.php tests/Feature/Offers/DealCatalogTest.php
```
Expected: PASS, 0 failures.

---

### Task 4: Service Landing, Curated Deals & Verified Fleet Surfaces

**Files:**
- Modify: `resources/views/services/show.blade.php`
- Modify: `resources/views/deals/index.blade.php`
- Modify: `resources/views/deals/show.blade.php`
- Modify: `resources/views/fleet/index.blade.php`
- Modify: `resources/views/fleet/show.blade.php`
- Modify: `resources/js/app.js`

**Interfaces:**
- Consumes: `PublicServiceController` (`$service`, `$serviceDeals`, `$servicePromotions`, `$fxBasisNotice`), `DealController` (`$deals`, `$selectedService`, `$destination`, `$selectedPromotion`, `$services`), `Vehicle` model queries (`routes/web.php` `/fleet`, `/fleet/{vehicle}`).
- Produces: Consistent visual hierarchy matching the approved review artifact across service landing pages (up to 6 packages with mobile `Show 2 more packages` progressive collapse + polite announcement, up to 2 service promotions), `/deals` catalog (preserving `?service=`, `?destination=`, and new `?promotion=` filtering), `/deals/{slug}` detail/handoff page, and `/fleet` exact-vehicle showcase (verified records only; approved photography pending fallback when unapproved).

- [ ] **Step 1: Write feature test assertions in `DealCatalogTest.php` for promotion-based `/deals?promotion={id}` filtering**

```php
test('deals index filters by promotion id and keeps production synthetic exclusion intact', function (): void { ... });
```

- [ ] **Step 2: Run `DealCatalogTest.php` to confirm failure before view/controller wiring**

Run: `php artisan test tests/Feature/Offers/DealCatalogTest.php`
Expected: FAIL on promotion filter assertion.

- [ ] **Step 3: Update `services/show.blade.php`, `deals/index.blade.php`, `deals/show.blade.php`, and `fleet/{index,show}.blade.php`**
  - Apply shared `@include('partials.package-card')` and `@include('partials.promotion-card')` partials across `services/show.blade.php` and `deals/index.blade.php` for strict structural symmetry with the approved artifact.
  - In `services/show.blade.php`: display up to 6 packages; wrap mobile `Show more packages` enhancement cleanly in JS (`data-mobile-expandable` collapsing items 5–6 under `<= 44rem` on load while keeping all 6 accessible when JS is disabled or expanded).
  - In `deals/show.blade.php`: match `.booking-panel` / navy hero / itemized estimate / verified date picker posting directly to `route('deals.book', $deal->slug)`.
  - In `fleet/index.blade.php` and `fleet/show.blade.php`: align card surfaces and verified specs with the approved `.vehicle-card` layout without synthesizing unverified vehicles or photographs.

- [ ] **Step 4: Verify tests pass**

Run:
```bash
php artisan test tests/Feature/Offers/DealCatalogTest.php tests/Feature/Offers/DealBookingHandoffTest.php tests/Feature/PublicPagesTest.php
```
Expected: PASS.

---

### Task 5: Four Service Booking Flows (`create`, `vehicles`, `contact`) & Schematic Maps

**Files:**
- Create: `resources/views/partials/modify-search-bar.blade.php`
- Modify: `resources/views/booking/ride/{create,vehicles,contact}.blade.php`
- Modify: `resources/views/booking/rent/{create,vehicles,contact}.blade.php`
- Modify: `resources/views/booking/airport-transfer/{create,vehicles,contact}.blade.php`
- Modify: `resources/views/booking/airport-pickup/{create,vehicles,contact}.blade.php`
- Modify: `resources/js/app.js`

**Interfaces:**
- Consumes: `RideBookingController`, `RentBookingController`, `AirportTransferBookingController`, `AirportPickupBookingController`, `SuitabilityService` DTOs (`$suitable`, `$unsuitable`), server `BookingHold` expiration timestamps (`$expiresAtIso`).
- Produces: Split 2-column booking & schematic-map desktop / single-column mobile forms matching the approved artifact; sticky desktop / `<details>` mobile modify-search summary bar (`partials/modify-search-bar.blade.php`); exact-vehicle availability grid (`vehicles.blade.php`) with explicit unsuitable/excluded units panel, no-result alternatives + staff custom-quote submission when `estimate->isCustomQuote` is true; live server-backed 15-minute checkout hold timer + explicit `Release hold` form button (`booking.<service>.hold.release`) + expiry redirect/banner (`contact.blade.php`); Rent self-drive eligibility banner & handover-only document reminder (zero upload inputs).

- [ ] **Step 1: Verify existing booking web-flow suites before UI edits (baseline check)**

Run:
```bash
php artisan test tests/Feature/Booking/RideWebFlowTest.php tests/Feature/Booking/RentWebFlowTest.php tests/Feature/Booking/AirportTransferWebFlowTest.php tests/Feature/Booking/AirportPickupWebFlowTest.php tests/Feature/Booking/HoldConversionTest.php tests/Feature/Booking/HoldReleaseWebFlowTest.php
```
Expected: All existing booking tests pass before Blade edits.

- [ ] **Step 2: Restructure the 12 booking Blade templates & create `partials/modify-search-bar.blade.php`**
  - Keep every existing CSRF token, form route, input `name`, old/session value hydration, server validation error display, and no-JS stop action button (`name="action" value="add_stop|move_up_N|move_down_N|remove_stop_N"`) intact.
  - Pair `booking/ride/create`, `airport-transfer/create`, and `airport-pickup/create` forms with provider-neutral schematic SVG route maps (non-colliding city/route coordinates matching Task 7's visual polish, always accompanied by accessible text itinerary summary). Never add geolocation controls or hidden coordinate inputs on creation views.
  - On `vehicles.blade.php`: integrate `.modify-summary-wrap` sticky/disclosure bar, exact-vehicle `.vehicle-card` selection grid showing tied chauffeur (for chauffeured services) or self-drive rule summary (for Rent), itemized server `EstimateResult` (`grandTotal`, segregated `depositTotal`, `approximateLkr`, `"Custom Route Quote"` without invented figure), and `<details class="exclusion-panel">` listing `$unsuitable` vehicles and domain reasons.
  - On `contact.blade.php`: display visible 15-minute server-computed hold timer (`data-hold-expires-at="{{ $holdExpiresAtIso }}"`), explicit `POST route("booking.{$service}.hold.release")` button (`Release hold & change vehicle`), expired hold blocking banner prompting return to vehicle search, clear `"Pending until staff confirmation"` submission messaging, and Rent original-document handover notice (zero upload inputs).

- [ ] **Step 3: Enhance `resources/js/app.js` for Ride progressive stop updates, live schematic SVG updates, and live hold countdown sync**
  - Progressive stop add/up/down/remove updates DOM + schematic SVG polyline and polite live announcement when JS is enabled, falling back cleanly to server POST `handleNoJsStopAction` when JS is disabled.
  - Hold countdown reads authoritative ISO timestamp (`data-hold-expires-at`), ticks once per second using `Asia/Colombo`/UTC epoch diff (never inventing expiry), updates countdown text, and disables submit / reveals expired notice upon reaching `00:00`.

- [ ] **Step 4: Run all booking web-flow & privacy tests**

Run:
```bash
php artisan test tests/Feature/Booking/RideWebFlowTest.php tests/Feature/Booking/RentWebFlowTest.php tests/Feature/Booking/AirportTransferWebFlowTest.php tests/Feature/Booking/AirportPickupWebFlowTest.php tests/Feature/Booking/HoldConversionTest.php tests/Feature/Booking/HoldReleaseWebFlowTest.php tests/Feature/Booking/RideTwoLegHoldTest.php
```
Expected: ALL PASS, 0 failures.

---

### Task 6: Active-Ride Local-Only Opt-In Device Position & Privacy Verification

**Files:**
- Modify: `resources/views/booking/status.blade.php` (#ride-route-map boundary)
- Modify: `resources/js/app.js`
- Modify: `tests/Feature/Booking/RidePrivacyTest.php`

**Interfaces:**
- Consumes: `#ride-route-map` boundary (`data-origin`, `data-destination`, `data-stops`, `data-has-return`) on `resources/views/booking/status.blade.php`.
- Produces: Opt-in `"Show my current device position on map (stays in browser)"` control strictly for confirmed/in-progress Ride status (`$isActiveRideMap = $booking->service_type === ServiceType::Ride && in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::InProgress], true)`), plotting device marker only inside the local schematic SVG while open, with zero persistence/transmission.

- [ ] **Step 1: Update `tests/Feature/Booking/RidePrivacyTest.php` to enforce both booking-form exclusion AND active-Ride-only local-only boundary**
  - Assert `booking/ride/{create,vehicles,contact}.blade.php` still contain ZERO `navigator.geolocation`, `getCurrentPosition`, `watchPosition`, `coords.latitude`, or hidden coordinate inputs.
  - Assert `booking/status.blade.php` scopes the opt-in device-location button to active Ride status (`data-active-ride`), includes visible disclosure text (`browser-local only`), and contains zero network transmission (`fetch`, `XMLHttpRequest`, `sendBeacon`, `localStorage`, `sessionStorage`) tied to coordinates in `resources/js/app.js`.

- [ ] **Step 2: Implement schematic route SVG + explicit opt-in device marker on `booking/status.blade.php` and `resources/js/app.js`**
  - Keep `.route-text-itinerary` accessible with or without JS.
  - Gate geolocation request behind explicit user click on `[data-device-location-toggle]` only; handle denied/unavailable/insecure-context errors politely in a `<p role="status" aria-live="polite">` message without hiding itinerary details.

- [ ] **Step 3: Run privacy & guest status tests**

Run:
```bash
php artisan test tests/Feature/Booking/RidePrivacyTest.php tests/Feature/Booking/GuestControlTest.php
```
Expected: PASS, 0 failures.

---

### Task 7: Filament Compatibility Check, Impeccable Detector & Rendered Multi-Viewport Browser Review

**Files:**
- Verify (read-only unless regression spotted): All public Blade, CSS, JS, and Filament admin views.
- Scratch verification script: generated under brain `scratch/` directory (never left inside Git working tree).

- [ ] **Step 1: Verify Filament admin tests pass cleanly (with documented 512M CLI flag due to Known Risk 1)**

Run:
```bash
php -d memory_limit=512M artisan test tests/Feature/Filament/OffersResourceTest.php tests/Feature/Booking/BookingFilamentTest.php tests/Feature/Booking/ProposalFilamentTest.php tests/Feature/Booking/RentFilamentTest.php tests/Feature/Identity/StaffShellJourneyTest.php
```
Expected: PASS, 0 failures.

- [ ] **Step 2: Boot staging-seeded local Laravel app (`APP_ENV=local` / isolated SQLite copy) and verify public UI in real Chromium across `1440px`, `768px`, `390px`, `320px`, keyboard, reduced-motion, and no-JS modes**
  - Assert zero console errors, zero 4xx/5xx asset/font failures, zero external runtime image/font requests, `Allo` font loaded, `0` horizontal overflow across `1440px`/`768px`/`390px`/`320px`.
  - Exercise keyboard navigation, popover mobile menu open/Escape/close, homepage service switcher -> launcher submit -> booking prefill, package `<dialog closedby="any">` open/Escape/focus-return, homepage & deals filtering (`aria-live`), service mobile `Show 2 more packages`, Ride stop add/up/down/remove, 15-minute hold create -> release -> re-select -> expiry, active Ride opt-in geolocation denied fallback, `prefers-reduced-motion: reduce`, and no-JS desktop horizontal nav + `#promotions` 2x2 grid + Ride stop POST fallback.
  - Run `.gemini/skills/impeccable/scripts/impeccable detect` AND `~/.claude/skills/impeccable/scripts/impeccable detect --no-advisory` against rendered Laravel URLs (`1280x800`, `1440x900`, `390x844`) and source Blade/CSS/JS files (`0` anti-patterns expected).
  - Run `design-taste-frontend` `inspect.mjs` at `1440,768,390` and visually inspect captured PNG/JPG screenshots via a read-only reviewer.

---

### Task 8: Full Repository Verification Gates & Post-Approval Design-System Sync

**Files:**
- Verify: Clean Git status of all public/domain/test changes, untouched `docs/designs/spinellanka-client-ui-review.html` and `composer.lock`.
- Deferred until after user approval & shipment: `DESIGN.md`, `.impeccable/design.json`, `.impeccable/surfaces/resources-views-home-blade-php.md`.

- [ ] **Step 1: Run all repository verification commands from `CLAUDE.md`**

Run and record verbatim outputs for every command:
1. `./scripts/check-environment`
2. `composer validate --strict`
3. `composer verify` (report exact Pint + PHPStan + unmodified `@test` behavior; if Known Risk 1 hits the 128 MB cap in `OffersResourceTest`, also run `php -d memory_limit=512M artisan test` and report both runs verbatim)
4. `npm run format:check`
5. `npm run build`
6. `composer audit --locked` (report Known Risk 2 output verbatim without modifying `composer.lock`)
7. `npm audit --omit=dev`

- [ ] **Step 2: Present the shipped Laravel implementation for final client/user review and STOP before updating `DESIGN.md` / `.impeccable/design.json`**

Wait for explicit user confirmation that the shipped production Laravel UI is approved, and **only after that confirmation** sync `DESIGN.md`, `.impeccable/design.json`, and `.impeccable/surfaces/resources-views-home-blade-php.md` to document the shipped system cleanly (`impeccable` `0` design-system drift advisories on `home.blade.php` / `app.css`), then re-run `npm run format:check`, `npm run build`, and `impeccable detect`.

