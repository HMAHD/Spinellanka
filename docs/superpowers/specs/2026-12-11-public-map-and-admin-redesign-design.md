# Public Map Refinement and Filament Operations Redesign

**Date:** 2026-12-11  
**Status:** EGM-reviewed, decision-complete design for implementation handoff  
**Authority:** `PRODUCT.md`, `docs/ux/08-acceptance-and-signoff.md`, and client feedback recorded on 2026-12-10. Client-approved changes in the acceptance/sign-off document win any conflict.

## 1. Intent

Spinellanka's implemented Laravel experience is functionally complete, but the client still does not recognize the route graphic as a map and expects the public presentation to carry more of the image-rich visual hierarchy they approved in root `index.html`. The operational backend is extensive, but the Filament panel still looks and behaves mostly like a default resource browser rather than a compact transport operations workspace.

This phase has three independently mergeable outcomes, delivered through two implementation plans:

1. **Public presentation:** tune the existing public Laravel surfaces toward the client-liked composition of root `index.html` without importing its remote assets, mock lifecycle, hard-coded prices, or unsupported claims.
2. **Map capability:** make the geographic route experience unmistakable, use an attributed OpenStreetMap base as the no-key fallback, and carry server-authoritative Ride route inputs through the existing criteria and submission lifecycle.
3. **Admin operations:** turn the existing Filament 5 panel into a precise, responsive Operate-mode command center while preserving every domain rule, permission, MFA, reauthentication, audit, and security boundary.

The work refines presentation and completes the existing provider-neutral location seam. It does not replace the booking, pricing, availability, hold, proposal, payment, messaging, or audit engines.

## 2. Verified current state

### 2.1 Why the current map is missed

- `resources/views/partials/booking-schematic-map.blade.php` renders a 360×120 SVG with a dotted curve and generic Start/Destination nodes.
- `resources/css/app.css` styles it as a normal white sidebar card; it has no geographic base layer, pan/zoom controls, place markers, or route bounds.
- It appears only inside criteria-form sidebars for the four booking flows. `resources/views/services/show.blade.php` has no map stage.
- Ride JavaScript updates the text list and schematic nodes, but the result still reads as an itinerary diagram.
- Root `index.html` uses a 520px Leaflet canvas, geographic tiles, markers, route bounds, and a floating route summary. It is visually obvious, but it also uses CDN runtime assets, CARTO tiles, hard-coded coordinates, and a hand-drawn curve presented as a route. Those implementation details are not production authority.

The user did not overlook a normal geographic map. The shipped experience calls a small schematic a map, so the feedback is valid.

### 2.2 Public presentation gap

The production public site already has approved local imagery, image-led package cards, offers, fleet, chauffeurs, reviews, and Allo typography. The remaining mismatch is compositional:

- The homepage hero is a split text/image panel rather than the client-liked full-image navy-overlay stage.
- The launcher sits inside the hero flow instead of reading as a floating booking hub.
- Service pages use a restrained two-column hero and place process explanation before the strongest visual inventory.
- Package cards are truthful and usable, but their route title, promotion value, service facts, and action hierarchy do not carry the same immediate visual density as the reference.
- The current Impeccable public surface brief still says to refuse glossy travel imagery and card grids; that direction is superseded by the client's later approval of image-rich marketplace presentation.

### 2.3 Admin gap

The repository contains 25 application-owned admin routes and mature resources for bookings, calendar, schedule blocks, handovers, incidents, payments, messages, vehicles, drivers, extras, deals, promotions, reviews, pricing, rent policy, privacy, audit, configuration, and staff.

The shell does not expose that capability well:

- `AdminPanelProvider` configures one Amber primary color, a collapsible sidebar, default dashboard, and `AccountWidget`; there is no custom theme, logo treatment, ordered navigation definition, or operations dashboard.
- Booking management exposes four manual-booking header actions and fifteen row actions in one large resource.
- `BookingResource::getRelations()` registers proposals, payment transactions, financial documents, and message deliveries, but `getPages()` registers only the index route. There is no booking view/edit route on which those relation managers can render.
- Most tables expose many columns with little responsive/toggleable configuration. Only a small subset uses hidden-by-default columns.
- `OperationsCalendar` defaults to a seven-column month grid and includes its styling inline. Agenda exists, but the month/week surface is not designed for a 390px viewport.
- Configuration management is secure and functional but visually plain. Its rollback, permission, reauthentication, and synthetic-state safeguards must not change.

An authenticated rendered admin audit could not be performed in the current planning session because the harness denied disposable credential materialization. The code, routes, views, tests, and framework configuration were audited. Implementation must include an authenticated desktop/mobile render using an existing disposable local owner account; it must never use production credentials.

## 3. Goals and measurable success

### 3.1 Public presentation + Map

