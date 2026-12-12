---
version: 1
slug: "resources-views-booking-route-map-blade-php"
primary_target: "resources/views/partials/booking-route-map.blade.php"
related_targets:
  - "resources/views/layouts/app.blade.php"
  - "resources/js/booking-route-map.js"
  - "resources/css/app.css"
  - "resources/views/booking/ride/create.blade.php"
  - "resources/views/booking/rent/create.blade.php"
  - "resources/views/booking/airport-transfer/create.blade.php"
  - "resources/views/booking/airport-pickup/create.blade.php"
  - "resources/views/booking/status.blade.php"
---

# Surface brief — Booking route & location map

## Scope and mode

- Mode: Operate / Trustworthy Guidance embedded inside the public booking flow
- Audience: travelers configuring routes/airports/hubs before search, or checking a Confirmed Ride status page
- Job: understand plotted route points, adjust explicit pins or unresolved stops truthfully, preview server-resolved distance/duration/geometry, and read an accessible text itinerary in every environment
- Primary action: search suggestions, place/clear optional explicit map pins, refresh stale previews, and continue vehicle search without client overrides

## Direction contract

**THESIS:** Truthful geographic clarity anchored to a persistent server-rendered text itinerary. Interactive OpenStreetMap tiles (loaded via locally bundled Leaflet only when `[data-booking-route-map]` is present) enrich spatial comprehension without becoming a prerequisite for search, validation, or submission.

**PRIVACY & HONESTY BOUNDARIES:**
- **Origin-only referrer:** Every map-bearing view sets `@section('referrer_policy', 'origin')` so private `/booking/{reference}/{token}` paths and query parameters never reach tile hosts. Factual disclosure explains what reaches the tile host (browser IP, application origin, viewed tile coordinates).
- **Public pins vs private device position:** Public route pins belong strictly to traveler-chosen itinerary points (`Ride`, `Airport Transfer`, `Airport Pickup`, or explicit fixed hub markers for `Rent`). Optional live device position (`Show my position` / `Stop showing position`) appears strictly on Confirmed `Ride` status views (`booking/status.blade.php`), keeps coordinates strictly in browser memory, clears the geolocation watch on disable and `pagehide`, and never moves the viewport or triggers tile/route/network/storage writes.
- **No fabricated routes or silent guessing:** Unresolved free text stays listed as unresolved without blocking booking search. When `RouteEstimateContract` returns no road polyline (e.g., `NullRouteEstimateService`), render dashed straight connectors explicitly labeled approximate — never solid road-following geometry, fake sample routes, or client-computed authoritative fares/durations.
- **Resilient degradation:** Base map unavailability (`provider=none` or tile HTTP error) shows **Base map unavailable** cleanly alongside the complete text itinerary and keyboard skip link.

