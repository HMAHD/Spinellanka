# Public Presentation and Map Capability Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` to implement this plan task-by-task. Do not commit, push, branch, or open a pull request unless the user separately asks.

**Goal:** Refine the existing Laravel public surfaces toward the client-approved image-led composition and ship a recognizable OpenStreetMap-backed route experience that remains truthful, private, and usable before a paid place/route API is configured.

**Architecture:** Increment A changes only Blade/CSS/browser presentation and remains independently mergeable. Increment B extends the existing provider-neutral location contracts, carries server-normalized Ride route data through current criteria/submission fields, and then enables a Vite-bundled Leaflet renderer with standard OpenStreetMap as the best-effort no-key base. No schema migration, client-authoritative pricing/routing, CDN runtime, or secret storage is added.

**Tech Stack:** Laravel 13, PHP 8.3-compatible syntax, Blade, Alpine/vanilla JavaScript, Tailwind CSS 4/project CSS, Vite 8, Leaflet 1.9.4, Pest.

**Spec:** `docs/superpowers/specs/2026-12-11-public-map-and-admin-redesign-design.md`

## Global Constraints

- Read `CLAUDE.md`, `PRODUCT.md`, `docs/ux/08-acceptance-and-signoff.md`, and the specification before editing.
- Query Graft before reading or searching application source.
- Run Modern Web Guidance before changing HTML, CSS, browser JavaScript, forms, accessibility, performance, or web-platform behavior; record the applied guides for handoff.
- Run Impeccable once, replace the public surface direction contract before visual edits, use Persuade mode, and finish with detector plus rendered review.
- Preserve service order: Ride, Rent, Airport Transfer, Airport Pickup.
- Preserve advance-only scheduling, exact-vehicle selection, Asia/Colombo authority, 15-minute holds, and pending-until-staff-confirmation behavior.
- Preserve automatic production exclusion of synthetic staging records.
- Use only approved local imagery and verified records. Root `index.html` is composition-only evidence and is never modified.
- Do not copy its remote URLs, content, prices, ratings, reviews, credentials, instant-confirmation behavior, flight tracking, CDN assets, CARTO tiles, or fake route geometry.
- Standard OpenStreetMap is a visibly attributed best-effort tile fallback, not a routing API or SLA.
- Active-Ride device coordinates stay browser-memory-only and never influence route inputs, viewport movement, tile loading, requests, logs, staff views, or persistence.
- API secrets remain deployment environment values. Filament reports readiness later but does not collect/store map secrets.
- Add no database migration and no mapping schema.
- Do not synchronize `DESIGN.md` or `.impeccable/design.json` until both public/map and admin phases pass rendered review and the user approves them.
- Preserve unrelated working-tree changes. Do not commit.

## Review Focus

1. **Manual free text with no provider result:** text itinerary and booking search continue using existing fallback/default duration; the map says unresolved rather than guessing.
2. **Route edits after preview:** add/remove/reorder/pin/return changes mark the preview stale; Search vehicles resolves again server-side and never trusts old/client metrics.
3. **Null route geometry:** known markers use dashed straight connectors labeled approximate; no code presents them as road-following, fastest, traffic-aware, or exact.
4. **Device-location privacy:** active Ride marker updates never pan/recenter/fit, request route data, or cause location-derived tile requests; disable/pagehide clears the watch.
5. **Tile/provider outage:** no script/tile/provider failure blocks fields, stop controls, validation, text itinerary, vehicle search, or exact-vehicle continuation.

---

## Increment A — Public Persuade Refinement

### Task 1: Replace the public surface direction contract

**Files:**
- Modify: `.impeccable/surfaces/resources-views-home-blade-php.md`
- Create: `.impeccable/surfaces/resources-views-services-show-blade-php.md`
- Create: `.impeccable/surfaces/resources-views-booking-route-map-blade-php.md`
- Reference only: `index.html`
- Reference only: `docs/designs/spinellanka-client-ui-review.html`

**Interfaces:**
- Consumes: the specification's public visual thesis and negative-transfer boundary.
- Produces: a Persuade-mode contract for homepage/service pages and a booking-map contract for Task 2/Task 7.

- [ ] **Step 1: Run the required design/web preflight**