- A traveler can identify a geographic route map without scrolling or interpreting a diagram.
- Ride origin, up to 10 ordered stops, destination, and optional reverse return route produce one server-authoritative route calculation after the traveler explicitly chooses **Preview route** or **Search vehicles**; Preview displays it in place, while Search carries it into availability/pricing.
- Each Ride point supports a typed label, a provider suggestion when available, and an optional traveler-placed map pin. A map pin is explicit journey input and is distinct from device location.
- Airport Pickup, Airport Transfer, and Rent reuse the same visible map shell with service-specific labels and points; their existing controller rules remain authoritative.
- The map has an attributed OpenStreetMap base by default, place markers, route bounds, clear provider/approximation status, and an adjacent text itinerary. When no route API is configured, known coordinates use dashed straight connectors explicitly labeled approximate; unknown free text remains visible but unresolved.
- Provider, tile, or script failure never blocks criteria entry or submission. No-JS continues through the current free-text and default-duration/custom-quote path.
- Active-Ride device location remains explicit opt-in, browser-memory-only, and never enters route inputs, preview requests, tile-derived recentering, form fields, logs, sessions, staff views, or persistence.
- The first homepage viewport reads as a full-image transport marketplace hero with a compact overlapping launcher.
- Package, promotion, destination, fleet, and service compositions carry the density and hierarchy of root `index.html` while using only approved local assets and verified records.
- At 320, 390, 768, and 1440 widths there is no horizontal page overflow, clipped action, hidden itinerary, or touch target below 44×44px.
- Keyboard, no-JS, provider-disabled, tile-failure, validation-error, 200% zoom, and reduced-motion states remain usable.

### 3.2 Admin

- The first authenticated screen answers: what needs attention now, what is scheduled next, which vehicles/drivers are constrained, and whether critical providers are ready.
- It remains a compact operations dashboard, not an analytics product. There are no vanity charts or invented metrics.
- Navigation order reflects staff workflow rather than resource discovery order.
- Booking rows lead to a real booking detail page with the existing proposals, payments, documents, and delivery relation managers visible to authorized staff.
- High-frequency actions stay obvious; secondary and consequential actions are grouped without changing authorization, confirmation, reauthentication, or service calls.
- Priority tables are usable at 390px through responsive column priority, toggleable detail, wrapping, and action grouping.
- Calendar month/week remains available on desktop; day/agenda is clear on mobile, and narrow screens do not compress seven days into unreadable cells.
- Owner-only configuration, provider readiness, audit, privacy, and staff controls remain hidden from unauthorized staff.
- Existing MFA outside local, `EnsureActiveStaff`, `StaffSecurityHeaders`, CSRF, session revocation, audit trails, and permission checks remain unchanged and tested.

## 4. Non-goals and anti-goals

- No live dispatch, live vehicle tracking, automatic flight tracking, instant confirmation, or customer account system.
- No change to exact-vehicle selection, 15-minute hold ownership, Asia/Colombo authority, or pending-until-staff-confirmation behavior.
- No new pricing, availability, promotion, review, payment, or booking lifecycle engine in JavaScript.
- No public display of unavailable fleet facts, prices, reviews, licences, insurance, support details, or imagery.
- No remote Unsplash assets, emoji interface icons, CDN JavaScript, glassmorphism, decorative gradients, fake urgency, fake ratings, fake savings, or fake route precision.
- No custom admin application beside Filament and no replacement of Filament resource conventions.
- No database migration or data rewrite.
- No advanced analytics dashboard.
- No production credentials, secrets, or environment files in Git. Configuration Management reports map/provider readiness but does not collect or persist API keys; deployment owners continue to supply secrets through the environment.
- No modification of root `index.html`; it remains a visual reference only.
- No synchronization of `DESIGN.md` or `.impeccable/design.json` until both tracks have passed rendered review and the user explicitly approves the shipped system.

## 5. Approaches considered

### 5.1 Minimal cosmetic patch — rejected

Enlarge the existing SVG, add a Sri Lanka silhouette, tune public CSS, and recolor Filament. This is low effort but fails the central request: the route remains a schematic, booking points cannot be geographically verified, relation managers remain unreachable, and the dashboard remains operationally empty.

### 5.2 Full replacement — rejected

Build a custom admin application and use a browser-side vendor map SDK directly. This offers maximum control but duplicates Filament, authorization, and operational workflows; creates a second security surface; exposes provider concerns to the browser; and discards mature domain services.

### 5.3 Chosen: native refinement with provider-gated geographic enhancement

- Keep Blade, Alpine/vanilla JavaScript, Vite, domain services, and Filament.
- Bundle Leaflet locally through Vite; never load runtime JavaScript or CSS from a CDN.
- Use standard OpenStreetMap raster tiles as the attributed no-key base-map fallback the user requested. Treat it as a best-effort display service, not a routing API or an SLA. Permit a deployment-time custom tile endpoint later without changing templates.
- Keep `PlaceSearchContract` unchanged. Extend `RouteEstimateContract` only with an optional ordered waypoint list and extend `RouteEstimateResult` with optional encoded geometry.
- Add one bounded location-search endpoint and one explicit route-preview endpoint. A small Ride route-resolution service reuses the current Google/Null adapters, caches only the latest session preview by an immutable input fingerprint, and supplies normalized coordinates/metrics to the existing `RideCriteria` when **Search vehicles** runs.
- Persist only normalized coordinates, metrics, provider/approximation status, and encoded route geometry through fields that already exist. Add no mapping schema and no client-authoritative route model.
- Use Filament's official custom theme, widgets, navigation groups, responsive tables, action groups, and record pages. Add no admin UI plugin.

