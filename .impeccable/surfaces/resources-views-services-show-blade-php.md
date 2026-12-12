---
version: 1
slug: "resources-views-services-show-blade-php"
primary_target: "resources/views/services/show.blade.php"
related_targets:
  - "resources/views/partials/package-card.blade.php"
  - "resources/views/partials/promotion-card.blade.php"
  - "resources/views/partials/booking-route-map.blade.php"
  - "resources/css/app.css"
---

# Surface brief — Public service detail

## Scope and mode

- Mode: Persuade
- Audience: travelers evaluating a specific Spinellanka service (`Ride`, `Rent`, `Airport Transfer`, or `Airport Pickup`) before starting vehicle search
- Job: confirm whether the service fits their trip (chauffeured vs self-drive, advance rules), inspect verified packages/promotions first, preview route/coverage when enabled, and proceed into booking
- Primary action: launch the service's booking form or open a preconfigured verified package
- Proof: service artwork, travel mode badge, exact-vehicle upfront selection, 15-minute checkout hold, and pending staff confirmation

## Direction contract

**THESIS:** Direct service desk led by approved photography and immediate verified inventory. Travelers see what can be booked before reading procedural rules.

**LAYOUT ORDER:**
1. **Image-led service banner:** Full-width navy-scrimmed local service artwork, concise single-statement summary, travel-mode / schedule metadata, and primary simplified CTA (`Book a Ride`, `Rent a Vehicle`, `Book Airport Transfer`, `Book Airport Pickup`).
2. **Action-first prefill / planning workspace:** Immediately after the banner:
   - `Ride`: two-column planning workspace — desktop left column has pickup, destination, add/reorder stops, date, time, passengers, luggage, and `"Check available vehicles"`; desktop right column has the interactive route map, itinerary, provider/approximation status, and attribution; mobile stacks inputs first, map second, and action button cleanly below.
   - `Rent`: compact prefill panel with pickup location, pickup/return date & time, passengers/luggage, short self-drive/original-document note, and `"Check available vehicles"`.
   - `Airport Transfer` & `Airport Pickup`: compact prefill panel with flight/airport/route inputs and `"Check available vehicles"`.
3. **Verified packages, promotions & service reviews:** Up to 6 service packages (`Show N more packages` on mobile) and up to 2 promotions, coverage map where not already shown in the planning workspace, and discoverable service-filtered Reviews.
4. **Booking rules & cross-sell:** Four-step schedule/hold/confirmation board followed by links to the remaining three services in standard order.

