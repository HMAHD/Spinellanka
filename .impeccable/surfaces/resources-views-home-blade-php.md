---
version: 2
slug: "resources-views-home-blade-php"
primary_target: "resources/views/home.blade.php"
related_targets:
  - "resources/views/layouts/app.blade.php"
  - "resources/views/services/show.blade.php"
  - "resources/views/partials/package-card.blade.php"
  - "resources/views/partials/promotion-card.blade.php"
  - "resources/css/app.css"
  - "resources/js/app.js"
---

# Surface brief — Public home

## Scope and mode

- Mode: Persuade
- Audience: international travelers planning private transport in Sri Lanka before arrival
- Job: recognize Spinellanka's four mobility services immediately, inspect verified fleet/deals/promotions/routes when present, and launch directly into advance availability search
- Primary action: select one of the four services (Ride, Rent, Airport Transfer, Airport Pickup) via the hero switcher / compact launcher or service index
- Proof: exact-vehicle upfront selection, 15-minute checkout hold, `Asia/Colombo` schedule authority, and pending staff confirmation — plus verified/open-licensed local imagery
- Constraints: WCAG 2.2 AA, Blade-first, zero invented fleet facts/prices/claims/ratings, zero external hotlinks, automatic production exclusion of synthetic staging records

## Direction contract

**THESIS:** Image-led executive Sri Lankan mobility marketplace backed by honest route-board precision. The opening viewport pairs full-bleed approved photography with a single solid translucent Spinel Navy scrim (`rgb(12 20 69 / 76%)`, never gradient or frosted glass) and an overlapping opaque booking launcher on desktop (`data-booking-launcher`) that drops into normal flow on mobile.

**OWN-WORLD:** Cloud canvas (`#f1f5f9`), pure paper surfaces (`#ffffff`), Spinel Navy (`#0c1445`) structural fields, Ceylon Amber (`#fbbf24`) reserved strictly for primary booking decisions, selection states, and focus rings; Allo variable typography; 0.75rem functional corners; zero CSS gradients, backdrop blur, glass panels, decorative shapes, or emoji icons.

**STORY:**
1. **Marketplace hero & active Ride launcher:** Centered heading (`Sri Lanka, driven around you.`), concise lead copy without floating trust pills in the hero, interactive four-service switcher (`Ride`, `Rent`, `Airport Transfer`, `Airport Pickup`) with `Ride` active by default and its quick-trip inputs immediately visible above the fold.
2. **Compact four-service comparison strip:** Scannable differentiating cards in approved order leading directly to `/services/{service}`, with unique editorial imagery per card.
3. **Curated packages & featured promotions:** Compact scannable package cards (`data-package-card`), each with unique package imagery, service filters + live announcement, followed by featured promotions in a Spinel Navy contrast band.
4. **Destinations, verified fleet, process, discoverable reviews & payment strip:** Route tiles, fleet directory preview, four-step confirmation board (preserving exact-vehicle, Asia/Colombo, 15-minute hold, and pending-confirmation truth), discoverable Reviews section (verified in production, `Sample` in demo/staging, honest empty state if none), accessible Payment Options marquee strip sourced from managed payment configuration, and compact closing + footer with verified SLTDA/Company registration lines and link to `/credits`.

**DATA & MEDIA GUARD:** Production exclusion and truth guarantees strictly outrank maintaining layout density: any empty verified collection in production is omitted or replaced by an explicit honest notice (`No price or vehicle detail appears until verified data is available.`), and any synthetic staging data in non-production carries a clear Demo badge.

**FINISH:** Verified at 1440px, 768px, 390px, and 320px with JS on/off, reduced motion, 200% zoom, keyboard navigation, Impeccable detector, and visual inspection before any design-system sync.
