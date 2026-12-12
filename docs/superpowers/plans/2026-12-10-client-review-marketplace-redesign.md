# Spinellanka Client-Review Marketplace Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Recompose the standalone `docs/designs/spinellanka-client-ui-review.html` artifact into a visually rich, image-led Sri Lankan mobility marketplace with local openly licensed destination imagery, stylized synthetic chauffeur/vehicle artwork, full deterministic catalog/prefill/dialog/filter/hold/availability interactions, and a complete asset provenance manifest (`docs/designs/spinellanka-client-ui-review-assets.md`) without modifying Laravel production code or design authorities.

**Architecture:** Recompose the public markup, CSS design system, and inline vanilla JavaScript in place inside the single standalone HTML artifact while preserving proven interaction foundations (surface switching, deep links, native popover mobile nav with fallback, Ride stop editing, schematic SVG maps, exact-vehicle selection, reduced-motion handling, and the restrained Operate-mode `#staff-preview` surface). Store repeated synthetic catalog, promotion, destination, fleet, chauffeur, review, and deterministic availability-state fixtures in one declarative `<script id="review-catalog-data" type="application/json">` block and expose pure deterministic helpers under `window.SpinellankaReviewCore` so Node 26 `node:test` checks can verify every non-trivial behavior without adding any build pipeline or package dependencies. Author core first-view HTML and readable no-script fallbacks directly in the document so essential navigation, package discovery, and booking boundaries remain usable without JavaScript.

**Tech Stack:** Standalone HTML5, modern CSS (self-hosted Allo 1.0.3 variable font, native `<dialog>`, Popover API with feature-detected fallback), plain vanilla ES2022+ browser JavaScript (zero frameworks, zero external runtime dependencies, zero CDN requests), local WebP/SVG/PNG assets (`cwebp` for optimization), Node 26 built-in `node:test` + headless Google Chrome CDP for verification, Impeccable CLI detector, and `design-taste-frontend` inspector.

**Spec:** `docs/superpowers/specs/2026-12-10-client-review-marketplace-redesign-design.md`

## Global Constraints

- **Standalone artifact scope only:** Modify only `docs/designs/spinellanka-client-ui-review.html`; create/update only `docs/designs/spinellanka-client-ui-review-assets.md` and local review assets under `docs/designs/review-assets/`. Do NOT modify production Laravel files, root `index.html`, `DESIGN.md`, `.impeccable/design.json`, production fixtures/rates/policies, Filament/admin implementation, or unrelated working-tree changes.
- **No Git write operations:** Do NOT reset, clean, revert, stage, commit, create a branch, create a worktree, or open a PR unless explicitly requested by the user. (Tasks below intentionally omit `git commit` steps.)
- **Zero external runtime requests or dependencies:** No frameworks, template engines, build pipelines, npm packages, remote CDNs, external fonts, or remote image hotlinks. Self-host Allo (`../../public/fonts/allo/AlloVariable.woff2`) and all imagery.
- **Preserve existing local assets untouched:** Reuse `../../public/images/hero-transport.webp` (`1280×715`), `deal-ride.webp` (`1280×715`), `deal-rent.webp` (`1280×715`), `deal-airport-transfer.webp` (`1280×715`), `deal-airport-pickup.webp` (`1280×715`), `../../images/logo4.png` (`376×82`, white logo for navy/dark/photo surfaces), and `../../images/spinellanka_logo.png` (`667×374`, blue logo for light surfaces; remove the temporary diamond SVG wordmark from public header/footer). Preserve `../../images/logo.svg` untouched.
- **Exact service order everywhere:** `1. Ride`, `2. Rent`, `3. Airport Transfer`, `4. Airport Pickup`.
- **Exact approved headlines:** Home: `Sri Lanka, driven around you.`; Ride: `Every stop, one clear route.`; Rent: `Choose the vehicle before the dates.`; Airport Transfer: `Leave with time on your side.`; Airport Pickup: `Land. Meet. Continue.`
- **Exact content counts:** Homepage = `8` featured packages (2/service), `4` promotions (1/service), `6` destination tiles, `5` exact synthetic vehicles, `4` synthetic chauffeurs, `4` synthetic review examples. Each service surface = `6` packages and `2` promotions.
- **Hero & launcher discipline:** Default homepage hero shows `hero-transport.webp` (`fetchpriority="high"` only here) and four equal service choices with NO preselected service-specific launcher fields until the traveler explicitly chooses a service. Service selection switches hero image, launcher labels, and minimal fields; NO autoplay.
- **Truth, Demo labeling, and currency rules:** One persistent top ribbon: `Client review · synthetic demo content`. Compact `Demo` badge on every synthetic package, promotion, destination/supporting image, vehicle, chauffeur, and review. USD primary + approximate LKR secondary using one fixed conversion: `Demo conversion: US$1 ≈ LKR 320; fixed review value, not live FX.` Crossed-out pricing ONLY when a static demo promotion is attached, with savings mathematically matching the approved section 16 promotion inventory. No ratings, fake customers, scarcity, inventory counters, units sold, countdown urgency, credentials, legal claims, live dispatch/tracking, automatic flight tracking, or instant confirmation.
- **Booking & privacy invariants:** Advance-only scheduling, `Asia/Colombo` schedule authority, exact-vehicle selection, visible 15-minute checkout hold, every submission remains pending until staff confirmation. Optional Ride device location starts only after explicit user action + browser permission, stays local in memory, and NEVER writes to `localStorage`, `sessionStorage`, cookies, or network requests. Text itinerary and booking controls remain usable without map or script enhancement.
- **Palette & visual rules:** Spinel Navy (`#0C1445`), Soft Spinel Navy (`#18235D`), Ceylon Amber (`#FBBF24`, accessible dark amber `#8A4B00` for text on light), Cloud Canvas (`#F8FAFC`), Paper (`#FFFFFF`), Ink (`#0F172A`), Muted (`#475569`). Green (`#176B48` on `#E2F5EB`) is semantic eligibility/availability ONLY. No decorative gradients, no glassmorphism, no emoji icons, no CSS `order` contradicting DOM/keyboard source order. Minimum 13px labels/rules, ≥16px body, ≥44×44px touch targets, 3px `:focus-visible` ring, WCAG 2.2 AA contrast, `prefers-reduced-motion: reduce` respected.
- **Staff preview boundary:** Keep `#staff-preview` in restrained Operate mode without marketing imagery or promotional card treatments.
- **Mandatory pre-edit workflows:** Query Graft before touching/searching application source (direct file tools are allowed for docs and standalone artifact files Graft does not index); run `modern-web-guidance` search & retrieve BEFORE the first HTML/CSS/JS edit and cite applied guides in delivery; read `.gemini/skills/impeccable/reference/craft-floor.md` immediately before UI edits; follow Impeccable and `design-taste-frontend` review loops.

## Review Focus

1. **Prefill clobbering user edits (Spec §20.3):** If a traveler prefills a service form from the homepage launcher or a package card, then edits a field (e.g., changes origin or date), subsequent re-renders or secondary state updates must NEVER overwrite fields the traveler edited unless the traveler explicitly triggers a new prefill action. Pinned in Task 2 (`resolvePrefillPatch` user-edited guard test) and Task 7 (browser prefill test).
2. **Hold timer leaks & stale expiry collisions (Spec §15.5):** Selecting a second vehicle, clicking Release hold, simulating expiry, or switching services while a 15-minute hold countdown is active must clear the prior timer handle so timers never double-tick, stale expiry never overwrites a newer hold, and expired/released units deterministically return to available. Pinned in Task 2 (`createHoldManager` lifecycle tests) and Task 7 (browser hold/expiry/release test).
3. **Promotion filter interaction with category chips & mobile Show More (Spec §§14.2, 14.3, 20.3):** Activating "View eligible packages" from a promotion narrows a service catalog to 1–2 explicit package IDs; clicking a category/region chip or "All" must clear the promotion filter, mobile "Show 2 more packages" must never appear when `<= 4` cards match or on the homepage, and polite live announcements must match exact rendered counts. Pinned in Task 2 (`filterPackages` + `sliceCatalogForViewport` tests) and Task 7 (browser filter/show-more test).
4. **Native `<dialog>` Escape/Close focus return & non-dialog fallback (Spec §13):** Opening Package Details must move focus into the dialog, closing via Escape or Close button must restore focus to the exact invoking "View package" button, clicking "Start request" inside the dialog must close the dialog before scrolling/focusing the target service's first blank required field, and disabling `showModal` must cleanly activate the in-page fallback with equivalent focus management. Pinned in Task 5 & Task 7 (browser dialog + fallback test).
5. **No-script readability, denied geolocation fallback, and zero-`localStorage` invariant (Spec §§20.4, 21):** Disabling JavaScript must leave essential navigation, homepage discovery, catalog fallbacks, text itinerary controls, and booking boundaries readable; denying or lacking `navigator.geolocation` on Ride must leave the route editor and schematic map fully usable; across all interactions `localStorage.length` must remain `0`. Pinned in Task 2, Task 6, and Task 7 (browser no-js + geolocation denial + storage audit).

---

## File Structure