This is the smallest approach that supplies a visible map before a paid API is configured, preserves the server as booking authority, and fixes the operational admin gap without replacing established systems.

## 6. Architecture

### 6.1 Server-authoritative Ride route flow

```text
Typed labels / selected place IDs / explicit route pins / ordered stops
                              |
          +-------------------+--------------------+
          |                                        |
  POST location-search                    explicit Preview route
  (>=3 chars, bounded)                      or Search vehicles
          |                                        |
PlaceSearchContract                    RoutePreviewService
          |                              |                   |
 Google / known places             PlaceSearchContract  RouteEstimateContract
                                           |                   |
                                     Google / known      Google / Null estimate
                                           +---------+---------+
                                                     |
                           normalized result + input fingerprint
                              |                              |
                       preview JSON             latest result in session
                              |                              |
                  Vite-bundled Leaflet          RideBookingController
                              |                              |
                  OSM/custom tile base          existing RideCriteria
                  + text itinerary              availability / pricing
                                                             |
                                                  BookingSubmissionService
                                                             |
                                   existing Ride detail/stop/map-data fields
```

The preview has no direct permanent-write edge. The latest normalized result is held in the current session only so `RideBookingController::search()` can reuse it when its SHA-256 fingerprint exactly matches the posted labels, selected place IDs, explicit route pins, stop order, and return flag. A mismatch or missing preview triggers one server resolution during **Search vehicles**. Client-supplied distance, duration, provider, geometry, and approximation flags are ignored.

For a return Ride, the accepted form means an exact reverse itinerary: outbound destination → outbound stops in reverse order → outbound origin. The provider estimates that direction separately because duration/geometry may differ. A different return route remains a staff-reviewed custom request rather than an inferred field set.

### 6.2 Location-search endpoint

Add POST `location-search` with normal CSRF protection and a limiter separate from booking-submit mutation limits.

Request:

```json
{"query": "Colombo Fo"}
```

Rules:

- Trimmed UTF-8 query, 3–200 characters.
- Debounce at 350ms, cancel superseded browser requests, return at most 6 results, and reuse the adapter's cache.
- Response exposes only provider-neutral presentation fields already represented by `PlaceSearchResult`: opaque place ID, label/name, region, and coordinates when available.
- No raw provider payload, API key, contact, traveler, token, or device-position data.
- A suggestion is optional. Manual free text remains valid when the endpoint is unavailable or no result is selected.

Every Ride location row (origin, each stop, destination) also offers **Set map pin** and **Clear pin**. A traveler must activate pin mode and click the map; the selected latitude/longitude belongs only to that route row and may be submitted and persisted as journey input. Selecting a place suggestion stores its opaque place ID, not those pin fields. Setting a pin clears the row's place ID so the explicit pin is authoritative. None of this is browser geolocation or derived from the active-Ride device marker.

### 6.3 Route-preview endpoint

Add POST `route-preview` with normal CSRF protection and its own conservative limiter. The endpoint runs only from **Preview route**. **Search vehicles** submits normally and `RideBookingController::search()` invokes/reuses the same server resolver before availability/pricing. Neither path runs on every keystroke, drag, reorder, or map movement. Editing any route input marks the browser preview stale and leaves the ordered text itinerary visible until the traveler refreshes it.

Request:

```json
{
  "service": "ride",
  "points": [
    {"label": "Colombo Fort", "place_id": "colombo_fort"},
    {"label": "Bentota Beach", "latitude": 6.4189, "longitude": 80.0060},
    {"label": "Galle Fort", "place_id": "galle_fort"}
  ],
  "return_to_origin": false
}
```

Validation:

- `service`: one of the four existing `ServiceType` values.
- `points`: required list, 2–12 entries for Ride; service-specific fixed limits for the other flows.
- `points.*`: only `label`, `place_id`, `latitude`, and `longitude` are accepted.
- `label`: required string, 2–500 characters.
- `place_id`: optional string, maximum 255 characters.
- Latitude/longitude must be present as a pair and fall within valid global ranges; they are accepted only as explicit route pins, never populated from device geolocation.
- `return_to_origin`: boolean and applicable only to Ride. Rent may show verified pickup/return markers but never infers the customer's driving route.

Response states:

- `ready`: every point resolved and a provider route is available.
- `approximate`: points resolved but the Null adapter supplied distance/time with no road geometry; the UI draws dashed straight connectors and labels them approximate.
- `partial`: some points resolved; markers and text remain, but no complete route is claimed.
- `unavailable`: the route cannot be resolved safely; the form remains usable.

Response fields are limited to normalized labels, resolved coordinates, optional encoded polyline, approximate distance/duration, provider label, approximation flag, unresolved point indexes, and the input fingerprint. No raw provider response or secret is returned.

### 6.4 Contract, criteria, and persistence evolution