Run Impeccable context once for the public target and Modern Web Guidance queries covering responsive image heroes, forms, dynamic list controls, maps/keyboard accessibility, reduced motion, LCP/CLS, and no-JS fallbacks. Do not edit before these complete.

- [ ] **Step 2: Replace the stale homepage brief**

Record these decisions exactly:

- full-width approved local-image hero with one solid translucent navy overlay;
- centered two-line-or-shorter heading and plain factual support;
- overlapping opaque booking launcher on desktop, normal-flow launcher on mobile;
- route-board composition, Spinel Navy/Ceylon Amber, Allo, no gradients/glass/emoji;
- image-first package/service rhythm and visually distinct truthful promotions;
- service order Ride, Rent, Airport Transfer, Airport Pickup;
- production data/media guards win over preserving layout density.

Remove the stale instruction that refuses glossy travel imagery/card grids.

- [ ] **Step 3: Add service and map surface briefs**

The service brief must put verified packages/promotions and direct booking action before the long process explanation. The map brief must distinguish public route pins from private device position, require a persistent text itinerary, and prohibit fake sample routes.

- [ ] **Step 4: Confirm no implementation artifact was changed**

Run: `git diff -- .impeccable/surfaces/`

Expected: only the three direction-contract files above.

### Task 2: Refine homepage, service pages, packages, and promotions

**Files:**
- Modify: `resources/views/home.blade.php`
- Modify: `resources/views/services/show.blade.php`
- Modify: `resources/views/partials/package-card.blade.php`
- Modify: `resources/views/partials/promotion-card.blade.php`
- Modify: `resources/css/app.css`
- Modify only if launcher/reveal behavior requires it: `resources/js/app.js`
- Test: `tests/Feature/PublicPagesTest.php`
- Test: `tests/Feature/Offers/ProductionSyntheticExclusionTest.php`
- Test: `tests/Feature/Offers/DealBookingHandoffTest.php`

**Interfaces:**
- Consumes: existing `$heroImage`, service/deal/promotion/fleet/driver/review collections and current production-synthetic guards.
- Produces: semantic hooks `data-marketplace-hero`, `data-booking-launcher`, `data-package-card`, and unchanged booking/deal URLs for later browser verification.

- [ ] **Step 1: Add failing public-structure assertions**

Extend `PublicPagesTest.php` with tests named:

- `homepage renders the marketplace hero and service order`
- `service inventory precedes process and cross sell`
- `public pages do not inherit unsupported reference claims`

Assert:

```php
$response->assertSee('data-marketplace-hero', escape: false)
    ->assertSee('data-booking-launcher', escape: false)
    ->assertSeeInOrder(['Ride', 'Rent', 'Airport Transfer', 'Airport Pickup'])
    ->assertDontSee('Instant Confirmation')
    ->assertDontSee('Live Flight Tracking');
```

For each service page, assert package/promotion headings appear before process/cross-sell when those verified collections exist. Keep existing production synthetic exclusion assertions unchanged.

- [ ] **Step 2: Run focused tests and confirm RED**

Run: `php artisan test tests/Feature/PublicPagesTest.php tests/Feature/Offers/ProductionSyntheticExclusionTest.php tests/Feature/Offers/DealBookingHandoffTest.php`

Expected: new semantic/ordering assertions fail before template changes; existing guard tests remain green.

- [ ] **Step 3: Recompose the homepage without changing its data sources**

In `home.blade.php`:

- replace the split hero with one approved responsive local-image field and solid navy overlay;
- retain the current factual headline/copy unless shortening is required for two-line fit;
- place the existing launcher across the lower hero edge on desktop and below it on mobile;
- keep service order and existing prefill/sanitization behavior;
- preserve all data/media/synthetic conditions around packages, promotions, fleet, chauffeurs, and reviews;
- vary section composition rather than turning every collection into one repeated card grid.

Do not add new claims or records.

- [ ] **Step 4: Recompose service pages**

In `services/show.blade.php`:

- use an image-led banner with service mode, exact-vehicle rule, pending status, and direct action;
- place verified package/promotion inventory before the detailed process block;
- keep missing inventory absent;
- keep process truth, exact-vehicle, hold, schedule, and confirmation copy intact;
- keep a clear insertion point in the document order for Task 6, but do not render an empty placeholder or fake sample map in Increment A.

