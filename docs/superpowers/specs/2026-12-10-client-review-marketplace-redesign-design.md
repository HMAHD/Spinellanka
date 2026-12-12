# Spinellanka Client-Review Marketplace Redesign

**Status:** Proposed design for approval

**Date:** 2026-12-10

**Target:** `docs/designs/spinellanka-client-ui-review.html`

**Audience:** Designer-engineers implementing and reviewing the standalone client artifact before Laravel production work begins

**Authority boundary:** Once approved, this specification governs only the standalone client-review artifact named above. `DESIGN.md` remains the production design authority until a separately approved Laravel implementation is shipped and documented. The supplied logo files are approved for this artifact only; their use here does not approve them as production identity assets.

## 1. Intent

Redesign the standalone client-review artifact from a restrained, text-heavy mobility presentation into a visually rich premium Sri Lankan mobility marketplace. The redesign must make packages, promotions, destinations, vehicles, chauffeurs, and reviews immediately visible while preserving Spinellanka's actual advance-booking model.

The client should be able to evaluate a complete, content-rich experience instead of empty or sparse surfaces. Visual richness must not introduce fabricated production claims, fake scarcity, instant-booking behavior, or a second booking lifecycle.

The redesign exists to answer the client's comparison with LessTaxi without imitating LessTaxi's identity or unsupported commercial mechanics. It should borrow the useful principles visible in the supplied references—image density, route clarity, savings hierarchy, filters, and strong catalog presentation—while remaining recognizably Spinellanka.

## 2. Why the Current Artifact Is Insufficient

The current artifact is structurally sound and interaction-complete, but it overcorrects toward restraint:

- Large areas of quiet canvas make the public experience feel unfinished.
- Packages and promotions lack enough imagery and commercial hierarchy.
- Offer cards are visually detached from the journeys they affect.
- The temporary wordmark underuses the supplied Spinellanka identity.
- The available local service images are not used as a coherent visual system.
- Driver and review sections read as placeholders rather than client-ready presentation.
- Service pages prove their forms and maps but do not feel like complete travel catalogs.

Root `index.html` demonstrates stronger ingredients—the supplied artifact logo treatment, an image-led hero, an overlapping booking panel, route imagery, and denser cards—but also contains unverified claims and duplicated prototype logic that must not be copied into production behavior.

## 3. Goals

1. Make the first screen immediately visual, branded, and service-oriented.
2. Give all four services equal, direct access in this order:
   1. Ride
   2. Rent
   3. Airport Transfer
   4. Airport Pickup
3. Present eight featured homepage packages and six packages on each service surface.
4. Connect promotions visibly to eligible packages while retaining full offer-rule disclosure.
5. Use the supplied artifact logo variants and locally served imagery.
6. Preserve the working Ride route editor, schematic map, exact-vehicle selection, and 15-minute hold demonstration.
7. Preserve advance-only scheduling, `Asia/Colombo` authority, exact-vehicle selection, and pending staff confirmation.
8. Make every public surface complete at 1440, 768, 390, and 320 pixels.
9. Keep keyboard, focus, dialog, menu, filter, show-more, and reduced-motion behavior correct.
10. Keep all synthetic records clearly recognizable and automatically excludable from production.

## 4. Non-Goals

- Do not implement the redesign in Laravel during this phase.
- Do not change root `index.html`; it is a visual/content reference only.
- Do not redesign the Filament admin beyond preserving the existing restrained staff preview.
- Do not build live geocoding, routing, flight tracking, location storage, payment, or dispatch.
- Do not create separate prototype pages, a frontend framework, a new build pipeline, or new runtime dependencies.
- Do not create a tourism blog, article catalog, hotel marketplace, or general tour portal.
- Do not represent generic or synthetic vehicle imagery as verified production fleet photography.
- Do not synchronize production `DESIGN.md` or `.impeccable/design.json` before artifact approval and Laravel implementation.

## 5. Anti-Goals

The redesign fails even if it is technically functional when it does any of the following:

- Looks like a direct LessTaxi clone.
- Uses long repetitive walls of indistinguishable cards.
- Uses fake inventory counts, bookings sold, countdowns, urgency, ratings, or customer proof.
- Claims instant confirmation, live dispatch, automatic flight tracking, or real-time vehicle tracking.
- Hides the booking lifecycle behind marketing content.
- Uses remote image hotlinks or external UI/CDN dependencies.
- Turns amber into a general background color or green into a second brand identity.
- Uses decorative gradients, glassmorphism, emoji icons, generic icon tiles, or animation as a substitute for substance.
- Makes package cards too small to read on mobile.
- Lets promotional pricing obscure eligibility, validity, exclusions, or pending confirmation.

## 6. Product and Evidence Constraints

The artifact must preserve these binding behaviors:

- All services are advance booked.
- Every submitted request remains pending until staff confirmation.
- The traveler selects an exact vehicle.
- Exact-vehicle selection creates a visible 15-minute checkout hold.
- `Asia/Colombo` is authoritative for scheduling.
- USD is the primary display currency; LKR is approximate and secondary.
- Guest booking management uses private links rather than forced accounts or OTP.
- Availability considers bookings, maintenance, turnaround buffers, and active holds.
- Ride device location is optional, user initiated, local to the traveler device, and never transmitted or stored by Spinellanka.
- Maps and routes remain provider-neutral in the artifact.
- Only verified records, rates, policies, legal text, reviews, support details, credentials, and imagery may appear as production truth.

Synthetic vehicles, drivers, packages, rates, offers, reviews, and supporting imagery are allowed in the artifact and staging only. They must be visibly labeled and excluded from production through environment-guarded fixture mechanisms.

## 7. Approaches Considered

### 7.1 Incremental reskin

Keep most existing markup and layer richer presentation over it.

**Advantages:** smallest initial edit.

**Rejected because:** it preserves the sparse composition, increases CSS overrides, and produces inconsistent card systems.

### 7.2 Recompose the public artifact in place — chosen

Preserve proven interaction foundations while replacing public markup and visual composition with one cohesive marketplace system.

Preserved behavior includes:

- Surface switching and deep links.
- Native/fallback mobile navigation.
- Ride stop add, remove, and reorder behavior.
- Schematic route updates.
- Exact-vehicle selection and hold preview.
- Reduced-motion handling.
- Synthetic-content boundaries.

Recomposed presentation includes:

- Supplied artifact logos.
- Service-controlled image hero.
- Compact service launcher.
- Image-led package, promotion, destination, fleet, driver, and review presentation.
- Filters, accessible details dialogs, show-more controls, and request prefilling.

**Chosen because:** it replaces the visual weakness without discarding tested behavior or creating a second application.

### 7.3 Multi-file prototype

Create separate documents and shared asset files for home and service pages.

**Advantages:** cleaner prototype code organization.

**Rejected because:** it breaks the standalone artifact constraint, adds routing and infrastructure, and duplicates work that belongs in the Laravel implementation.

## 8. Creative Direction

### 8.1 Positioning

Spinellanka is presented as a complete premium, advance-booked Sri Lankan mobility service rather than only an airport taxi operator.

### 8.2 Creative concept

**Sri Lanka, driven around you.**

The interface combines two ideas:

1. A visual travel marketplace that makes routes, destinations, vehicles, and offers tangible.
2. A calm mobility desk that makes every consequential booking rule explicit.

The result should feel richer and more desirable than the current artifact, but more trustworthy and operationally coherent than a discount marketplace.

### 8.3 Palette roles

- **Spinel Navy:** navigation, structural fields, maps, dialogs, and high-authority surfaces.
- **Soft Spinel Navy:** raised dark states and hover treatments.
- **Ceylon Amber:** selected service, promotion value, important pricing, focus, and primary action.
- **Cloud Canvas / Paper:** primary reading and catalog surfaces.
- **Primary / Muted Ink:** text hierarchy.
- **Green:** semantic eligibility or availability only; never a general brand accent.

### 8.4 Depth and composition

The redesign may use controlled shadows, image overlays, section overlap, and layered tonal fields where they clarify hierarchy. It must not use decorative gradients or glass effects. Images provide most of the visual energy.

### 8.5 Typography

Continue using self-hosted Allo. Maintain large, short display headlines and readable body copy. Card pricing may use a strong display size, but labels and rules must remain at least 13px and body content at least 16px where practical.

## 9. Brand and Asset Strategy

### 9.1 Logos