- Keep `PlaceSearchContract` unchanged.
- Extend `RouteEstimateContract::estimateRoute(LocationCoordinate $origin, LocationCoordinate $destination, array $waypoints = []): ?RouteEstimateResult`; waypoints are ordered `LocationCoordinate` values and existing two-argument callers remain valid.
- Extend `RouteEstimateResult` with `public readonly ?string $encodedPolyline = null`. Existing distance, duration, and metadata remain compatible.
- `GoogleMapsRouteEstimateService` sends ordered intermediates, requests encoded geometry, and includes every coordinate in order in its cache key.
- `NullRouteEstimateService` sums each leg using the current Haversine-road approximation and returns `encodedPolyline: null`. It never fabricates road geometry.
- Add one focused `RoutePreviewService` in the Location domain that resolves explicit pin → place ID → exact known-label match in that priority, estimates outbound and optional reverse return, and returns a `RoutePreviewResult` suitable for the preview response and existing `RideCriteria`/`RideStopData`.
- Add a default-null server-only `routeMapData` value to `RideCriteria`; `RoutePreviewResult::toPersistenceArray()` supplies its versioned provider/approximation/outbound/return geometry envelope.
- `RideBookingController::search()` populates origin/destination/stop coordinates, outbound/return metrics, and `routeMapData` from the matching session result or one fresh server resolution. Existing default durations remain the provider-failure/no-JS fallback.
- `BookingSubmissionService::submitRide()` writes those values to the already existing Ride detail and Ride stop columns. Update both its initial immutable request hash and `Booking::computeRequestHash()` with the identical ordered coordinates, stop data, route metrics, and route-map envelope so confirmation-time integrity remains stable. Raw provider responses are never stored.
- Manual booking remains valid with `route_map_data: null`; this phase does not force map use on staff-created requests.

### 6.5 Tile/runtime policy

- Add Leaflet 1.9.4 to the existing Node build and bundle JavaScript, CSS, and marker styling through Vite. There is no CDN fallback.
- Add a separate runtime `services.map_tiles` configuration with `provider`, `url`, `attribution`, and `max_zoom`, populated by `MAP_TILES_PROVIDER`, `MAP_TILES_URL`, `MAP_TILES_ATTRIBUTION`, and `MAP_TILES_MAX_ZOOM` in `.env.example`. These are deploy-time server values, not `VITE_*` build constants.
- Default `provider` to `osm_standard`, URL to `https://tile.openstreetmap.org/{z}/{x}/{y}.png`, attribution to `© OpenStreetMap contributors`, and maximum zoom to 19. This is the user's requested no-key fallback until a separately configured map provider is ready.
- Standard OSM tiles are used only for normal interactive display with visible attribution, browser caching, and an origin-only Referer. The base layout keeps `no-referrer` by default; map-bearing pages override it to `origin`, so private status tokens/paths and itinerary query values never reach the tile host. The map status factually states that the tile host receives the browser IP, application origin, and requested viewed-area tile coordinates; it does not claim the base map is first-party/private. Do not proxy, prefetch, scrape, bulk-download, or offer offline tiles. The admin readiness panel labels this **Best-effort OSM fallback — no SLA**.
- `provider=none` disables network tiles and replaces the canvas with an explicit **Base map unavailable** state plus the complete text itinerary; it does not draw an invented offline geography. `provider=custom` requires URL and attribution; any public browser token comes from the deployment environment and must be origin-restricted. No API key is entered or stored in Filament.
- Tile failures are display degradation, not booking errors. A custom provider may replace OSM later without a template or schema change.
- Extend `ProviderReadinessService` with a separate non-secret **Map tiles** row; do not conflate browser tiles with the existing server-side **Maps & Routes** provider row.
- If an existing public Content Security Policy is present, derive its `img-src` tile origin from the validated runtime configuration. Do not weaken other directives or add a wildcard. If no public CSP is emitted today, this phase does not introduce a new policy incidentally.

### 6.6 Admin information flow

```text
Existing domain services and permissioned Eloquent read models
                           |
          +----------------+----------------+
          |                |                |
 operations alerts   queue/schedule     provider readiness
          |                |                |
          +---------- Filament widgets -----+
                           |
   role-aware dashboard / resources / record pages / calendar
                           |
         existing actions call existing domain services
```

No widget owns lifecycle logic. It may count or project records, but all state changes continue through current services and action handlers.

## 7. Public visual direction

### 7.1 Visual thesis

**Sri Lanka mobility marketplace, composed like a confident route board.** Local destination and transport imagery creates the large fields. Spinel Navy carries route decisions and factual overlays. Ceylon Amber marks the next action, selected service, promotion value, and route wayfinding. Allo remains the only type family.

This is a replacement of the restrained editorial composition, not a decorative layer on top of it. The palette, typography, accessibility, and truth boundaries survive.