- **Create:** `docs/designs/review-assets/` (16 optimized local files):
  - 7 openly licensed Sri Lankan destination WebP photographs (`1200×800`, 3:2 landscape, optimized via `cwebp -q 82`):
    - `dest-colombo.webp`
    - `dest-negombo.webp`
    - `dest-galle.webp`
    - `dest-mirissa-weligama.webp`
    - `dest-kandy.webp`
    - `dest-sigiriya-dambulla.webp`
    - `dest-ella-hill-country.webp`
  - 4 stylized synthetic chauffeur portrait SVGs (`viewBox="0 0 320 320"` — editorial geometric portraits, never photos of real people):
    - `chauffeur-nadeesha.svg`
    - `chauffeur-kavindu.svg`
    - `chauffeur-malini.svg`
    - `chauffeur-tharuka.svg`
  - 5 staging vehicle-class side-profile SVGs (`viewBox="0 0 480 240"` — Spinel Navy/Cloud/Amber architectural illustrations clearly labeled as Demo staging artwork, never portrayed as verified fleet photography):
    - `vehicle-city-compact.svg` (`SYNTH-003`)
    - `vehicle-coastline-sedan.svg` (`SYNTH-001`)
    - `vehicle-highland-suv.svg` (`SYNTH-002`)
    - `vehicle-family-mpv.svg` (`SYNTH-005`)
    - `vehicle-island-touring-van.svg` (`SYNTH-004`)
- **Create:** `docs/designs/spinellanka-client-ui-review-assets.md` — Complete source, creator, canonical URL, commercial-use licence name & URL, download date, and required attribution manifest for all non-project destination images and created synthetic review illustrations.
- **Modify:** `docs/designs/spinellanka-client-ui-review.html` — Complete standalone recomposition of public marketplace UI, CSS design system, declarative JSON fixtures, `SpinellankaReviewCore` deterministic logic, interactive DOM controllers, native `<dialog>` + fallback, and preserved Operate-mode `#staff-preview`.
- **Scratch test/verification scripts (outside repo, in `<appDataDir>/brain/<conversation-id>/scratch/`):**
  - `review-artifact.test.mjs` — Node 26 `node:test` unit/contract suite validating JSON fixture invariants and `SpinellankaReviewCore` pure functions.
  - `browser-verify.mjs` — Headless Chrome CDP verification script exercising 1440/768/390/320px viewports, overflow, image/font integrity, zero external requests, keyboard/focus/dialog/filter/show-more/stop-editor/hold/expiry/release/custom-quote/geolocation/reduced-motion/no-js states.

---

### Task 1: Pre-Edit Craft Gates, Open-Licence Destination Imagery, Synthetic Illustrations, and Asset Manifest

**Files:**
- Create: `docs/designs/review-assets/dest-colombo.webp`
- Create: `docs/designs/review-assets/dest-negombo.webp`
- Create: `docs/designs/review-assets/dest-galle.webp`
- Create: `docs/designs/review-assets/dest-mirissa-weligama.webp`
- Create: `docs/designs/review-assets/dest-kandy.webp`
- Create: `docs/designs/review-assets/dest-sigiriya-dambulla.webp`
- Create: `docs/designs/review-assets/dest-ella-hill-country.webp`
- Create: `docs/designs/review-assets/chauffeur-nadeesha.svg`
- Create: `docs/designs/review-assets/chauffeur-kavindu.svg`
- Create: `docs/designs/review-assets/chauffeur-malini.svg`
- Create: `docs/designs/review-assets/chauffeur-tharuka.svg`
- Create: `docs/designs/review-assets/vehicle-city-compact.svg`
- Create: `docs/designs/review-assets/vehicle-coastline-sedan.svg`
- Create: `docs/designs/review-assets/vehicle-highland-suv.svg`
- Create: `docs/designs/review-assets/vehicle-family-mpv.svg`
- Create: `docs/designs/review-assets/vehicle-island-touring-van.svg`
- Create: `docs/designs/spinellanka-client-ui-review-assets.md`

**Interfaces:**
- Consumes: Existing local assets in `public/images/*.webp`, `images/logo4.png`, `images/spinellanka_logo.png`.
- Produces: 16 local relative asset paths (`review-assets/*.webp`, `review-assets/*.svg`) referenced by `docs/designs/spinellanka-client-ui-review.html` and documented in `docs/designs/spinellanka-client-ui-review-assets.md` with attribution snippets for the artifact footer.

- [ ] **Step 1: Run mandatory Modern Web Guidance searches and retrievals before any UI work**

Run focused queries (2–5 words each) for the exact platform features used in this redesign:
```sh
npx -y modern-web-guidance@latest search "modal dialog focus return" --skill-version 2026_11_10-47b4c80e
npx -y modern-web-guidance@latest search "popover mobile navigation menu" --skill-version 2026_11_10-47b4c80e
npx -y modern-web-guidance@latest search "responsive images fetchpriority lazy" --skill-version 2026_11_10-47b4c80e
npx -y modern-web-guidance@latest search "accessible forms live regions" --skill-version 2026_11_10-47b4c80e
```
Then run `npx -y modern-web-guidance@latest retrieve "<matched-ids>"` for every relevant guide returned, read all retrieved guides in full, and record exact guide IDs and verbatim quotes for the final delivery response.

- [ ] **Step 2: Run Impeccable setup & read craft floor before any UI edits**