- Use `images/logo4.png` on navy, photography, and footer surfaces in the client-review artifact.
- Use `images/spinellanka_logo.png` or the supplied blue vector equivalent on light artifact surfaces.
- These supplied files are approved for the artifact only. Production continues to follow `DESIGN.md` until the client separately approves final identity assets for Laravel.
- Remove the temporary diamond wordmark from the public artifact.
- Preserve intrinsic dimensions and provide meaningful alt text where the logo is not already named by its link.

### 9.2 Existing service imagery

Use the existing local imagery as meaningful service states:

- `public/images/hero-transport.webp` — default home hero.
- `public/images/deal-ride.webp` — Ride.
- `public/images/deal-rent.webp` — Rent.
- `public/images/deal-airport-transfer.webp` — Airport Transfer.
- `public/images/deal-airport-pickup.webp` — Airport Pickup.

These remain staging/editorial visuals and must not be described as verified fleet photography.

### 9.3 Additional imagery

Add approximately 12–16 optimized local assets:

- Openly licensed destination photographs for identifiable locations.
- Additional staging vehicle-class artwork where needed.
- Stylized synthetic chauffeur illustrations rather than photographs of real people.

Every downloaded destination image must have its source and commercial-use licence recorded in `docs/designs/spinellanka-client-ui-review-assets.md`. That companion manifest is created or updated with the artifact and records, for each non-project asset, its local filename, depicted subject, creator where supplied, canonical source URL, licence name and URL, download date, and any attribution text required in the artifact. No external hotlinks are permitted. Informative images receive descriptive alt text; decorative images use empty alt text.

### 9.4 Synthetic labeling

Use one persistent top ribbon: **Client review · synthetic demo content**.

Use a compact **Demo** badge on every synthetic package, promotion, destination/supporting image, vehicle, chauffeur, and review record. Put detailed caveats only where they affect a decision. Avoid repeating long legal copy on every card.

## 10. Global Public Shell

### 10.1 Header

- Light desktop header using the supplied blue artifact wordmark.
- Direct service order: Ride, Rent, Airport Transfer, Airport Pickup.
- Separate Offers navigation item.
- One compact action to start a request.
- Mobile uses the same semantic navigation tree inside a native popover with the existing feature-detected fallback.
- Current service uses `aria-current="page"` and an amber selection treatment.

### 10.2 Footer

- Navy footer using the supplied white artifact logo.
- Service links, package/offers links, content-status notes, and verified contact/support fields only.
- No unverified licence, address, social profile, or payment badge copied from root `index.html`.
- Keep the production/synthetic boundary visible but concise.

## 11. Homepage Design

### 11.1 Hero

Headline: **Sri Lanka, driven around you.**

The hero is a full-width image stage with a navy readability treatment. It contains:

- Supplied white artifact logo only where it does not duplicate the header excessively.
- Short product explanation covering all four services.
- Two service-truth statements: exact vehicle and pending staff confirmation.
- Compact four-service switcher.
- Compact booking launcher overlapping the hero's lower edge.

The initial homepage state uses the generic hero image and shows four equal service choices without preselecting a tailored form. The traveler must explicitly choose Ride, Rent, Airport Transfer, or Airport Pickup before service-specific launcher fields appear. That choice changes the hero image, launcher labels, and minimal fields. Nothing autoplays.

### 11.2 Compact booking launcher

The launcher captures only enough information to open the full service surface:

- **Ride:** origin, destination, date.
- **Rent:** vehicle class or exact-unit interest, pickup date, return date.
- **Airport Transfer:** origin, departure airport, flight date.
- **Airport Pickup:** arrival airport, destination, arrival date.

The action changes to the service-specific wording and opens the full surface with the entered values prefilled. No request is submitted from the homepage.

### 11.3 Service choices

Immediately below the launcher, show four visual service choices in the approved order. Each uses the related local image and a concise factual summary.

### 11.4 Featured deals and packages

Show eight image-first cards, two per service:

1. Ride — South Coast Day Route.
2. Ride — Hill Country Explorer.
3. Rent — Four-Day Coast Hire.
4. Rent — Seven-Day Island Hire.
5. Airport Transfer — Galle to CMB Departure.
6. Airport Transfer — Kandy to CMB Departure.
7. Airport Pickup — CMB to Colombo Arrival.
8. Airport Pickup — CMB to Galle Arrival.