- [ ] **Step 5: Strengthen truthful card hierarchy**

In the package/promotion partials and CSS:

- enlarge local image crop and make title/service/demo/promotion hierarchy legible over/adjacent to it;
- keep origin/destination/duration/passenger/luggage/driver facts only when present;
- show verified promotion percentage/fixed value and rules prominently;
- when no verified price exists, keep “pricing verified after travel-date search” rather than inventing list/sale/savings values;
- preserve Details and Start request behavior and dialog payloads.

- [ ] **Step 6: Implement responsive/accessibility states**

At CSS level:

- one stable page frame and no full-page horizontal overflow at 320px;
- launcher in normal flow below 768px;
- 44×44px controls, visible focus, full text contrast, reduced-motion reveal disable;
- explicit image dimensions/crops and hero LCP priority; below-fold images stay lazy;
- no gradient, backdrop blur, glass, emoji icon, or tiny uppercase tracking.

- [ ] **Step 7: Run focused tests and formatting**

Run:

```sh
php artisan test tests/Feature/PublicPagesTest.php tests/Feature/Offers/ProductionSyntheticExclusionTest.php tests/Feature/Offers/DealBookingHandoffTest.php
npm run format:check
npm run build
```

Expected: all focused tests pass; Vite build exits 0.

- [ ] **Step 8: Prove Increment A is independently usable**

Launch the app with the repository's supported local path. Inspect homepage and all four service pages at 1440, 390, and 320px with JavaScript on/off and reduced motion. Confirm booking links and launcher prefills still reach existing forms. Record screenshots and defects; fix only Increment A defects before proceeding.

---

## Increment B — Server-Authoritative Map Capability

### Task 3: Extend route estimates for ordered waypoints and optional geometry

**Files:**
- Modify: `app/Domain/Location/Contracts/RouteEstimateContract.php`
- Modify: `app/Domain/Location/DTOs/RouteEstimateResult.php`
- Modify: `app/Domain/Location/Services/GoogleMapsRouteEstimateService.php`
- Modify: `app/Domain/Location/Services/NullRouteEstimateService.php`
- Test: `tests/Feature/Location/GoogleMapsAdaptersTest.php`
- Create: `tests/Unit/Domain/Location/NullRouteEstimateServiceTest.php`

**Interfaces:**
- Produces:

```php
public function estimateRoute(
    LocationCoordinate $origin,
    LocationCoordinate $destination,
    array $waypoints = [],
): ?RouteEstimateResult;
```

`$waypoints` is an ordered `array<int, LocationCoordinate>`.

```php
public function __construct(
    public readonly float $distanceKm,
    public readonly float $durationMinutes,
    public readonly array $metadata = [],
    public readonly ?string $encodedPolyline = null,
) {}
```

- Preserves: every existing two-argument call.

- [ ] **Step 1: Add failing Google waypoint/geometry/cache tests**

Extend `GoogleMapsAdaptersTest.php` to assert:

- ordered waypoints become ordered Routes API intermediates;
- field mask includes encoded polyline plus distance/duration;
- returned encoded geometry populates `encodedPolyline`;
- same endpoints with different waypoint order produce different cache requests/keys;
- provider failure still returns `null` and redacts key/context as today.

- [ ] **Step 2: Add failing Null multi-leg test**

Create `NullRouteEstimateServiceTest.php` asserting a three-point journey sums both legs, metadata remains `haversine_approximation`, and `encodedPolyline` is `null`.

- [ ] **Step 3: Run tests and confirm RED**

Run: `php artisan test tests/Feature/Location/GoogleMapsAdaptersTest.php tests/Unit/Domain/Location/NullRouteEstimateServiceTest.php`

Expected: failures show missing waypoint argument/geometry behavior.

- [ ] **Step 4: Implement the minimal backward-compatible contract**

Update the interface/result exactly as declared. In Google Routes:

- add ordered `intermediates` only when non-empty;
- request `routes.distanceMeters,routes.duration,routes.polyline.encodedPolyline`;
- include origin, ordered waypoints, and destination in the cache key;
- parse only the selected route's distance, duration, and encoded polyline.

In Null routing, iterate the ordered point sequence, sum the existing approximation per leg, and return no geometry.

- [ ] **Step 5: Run focused and existing caller tests**