Root `index.html` is **composition-only evidence**. Transfer only its full-bleed image/overlay proportions, overlapping launcher placement, section rhythm, prominent map canvas, and image-led card hierarchy. Do not transfer its words, remote URLs, data, claims, prices, ratings, reviews, credentials, CDN imports, confirmation semantics, flight-tracking behavior, generic fleet photography, tile provider, or hand-drawn route implementation. Existing production data/media guards remain authoritative, and a section disappears when verified content is absent rather than receiving a placeholder to preserve the reference layout.

### 7.2 Homepage

- Replace the split hero with a wide local-image stage and one solid translucent navy overlay. Do not use a decorative gradient or backdrop blur.
- Center the headline and plain service promise within a readable maximum width.
- Show only verified workflow truths: advance booking, exact vehicle selection, and pending staff confirmation.
- Overlap a compact launcher across the hero's lower edge on desktop; place it directly below the hero on mobile.
- Keep service order: Ride, Rent, Airport Transfer, Airport Pickup.
- The next screen shows image-first service/package inventory, not a long explanatory preamble.
- Promotions become a visually distinct amber-accented field with explicit value, eligibility, non-stacking rule, and date window.
- Destination, fleet, chauffeur, process, and review sections keep complete real/synthetic-gated content and use different compositions rather than repeating one card grid.

### 7.3 Package and promotion cards

Adopt the reference's hierarchy, not its claims:

- Larger image crop with route/service title anchored to the image.
- Top badges for verified service type, Demo state, and active promotion value.
- A compact fact strip for origin/destination, duration, passenger/luggage, and driver/self-drive state when present.
- Strong bottom action row.
- If no verified package price exists, the value block says pricing is verified after travel-date search. It never invents a regular price, sale price, or savings figure.
- If a verified promotion exists, emphasize its actual percentage/fixed value and rules without implying a price the model does not store.

### 7.4 Service pages

- Use an image-led banner with the service title, factual mode, exact-vehicle rule, and direct booking action.
- Put the service's package and promotion inventory before secondary cross-sell.
- Ride includes a prominent route-map stage and ordered-stop explanation. Before criteria exist, it shows the Sri Lanka base with a direct **Plan your route** action, not a hard-coded sample line.
- Airport pages include a clear airport-to-destination/origin map stage with flight context but no automatic flight-tracking claim. Landing pages show only verified fixed airport markers; the booking form adds the traveler's resolved point.
- Rent shows pickup/return geography while keeping self-drive, 24-hour, and original-document handover rules unmistakable. It does not invent a driving itinerary for a self-drive rental.
- Keep no-data sections absent rather than filling them with placeholders.

### 7.5 Booking map composition

Desktop:

```text
+----------------------------+----------------------------------+
| Route / schedule form      | Geographic route preview         |
| origin                     | [map canvas, 480–560px]          |
| ordered stops              | markers + route + fit bounds     |
| destination / return       | provider/approximation status    |
| passengers / luggage      | ordered text itinerary           |
+----------------------------+----------------------------------+
```

Mobile:

```text
[Route / schedule fields]
[Map preview, 300–360px]
[Map status + reset route]
[Ordered text itinerary]
[Continue action]
```

- The map never covers form labels or actions.
- A concise live region announces resolved/unresolved route status.
- The text itinerary is always in DOM and survives no JavaScript.
- Leaflet markers use CSS/inline SVG, not emoji or fragile default image paths.
- Fit-bounds animation is disabled for reduced motion.
- Active Ride device-position behavior remains available only on the private active-Ride guest-status page after explicit **Show my position** action. Provide **Stop showing position**; clear any `watchPosition` handle on disable and `pagehide`.
- A device marker cannot become a route point, trigger geocoding/routing, enter staff views, or be persisted. Updating it must not recenter, pan, fit bounds, or trigger new tile requests based on device coordinates. When it falls outside the already loaded route viewport, report that locally in text instead of moving the map.

## 8. Admin Operate-mode design

### 8.1 Shell and theme

- Create one official Filament custom theme through Vite; add no theme plugin.
- Use Spinel Navy as the primary action/navigation color. Reserve Amber for current navigation markers, focus, warnings, and small brand accents so warning semantics remain legible.
- Keep Filament's native admin typeface for operational density and component compatibility; use the approved local brand lockup rather than extending public Allo typography into staff controls without rendered approval.
- Use a pale neutral work canvas, white data surfaces, quiet borders, compact spacing, and restrained elevation.
- Keep dark mode supported and verify both themes; do not introduce gradients or marketing imagery.
- Show an explicit synthetic-staging banner when `ProviderReadinessService::hasSyntheticStagingState()` is true.

### 8.2 Navigation order

Register the existing resource group labels explicitly in this workflow order instead of renaming every resource:

1. **Overview** — Dashboard.
2. **Operations** — Bookings, Operations Calendar, Schedule Blocks, Rent Handovers, Incidents, Message Deliveries, Payment Ledger.
3. **Catalog & Fleet** — Vehicles, Drivers, Extras.
4. **Offers & Promotions** — Deals, Promotions, Reviews.
5. **Pricing & Policies** — Pricing Rules, Exchange Rate Basis, Rent Policies.
6. **Privacy & Compliance** — Legal Holds, DSAR Requests, Data Exports.
7. **Audit & Security** — Audit Events.
8. **Staff Administration** — Staff Users.
9. **System** — Configuration & Providers.