Homepage filters: All, Ride, Rent, Airport Transfer, Airport Pickup.

### 11.5 Featured promotions

Show four image-bearing editorial promotion panels, one per service. Each includes offer value, concise eligibility, validity, and a link to eligible packages.

### 11.6 Explore Sri Lankan routes

Show six functional destination tiles:

1. Colombo.
2. Negombo.
3. Galle.
4. Mirissa and Weligama.
5. Kandy.
6. Sigiriya and Dambulla.

Each tile opens or prefills a relevant service request. It never routes to an unrelated editorial article.

### 11.7 Fleet

Show five exact synthetic vehicle records:

1. City Compact.
2. Coastline Sedan.
3. Highland SUV.
4. Family MPV.
5. Island Touring Van.

Cards use image-led presentation and show only supported demo facts: synthetic identifier, service eligibility, passenger count, luggage capacity, and indicative demo price context. Exact availability is not claimed before search.

### 11.8 Chauffeurs

Show four synthetic profile records with stylized portrait illustrations, public demo display names, assigned demo vehicle, and service suitability. Omit invented licences, years of experience, languages, ratings, and credentials.

### 11.9 Process and reviews

Explain the four-step path:

1. Choose service and search.
2. Compare eligible exact vehicles.
3. Hold one exact unit for 15 minutes.
4. Submit a request pending staff confirmation.

Show four synthetic review examples explicitly labeled as layout/content examples, with no aggregate rating or implication that the quoted people are real customers.

## 12. Package and Promotion Card Model

### 12.1 Package card contents

Each package card contains, in semantic source order:

1. Route or vehicle image.
2. Heading.
3. Service and Demo status.
4. Route, duration, or period summary.
5. Capacity or trip facts relevant to that service.
6. Price region.
7. Independent actions.

### 12.2 Price region

Ordinary package:

- Demo estimate in USD.
- Approximate LKR beneath.

Promotional package:

- Regular demo USD price, visibly de-emphasized and struck through.
- Promotional demo USD price.
- Approximate LKR beneath.
- Saving badge in USD or percentage, matching the offer rule.

Crossed-out pricing appears only when a demo promotion is actually attached.

### 12.3 Actions

- **View package:** opens the package-details dialog.
- **Start request:** activates the correct service surface and prefills supported fields.

Do not make the whole card clickable when it contains both actions.

### 12.4 Offer rule model

Each promotion records:

- Service.
- Offer name and value.
- Valid-from and valid-until dates.
- Eligibility statement.
- Exclusions.
- Maximum adjustment where applicable.
- Non-stacking rule.
- Eligible package identifiers.

## 13. Package Details Dialog

Use a native `<dialog>` as progressive enhancement, with a non-dialog in-page details fallback if dialog support is unavailable.

The dialog contains:

- Package heading and image.
- Route/period summary.
- Included and excluded items.
- Demo price breakdown.
- Attached promotion and full rules.
- Exact-vehicle and confirmation boundary.
- Close control.
- Start-request action.

Behavior requirements:

- Opening moves focus into the dialog.
- Escape and the visible Close control close it.
- Focus returns to the invoking card action.
- Background content is inert while modal.
- Reduced motion removes entrance transitions.

## 14. Catalog Controls

### 14.1 Homepage filters

Filter by service and update both visible cards and a polite result-count announcement.

### 14.2 Service filters

- **Ride:** All, City, South Coast, Hill Country, Heritage.
- **Rent:** All, Compact, SUV, MPV, Short hire (3–4 days), Extended hire (5–7 days).
- **Airport services:** region chips that correspond to actual catalog records. Date, party, and luggage remain search/suitability criteria rather than static catalog filters.

Only filters supported by the demo dataset should appear. Do not add decorative controls that produce no result change.

### 14.3 Show more

On mobile service pages, display four of each six-card service catalog initially. A native **Show 2 more packages** button reveals the final two and announces the new total. The eight-card homepage catalog is not governed by this control: service filtering keeps it manageable, and all matching homepage cards remain available without an infinite-loading treatment.

### 14.4 Modify search summary

After a search, show a compact summary above results. Desktop may use a restrained sticky bar. Mobile uses a normal disclosure that does not occupy persistent viewport space.

## 15. Service Surface Designs

### 15.1 Ride