Run:

```sh
php artisan test tests/Feature/Location/GoogleMapsAdaptersTest.php tests/Unit/Domain/Location/NullRouteEstimateServiceTest.php
php artisan test tests/Feature/Booking/AirportPickupWebFlowTest.php tests/Feature/Booking/AirportTransferWebFlowTest.php
```

Expected: all pass; no existing two-point caller changes are required beyond interface conformance.

### Task 4: Normalize route points and carry Ride route authority into existing persistence

**Files:**
- Create: `app/Domain/Location/DTOs/RoutePreviewResult.php`
- Create: `app/Domain/Location/Services/RoutePreviewService.php`
- Modify: `app/Domain/Booking/DTOs/RideCriteria.php`
- Modify: `app/Http/Controllers/RideBookingController.php`
- Modify: `app/Domain/Booking/Services/BookingSubmissionService.php`
- Modify: `app/Models/Booking.php`
- Test: `tests/Feature/Booking/RideWebFlowTest.php`
- Test: `tests/Feature/Booking/BookingSubmissionServiceTest.php`
- Create: `tests/Unit/Domain/Location/RoutePreviewServiceTest.php`

**Interfaces:**
- `RoutePreviewService` consumes the unchanged `PlaceSearchContract` and extended `RouteEstimateContract`.
- Produces:

```php
/**
 * @param array<int, array{
 *   label: string,
 *   place_id?: ?string,
 *   latitude?: ?float,
 *   longitude?: ?float
 * }> $points
 */
public function resolve(array $points, bool $returnToOrigin = false): RoutePreviewResult;

/** @param array<int, array<string, mixed>> $points */
public function fingerprint(array $points, bool $returnToOrigin = false): string;
```

`RoutePreviewResult` contains `state` (`ready|approximate|partial|unavailable`), normalized ordered points, optional outbound/return `RouteEstimateResult`, unresolved indexes, and the fingerprint. It exposes `toSessionArray()`/`fromSessionArray()`, presentation-safe `toResponseArray()`, and `toPersistenceArray()` for the versioned provider/approximation/outbound/return geometry envelope; none contains raw provider payloads.

Append `public readonly ?array $routeMapData = null` to `RideCriteria` so the server-produced persistence envelope travels with the existing coordinates and metrics without breaking current callers.

- [ ] **Step 1: Write failing resolver tests**

Cover:

- resolution priority: explicit coordinate pair → valid place ID → exact known-label match;
- partial state for ambiguous/unresolved manual text;
- ordered waypoint preservation;
- reverse return order `destination → reversed stops → origin` with a separate route estimate;
- Null result state `approximate` and absent encoded geometry;
- stable fingerprint for equivalent normalized input and different fingerprint after label/place/pin/order/return change;
- invalid coordinate pairs are rejected before the service.

- [ ] **Step 2: Run resolver tests and confirm RED**

Run: `php artisan test tests/Unit/Domain/Location/RoutePreviewServiceTest.php`

Expected: fail because DTO/service do not exist.

- [ ] **Step 3: Implement the focused resolver**

Keep `PlaceSearchContract` unchanged. Select a search result only on exact normalized label match; never silently use an ambiguous first result. Build one outbound estimate when all points resolve; build one separate reverse estimate when requested. Null routing produces resolved markers/metrics but no geometry. Build the fingerprint with SHA-256 over canonical JSON containing ordered trimmed labels, nullable place IDs, coordinates rounded to six decimal places, and the return boolean; exclude waiting minutes because they do not alter route geometry.

- [ ] **Step 4: Add failing Ride criteria/session tests**

In `RideWebFlowTest.php`, post Ride criteria with `origin_place_id`, `origin_latitude`, `origin_longitude`, `stops.*.place_id`, `stops.*.latitude`, `stops.*.longitude`, `destination_place_id`, `destination_latitude`, `destination_longitude`, and return state. Assert:

- a matching session preview populates existing `RideCriteria` origin/destination/stop coordinates and outbound/return metrics;
- stale/missing fingerprint invokes server resolution instead of accepting client distance/duration/geometry;
- provider failure preserves free-text criteria with null normalized route values and current default duration behavior;
- return route uses reverse order.

- [ ] **Step 5: Wire Ride search to the resolver**