Resource-level permission checks remain authoritative; empty/unauthorized groups must not reveal links. Operations and Overview remain expanded; lower-frequency groups may collapse.

### 8.3 Dashboard

Use current data only. No charts are required.

- **Needs attention:** counts and links for Submitted, Under Review, proposals nearing expiry, failed or stale-pending payment transactions, failed messages, open critical incidents, and unassigned confirmed chauffeured trips. Render only categories the user can access.
- **Operational alerts:** reuse `OperationsAlertService` for schedule conflicts, unassigned confirmed trips within 48 hours, imminent holds/proposals, stale requests, and failed messages. Each booking-backed alert links to the new booking detail page.
- **Today / next 24 hours:** compact agenda from `OperationsScheduleProjectionService`, showing service, Asia/Colombo time, exact vehicle, driver/self-drive state, and conflict status.
- **Fleet readiness:** five exact units with current status, tied driver state, active block, and next scheduled use. It is a readiness list, not a utilization chart.
- **Provider readiness:** owner-only non-secret state from `ProviderReadinessService`; never display keys or secrets.
- **Quick actions:** permission-filtered manual booking menu, schedule block, and incident report using existing action/service code.

Before dashboard widgets consume alerts, bound the existing service rather than adding cache:

- `getConflictAlerts()` accepts a requested planning window and a 10-item default cap; conflict joins never scan all active schedule history.
- `getUnassignedTripAlerts()` filters the next 48 hours in SQL and caps results at 10.
- deadline, stale-request, and failed-delivery categories each cap at 10; append an optional `sortAt` timestamp to `OperationalAlertDTO`, populate it from each alert's authoritative event/deadline time, and cap the aggregate at 50 after severity then time ordering.
- failed-delivery alert descriptions expose only channel, booking reference, and safe status. Recipient identifiers and raw provider errors stay on the existing authorized delivery surface.
- Dashboard/calendar presentation maps `OperationalAlertDTO` booking/vehicle/driver IDs to authorized Filament destinations; the domain service remains independent of Filament route generation.

Every widget implements `canView()` using the same underlying permission as its destination. A fleet-only user sees fleet/schedule conflicts but not booking, payment, recipient, provider-error, or customer data. Empty states say what is clear and what staff should do; they do not show fake zeros as success metrics. Do not add alert caching unless measured bounded queries remain inadequate; stale operational state is a worse default.

### 8.4 Booking workspace

- Add an authorized native Filament `ViewBooking extends ViewRecord` page and register `/{record}` after the index route. Do not add a parallel controller or workflow engine.
- Render the existing resource infolist/schema as a read-oriented summary of immutable request facts, service-specific itinerary, schedule, selected vehicle/driver, contact masking/permission boundaries, current estimate/proposal/payment state, and audit-relevant timestamps.
- Render Proposals, Financial Documents, and Message Deliveries relation managers according to existing authorization. `PaymentTransactionsRelationManager::canViewForRecord()` and payment-only infolist/actions require `Permission::PaymentView`; `booking.view` alone never exposes amounts, gateway IDs, or payment controls.
- Make booking reference rows and an explicit View action open the page.
- Consolidate the four manual booking header actions into one labeled action group without rewriting their handlers.
- Expose the same existing status- and permission-valid lifecycle actions as page header actions. Keep one obvious next action; group secondary, token-rotation, refund, cancellation, delivery, and driver-access actions by purpose.
- Preserve every existing `visible`, `authorize`, confirmation summary, reauthentication, audit, and domain-service call. Visual regrouping must not broaden permission or create a second action implementation.

### 8.5 Tables and forms

Priority resources: Bookings, Vehicles, Drivers, Schedule Blocks, Handovers, Incidents, Message Deliveries, Payment Ledger, Deals, Promotions, and Reviews.

For Bookings, keep reference, service time, service, exact vehicle, status/urgency, and next action visible by default. Make passenger/contact, created/updated, hold/proposal/payment detail, and other secondary columns toggleable and hidden initially. For each priority resource:

- Define a mobile-essential column set and make secondary columns toggleable/hidden by default.
- Wrap route/title text; do not force full-page horizontal overflow.
- Add useful status/service/date filters and default sort where absent.
- Group row actions and keep destructive/consequential actions confirmed.
- Keep status meaning in text/icon as well as color.
- Preserve empty, loading, validation, unauthorized, and provider-disabled states.

Secondary resources receive the shared theme and a responsive smoke pass; they are not redesigned into new workflows unless a concrete usability defect is found.

### 8.6 Operations Calendar and Configuration