Headline: **Every stop, one clear route.**

Order:

1. Visual Ride hero and route promise.
2. Route builder and schematic map.
3. Modify-search summary.
4. Eligible exact vehicles and hold state.
5. Six Ride packages.
6. Two Ride promotions.
7. Supporting route and confirmation information.

Ride catalog:

1. Colombo Evening Circuit.
2. Negombo and Colombo Day.
3. Galle and Mirissa South Coast.
4. Kandy Day Route.
5. Sigiriya and Dambulla Heritage Route.
6. Ella and Nuwara Eliya Hill Country Route.

Retain add, remove, reorder, text fallback, live announcements, and local-only location concept behavior.

### 15.2 Rent

Headline: **Choose the vehicle before the dates.**

Order:

1. Visual Rent hero.
2. Exact self-drive-eligible fleet catalog.
3. Date, location, and eligibility search.
4. Modify-search summary.
5. Eligible exact-unit results and hold state.
6. Six Rent packages.
7. Two Rent promotions.
8. Handover preparation facts.

Rent catalog:

1. City Compact Three-Day Hire.
2. Coastal Compact Four-Day Hire.
3. Highland SUV Five-Day Hire.
4. Family MPV Four-Day Hire.
5. Seven-Day Island Hire.
6. Airport Handover Weekend.

Do not request document uploads. Production checks approved original documents at handover.

### 15.3 Airport Transfer

Headline: **Leave with time on your side.**

Order:

1. Visual departure hero.
2. Origin, airport, flight, party, and date search.
3. Provider-neutral schematic map and staff-reviewed pickup recommendation.
4. Modify-search summary.
5. Exact vehicles and hold state.
6. Six departure packages.
7. Two Transfer promotions.
8. Timing and confirmation explanation.

Transfer catalog:

1. Colombo to CMB.
2. Negombo to CMB.
3. Galle to CMB.
4. Mirissa or Weligama to CMB.
5. Kandy to CMB.
6. Ella or Nuwara Eliya to CMB.

### 15.4 Airport Pickup

Headline: **Land. Meet. Continue.**

Order:

1. Visual arrival hero.
2. Airport, flight, destination, party, luggage, meet-and-greet, and name-board search.
3. Provider-neutral schematic map.
4. Modify-search summary.
5. Exact vehicles and hold state.
6. Six arrival packages.
7. Two Pickup promotions.
8. Meeting and confirmation explanation.

Pickup catalog:

1. CMB to Colombo.
2. CMB to Negombo.
3. CMB to Galle.
4. CMB to Mirissa or Weligama.
5. CMB to Kandy.
6. CMB to Sigiriya or Dambulla.

### 15.5 Shared availability, suitability, and exception states

Every service surface must demonstrate the accepted lifecycle, not only a successful search:

- Availability excludes confirmed/pending bookings, manual or offline bookings, maintenance, turnaround buffers, and unexpired exact-vehicle holds.
- Chauffeured-service suitability also requires the tied driver to be available for the requested period.
- Passenger, luggage, accessibility, and service-eligibility criteria filter exact vehicles before selection.
- The artifact uses deterministic labeled demo states; it must not imply that these are live production availability results.
- A no-result state explains why no exact vehicle matches and offers valid alternatives: adjust timing, reduce/change party or luggage criteria where appropriate, choose another eligible vehicle/class, or request a staff-reviewed custom quote.
- A custom-quote state never fabricates an immediate amount.
- Selecting an exact eligible unit starts the visible 15-minute hold.
- Hold expiry or explicit release returns the unit to the deterministic demo availability set and announces the change.
- A staff-confirmed result remains distinct from search availability and from a temporary hold.

Manual/offline booking presence, maintenance, buffers, tied-driver availability, no-result alternatives, custom quotes, hold expiry, and release may be represented as concise deterministic demonstrations rather than a second rules engine.

## 16. Promotion Inventory

### Ride

- 8% plan-ahead adjustment.
- 10% return-leg adjustment.

### Rent

- 20% off the fourth day.
- Seventh day at 50%.

### Airport Transfer

- 10% plan-ahead adjustment.
- 12% off an eligible paired second airport journey.

### Airport Pickup

- Eligible meet-and-greet included.
- 10% family-arrival adjustment.

The homepage features one promotion per service. Service pages show both relevant promotions.