Inject `RoutePreviewService` into `RideBookingController`. Extend validation with the exact optional place-ID/paired-coordinate fields from Step 4 (IDs max 255; global latitude/longitude ranges; each coordinate pair must be complete). Build the route-affecting point list from validated form fields, compare its fingerprint with the latest `ride_route_preview` session entry, and resolve once on mismatch. Never accept posted provider/metric/geometry fields. Populate the existing `RideCriteria` and `RideStopData` coordinate/metric properties, cast provider duration minutes to the DTO's required integer, retain distance as float, and set `routeMapData` only from `RoutePreviewResult::toPersistenceArray()`; waiting minutes remain form-authoritative and do not invalidate geometry.

- [ ] **Step 6: Add failing submission/hash tests**

In `BookingSubmissionServiceTest.php`, submit normalized Ride criteria and assert existing columns receive:

- origin/destination latitude/longitude;
- ordered stop latitude/longitude;
- outbound/return distance and duration;
- versioned `route_map_data` from `RideCriteria::$routeMapData` with provider, approximation state, and optional outbound/return encoded polyline;
- immutable request hash changes when normalized coordinates, stop order, route metrics, or route-map envelope change;
- immediately after submission, stored `request_hash` equals `$booking->computeRequestHash()`, so confirmation-time integrity does not reject an unchanged request.

Also assert manual booking remains valid with `route_map_data === null`.

- [ ] **Step 7: Persist through existing fields only**

Modify `submitRide()` to persist `RideCriteria::$routeMapData` instead of the hard-coded null only for resolved customer Ride criteria. Update the initial submission hash payload and `Booking::computeRequestHash()` together with the identical ordered origin/destination coordinates, stop order/coordinates, route metrics, and route-map envelope. Do not store raw provider responses. Do not add columns or migrations.

- [ ] **Step 8: Run Ride/domain regression tests**

Run:

```sh
php artisan test tests/Unit/Domain/Location/RoutePreviewServiceTest.php
php artisan test tests/Feature/Booking/RideWebFlowTest.php tests/Feature/Booking/BookingSubmissionServiceTest.php tests/Feature/Booking/ManualRideBookingTest.php tests/Feature/Booking/RideTwoLegHoldTest.php
```

Expected: all pass.

### Task 5: Add bounded search/preview HTTP and OSM runtime configuration

**Files:**
- Create: `app/Http/Controllers/LocationSearchController.php`
- Create: `app/Http/Controllers/RoutePreviewController.php`
- Modify: `routes/web.php`
- Modify: `config/services.php`
- Modify: `.env.example`
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `app/Domain/Operations/Services/ProviderReadinessService.php`
- Create: `tests/Feature/Location/RoutePreviewWebTest.php`
- Modify: `tests/Feature/Configuration/ConfigurationTransferTest.php`
- Modify if current public CSP exists: its existing security-header middleware/test only

**Interfaces:**
- `POST route('location.search')`, middleware `throttle:location-search`, named limit `30/minute` keyed by `location-search:<ip>`.
- `POST route('route.preview')`, middleware `throttle:route-preview`, named limit `10/minute` keyed by `route-preview:<ip>`.
- `services.map_tiles`: `provider`, `url`, `attribution`, `max_zoom`.
- Location search success JSON:

```json
{"results":[{"place_id":"colombo_fort","formatted_address":"Colombo Fort, Sri Lanka","main_text":"Colombo Fort","secondary_text":"Western Province","latitude":6.9344,"longitude":79.8428}]}
```

- Route preview success/degraded JSON:

```json
{
  "state":"ready|approximate|partial|unavailable",
  "fingerprint":"sha256",
  "points":[{"label":"Colombo Fort","place_id":"colombo_fort","latitude":6.9344,"longitude":79.8428,"resolved":true}],
  "unresolved_indexes":[],
  "outbound":{"distance_km":120.5,"duration_minutes":180,"encoded_polyline":null,"provider":"haversine_approximation","approximate":true},
  "return":null
}
```

Validation returns 422, named limiter exhaustion returns 429, and provider failure remains HTTP 200 with `state: unavailable` so the form degrades without becoming an HTTP error.

- [ ] **Step 1: Write failing endpoint/config tests**

Assert location search:

- rejects GET, <3 chars, >200 chars, unexpected fields;
- returns at most six presentation-safe results;
- retains manual-text usability on empty/provider failure;
- never includes raw provider data/key.

Assert route preview:

- accepts only existing service values and 2–12 Ride points;
- accepts `return_to_origin` only for Ride and never infers a Rent driving route;
- rejects unpaired/out-of-range coordinates and unexpected device/contact/token fields;
- returns only specified states/fields;
- stores latest Ride result in session with fingerprint but writes no database record;
- throttles independently from booking search/submission.

Assert tile config defaults to standard OSM, the rendered map status includes a factual viewed-area/IP tile-host notice plus linked attribution, and Provider Readiness reports separate **Map tiles** and **Maps & Routes** rows.

- [ ] **Step 2: Run endpoint tests and confirm RED**

Run: `php artisan test tests/Feature/Location/RoutePreviewWebTest.php tests/Feature/Configuration/ConfigurationTransferTest.php`

Expected: routes/controllers/config/readiness assertions fail.

- [ ] **Step 3: Implement thin controllers and routes**

Controllers validate, delegate, and shape JSON only. `LocationSearchController` uses `PlaceSearchContract`; `RoutePreviewController` uses `RoutePreviewService`, stores only the latest Ride session array, and returns `toResponseArray()`. In `AppServiceProvider::boot()`, register the exact named per-IP limits from the Interfaces block with distinct key prefixes, then attach those names to the POST routes inside the normal web/CSRF stack. Do not reuse the booking-search/submission mutation limiter.

- [ ] **Step 4: Add runtime tile defaults**

Add:

```text
MAP_TILES_PROVIDER=osm_standard
MAP_TILES_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
MAP_TILES_ATTRIBUTION="© <a href='https://www.openstreetmap.org/copyright'>OpenStreetMap contributors</a>"
MAP_TILES_MAX_ZOOM=19
```

`provider=none` emits no tile URL. `provider=custom` requires non-empty URL/attribution. Never use `VITE_*` for deployment tile config.

- [ ] **Step 5: Extend non-secret readiness**

Add a separate Map tiles result:

- OSM: `Best-effort Fallback (No SLA)`;
- custom complete: `Configured`;
- none/invalid: `Disabled`.

Keep API key presence in the existing Maps & Routes row; never expose the key value.

- [ ] **Step 6: Preserve CSP narrowly if applicable**

If a current public CSP exists, add only the validated tile origin to `img-src` and test that no wildcard/other directive changes. If none exists, do not create one in this task.

- [ ] **Step 7: Run focused tests**

Run: `php artisan test tests/Feature/Location/RoutePreviewWebTest.php tests/Feature/Configuration/ConfigurationTransferTest.php tests/Feature/Infrastructure/SecretIsolationTest.php`

Expected: all pass.

### Task 6: Build the shared Leaflet map and explicit route controls