Run `.gemini/skills/impeccable/scripts/impeccable context --target docs/designs/spinellanka-client-ui-review.html` (if launcher fails, follow the skill's direct-read fallback), and read `/Users/akash/.gemini/config/skills/impeccable/reference/craft-floor.md` in full.

- [ ] **Step 3: Search and download 7 commercially usable open-licence Sri Lankan destination photographs**

Use `design-taste-frontend`'s open-archive asset fetcher (filtering strictly to `safe` commercial-use licences: CC0, Public Domain, CC BY, CC BY-SA — never NC or ND):
```sh
mkdir -p docs/designs/review-assets
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Colombo Sri Lanka skyline" --license safe --orientation landscape --min-width 1000 --limit 5 --json
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Negombo beach lagoon Sri Lanka" --license safe --orientation landscape --min-width 1000 --limit 5 --json
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Galle Fort Sri Lanka lighthouse" --license safe --orientation landscape --min-width 1000 --limit 5 --json
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Mirissa beach Sri Lanka" --license safe --orientation landscape --min-width 1000 --limit 5 --json
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Kandy lake Sri Lanka" --license safe --orientation landscape --min-width 1000 --limit 5 --json
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Sigiriya rock Sri Lanka" --license safe --orientation landscape --min-width 1000 --limit 5 --json
node /Users/akash/.agents/skills/design-taste-frontend/scripts/assets.mjs "Ella Sri Lanka tea hills" --license safe --orientation landscape --min-width 1000 --limit 5 --json
```
Download the best clear landscape photo for each destination via `assets.mjs --get <ref> --to <scratch>/raw-assets --name <slug> --width 1600`, inspect license/creator/source metadata, then resize/crop cleanly to `1200×800` (3:2 aspect) and encode locally as WebP (`cwebp -q 82 -resize 1200 0` or `sips` crop + `cwebp -q 82`) into `docs/designs/review-assets/dest-*.webp` so every WebP is `<= 160 KB` and has crisp framing with zero watermarks.

- [ ] **Step 4: Author 4 stylized synthetic chauffeur portrait SVGs and 5 staging vehicle-class SVGs**

Create clean, cohesive geometric SVG files (zero embedded external URLs, zero `<script>`, explicit `viewBox`, Spinel Navy `#0C1445` / Soft Navy `#18235D` / Cloud `#EEF2F7` / Paper `#FFFFFF` / Ceylon Amber `#FBBF24` palette):
- `docs/designs/review-assets/chauffeur-nadeesha.svg`, `chauffeur-kavindu.svg`, `chauffeur-malini.svg`, `chauffeur-tharuka.svg` (`viewBox="0 0 320 320"`): distinct stylized bust silhouettes with warm neutral geometric shading and subtle Sri Lankan coastal/hill motif backdrops — unmistakably synthetic illustrations, never photos of real people.
- `docs/designs/review-assets/vehicle-city-compact.svg` (`SYNTH-003` compact hatchback), `vehicle-coastline-sedan.svg` (`SYNTH-001` 3-box sedan), `vehicle-highland-suv.svg` (`SYNTH-002` higher-clearance SUV), `vehicle-family-mpv.svg` (`SYNTH-005` 3-row MPV), `vehicle-island-touring-van.svg` (`SYNTH-004` high-roof touring van) (`viewBox="0 0 480 240"`): crisp architectural side-profile illustrations on a calm navy/slate studio plane with distinct silhouettes, proportions, and subtle wheel/glass geometry.

- [ ] **Step 5: Write `docs/designs/spinellanka-client-ui-review-assets.md`**

Create the manifest documenting:
1. Preserved existing project assets (`public/images/*.webp`, `images/logo4.png`, `images/spinellanka_logo.png`, `images/logo.svg`) with exact intrinsic dimensions and staging/artifact-only authority note.
2. Every downloaded destination image (`dest-*.webp`) in a structured table/list recording all 7 required fields:
   - Local filename
   - Depicted subject
   - Creator (where supplied)
   - Canonical source URL
   - Licence name and URL (commercial-use open licence only)
   - Download date (`2026-12-10`)
   - Required attribution text (exact string to include in artifact footer)
3. All 9 created synthetic SVG illustrations (`chauffeur-*.svg`, `vehicle-*.svg`) marked as project-authored synthetic concept artwork (not real fleet photography or real staff portraits).

- [ ] **Step 6: Verify local assets and manifest completeness**

Run:
```sh
node -e '
const fs = require("fs");
const expected = [
  "dest-colombo.webp","dest-negombo.webp","dest-galle.webp","dest-mirissa-weligama.webp",
  "dest-kandy.webp","dest-sigiriya-dambulla.webp","dest-ella-hill-country.webp",
  "chauffeur-nadeesha.svg","chauffeur-kavindu.svg","chauffeur-malini.svg","chauffeur-tharuka.svg",
  "vehicle-city-compact.svg","vehicle-coastline-sedan.svg","vehicle-highland-suv.svg",
  "vehicle-family-mpv.svg","vehicle-island-touring-van.svg"
];
for (const f of expected) {
  const p = "docs/designs/review-assets/" + f;
  const st = fs.statSync(p);
  if (st.size < 500) throw new Error("Too small: " + p);
  if (f.endsWith(".svg")) {
    const txt = fs.readFileSync(p, "utf8");
    if (!txt.includes("<svg") || /https?:\/\//i.test(txt.replace(/http:\/\/www\.w3\.org\/2000\/svg/g, ""))) throw new Error("Invalid SVG: " + p);
  }
}
const md = fs.readFileSync("docs/designs/spinellanka-client-ui-review-assets.md", "utf8");
for (const f of expected) if (!md.includes(f)) throw new Error("Missing in manifest: " + f);
console.log("ALL 16 REVIEW ASSETS AND MANIFEST ENTRIES VERIFIED");
'
```
Expected: `ALL 16 REVIEW ASSETS AND MANIFEST ENTRIES VERIFIED` with exit code `0`.

---

### Task 2: Deterministic Catalog Fixtures & Pure Core Logic (`SpinellankaReviewCore`) — TDD

**Files:**
- Modify: `docs/designs/spinellanka-client-ui-review.html` (embed `<script id="review-catalog-data" type="application/json">` and `window.SpinellankaReviewCore` pure logic block)
- Test (scratch): `<appDataDir>/brain/<conversation-id>/scratch/review-artifact.test.mjs`

**Interfaces:**
- Consumes: Asset paths verified in Task 1 (`review-assets/*.webp`, `review-assets/*.svg`, `../../public/images/*.webp`).
- Produces:
  - Declarative JSON fixture block `<script id="review-catalog-data" type="application/json">` with exact keys: `fxRateLkrPerUsd` (`320`), `fxNote` (`"Demo conversion: US$1 ≈ LKR 320; fixed review value, not live FX."`), `services` (4 items in exact order: `ride`, `rent`, `airport-transfer`, `airport-pickup`), `promotions` (8 items), `packages` (24 items; exactly 8 with `featuredOnHome: true`, 2 per service), `destinations` (6 items), `vehicles` (5 items in exact order: `SYNTH-003`, `SYNTH-001`, `SYNTH-002`, `SYNTH-005`, `SYNTH-004`), `chauffeurs` (4 items), `reviews` (4 items), `availabilityScenarios` (deterministic fixture definitions per service).
  - Pure namespace `window.SpinellankaReviewCore` exporting:
    - `usdToLkr(usd: number): number`
    - `formatUsd(usd: number): string`
    - `formatApproxLkr(usd: number): string`
    - `validateCatalogFixtures(data): { ok: boolean, errors: string[] }`
    - `filterPackages(packages, { service, tag, promoId, promotions, homeOnly }): Package[]`
    - `sliceCatalogForViewport(packages, { isMobile, isHome, expanded }): { visible: Package[], hiddenCount: number, showMoreLabel: string | null }`
    - `resolvePrefillPatch(trigger, data, currentFields, userEditedKeys): { service: string, fields: Record<string, any>, focusFieldId: string, scrollTargetId: string, contextSummary: { packageId?: string, promotionId?: string, note?: string } | null }`
    - `mutateRideStops(stops: string[], action: { type: 'add'|'remove'|'up'|'down'|'set', index?: number, value?: string }): { stops: string[], announcement: string }`
    - `evaluateDemoAvailability(service, criteria, data, activeHold): { available: VehicleResult[], excluded: ExcludedUnit[], noResult: NoResultState | null }`
    - `createHoldManager()` returning `{ startHold(service, vehicleId, meta, nowMs), tick(service, nowMs), releaseHold(service), expireHold(service), submitRequest(service), getState(service) }` with explicit states `'idle' | 'held' | 'expired' | 'released' | 'pending_staff_confirmation'`.

- [ ] **Step 1: Lock exact commercial fixture table before writing tests**

Use these exact mathematically verified fixture records (all prices USD integer, `LKR = USD × 320`, crossed-out pricing ONLY when `promotionIds.length > 0`, every saving matching section 16's promotion inventory):

**8 Promotions (4 with `featuredOnHome: true`, 1 per service):**
1. `promo-ride-plan-ahead` (`ride`, `featuredOnHome: true`): `Plan-ahead Ride` · `8% off` · `01–31 January 2027` · max `US$15` · eligible `["pkg-ride-south-coast", "pkg-ride-colombo-evening"]`
2. `promo-ride-return-leg` (`ride`, `featuredOnHome: false`): `Return journey pair` · `10% off return leg` · `01 January – 28 February 2027` · max `US$20` · eligible `["pkg-ride-kandy-day", "pkg-ride-negombo-colombo"]`
3. `promo-rent-fourth-day` (`rent`, `featuredOnHome: true`): `Four-day self-drive` · `20% off day 4` · `01–28 February 2027` · max `US$20` · eligible `["pkg-rent-coastal-four-day", "pkg-rent-mpv-four-day"]`
4. `promo-rent-seventh-day` (`rent`, `featuredOnHome: false`): `Seven-day island hire` · `Day 7 at 50%` · `01 February – 31 March 2027` · max `US$45` · eligible `["pkg-rent-seven-day-island"]`
5. `promo-transfer-plan-ahead` (`airport-transfer`, `featuredOnHome: true`): `Advance departure plan` · `10% off` · `01 January – 28 February 2027` · max `US$18` · eligible `["pkg-transfer-galle-cmb", "pkg-transfer-colombo-cmb"]`
6. `promo-transfer-paired-leg` (`airport-transfer`, `featuredOnHome: false`): `Paired airport journeys` · `12% off paired leg` · `01 January – 28 February 2027` · max `US$22` · eligible `["pkg-transfer-mirissa-cmb", "pkg-transfer-kandy-cmb"]`
7. `promo-pickup-meet-greet` (`airport-pickup`, `featuredOnHome: true`): `Arrival welcome` · `Meet & greet included` · `01 January – 31 March 2027` · `US$12` included value · eligible `["pkg-pickup-cmb-colombo", "pkg-pickup-cmb-negombo"]`
8. `promo-pickup-family-arrival` (`airport-pickup`, `featuredOnHome: false`): `Family arrival` · `10% off` · `01 January – 28 February 2027` · max `US$20` · eligible `["pkg-pickup-cmb-galle", "pkg-pickup-cmb-kandy"]`

**24 Packages (6 per service; 8 marked `featuredOnHome: true`):**
- **Ride:**
  1. `pkg-ride-colombo-evening` (`City`) — `Colombo Evening Circuit` · Base `$100` → Promo `$92` (`promo-ride-plan-ahead`, `Save US$8 · 8% off`)
  2. `pkg-ride-negombo-colombo` (`City`) — `Negombo and Colombo Day` · Base `$120` ($60 out + $60 return) → Promo `$114` (`promo-ride-return-leg`, `Save US$6 · 10% off return leg`)
  3. `pkg-ride-south-coast` (`South Coast`, `featuredOnHome: true`, `homeTitle: "South Coast Day Route"`) — `Galle and Mirissa South Coast` · Base `$150` → Promo `$138` (`promo-ride-plan-ahead`, `Save US$12 · 8% off`)
  4. `pkg-ride-kandy-day` (`Hill Country`) — `Kandy Day Route` · Base `$160` ($80 out + $80 return) → Promo `$152` (`promo-ride-return-leg`, `Save US$8 · 10% off return leg`)
  5. `pkg-ride-sigiriya-heritage` (`Heritage`) — `Sigiriya and Dambulla Heritage Route` · Base `$185` (no promo)
  6. `pkg-ride-hill-country` (`Hill Country`, `featuredOnHome: true`, `homeTitle: "Hill Country Explorer"`) — `Ella and Nuwara Eliya Hill Country Route` · Base `$195` (no promo)
- **Rent:**
  7. `pkg-rent-city-three-day` (`Compact`, `Short hire (3–4 days)`) — `City Compact Three-Day Hire` · Base `$162` (3 × $54, no promo)
  8. `pkg-rent-coastal-four-day` (`Compact`, `Short hire (3–4 days)`, `featuredOnHome: true`, `homeTitle: "Four-Day Coast Hire"`) — `Coastal Compact Four-Day Hire` · Base `$220` (4 × $55) → Promo `$209` (`promo-rent-fourth-day`, `Save US$11 · 20% off day 4`)
  9. `pkg-rent-suv-five-day` (`SUV`, `Extended hire (5–7 days)`) — `Highland SUV Five-Day Hire` · Base `$390` (5 × $78, no promo)
  10. `pkg-rent-mpv-four-day` (`MPV`, `Short hire (3–4 days)`) — `Family MPV Four-Day Hire` · Base `$360` (4 × $90) → Promo `$342` (`promo-rent-fourth-day`, `Save US$18 · 20% off day 4`)
  11. `pkg-rent-seven-day-island` (`SUV`, `Extended hire (5–7 days)`, `featuredOnHome: true`, `homeTitle: "Seven-Day Island Hire"`) — `Seven-Day Island Hire` · Base `$546` (7 × $78) → Promo `$507` (`promo-rent-seventh-day`, `Save US$39 · Day 7 at 50%`)
  12. `pkg-rent-airport-weekend` (`Compact`, `Short hire (3–4 days)`) — `Airport Handover Weekend` · Base `$168` (3 × $56, no promo)
- **Airport Transfer:**
  13. `pkg-transfer-colombo-cmb` (`West Coast`) — `Colombo to CMB` · Base `$40` → Promo `$36` (`promo-transfer-plan-ahead`, `Save US$4 · 10% off`)
  14. `pkg-transfer-negombo-cmb` (`West Coast`) — `Negombo to CMB` · Base `$28` (no promo)
  15. `pkg-transfer-galle-cmb` (`South Coast`, `featuredOnHome: true`, `homeTitle: "Galle to CMB Departure"`) — `Galle to CMB` · Base `$90` → Promo `$81` (`promo-transfer-plan-ahead`, `Save US$9 · 10% off`)
  16. `pkg-transfer-mirissa-cmb` (`South Coast`) — `Mirissa or Weligama to CMB` · Base `$100` → Promo `$88` (`promo-transfer-paired-leg`, `Save US$12 · 12% off paired leg`)
  17. `pkg-transfer-kandy-cmb` (`Hill Country`, `featuredOnHome: true`, `homeTitle: "Kandy to CMB Departure"`) — `Kandy to CMB` · Base `$100` → Promo `$88` (`promo-transfer-paired-leg`, `Save US$12 · 12% off paired leg`)
  18. `pkg-transfer-ella-cmb` (`Hill Country`) — `Ella or Nuwara Eliya to CMB` · Base `$155` (no promo)
- **Airport Pickup:**
  19. `pkg-pickup-cmb-colombo` (`West Coast`, `featuredOnHome: true`, `homeTitle: "CMB to Colombo Arrival"`) — `CMB to Colombo` · Base `$54` ($42 fare + $12 demo meet & greet) → Promo `$42` (`promo-pickup-meet-greet`, `Meet & greet included · Save US$12`)
  20. `pkg-pickup-cmb-negombo` (`West Coast`) — `CMB to Negombo` · Base `$40` ($28 fare + $12 demo meet & greet) → Promo `$28` (`promo-pickup-meet-greet`, `Meet & greet included · Save US$12`)
  21. `pkg-pickup-cmb-galle` (`South Coast`, `featuredOnHome: true`, `homeTitle: "CMB to Galle Arrival"`) — `CMB to Galle` · Base `$100` → Promo `$90` (`promo-pickup-family-arrival`, `Save US$10 · 10% off`)
  22. `pkg-pickup-cmb-mirissa` (`South Coast`) — `CMB to Mirissa or Weligama` · Base `$108` (no promo)
  23. `pkg-pickup-cmb-kandy` (`Hill Country & Heritage`) — `CMB to Kandy` · Base `$110` → Promo `$99` (`promo-pickup-family-arrival`, `Save US$11 · 10% off`)
  24. `pkg-pickup-cmb-sigiriya` (`Hill Country & Heritage`) — `CMB to Sigiriya or Dambulla` · Base `$124` (no promo)

- [ ] **Step 2: Write the failing Node 26 `node:test` suite in scratch**

Create `<appDataDir>/brain/<conversation-id>/scratch/review-artifact.test.mjs` that loads `docs/designs/spinellanka-client-ui-review.html`, extracts `<script id="review-catalog-data">`, executes the `SpinellankaReviewCore` script block in a clean `vm` context, and asserts:
1. `validateCatalogFixtures(data).ok === true`: exact counts (`8` featured homepage packages, `2` per service; `6` packages per service; `8` promotions total, `4` featured on home, `2` per service; `6` destinations; `5` vehicles in spec order; `4` chauffeurs; `4` reviews), exact FX `320`, every promoted package has `promoUsd < baseUsd`, `promotionIds.length === 1`, reciprocal `eligiblePackageIds` membership, savings `<= maxAdjustmentUsd`, and non-promoted packages have `promoUsd === null` and `promotionIds.length === 0`.
2. `filterPackages` + `sliceCatalogForViewport`: homepage filters by service and NEVER returns a show-more label; service mobile returns 4 visible + `hiddenCount: 2` + `showMoreLabel: "Show 2 more packages"` when 6 match, returns all 6 when `expanded: true`, and returns `showMoreLabel: null` when a promotion narrows results to `<= 4`.
3. `resolvePrefillPatch` for all 7 trigger types (launcher per service, destination tile → Ride destination + focus `ride-origin`, Ride package → origin/stops/destination + focus `ride-date`, Rent package → vehicleInterest/duration + focus `rent-pickup-date`, Transfer package → origin + CMB + focus `transfer-flight`, Pickup package → CMB + destination + focus `pickup-flight`, promoted package → carries `packageId` + `promotionId` + staff-review note) AND verifies **Review Focus #1**: keys in `userEditedKeys` are NOT overwritten unless `trigger.explicit === true`.
4. `mutateRideStops`: add up to 5 stops, move up/down, remove, update text, emit clear polite announcements.
5. `evaluateDemoAvailability`: excludes confirmed/pending, manual/offline booking, maintenance, turnaround buffer, unexpired hold, and unavailable tied chauffeur; filters by passengers, luggage, accessibility, and service eligibility; returns `noResult` with valid alternatives + `customQuote: { amountUsd: null }` (never fabricates a price) when no unit matches.
6. `createHoldManager` (**Review Focus #2**): starting hold sets `remainingSeconds: 900` (`15:00`) and state `'held'`; switching vehicle replaces hold cleanly without duplicate timers; `releaseHold` transitions to `'released'` and returns unit to available; `tick` past 900s or `expireHold` transitions to `'expired'` and returns unit to available; `submitRequest` transitions to `'pending_staff_confirmation'` distinct from `'held'` and `'idle'`.

- [ ] **Step 3: Run test suite to verify it fails (RED)**

Run: `node --test <scratch>/review-artifact.test.mjs`
Expected: FAIL (`review-catalog-data` or `SpinellankaReviewCore` not found in current `docs/designs/spinellanka-client-ui-review.html`).

- [ ] **Step 4: Add `<script id="review-catalog-data" type="application/json">` and `window.SpinellankaReviewCore` to `docs/designs/spinellanka-client-ui-review.html`**

Insert the complete JSON fixture block and pure `SpinellankaReviewCore` IIFE (tagged with `<script id="review-core-logic">`) inside `docs/designs/spinellanka-client-ui-review.html`. Keep the module strictly pure (no DOM access inside `SpinellankaReviewCore` functions) so it executes identically in Node `vm` tests and in the browser.

- [ ] **Step 5: Run test suite to verify all tests pass (GREEN)**

Run: `node --test <scratch>/review-artifact.test.mjs`
Expected: PASS — all tests green with `0` failures.

---

### Task 3: Marketplace Design System CSS, Persistent Demo Ribbon, Light Header & Mobile Popover Nav, and Navy Footer

**Files:**
- Modify: `docs/designs/spinellanka-client-ui-review.html` (`<style>`, `<div class="demo-ribbon">`, `<header class="site-header">`, `<footer class="site-footer">`)

**Interfaces:**
- Consumes: Self-hosted `../../public/fonts/allo/AlloVariable.woff2`, `../../images/spinellanka_logo.png` (`667×374`), `../../images/logo4.png` (`376×82`), attribution lines from `docs/designs/spinellanka-client-ui-review-assets.md`.
- Produces: Complete responsive CSS design system (desktop `1440px`, tablet `768px`, mobile `390px` and `320px`), semantic shell landmarks, `.brand-logo-light` / `.brand-logo-dark` treatments, native popover mobile menu + feature-detected fallback, and `no-js` layout rules.

- [ ] **Step 1: Replace the `<style>` block with the marketplace design system**

Implement the approved Spinellanka visual tokens and layout rules:
- Self-hosted `@font-face` for `Allo` (`../../public/fonts/allo/AlloVariable.woff2`).
- Tokens: `--navy: #0c1445`, `--navy-soft: #18235d`, `--amber: #fbbf24`, `--amber-strong: #d99700`, `--amber-ink: #7c4300`, `--canvas: #f8fafc`, `--cloud: #eef2f7`, `--paper: #ffffff`, `--ink: #0f172a`, `--muted: #475569`, `--border: #cbd5e1`, `--border-soft: #e2e8f0`, `--positive: #047857`, `--positive-bg: #ecfdf5`, `--negative: #b91c1c`, `--negative-bg: #fef2f2`, `--warning: #92400e`, `--warning-bg: #fffbeb`.
- Zero decorative gradients, zero `backdrop-filter` glassmorphism, zero CSS `order` overrides that contradict DOM source order (remove every legacy `order: 1/2/3/4/5` rule from the old artifact!).
- Controlled depth via crisp hairline borders and one restrained surface shadow (`0 12px 30px rgba(12, 20, 69, 0.12)`) on overlapping hero launcher, raised cards on hover, mobile popover menu, and native `<dialog>`.
- Responsive grids:
  - Homepage featured packages: `4` cols wide (`>= 75rem`), `2` cols tablet (`48rem–74.99rem`), `1` col mobile (`< 48rem`).
  - Service 6-card catalogs: `3` cols wide (`>= 64rem`), `2` cols tablet (`48rem–63.99rem`), `1` col mobile (`< 48rem`).
  - Destinations (6 tiles): `3` cols desktop, `2` cols tablet, `1` col mobile (`<= 390px` single readable column).
  - Fleet (5 units): `3` cols desktop, `2` cols tablet, `1` col mobile.
  - Chauffeurs (4 profiles) & Reviews (4 examples): `4` cols wide / `2` cols tablet / `1` col mobile.
  - Promotions: `2` cols desktop/tablet (`4` cards in a clean 2×2 grid on homepage; `2` cards side-by-side on service pages), `1` col mobile.
- Accessibility & motion rules:
  - `3px solid var(--amber)` `:focus-visible` with `3px` offset (and high-contrast navy halo when on amber surfaces).
  - Minimum `44px` (`2.75rem`) height/width on all buttons, nav links, filter chips, stop action buttons, and dialog close controls.
  - `@media (prefers-reduced-motion: reduce)` disables transitions, hero transition movement, hover image zoom, and smooth scrolling.
  - `@media (forced-colors: active)` preserves button, active nav, selected card, and dialog borders.
  - Preserve the existing `.admin-*` Operate-mode CSS rules cleanly scoped to `#staff-preview`.

- [ ] **Step 2: Author the persistent Demo ribbon, light desktop header with blue logo, and navy footer with white logo**

- Top ribbon: `Client review · synthetic demo content` + `Production excludes synthetic fixtures`.
- Light header (`background: var(--paper)`, subtle bottom border):
  - Brand link (`href="#home" data-view="home"`) rendering `../../images/spinellanka_logo.png` (`width="667" height="374"`) inside a clean fixed-aspect logo frame (`alt="Spinellanka review home"`). No temporary diamond SVG wordmark.
  - Single semantic `<nav aria-label="Primary navigation">` with mobile popover button (`popovertarget="review-nav"`) and `<ul id="review-nav" class="site-menu" popover="auto">` containing in exact order:
    1. `Ride` (`#ride`)
    2. `Rent` (`#rent`)
    3. `Airport Transfer` (`#airport-transfer`)
    4. `Airport Pickup` (`#airport-pickup`)
    5. `Offers` (`#promotions`)
    6. `Staff preview` (`#staff-preview`)
  - One compact primary header CTA (`Start request`, scrolls to `#home-launcher` on home or active surface form).
- Navy footer (`background: var(--navy)`, full-bleed dark section):
  - Brand block using `../../images/logo4.png` (`width="376" height="82" alt="Spinellanka"`).
  - Columns: Services (exact 4-service order), Packages & Offers (Featured packages, Promotions, Fleet, Chauffeurs, Staff preview), Content Status & Support (explicitly labeled synthetic review boundary + verified-only contact note; zero unverified licence/address/social/payment badges from `index.html`).
  - Dedicated concise **Review Imagery Credits** list citing all required open-licence attributions from `docs/designs/spinellanka-client-ui-review-assets.md`.

- [ ] **Step 3: Verify shell structure and zero forbidden assets/patterns**

Run:
```sh
node -e '
const fs = require("fs");
const html = fs.readFileSync("docs/designs/spinellanka-client-ui-review.html", "utf8");
const checks = [
  ["logo4 used", html.includes("../../images/logo4.png")],
  ["spinellanka_logo used", html.includes("../../images/spinellanka_logo.png")],
  ["no temporary diamond mark in header/footer", !html.includes("M14 4 23 14 14 24 5 14 14 4Z")],
  ["demo ribbon text", html.includes("Client review") && html.includes("synthetic demo content")],
  ["no external http asset src/href", !/(src|href)=["'\'']https?:\/\//i.test(html.replace(/href=["'\'']https?:\/\/(creativecommons\.org|commons\.wikimedia\.org|openverse\.org)[^"'\'']*["'\'']/gi, ""))],
  ["no backdrop-filter glassmorphism", !/backdrop-filter\s*:/i.test(html)],
  ["no radial/conic gradients", !/radial-gradient|conic-gradient/i.test(html)]
];
for (const [name, ok] of checks) if (!ok) throw new Error("Failed: " + name);
console.log("SHELL AND STYLE INVARIANTS VERIFIED");
'
```
Expected: `SHELL AND STYLE INVARIANTS VERIFIED`.

---

### Task 4: Homepage Marketplace Composition (Hero, Equal 4-Service Switcher, Overlapping Launcher, Catalogs, Fleet, Chauffeurs, Process, Reviews)

**Files:**
- Modify: `docs/designs/spinellanka-client-ui-review.html` (`<section id="home" data-surface="home">` and homepage controller JS)

**Interfaces:**
- Consumes: `review-catalog-data`, `SpinellankaReviewCore.filterPackages`, `SpinellankaReviewCore.resolvePrefillPatch`, `SpinellankaReviewCore.formatUsd`, `SpinellankaReviewCore.formatApproxLkr`, all local images in `public/images/` and `review-assets/`.
- Produces: Complete homepage DOM with:
  - Hero stage (`#home-hero-img`, `fetchpriority="high"` ONLY on default `../../public/images/hero-transport.webp` `1280×715`), headline `Sri Lanka, driven around you.`, two service-truth statements (`Exact vehicle selected before hold`, `Every request pending staff confirmation`), compact 4-service switcher (`[data-hero-service]`), and `#home-launcher` (no service fields rendered until explicit service choice; zero autoplay).
  - 4 visual service cards (`#home-services`).
  - 8 featured packages (`#packages`, `#home-package-filters`, `#home-package-count` polite live region, `#home-package-grid`) with authored no-script fallback and semantic card order (image → heading → service & Demo badge → route/period → facts → price region → independent `View package` + `Start request` actions).
  - 4 image-bearing editorial promotion panels (`#promotions`, `#home-promotion-grid`), each with `View eligible packages` button (`data-promo-filter`).
  - 6 functional destination tiles (`#destinations`, `#home-destination-grid`), each triggering Ride destination prefill (`data-destination-id`).
  - 5 exact synthetic vehicle cards (`#fleet`, `#home-fleet-grid`) using `review-assets/vehicle-*.svg`, explicitly marked `Demo` and stating exact availability is checked during search.
  - 4 synthetic chauffeur cards (`#chauffeurs`, `#home-chauffeur-grid`) using `review-assets/chauffeur-*.svg`, with display name, `Demo` badge, assigned vehicle, and service suitability only (zero credentials/languages/years/ratings).
  - 4-step booking process (`#process`) + 4 synthetic review examples (`#reviews`, `#home-review-grid`) explicitly labeled as layout/content examples with no ratings.

- [ ] **Step 1: Author homepage HTML structure with complete first-view & no-script fallback content**

Build all 9 homepage sections in exact spec order (§11.1–§11.9):
1. **Hero + overlapping launcher (`#home-launcher`):**
   - Full-width visual hero (`hero-transport.webp`, `width="1280" height="715"`, `fetchpriority="high"`, solid navy readability panel — no gradients/glass).
   - Headline `h1`: `Sri Lanka, driven around you.`
   - Short product explanation covering Ride, Rent, Airport Transfer, and Airport Pickup + two truth statements (`Exact vehicle selection`, `Pending staff confirmation`).
   - Four equal service switcher buttons (`Ride`, `Rent`, `Airport Transfer`, `Airport Pickup`, each `aria-pressed="false"` initially; zero preselected service).
   - Launcher body initially displays a clear prompt (`Choose a service above to open its quick launcher fields, or browse the four services below.`) and hides service-specific inputs until the traveler clicks one of the four services.
   - Once a service is selected, update hero image (`deal-ride.webp`, `deal-rent.webp`, `deal-airport-transfer.webp`, `deal-airport-pickup.webp`), hero alt/caption (`Demo editorial visual`), active `aria-pressed="true"`, and render ONLY that service's minimal launcher fields (Spec §11.2):
     - Ride: Origin, Destination, Pickup date (`Continue to Ride form`)
     - Rent: Vehicle class / exact-unit interest, Pickup date, Return date (`Continue to Rent form`)
     - Airport Transfer: Origin, Departure airport (CMB), Flight date (`Continue to Transfer form`)
     - Airport Pickup: Arrival airport (CMB), Destination, Arrival date (`Continue to Pickup form`)
   - Submitting the launcher NEVER submits a booking; it calls `resolvePrefillPatch` and opens the target service surface with entered values prefilled and focus placed on the first blank required field.
   - Include `<noscript>` direct links to all four services inside the launcher so no-script users can navigate immediately.
2. **Four visual service choices (`#home-services`):** Exact order Ride → Rent → Airport Transfer → Airport Pickup, using `deal-ride.webp`, `deal-rent.webp`, `deal-airport-transfer.webp`, `deal-airport-pickup.webp` (`loading="lazy"`, `width="1280" height="715"`), `Demo` badge on visual, concise factual summary, direct service link.
3. **Featured deals & packages (`#packages`):** Service filter chips (`All`, `Ride`, `Rent`, `Airport Transfer`, `Airport Pickup`, ≥44px targets), polite live count (`Showing 8 of 8 demo packages`), FX conversion disclosure (`Demo conversion: US$1 ≈ LKR 320; fixed review value, not live FX.`), 8 image-first cards hydrated from `review-catalog-data` with a complete authored fallback list inside the container so no-script users still read all 8 packages, USD/LKR estimates, and service links.
4. **Featured promotions (`#promotions`):** 4 image-bearing editorial panels (1/service) showing offer value, `Demo` badge, eligibility, validity, max adjustment, non-stacking note, and `View eligible packages` action.
5. **Explore Sri Lankan routes (`#destinations`):** 6 destination tiles (`Colombo`, `Negombo`, `Galle`, `Mirissa and Weligama`, `Kandy`, `Sigiriya and Dambulla`) with `review-assets/dest-*.webp` (`width="1200" height="800"`, `loading="lazy"`), `Demo` badge, and Ride-prefill action button.
6. **Five exact synthetic vehicles (`#fleet`):** Exact order `City Compact (SYNTH-003)`, `Coastline Sedan (SYNTH-001)`, `Highland SUV (SYNTH-002)`, `Family MPV (SYNTH-005)`, `Island Touring Van (SYNTH-004)`, using `review-assets/vehicle-*.svg`, `Demo` badge, service eligibility, passenger count, luggage capacity, indicative demo USD + approx. LKR context, and explicit note that exact availability is checked during search.
7. **Four synthetic chauffeurs (`#chauffeurs`):** `Nadeesha P.`, `Kavindu R.`, `Malini S.`, `Tharuka J.`, using `review-assets/chauffeur-*.svg`, `Demo` badge, assigned vehicle, and eligible chauffeured services only.
8. **Four-step process (`#process`):** (1) Choose service and search → (2) Compare eligible exact vehicles → (3) Hold one exact unit for 15 minutes → (4) Submit a request pending staff confirmation.
9. **Four synthetic review examples (`#reviews`):** Four cards labeled `Demo review example · not a real customer`, covering Ride, Rent, Airport Transfer, and Airport Pickup, with zero star icons or aggregate scores.

- [ ] **Step 2: Wire homepage interactive controller in inline `<script>`**

Bind:
- Hero service switcher (updates hero image/alt, `aria-pressed`, renders minimal launcher fields, announces change in polite live region; NO `setInterval` autoplay).
- Launcher submit handler (delegates to `SpinellankaReviewCore.resolvePrefillPatch` → `applyPrefillAndOpen`).
- Homepage package filter chips (calls `SpinellankaReviewCore.filterPackages`, re-renders grid, updates `aria-pressed`, updates `#home-package-count` live region).
- Destination tile click handlers (prefills Ride destination, leaves origin/schedule/party/luggage blank, focuses `ride-origin`).
- Promotion `View eligible packages` click handlers (activates service surface, applies explicit `promoId` filter, scrolls to service catalog, announces count).

- [ ] **Step 3: Verify homepage fixture rendering and no-autoplay rule**

Run: `node --test <scratch>/review-artifact.test.mjs` and check static HTML assertions:
```sh
node -e '
const fs = require("fs");
const html = fs.readFileSync("docs/designs/spinellanka-client-ui-review.html", "utf8");
if (!html.includes("Sri Lanka, driven around you.")) throw new Error("Missing homepage headline");
if (/setInterval\s*\([^)]*hero-slide/i.test(html) || /startSlides/.test(html)) throw new Error("Hero autoplay still present");
const fpMatches = html.match(/fetchpriority="high"/g) || [];
if (fpMatches.length !== 1) throw new Error("Expected exactly 1 fetchpriority=high, got " + fpMatches.length);
console.log("HOMEPAGE STATIC CHECKS PASSED");
'
```
Expected: `HOMEPAGE STATIC CHECKS PASSED`.

---

### Task 5: Native `<dialog>` Package Details Modal (with In-Page Fallback) & Deterministic Prefill Controller

**Files:**
- Modify: `docs/designs/spinellanka-client-ui-review.html` (`<dialog id="package-details-dialog">`, `<section id="package-details-fallback" hidden>`, and modal/prefill JS controller)

**Interfaces:**
- Consumes: `review-catalog-data` (`packages`, `promotions`, `fxNote`), `SpinellankaReviewCore.resolvePrefillPatch`, `SpinellankaReviewCore.formatUsd`, `SpinellankaReviewCore.formatApproxLkr`, surface activation (`activateSurface`).
- Produces:
  - `openPackageDetails(packageId: string, invokerEl: HTMLElement): void`
  - `closePackageDetails({ restoreFocus?: boolean }): void`
  - `applyPrefillAndOpen(trigger): void` (sets form values respecting `data-user-edited` on non-explicit updates, activates surface, updates `#hash`, scrolls to form/catalog, focuses `focusFieldId`, renders visible promoted-package Demo summary strip when `contextSummary` is present).

- [ ] **Step 1: Add native `<dialog>` and graceful in-page fallback markup**

Add:
- `<dialog id="package-details-dialog" class="package-dialog" aria-labelledby="dialog-pkg-title">` containing image, `Demo` + service badges, heading (`#dialog-pkg-title`, `tabindex="-1"`), route/period summary, included & excluded lists, USD + approx. LKR demo breakdown with `Demo conversion: US$1 ≈ LKR 320; fixed review value, not live FX.`, attached promotion rules block (hidden when package has no promotion), exact-vehicle & pending-confirmation boundary box, visible `Close` button (`min-height: 44px`), and `Start request` primary CTA button (`data-dialog-start-request`).
- `<section id="package-details-fallback" class="package-dialog-fallback" role="region" aria-labelledby="fallback-pkg-title" hidden>` rendered inline above `<footer class="site-footer">` only when `typeof HTMLDialogElement === 'undefined' || typeof dialog.showModal !== 'function'`.
- Style `.package-dialog` as a centered modal card on desktop/tablet (`max-width: 44rem`) and a near-full-screen sheet on mobile (`<= 44rem`: `width: calc(100vw - 1rem); max-height: 92dvh`) with dark navy `::backdrop` (`rgba(12, 20, 69, 0.56)`), zero decorative gradients, and reduced-motion-safe entrance.

- [ ] **Step 2: Implement dialog lifecycle, focus return, and `applyPrefillAndOpen`**

Wire:
- Delegated click handler for `[data-view-package]` buttons across Home and all 4 service catalogs → `openPackageDetails(pkgId, button)`.
- Native path: `dialog.showModal()` (makes background inert natively), moves focus to `#dialog-pkg-title` or close button cleanly; listens to `close` and `cancel` events + backdrop click (outside modal rect) to restore focus to `lastInvokerEl` (**Review Focus #4**).
- Fallback path: unhides `#package-details-fallback`, populates identical content, scrolls it into view, focuses its heading, binds Escape key and Close button to hide it and restore focus to `lastInvokerEl`.
- Delegated click handler for `[data-start-package]` (both on cards and inside dialog/fallback): closes dialog with `{ restoreFocus: false }`, calls `applyPrefillAndOpen({ type: 'package', packageId, explicit: true })`, populates the service form fields per Section 20.3, displays the visible Demo context banner (showing `packageId`, attached `promotionId` if any, and `Final applicability and price remain subject to staff review and confirmation`), and focuses the exact first blank required field (`ride-date`, `rent-pickup-date`, `transfer-flight`, or `pickup-flight`).
- Track user manual input on every booking form control (`input`/`change` sets `el.dataset.userEdited = 'true'`) so non-explicit re-renders never clobber traveler edits (**Review Focus #1**).

- [ ] **Step 3: Verify modal and prefill helper contracts**

Run: `node --test <scratch>/review-artifact.test.mjs`
Expected: PASS (`0` failures).

---

### Task 6: Four Full Service Surfaces (Ride, Rent, Airport Transfer, Airport Pickup), Shared Availability/Hold/Exception Lifecycle, Local-Only Geolocation, and Preserved Staff Preview

**Files:**
- Modify: `docs/designs/spinellanka-client-ui-review.html` (`#ride`, `#rent`, `#airport-transfer`, `#airport-pickup`, `#staff-preview`, and service/availability/hold/map JS controllers)

**Interfaces:**
- Consumes: `review-catalog-data`, `SpinellankaReviewCore` (`filterPackages`, `sliceCatalogForViewport`, `mutateRideStops`, `evaluateDemoAvailability`, `createHoldManager`), `openPackageDetails`, `applyPrefillAndOpen`.
- Produces:
  - Complete four service surfaces matching Spec §§15.1–15.5 in exact section order, each with 6 packages, working service-specific filter chips, mobile `Show 2 more packages` button (`4 → 6`) with polite live announcement, 2 promotions with `View eligible packages`, modify-search summary (restrained sticky bar desktop / `<details>` disclosure mobile), exact-vehicle search results with deterministic exclusion explanations, no-result + custom-quote path (zero fabricated price), 15-minute hold countdown + Release hold + Simulate hold expiry + Submit request (pending staff confirmation), and preserved Operate-mode `#staff-preview`.

- [ ] **Step 1: Rebuild `#ride` surface (Spec §15.1)**

Exact section order:
1. Visual Ride hero (`../../public/images/deal-ride.webp`, `1280×715`, `loading="lazy"`) + headline `Every stop, one clear route.` + advance-booking & pending-confirmation note.
2. Route builder form (`#ride-form`) + provider-neutral schematic SVG map (`#ride-map`):
   - Fields: `ride-origin`, ordered stops (`#ride-stop-list`, up to 5 stops, add/up/down/remove buttons with descriptive `aria-label`s and polite `#ride-stop-status`), `ride-destination`, `ride-date` (labeled `Asia/Colombo`), `ride-time`, `ride-passengers`, `ride-luggage`, `ride-accessibility` (`None`, `Child seat`, `Step assistance`, `Folding wheelchair space`), plus `Demo availability scenario` select (`Standard demo availability`, `Tied chauffeur unavailable`, `No matching vehicle (alternatives & custom quote)`).
   - Optional local-only device location panel: button `Show my current device position (optional)` with clear inline privacy statement (`Browser-local only: coordinates stay on your device, stop when disabled or closed, and are never transmitted or stored.`). Clicking requests `navigator.geolocation.getCurrentPosition` ONLY on explicit user confirmation; on success renders a local schematic indicator + `Stop showing device position` button; on denial/error/unsupported announces graceful fallback and leaves text itinerary + schematic map fully operable. NEVER writes to `localStorage`/`sessionStorage`.
   - Promoted-package Demo context slot (`#ride-prefill-context`, hidden until triggered from a package).
3. Modify-search summary bar (`data-modify-summary="ride"` — compact sticky bar on desktop, `<details>` disclosure on mobile).
4. Eligible exact vehicles & hold workspace (`#ride-results`):
   - Distinct status banner showing current lifecycle phase (`Search availability` vs `Temporary 15-minute hold active` vs `Request received · pending staff confirmation`).
   - Exact vehicle cards rendered from `evaluateDemoAvailability('ride', ...)`: each shows `review-assets/vehicle-*.svg`, `SYNTH-00x`, `Demo` badge, assigned tied chauffeur name, capacity/luggage/accessibility, USD + approx. LKR estimate + FX note, and `Select exact demo unit` button.
   - Concise **Excluded units in this demo window** disclosure listing deterministic excluded vehicles with explicit reasons (confirmed/pending booking, manual/offline booking, maintenance block, turnaround buffer, tied chauffeur unavailable, or passenger/luggage/accessibility mismatch).
   - Active hold controls: visible `15:00` tabular countdown, `Release hold` button, `Simulate hold expiry` review button, and `Submit request for staff review` button.
   - No-result / custom-quote panel (when `noResult !== null`): explains mismatch, lists valid actionable alternatives (button to adjust criteria/scenario), and `Request staff-reviewed custom quote` button submitting a pending custom-quote state with **no fabricated immediate amount**.
5. Six Ride packages (`#ride-packages`): filter chips (`All`, `City`, `South Coast`, `Hill Country`, `Heritage`), active promotion filter banner + `Clear offer filter` button when triggered from a promotion, polite live count (`#ride-package-count`), 6 cards with `View package` + `Start request`, mobile `Show 2 more packages` button (`4 → 6`) + `<noscript>` fallback list.
6. Two Ride promotions (`#ride-offers`): `Plan-ahead Ride` (8% off) and `Return journey pair` (10% off return leg), each with `View eligible packages`.
7. Supporting route & confirmation facts.

- [ ] **Step 2: Rebuild `#rent` surface (Spec §15.2)**

Exact section order:
1. Visual Rent hero (`../../public/images/deal-rent.webp`, `1280×715`) + headline `Choose the vehicle before the dates.` + self-drive/no-chauffeur note.
2. Exact self-drive-eligible fleet catalog (`SYNTH-003 City Compact`, `SYNTH-002 Highland SUV`, `SYNTH-005 Family MPV`) with `Check dates for this unit` button prefilling vehicle interest and focusing `rent-pickup-date`.
3. Date, location, and eligibility search form (`#rent-form`): `rent-vehicle-interest`, `rent-pickup-date`, `rent-pickup-time` (`Asia/Colombo`), `rent-return-date`, `rent-return-time` (`Asia/Colombo`), `rent-duration-note`, `rent-location`, `rent-passengers`, `rent-luggage`, `rent-accessibility`, `rent-age`, `rent-experience`, `rent-idp`, and `Demo availability scenario` select. Explicitly NO file/document upload input; state that original documents are checked at handover.
4. Modify-search summary (`data-modify-summary="rent"`).
5. Eligible exact-unit results & hold workspace (`#rent-results`) using the shared availability/exclusion/no-result/custom-quote/15-min hold/release/expiry/pending-submit renderer.
6. Six Rent packages (`#rent-packages`): filter chips (`All`, `Compact`, `SUV`, `MPV`, `Short hire (3–4 days)`, `Extended hire (5–7 days)`), polite count, mobile `Show 2 more packages`, `<noscript>` fallback.
7. Two Rent promotions (`#rent-offers`): `Four-day self-drive` (20% off day 4) and `Seven-day island hire` (Day 7 at 50%).
8. Handover preparation facts (original documents at handover, condition checklist, 24-hour periods in `Asia/Colombo`, pending confirmation).

- [ ] **Step 3: Rebuild `#airport-transfer` surface (Spec §15.3)**

Exact section order:
1. Visual departure hero (`../../public/images/deal-airport-transfer.webp`, `1280×715`) + headline `Leave with time on your side.`
2. Origin, departure airport (CMB), flight number (`transfer-flight`), flight date (`transfer-date`), scheduled departure time (`transfer-time`, `Asia/Colombo`), passengers, luggage, accessibility, and demo scenario form (`#transfer-form`) paired with provider-neutral schematic departure SVG map + staff-reviewed pickup recommendation box (explicitly labeled illustrative demo guidance, not live traffic/flight tracking).
3. Modify-search summary (`data-modify-summary="airport-transfer"`).
4. Eligible exact vehicles & hold workspace (`#transfer-results`) using shared renderer.
5. Six Transfer packages (`#transfer-packages`): region chips (`All`, `West Coast`, `South Coast`, `Hill Country`), polite count, mobile `Show 2 more packages`, `<noscript>` fallback.
6. Two Transfer promotions (`#transfer-offers`): `Advance departure plan` (10% off) and `Paired airport journeys` (12% off paired leg).
7. Timing & staff-confirmation explanation.

- [ ] **Step 4: Rebuild `#airport-pickup` surface (Spec §15.4)**

Exact section order:
1. Visual arrival hero (`../../public/images/deal-airport-pickup.webp`, `1280×715`) + headline `Land. Meet. Continue.`
2. Arrival airport (CMB), flight number (`pickup-flight`), arrival date (`pickup-date`), arrival time (`pickup-time`, `Asia/Colombo`), destination (`pickup-destination`), passengers, luggage, accessibility, meet-and-greet (`pickup-greet`), name-board text (`pickup-board`), and demo scenario form (`#pickup-form`) paired with provider-neutral schematic arrival SVG map.
3. Modify-search summary (`data-modify-summary="airport-pickup"`).
4. Eligible exact vehicles & hold workspace (`#pickup-results`) using shared renderer.
5. Six Pickup packages (`#pickup-packages`): region chips (`All`, `West Coast`, `South Coast`, `Hill Country & Heritage`), polite count, mobile `Show 2 more packages`, `<noscript>` fallback.
6. Two Pickup promotions (`#pickup-offers`): `Arrival welcome` (Meet & greet included) and `Family arrival` (10% off).
7. Meeting & staff-confirmation explanation (explicitly states manual flight review, no automatic live flight tracking).

- [ ] **Step 5: Preserve `#staff-preview` Operate-mode surface (Spec §22)**

Retain the existing restrained Operate-mode `#staff-preview` workspace, sidebar navigation, operational queue, exact-vehicle schedule, publication readiness, message delivery, and open incident panels untouched in operational layout and tone (replacing only the old diamond SVG mark in `.admin-brand` with a clean text/compact brand badge matching Spinellanka navy, adding zero marketing imagery or promo cards).

- [ ] **Step 6: Verify service catalogs, interactive handlers, and privacy checks**

Run `node --test <scratch>/review-artifact.test.mjs` and check static invariants:
```sh
node -e '
const fs = require("fs");
const html = fs.readFileSync("docs/designs/spinellanka-client-ui-review.html", "utf8");
for (const h of [
  "Every stop, one clear route.",
  "Choose the vehicle before the dates.",
  "Leave with time on your side.",
  "Land. Meet. Continue."
]) if (!html.includes(h)) throw new Error("Missing headline: " + h);
if (/localStorage|sessionStorage/i.test(html)) throw new Error("Forbidden storage API reference found");
if (/type=["'\'']file["'\'']/i.test(html)) throw new Error("Forbidden file upload input found on Rent");
console.log("ALL FOUR SERVICE SURFACES AND PRIVACY STATIC CHECKS PASSED");
'
```
Expected: `ALL FOUR SERVICE SURFACES AND PRIVACY STATIC CHECKS PASSED`.

---

### Task 7: Real-Browser Verification (1440 / 768 / 390 / 320px), Accessibility, Impeccable Detector, and `design-taste-frontend` Visual Loop

**Files:**
- Modify (only if findings require fixes): `docs/designs/spinellanka-client-ui-review.html`
- Test (scratch): `<appDataDir>/brain/<conversation-id>/scratch/browser-verify.mjs`

**Interfaces:**
- Consumes: Local static HTTP server (`python3 -m http.server`) serving the repository root so relative paths (`../../public/fonts/...`, `../../public/images/...`, `../../images/...`, `review-assets/...`) resolve identically to real hosting, headless Google Chrome (`/Applications/Google Chrome.app/Contents/MacOS/Google Chrome`), `.gemini/skills/impeccable/scripts/impeccable`, and `/Users/akash/.agents/skills/design-taste-frontend/scripts/inspect.mjs`.
- Produces: Fresh automated pass/fail report across all acceptance criteria in Spec §23 + rendered screenshots inspected at `1440`, `768`, `390`, and `320` pixels.

- [ ] **Step 1: Start a local read-only static HTTP server for verification**

Start `python3 -m http.server 8765 --bind 127.0.0.1` in the repo root (background task during verification only, terminated cleanly at end of task). Target URL: `http://127.0.0.1:8765/docs/designs/spinellanka-client-ui-review.html`.

- [ ] **Step 2: Run automated real-browser E2E & responsive verification script across 1440, 768, 390, and 320px**

Write and run `<scratch>/browser-verify.mjs` driving headless Chrome via CDP to verify EVERY item in Spec §23:
1. **Network & asset integrity:** `0` console errors, `0` page errors, `0` failed requests (`status >= 400`), `0` external non-`127.0.0.1` requests, `Allo` font loaded in `document.fonts`, every visible `<img>` has `complete === true && naturalWidth > 0`.
2. **Overflow & layout geometry across `1440×900`, `768×1024`, `390×844`, and `320×700`:** On every surface (`#home`, `#ride`, `#rent`, `#airport-transfer`, `#airport-pickup`, `#staff-preview`), assert `document.documentElement.scrollWidth <= window.innerWidth`, zero clipped headings/prices/buttons, single-column package cards at `390px` and `320px`, and touch targets `>= 44px` on filter chips and primary actions.
3. **Homepage counts & initial hero state:** Assert `8` featured packages, `4` promotions, `6` destinations, `5` vehicles, `4` chauffeurs, `4` reviews, `Demo` badge present on every synthetic card, `Demo conversion: US$1 ≈ LKR 320; fixed review value, not live FX.` present, initial launcher has `0` service-specific inputs until a service button is clicked, clicking Ride switches hero image to `deal-ride.webp` and exposes Ride launcher inputs without autoplay.
4. **Deterministic prefill & non-clobbering:**
   - Homepage launcher (Rent) prefills `#rent` and focuses first blank required field without submitting.
   - Destination tile (Galle) opens `#ride`, sets `ride-destination === "Galle Fort"`, leaves `ride-origin === ""`, focuses `ride-origin`.
   - Package card & dialog `Start request` on promoted package carries `packageId` + `promotionId` into visible Demo context summary and focuses first blank required field.
   - User-edited field is preserved across non-explicit re-renders (**Review Focus #1**).
5. **Filters, promotion links & mobile Show More:**
   - Homepage filter chips filter accurately and update polite live count.
   - Promotion `View eligible packages` opens service, filters to exact eligible package IDs, updates count; clicking `All` clears promo filter (**Review Focus #3**).
   - At `390px` mobile on `#ride`, `#rent`, `#airport-transfer`, `#airport-pickup`: initially `4` cards visible + `Show 2 more packages` button; clicking reveals `6` cards and announces new count; homepage NEVER shows `Show 2 more packages`.
6. **Native `<dialog>` & fallback:**
   - Click `View package` → `<dialog>` opens modal (`dialog.open === true`), focus inside dialog, press `Escape` → closes and `document.activeElement` is the exact invoking `View package` button.
   - Temporarily stub `HTMLDialogElement.prototype.showModal = undefined` → click `View package` → `#package-details-fallback` opens, Escape closes it and restores focus (**Review Focus #4**).
7. **Ride stop editing, schematic map & local-only geolocation:**
   - Add stop, reorder up/down, remove stop → `#ride-map-route` and `#ride-map-markers` update deterministically and announce via `#ride-stop-status`.
   - Click device location button under denied geolocation permission → polite fallback announcement shown, route editor still works, `localStorage.length === 0` (**Review Focus #5**).
8. **Availability exclusions, no-result custom quote, 15-minute hold, expiry, release & pending submission:**
   - Standard search shows eligible exact vehicles AND excluded units explanation (maintenance/buffer/offline/tied-driver).
   - Select exact vehicle → `15:00` hold starts (`held` state); click `Release hold` → unit returns to available and announces change; re-select → click `Simulate hold expiry` → `expired` state returns unit to available (**Review Focus #2**); re-select → click `Submit request for staff review` → distinct `pending staff confirmation` state shown.
   - Trigger no-result scenario → mismatch reason + alternatives + `Request staff-reviewed custom quote` shows pending custom-quote state with NO invented dollar amount.
9. **Mobile navigation, reduced motion, and JavaScript-disabled (`no-js`) mode:**
   - At `390px`, open mobile menu via `.menu-button`, verify nav links accessible, close via Escape/link click.
   - Emulate `prefers-reduced-motion: reduce` → verify transitions collapse (`<= 0.01s`).
   - Disable JavaScript via CDP `Emulation.setScriptExecutionDisabled(true)` → reload page → verify navigation links, homepage headline, package discovery fallback, text booking forms, and booking-boundary text remain visible and readable (**Review Focus #5**).

Expected: `ALL BROWSER VERIFICATION CHECKS PASSED` with `0` failures.

- [ ] **Step 3: Run Impeccable detector and `design-taste-frontend` inspector + visual look-and-fix loop**

Run both inspectors against the live local artifact:
```sh
.gemini/skills/impeccable/scripts/impeccable detect docs/designs/spinellanka-client-ui-review.html
node /Users/akash/.agents/skills/design-taste-frontend/scripts/inspect.mjs "http://127.0.0.1:8765/docs/designs/spinellanka-client-ui-review.html" --widths 1440,768,390 --out <scratch>/taste-inspect-home
```
Also capture screenshots at `1440`, `768`, `390`, and `320` for Home and representative service surfaces (`#ride`, `#rent`, `#airport-transfer`, `#airport-pickup`, `#staff-preview`) into `<scratch>/screenshots/`. Visually inspect the rendered captures (delegating bulk screenshot inspection to a read-only subagent if >150k session tokens or >2 screenshots), fix any real layout/contrast/clipping/density/inspector findings in `docs/designs/spinellanka-client-ui-review.html`, and re-run the browser suite + inspectors until zero blocking findings remain. Stop the temporary `python3 -m http.server` process once verification finishes.

---

### Task 8: Repository Verification Gates & Clean-Scope Delivery Audit

**Files:**
- Verify only (no code edits unless a check surfaces an issue inside approved scope).

**Interfaces:**
- Consumes: `CLAUDE.md` verification commands and `git status --short`.
- Produces: Fresh verification log and clean scope proof ready for client/user artifact review.

- [ ] **Step 1: Run `CLAUDE.md` repository verification suite**

Run every command required by `CLAUDE.md` (reporting exact results; never substituting assumptions if anything cannot run):
```sh
./scripts/check-environment
composer validate --strict
composer verify
npm run format:check
npm run build
composer audit --locked
npm audit --omit=dev
```
Expected: All commands succeed (exit code `0`), or any environment/network restriction on `audit` is explicitly reported verbatim.

- [ ] **Step 2: Verify strict scope boundaries in `git status`**

Run: `git status --short`
Expected:
- Only `docs/designs/spinellanka-client-ui-review.html`, `docs/designs/spinellanka-client-ui-review-assets.md`, and `docs/designs/review-assets/*` appear as newly modified/created from this phase (alongside untouched pre-existing working-tree changes).
- Zero changes to `app/`, `resources/`, `routes/`, `config/`, `database/`, `tests/`, `index.html`, `DESIGN.md`, or `.impeccable/design.json`.
- Zero commits, branches, or worktrees created.

- [ ] **Step 3: Present revised standalone artifact for client/user approval**

Report:
- Clickable links to `docs/designs/spinellanka-client-ui-review.html` and `docs/designs/spinellanka-client-ui-review-assets.md`.
- Fresh verification evidence summary (Node unit tests, real-browser 1440/768/390/320px checks, Impeccable detector, `design-taste-frontend` inspection, and `CLAUDE.md` checks).
- Required `### Modern Web Guidance` citation section naming each applied guide ID and verbatim rule quote.
- Explicitly wait for client/user artifact approval before any future production Laravel phase begins.