## 17. Responsive Design

### Wide desktop

- Homepage packages: four columns.
- Service packages: three columns.
- Hero and launcher use layered split composition.
- Booking form/map pairs remain side by side where useful.

### Tablet

- Package and fleet catalogs use two columns.
- Hero launcher remains prominent but stops overlapping when space becomes constrained.
- Booking/map pairs stack when either side would become cramped.

### Mobile

- One readable package card per row.
- Package cards keep the same semantic source order at every width: image, heading/meta, supporting facts, price, then actions. Mobile may shorten the image crop but must not reorder those regions visually or in the DOM.
- Service catalogs show four cards initially, then **Show 2 more packages**; the homepage catalog uses service filtering instead.
- Filters wrap or scroll only when each item retains a minimum 44px target.
- Dialog becomes a near-full-screen sheet while retaining native dialog behavior.
- No page-level horizontal overflow at 320 or 390 pixels.
- No persistent sticky control may consume excessive vertical space.

Responsive styling must preserve DOM and keyboard order; CSS `order` must not contradict semantic source order.

## 18. Accessibility

- WCAG 2.2 AA target.
- Semantic landmarks and one primary heading per active surface.
- Native links, buttons, labels, fieldsets, selects, and dialog.
- Explicit label/control relationships.
- Visible `:focus-visible` treatment.
- `aria-current` for active service navigation.
- `aria-expanded` for menu/disclosure state.
- `aria-pressed` only where a button represents a persistent toggle.
- Polite live regions for filter counts, show-more counts, stop changes, and selection summaries.
- Descriptive action names; avoid repeated ambiguous “View more” links.
- Informative image alt text; empty alt for decorative imagery.
- No color-only state communication.
- Logical focus return from dialog.
- Full keyboard exercise of menu, filters, cards, dialog, route editing, select controls, and exact-vehicle choice.

## 19. Motion

Allowed motion:

- Service-controlled hero image transition.
- Subtle image crop change on pointer hover.
- Filter, selection, and dialog state transitions.
- One restrained reveal sequence per major section.

Disallowed motion:

- Autoplay carousel.
- Parallax.
- Bouncing badges.
- Infinite loading indicators.
- Essential information hidden behind entrance animation.

`prefers-reduced-motion: reduce` disables nonessential transitions and image movement.

## 20. Prototype Data and Rendering

Keep the artifact standalone. Use small plain JavaScript data collections for repeated packages, promotions, destinations, vehicles, drivers, and reviews when this reduces duplicated markup without hiding semantic content from no-script users.

### 20.1 Artifact-only commercial content authority

The approved review direction authorizes the builder to create the realistic synthetic commercial detail needed to make the artifact complete: package base prices, promotion-linked prices and savings, inclusions, exclusions, validity windows, maximum adjustments, and package-to-promotion associations. This authority is limited to the standalone artifact and review/staging fixtures. It does not establish production rates, policies, availability, or contractual terms.

The builder must:

- Keep every created commercial value visibly marked as Demo.
- Use the approved promotion inventory in section 16; do not invent additional discount mechanics.
- Keep crossed-out prices and savings mathematically consistent with the attached static demo promotion.
- Use USD as the source display value and one fixed artifact conversion: **Demo conversion: US$1 ≈ LKR 320; fixed review value, not live FX.** Show that note anywhere approximate LKR prices are explained and never imply a live exchange rate.
- Keep inclusions and exclusions factual within the synthetic scenario; do not turn them into production policy, legal promises, or unsupported service claims.
- Never create ratings, real-customer proof, scarcity, live inventory, instant-confirmation claims, provider credentials, or legal terms.

### 20.2 Deterministic record contract

Repeated records use stable IDs and explicit static relationships rather than inferring commercial rules from traveler input.

A package record contains at minimum:

- Package ID and service ID.
- Title, image reference, alt text, Demo status, and supported filter tags.
- Route, period, or duration summary and its service-relevant facts.
- Demo USD base price and optional attached promotional USD price.
- Zero or more promotion IDs whose values and rules match the displayed pricing.
- A deterministic prefill payload as defined below.

A promotion record contains the fields in section 12.4 and an explicit list of eligible package IDs. Destination, vehicle, chauffeur, review, and deterministic availability-state records likewise use stable IDs and direct references where they interact.