**Files:**
- Modify: `package.json`
- Modify: `package-lock.json`
- Create: `resources/js/booking-route-map.js`
- Modify: `resources/js/app.js`
- Replace: `resources/views/partials/booking-schematic-map.blade.php` with `resources/views/partials/booking-route-map.blade.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/booking/ride/create.blade.php`
- Modify: `resources/views/booking/airport-pickup/create.blade.php`
- Modify: `resources/views/booking/airport-transfer/create.blade.php`
- Modify: `resources/views/booking/rent/create.blade.php`
- Modify: `resources/views/booking/status.blade.php`
- Modify: `resources/views/services/show.blade.php`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/PublicPagesTest.php`
- Modify: `tests/Feature/Booking/RidePrivacyTest.php`
- Test: all four booking web-flow tests

**Interfaces:**
- Each map root uses `data-booking-route-map` and JSON data attributes/scripts for non-secret tile config and initial itinerary.
- Ride point rows expose hidden `place_id`, `latitude`, and `longitude` fields plus `data-route-point`.
- Browser code exports no global and auto-initializes only when a map root exists.

- [ ] **Step 1: Install one build-only dependency**

Run: `npm install --save-dev leaflet@1.9.4`

Expected: only `package.json`/`package-lock.json` dependency state changes; no CDN import.

- [ ] **Step 2: Add failing rendered-surface/privacy assertions**

Assert:

- all four criteria pages contain `data-booking-route-map` and an ordered text itinerary;
- Ride contains Preview route, suggestion/pin controls, and no hidden device-coordinate field;
- service pages contain a base-map stage but no hard-coded sample route;
- active-Ride status retains explicit enable/disable location controls;
- production pages retain synthetic exclusions.

- [ ] **Step 3: Create the shared partial**

The partial renders:

- title/subtitle/status/live region;
- map canvas with accessible name and non-map skip link;
- explicit Preview route button where inputs exist;
- ordered `<ol>` itinerary always present;
- provider/approximation/attribution status and a concise factual notice that the external tile host receives browser IP, Referer, and requested viewed-area tile coordinates;
- no-JS copy explaining that typed itinerary and booking remain available.

Do not render a fake route on service landing pages. Airport landing markers use only existing verified airport coordinates. Rent shows pickup/return points but never invents a self-drive itinerary.

Make the layout meta policy overridable with `@yield('referrer_policy', 'no-referrer')`. Every map-bearing public/booking/status page sets `@section('referrer_policy', 'origin')`, so OSM receives only the application origin—not private status tokens, itinerary paths, or query values.

- [ ] **Step 4: Implement the isolated browser module**

In `app.js`, check for `[data-booking-route-map]` and only then call `import('./booking-route-map.js')`. The dynamically loaded module exports one initializer and no browser global; it imports Leaflet JS/CSS so non-map pages never request the Leaflet chunk. In `booking-route-map.js`:

- import Leaflet JS/CSS through Vite;
- initialize only matching roots;
- add OSM/custom layer from server-rendered non-secret config;
- initialize no-point landing stages at Sri Lanka overview `[7.8731, 80.7718]`, zoom 7, without any route line or travel-time claim;
- use CSS/`divIcon` markers so no CDN/default marker image path exists;
- call location search after 350ms and 3 chars, abort superseded requests, show max six options;
- support keyboard suggestion choice and clear manual-text fallback; selecting a suggestion stores only its `place_id` and label, never copies suggestion coordinates into pin fields;
- set/clear latitude/longitude only after explicit point-row pin mode; setting a pin clears any stale place ID so the explicit pin is authoritative;
- mark preview stale on label/ID/pin/order/return changes;
- call route preview only from the explicit Preview route control; let Search vehicles submit normally so `RideBookingController::search()` reuses the session preview or resolves once server-side;
- call same-origin POST endpoints with the layout's CSRF token and `Accept: application/json`; never put route labels, coordinates, or tokens in URLs/localStorage/sessionStorage;
- decode provider polyline, otherwise draw dashed straight connectors only for resolved points;
- fit resolved route/markers with animation disabled under reduced motion;
- keep text itinerary/status synchronized and never block submit on fetch/tile error.

Reuse the existing form `input`/`change` listeners and `#stops-container` MutationObserver rather than inventing stop events or a second stop model. On row creation/reindex, create and reindex `place_id`, `latitude`, and `longitude` hidden inputs beside `location_text`; clear all three whenever the visible label is manually edited.

- [ ] **Step 5: Integrate all booking surfaces**

Replace schematic includes with the shared partial. Preserve all current visible input names, validation errors, no-JS stop actions, hold flow, and service-specific conditions. For Ride, add only the hidden fields `origin_place_id`, `origin_latitude`, `origin_longitude`, `stops.*.place_id`, `stops.*.latitude`, `stops.*.longitude`, `destination_place_id`, `destination_latitude`, and `destination_longitude`; never add metric/provider/geometry/device-location fields.

- [ ] **Step 6: Harden active-Ride device privacy**

Keep location only on the active private Ride status page. Add enable/disable controls; use `watchPosition`, then `clearWatch` on disable and `pagehide`. Update `RidePrivacyTest.php`: replace its obsolete blanket prohibition on `watchPosition` with assertions that both `app.js` and `booking-route-map.js` are scanned, `watchPosition` is paired with `clearWatch`/disable/`pagehide`, and the dedicated device handler contains no fetch/XHR/beacon, storage, hidden-field write, route-preview call, tile-layer mutation, `setView`, `panTo`, `flyTo`, or `fitBounds`. Marker updates keep the loaded viewport fixed; if outside bounds, update local text only.