- Move calendar CSS out of inline Blade into the admin theme.
- Keep month/week/day/agenda modes and Asia/Colombo authority.
- Desktop month/week uses readable cell minimums and sticky day headings.
- On the first load below 768px, default to the existing Agenda mode unless the user already chose a mode; retain the explicit mode selector. With JavaScript unavailable, Month/Week remains usable in a labeled horizontal scroll surface rather than compressing seven columns.
- Preserve the selected mode in the URL so Livewire refreshes and back navigation do not unexpectedly reset it.
- Keep border patterns and text labels in addition to color for schedule kinds/conflicts.
- Link booking-backed entries and alerts to booking detail.
- Configuration Management keeps permission checks, non-secret readiness, checksum/history data, confirmation, rollback, reauthentication, and synthetic export block exactly as implemented; only hierarchy, map/provider readiness status, table responsiveness, and empty-state copy change.

## 9. Security, privacy, and truth boundaries

- Current security middleware, MFA policy, permission enums, role assignments, session revocation, reauthentication service, audit service, and lifecycle services are not bypassed or replaced.
- The location-search and route-preview endpoints accept only bounded location query/route fields, apply separate public throttles, and never persist on their own. The existing search/submission flow remains the only path to booking persistence.
- API keys remain server-side. Browser tile configuration contains only a public endpoint, mandatory attribution, and optional origin-restricted public token.
- Explicit traveler-placed route pins are booking inputs and may enter criteria/persistence. Active-Ride device coordinates remain in browser memory only, never enter route/search payloads, and never drive map viewport or tile loading.
- Do not put itinerary, location, PII, private tokens, or access tokens in localStorage/sessionStorage.
- Provider errors and logs must redact API keys and avoid raw contact/PII.
- Production synthetic exclusions remain automatic and receive regression coverage.
- Root `index.html` copy such as ratings, licences, free toll promises outside approved policies, instant confirmation, live flight tracking, vehicle photos, or prices is not copied.
- Null fallback returns no road geometry. The renderer may connect accurately resolved markers with dashed straight segments labeled approximate; it never calls those connectors fastest, exact, road-following, or live traffic.

## 10. Accessibility and progressive enhancement

- WCAG 2.2 AA remains the target.
- Map and calendar interaction must not trap keyboard focus.
- Every non-text status has a textual equivalent.
- Map controls and admin actions meet touch-target requirements.
- Focus remains visible in light and dark themes.
- Dynamic route and action results use polite live regions; destructive errors use appropriate alert semantics.
- No-JS booking forms retain all fields, stop lifecycle server actions, text itinerary, submission, and exact-vehicle flow.
- Reduced motion disables route fit animation and nonessential public reveals.
- Native form controls and Filament primitives are preferred over custom replacements.

## 11. Performance and resilience

- Hero uses one optimized local responsive image with explicit dimensions and high fetch priority.
- Below-fold images remain lazy-loaded.
- `app.js` dynamically imports the Leaflet/map chunk only when `[data-booking-route-map]` exists; non-map pages never request it, and no CDN runtime dependency is added.
- Location suggestions wait for 350ms of stable input, require at least three characters, cancel superseded requests, return at most six results, and reuse existing provider caches.
- Route calculation runs only on explicit Preview or Search action. Preview reuses/stores a matching session result; Search reuses that result or resolves once server-side. At most 12 ordered points are resolved.
- Alert categories query bounded time windows and cap each category before aggregation; do not add cache until measured queries justify it.
- Tile/provider outage degrades to an explicit unavailable canvas state plus the complete text itinerary; booking remains available.
- No tile prefetching or offline archive is built.

## 12. Surface and dependency delta

- **Database:** +0 migrations, +0 columns, +0 data transforms; existing Ride coordinate/metric/map-data columns are used.
- **External accounts:** +0 required. Standard OpenStreetMap tiles provide the best-effort no-key base; the existing optional Google Maps provider supplies full search/routing when configured.
- **Node:** +1 build dependency (`leaflet` 1.9.4).
- **Environment/config:** +4 non-secret runtime keys (`MAP_TILES_PROVIDER`, `MAP_TILES_URL`, `MAP_TILES_ATTRIBUTION`, `MAP_TILES_MAX_ZOOM`); API secrets remain in existing deployment environment keys.
- **Public HTTP:** +2 POST routes for location search and route preview.
- **Admin HTTP:** +1 booking detail route.
- **Admin UI:** one custom theme, one dashboard page, a small bounded widget set, and one booking view page.
- **Schema/API compatibility:** existing booking URLs remain compatible; `RouteEstimateContract` gains an optional waypoint argument and `RouteEstimateResult` gains optional encoded geometry. `RideCriteria`, `RideStopData`, and existing persistence fields carry normalized server output.

The work touches more than eight files in each track. This is intentional: public presentation, provider-neutral route geometry, Filament shell, dashboard, booking detail, and responsive resource configuration are separate responsibilities. It must not be collapsed into one Blade or provider class.

## 13. Phase boundaries and rollback

### Increment A — Public Persuade refinement

First independently mergeable increment:

- replace the public surface brief before editing;
- tune hero/launcher, image hierarchy, package/promotion cards, service-page order, and verified-data empty states;
- change no map contracts, provider calls, criteria, or persistence;
- pass public route, production-synthetic, 1440/390/320, keyboard, no-JS, and reduced-motion checks.

Rollback restores Blade/CSS/JS composition only.

### Increment B — Map capability

Second independently mergeable increment in the same public/map implementation plan:

1. Land backward-compatible route contract/result changes, server-side Ride resolution, criteria/persistence wiring, bounded endpoints, and tests. Existing schematic/text behavior remains available until this is green.
2. Enable the Vite-bundled Leaflet renderer, standard OSM fallback, optional custom tile config, active-Ride privacy constraints, and prominent booking/service map stages.

It is mergeable when provider/Null resolution, waypoint order, reverse return, request-hash integrity, no-provider/no-JS fallback, OSM attribution, device-location non-disclosure, production-synthetic guards, and rendered desktop/mobile behavior pass. Rollback removes endpoints/Leaflet/config and returns to the existing text/schematic surface; no stored booking data or schema is rolled back.

### Increment C — Admin Operate redesign

Independent of Increment B and implemented through the admin plan:

1. Add the native theme, explicit navigation order, responsive shell, and `ViewBooking` workspace with existing relation managers/actions.
2. Bound/redact operational alerts, add permission-aware dashboard widgets, then tune priority tables and calendar responsiveness.

It is mergeable when theme/navigation load, booking detail authorization and relation managers work, dashboard data is bounded and role-aware, priority resources/calendar work at 1440/390/200% zoom, existing security/action tests pass, and authenticated rendered review passes. Rollback restores the prior panel provider/pages/resources; no operational records or schema change.

### Final design-system synchronization

After both tracks are rendered and explicitly approved, derive and update `DESIGN.md`, `.impeccable/design.json`, and final public/admin surface briefs from the shipped implementation. Do not document intentions as if they shipped.

## 14. Verification contract

### Automated

- Focused location-search/route-preview validation and throttle tests; Google/Null waypoint, cache-key, missing-geometry, provider-failure, reverse-return, session-fingerprint, criteria/persistence/request-hash, device privacy, OSM/config readiness, public-page, production-synthetic, bounded-alert/redaction, dashboard permission, booking-detail, relation-manager, calendar, and Filament action tests.
- Existing relevant web-flow and security tests.
- Full repository gates:
  - `./scripts/check-environment`
  - `composer validate --strict`
  - `composer verify`
  - `npm run format:check`
  - `npm run build`
  - `composer audit --locked`
  - `npm audit --omit=dev`

Known baseline handling:

- If unchanged `composer verify` still exhausts PHP's 128MB memory at the Pest stage, report that command as failed and separately run `php -d memory_limit=512M ./vendor/bin/pest`; do not claim `composer verify` passed.
- Existing locked Composer advisories are reported separately; do not change dependencies outside this phase merely to make the audit green.

### Rendered public review

At 1440, 768, 390, and 320px:

- homepage, each service page, each booking criteria page, Ride suggestion selection, explicit pin set/clear, add/remove/reorder/return route, stale/refresh preview, OSM fallback, configured custom map, provider-disabled route state, tile-offline state, no-JS state, package/promotion cards, and exact-vehicle continuation;
- keyboard navigation, map skip/text fallback, focus, live region, popover/select, reduced motion, 200% zoom, and no horizontal overflow;
- on active Ride, enable/disable position and prove marker updates neither move the viewport nor issue location-derived tile/route requests;
- browser console and failed-request review.

### Rendered admin review

Using an existing disposable local owner and a least-privilege staff account, never production credentials:

- login/MFA boundary, dashboard, bookings, booking detail/relation managers, calendar, vehicles, drivers, schedule blocks, incidents, handovers, offers, configuration, privacy, audit, and users as permitted;
- 1440 and 390px minimum, 200% zoom, light and dark, keyboard, focus, modal/action groups, long localized labels/routes/names, empty/loading/error/unauthorized states;
- confirm least-privilege staff cannot see or invoke owner-only controls.

### Design tooling

- Run Modern Web Guidance before HTML/CSS/browser-JS changes and cite the applied guides.
- Run Impeccable in Persuade mode for public work and Operate mode for admin work.
- Update `.impeccable/surfaces/` before editing each visual world.
- Run the Impeccable detector and design-taste inspector on final rendered routes.
- Do not add broad detector suppression.

## 15. Premise and failure handling

This design assumes the client's phrase “I did not see map” means they expect a recognizable geographic map like root `index.html`, not a larger route diagram. The reference, accepted location requirement, and feedback make this assumption strong.

The standard OpenStreetMap base is deliberately available before a paid search/route API is configured. It proves geography and markers but does not pretend to provide geocoding, road routing, traffic, or an SLA. When Google Maps is absent, known places and explicit traveler pins render; Null estimates use dashed straight connectors, and unresolved free text remains in the itinerary without blocking booking. Configuration Management reports both **OSM fallback active** and **Maps & Routes provider not configured**. Adding a provider later means deployment environment configuration, not entering a secret into Filament.

If OSM tiles fail or policy changes, `provider=none` keeps an explicit unavailable map state and the complete itinerary rather than inventing offline geography. If an authenticated admin render exposes workflow defects beyond presentation, fix only defects that violate documented product behavior or make an existing action unreachable. New operational capabilities return to design review rather than being improvised inside the UI phase.