Availability, suitability, promotion attachment, and exceptional-result examples are scripted fixtures, not computed commercial truth. The artifact must not implement a second pricing, promotion, or availability rules engine. Small rendering, filtering, fixed-currency conversion, date/hold countdown, and state-transition helpers are permitted only where they directly demonstrate the approved interaction.

### 20.3 Action and prefill contract

Every action resolves through its originating record, activates the correct service surface, updates the URL/deep link through the existing surface mechanism, scrolls to the full request form or relevant catalog, and moves focus to the first required field that remains blank. Prefill must never overwrite a value the traveler entered later in the same session without an explicit new action.

Deterministic mappings are:

- **Homepage launcher:** carry only the fields entered for the chosen service into its full request form. Leave all additional criteria blank and focus the first required blank field. No request is submitted.
- **Destination tile:** target Ride, prefill the tile location as destination, leave origin, schedule, party, and luggage criteria blank, then focus origin.
- **Ride package:** target Ride and prefill the package's defined origin, ordered intermediate stops, and destination. Leave date, time, party, luggage, and accessibility criteria blank, then focus the first required schedule field.
- **Rent package:** target Rent and prefill the package's vehicle-class or exact-unit interest plus stated duration. Leave pickup/return dates, handover location, and eligibility declarations blank, then focus pickup date.
- **Airport Transfer package:** target Airport Transfer and prefill its origin and CMB as departure airport. Leave flight, date, time, party, luggage, and accessibility criteria blank, then focus the first required flight or schedule field.
- **Airport Pickup package:** target Airport Pickup and prefill CMB as arrival airport plus the package destination. Leave flight, date, time, party, luggage, accessibility, meet-and-greet, and name-board fields blank, then focus the first required flight or schedule field.
- **View eligible packages:** activate the promotion's service, apply its explicit eligible-package ID set to the service catalog, scroll to that catalog, and announce the visible result count. It does not calculate eligibility from traveler data.
- **Start request from a promoted package:** carry the package ID and attached promotion ID into the visible request summary as Demo context. State that final applicability and price remain subject to staff review and confirmation.

The dialog's Start request action uses the same package mapping as its invoking card. Closing or completing any prefill action returns the interface to a deterministic, keyboard-operable state.

### 20.4 Rendering balance

- Core first-view content and essential navigation remain in authored HTML.
- Repeated catalogs may render from local data after a complete no-script fallback list or equivalent readable fallback.
- Reuse current surface-switching, route, map, hold, and reduced-motion logic where it remains correct.
- Do not add a framework, template engine, external package, or network runtime dependency.

The builder may choose exact function and class names. They may not change approved content counts, interaction behavior, truth boundaries, record relationships, prefill behavior, or information order without returning for approval.

## 21. Privacy, Security, and Performance

- No personal, location, or itinerary data in `localStorage`.
- Device location remains user initiated, optional, and local only.
- No external scripts, fonts, images, trackers, or embeds.
- Self-host Allo and every image.
- Use explicit image dimensions and stable aspect ratios.
- Use `fetchpriority="high"` only for the default LCP hero image.
- Lazy-load below-fold images.
- Use responsive image sizes or optimized source dimensions where beneficial.
- Preserve textual itinerary and booking controls when maps or script enhancement fail.
- Avoid rendering all hidden catalog images eagerly where show-more content can remain lazy.

## 22. Staff Preview Boundary

Keep the current restrained Operate-mode staff preview. Public visual language may appear only in small brand details, not as large marketing imagery or promotional card treatments.

No public redesign task may weaken staff permissions, MFA expectations, audit presentation, privacy controls, or operational priority.

## 23. Acceptance Criteria

The redesigned artifact is ready for client review only when all criteria pass.

### Content

- Supplied artifact logos appear correctly on light and dark surfaces.
- Homepage shows exactly eight featured packages, four promotions, six destinations, five vehicles, four chauffeurs, and four review examples.
- Each service shows exactly six packages and two promotions.
- Every synthetic package, promotion, destination/supporting image, vehicle, chauffeur, and review record carries its required Demo label.
- Demo USD/LKR pairs use the disclosed fixed review conversion; promotional prices and savings match their statically attached offer.
- Every downloaded destination image has a complete source/licence entry in `docs/designs/spinellanka-client-ui-review-assets.md`, with any required credit present in the artifact.
- No unverified production claim is presented as fact.