- [ ] **Step 7: Style the map as a primary stage**

Desktop map height: 480–560px beside the form. Mobile height: 300–360px below route fields. Keep itinerary/status visible, controls 44×44px, focus clear, and page overflow absent. On tile failure/provider none, replace the canvas with an explicit **Base map unavailable** state and the full itinerary; do not draw invented offline geography or collapse the card.

- [ ] **Step 8: Run focused automated checks**

Run:

```sh
php artisan test tests/Feature/PublicPagesTest.php tests/Feature/Booking/RidePrivacyTest.php
php artisan test tests/Feature/Booking/RideWebFlowTest.php tests/Feature/Booking/AirportPickupWebFlowTest.php tests/Feature/Booking/AirportTransferWebFlowTest.php tests/Feature/Booking/RentWebFlowTest.php
npm run format:check
npm run build
```

Expected: all pass; compiled output includes local Leaflet assets.

### Task 7: Render and exercise the complete public/map increment

**Files:**
- Modify only defects found in Tasks 2–6 files.
- Do not modify: `DESIGN.md`, `.impeccable/design.json`, root `index.html`.

**Interfaces:**
- Consumes: complete Increment A/B implementation.
- Produces: screenshot/evidence set and a defect-free rendered acceptance run.

- [ ] **Step 1: Launch with a disposable local database and authorized local data path**

Use existing fixture/seed commands and no production credentials. Do not materialize or print secrets. Do not kill an unrelated server; select a free port.

- [ ] **Step 2: Inspect public presentation**

At 1440, 768, 390, and 320px inspect homepage, all service pages, package/promotion cards, launcher, all criteria pages, and exact-vehicle continuation. Verify JavaScript on/off, keyboard, popover/select, focus, reduced motion, and 200% zoom. Confirm a non-map page does not request the Leaflet chunk.

- [ ] **Step 3: Exercise map states**

Cover:

- OSM fallback with visible linked attribution and an origin-only Referer containing no booking token, itinerary path, query value, or route data;
- custom/none configuration;
- known place and unresolved manual text;
- suggestion selection;
- set/clear explicit pin;
- add/remove/reorder 10 Ride stops;
- outbound and reverse return;
- stale preview then explicit refresh;
- provider 4xx/5xx/timeout;
- tile failure;
- no-JS form submission;
- no horizontal overflow/console error.

- [ ] **Step 4: Prove device-location non-disclosure**

On active Ride, stub geolocation and inspect browser network. Enable/update/disable location. Pass only if viewport stays fixed and no request URL/body/tile delta encodes or derives from device coordinates.

- [ ] **Step 5: Run Impeccable and design-taste review**

Run the Impeccable detector and design-taste inspector at required widths. Resolve blocking findings in scope; do not add broad suppression. Record the applied Modern Web guides in the handoff.

### Task 8: Run repository gates and stop at approval boundary

**Files:**
- No planned code changes; fix only failures caused by this plan.

- [ ] **Step 1: Run focused final suite**

Run all test files changed/created in this plan plus:

```sh
php artisan test tests/Feature/Offers/ProductionSyntheticExclusionTest.php tests/Feature/Booking/LauncherPrefillHandoffTest.php tests/Feature/Booking/HoldReleaseWebFlowTest.php
```

Expected: 0 failures.

- [ ] **Step 2: Run full required gates**

```sh
./scripts/check-environment
composer validate --strict
composer verify
npm run format:check
npm run build
composer audit --locked
npm audit --omit=dev
```

Report each command independently. If unchanged `composer verify` still exhausts PHP's 128MB limit, report it as failed and separately run `php -d memory_limit=512M ./vendor/bin/pest`; never claim the Composer command passed. Report pre-existing locked Composer advisories separately and do not broaden dependency scope to fix them.

- [ ] **Step 3: Hand off for rendered approval**

Report:

- changed files and why;
- OSM best-effort/no-SLA boundary and how a custom provider is configured later;
- proof that provider failure/no JS remains usable;
- device-location network proof;
- test/build/audit outcomes and known baselines;
- screenshot paths/routes inspected;
- applied Modern Web Guidance.

Stop. Do not update `DESIGN.md` or `.impeccable/design.json`, commit, push, or begin admin work unless the user asks the same fresh agent to continue with the separate admin plan.