### Behavior

- The initial homepage hero presents four equal service choices and no tailored launcher fields until the traveler explicitly selects a service.
- Homepage service selection changes the image, launcher labels, and fields without autoplay.
- Launcher values prefill the selected full service surface and focus its first required blank field without submitting a request.
- Destination, package, dialog, and promotion actions follow the deterministic mappings in section 20.3, including correct service, field, scroll, focus, package ID, and promotion ID state.
- Filters change visible packages and announce accurate result counts; promotion links expose only their explicit eligible-package set.
- Mobile service-page **Show 2 more packages** reveals the final two records and announces the count; it does not govern the homepage catalog.
- Package dialog opens, closes, keeps modal interaction inside the native dialog, and returns focus to its invoker.
- Ride stop add/remove/reorder continues updating itinerary and schematic map.
- Demonstrated availability excludes confirmed/pending and manual/offline bookings, maintenance, turnaround buffers, and unexpired holds.
- Chauffeured-service results also demonstrate tied-driver availability; passenger, luggage, accessibility, and service eligibility affect deterministic exact-vehicle results.
- A no-result path explains the mismatch and offers valid alternatives or a staff-reviewed custom quote; the custom-quote path never fabricates an immediate amount.
- Exact-vehicle selection starts the visible 15-minute hold. Hold expiry and explicit release return the unit to deterministic demo availability and announce the change.
- Search availability, a temporary hold, and staff confirmation remain visibly distinct states.
- Mobile menu and every native form control remain operable.
- Reduced motion removes nonessential movement.

### Rendering

Review 1440, 768, 390, and 320 pixel widths.

- No horizontal page overflow.
- No broken images or missing fonts.
- No clipped headings, prices, controls, badges, or footer content.
- No unreadably small cards.
- No large accidental voids like those visible in the supplied LessTaxi captures.
- Public and staff modes remain visually appropriate to their different purposes.

### Technical checks

- No browser console errors.
- No blocking Impeccable detector findings.
- No blocking design-taste findings after justified, documented exceptions.
- Keyboard, focus, menu, dialog, filters, select, show-more, exact-vehicle hold/release, and reduced-motion states exercised in a real browser.
- HTML structure remains valid enough for target browsers to preserve intended semantics.
- Artifact has no external runtime dependency or remote image request.
- Artifact uses explicit static record relationships and deterministic state fixtures; it contains no duplicate pricing, promotion, or availability rules engine.
- No-script content preserves essential navigation, package discovery, and booking-boundary information.

## 24. Delivery Sequence and Gates

1. Approve this design specification.
2. Write a detailed implementation plan.
3. Consult current Modern Web Guidance for the exact HTML/CSS/JS features before editing.
4. Update the standalone review artifact and local review assets only.
5. Run Impeccable and design-taste review loops.
6. Render and inspect desktop, tablet, mobile, keyboard, dialog, filter, and reduced-motion states.
7. Present the revised artifact to the client/user.
8. Apply requested artifact adjustments.
9. Obtain explicit approval for production implementation.
10. Implement through existing Laravel controllers, services, Blade, Livewire, and Filament boundaries.
11. Extend environment-guarded staging fixtures and verify production excludes synthetic records.
12. Synchronize `DESIGN.md` and `.impeccable/design.json` from the shipped production result.
13. Run the full repository verification suite.

No production Laravel file, root `index.html`, production design authority, commit, or pull request belongs to the artifact-redesign phase.

## 25. Builder-Owned Calls

The implementer may decide the following without reopening product scope:

- Exact CSS class and custom-property names.
- Exact local data-object structure for repeated catalog records.
- Which open-licence source supplies each approved destination image, provided the licence and credit are recorded.
- Exact responsive breakpoints within the required reviewed widths.
- Exact transition durations within the reduced-motion rules.
- Small copy edits needed to keep headings within two lines and controls unambiguous.
- Exact placement of concise Demo badges when persistent labeling remains clear.

The implementer may not invent additional discount mechanics or present any synthetic price, claim, policy, rating, scarcity signal, credential, or evidence as production truth. Builder-created commercial detail is limited to the visibly labeled artifact-only authority in section 20.1.
