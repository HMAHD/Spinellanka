# Filament Operations Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` to implement this plan task-by-task. Do not commit, push, branch, or open a pull request unless the user separately asks.

**Goal:** Replace the default-looking Filament 5 shell with a responsive, permission-aware transport operations workspace built entirely on existing resources, services, actions, and security boundaries.

**Architecture:** Use one native Filament custom theme, explicit navigation groups, one custom Dashboard page with bounded widgets, and one native `ViewBooking` record page. Preserve every existing lifecycle action/domain service and extract action builders only far enough for the booking table and detail page to share them. Bound/sanitize the existing alert queries before placing them on the dashboard; do not add an admin SPA, charting layer, cache, workflow engine, or secret editor.

**Tech Stack:** Laravel 13, PHP 8.3-compatible syntax, Livewire 4, Filament 5 native panel/theme/widgets/actions/tables/infolists, Vite 8, Pest.

**Spec:** `docs/superpowers/specs/2026-12-11-public-map-and-admin-redesign-design.md`

## Global Constraints

- Read `CLAUDE.md`, `PRODUCT.md`, `docs/ux/06-admin-operations.md`, `docs/ux/08-acceptance-and-signoff.md`, and the specification before editing.
- Query Graft before reading or searching application source.
- Run Modern Web Guidance before changing browser HTML/CSS/JS, tables, forms, responsive behavior, focus, or accessibility; record applied guides.
- Run Impeccable context once per agent session (do not rerun it if the public/map plan already did), then use the admin target in Operate mode and the design-taste app-screen workflow; do not apply Persuade/marketing patterns to admin.
- Use official Filament 5 theme, navigation, widget, table, action-group, infolist, and record-page APIs. Add no admin UI plugin and no custom SPA.
- Keep Filament's native admin typeface. Brand continuity comes from the approved local logo, Spinel Navy primary actions/navigation, Ceylon Amber accents/warnings, and precise spacing.
- Preserve MFA outside local, `EnsureActiveStaff`, `StaffSecurityHeaders`, CSRF, session revocation, resource policies, permission checks, reauthentication, confirmation, audit calls, and domain-service ownership.
- Widgets are read models only; state changes continue through existing actions/services.
- Never display API keys, raw provider errors, recipient identifiers, private links, or customer data to a role lacking the existing destination permission.
- Do not add invented metrics, vanity charts, trend charts, or fake data.
- Preserve automatic production exclusion/guardrails for synthetic staging state.
- Add no database migration and no data rewrite.
- Do not synchronize `DESIGN.md` or `.impeccable/design.json` until public/map and admin rendered review pass and the user approves them.
- Use an existing disposable local owner and least-privilege staff account for render review; never materialize, print, or use production credentials.
- Preserve unrelated working-tree changes. Do not commit.

## Review Focus

1. **Permission-reduced staff:** navigation, widgets, counts, alert text, links, relation managers, and actions expose no owner/payment/privacy/customer detail beyond existing permissions.
2. **Large operational history:** alert queries stay inside documented time windows/caps and dashboard/calendar render without all-history joins or PHP-side full-table filtering.
3. **Booking action reuse:** table and detail page invoke the same existing action builders/domain services; regrouping does not duplicate, loosen, or silently omit lifecycle behavior.
4. **Narrow/zoomed UI:** 390px and 200% zoom retain readable essential columns, action access, calendar Agenda, modal controls, focus, and no full-page horizontal overflow.
5. **Sensitive failures:** delivery/provider readiness cards show safe status only; raw recipient/provider/key/error data remains on existing authorized detail surfaces.

---

## Increment C1 — Native Shell and Booking Workspace

### Task 1: Establish the Operate-mode surface contract and native theme

**Files:**
- Create: `.impeccable/surfaces/app-providers-filament-admin-panel-provider-php.md`
- Create: `resources/css/filament/admin/theme.css`
- Modify: `vite.config.js`
- Modify: `app/Providers/Filament/AdminPanelProvider.php`
- Create: `resources/views/filament/components/synthetic-state-banner.blade.php`
- Modify: `tests/Feature/Identity/StaffShellJourneyTest.php`

**Interfaces:**
- Produces Vite input `resources/css/filament/admin/theme.css` and panel `->viteTheme('resources/css/filament/admin/theme.css')`.
- Preserves current login, MFA, middleware, auth middleware, discovery, and resource authorization.

- [ ] **Step 1: Run required design/web preflight**

If Impeccable context has not run in this agent session, run it once for `AdminPanelProvider.php`; if the public/map plan already ran it, do not rerun and instead load the admin surface/Operate reference directly. Read the Operate-mode reference, run the design-taste app-screen direction with the existing palette retained, and query Modern Web Guidance for responsive data tables, navigation, forms/modals, dark mode, focus, reduced motion, and 200% zoom. Do not edit before these complete.

- [ ] **Step 2: Write the admin surface contract**

Record:

- Operate mode, compact command center, no marketing hero/gradients/glass;
- native Filament typeface and controls;
- Navy primary/action, Amber accent/warning, semantic success/error colors;
- pale neutral work canvas, white/dark data surfaces, quiet borders, restrained elevation;
- information hierarchy over decoration;
- 1440/390/200% zoom acceptance;
- role-reduced, loading, empty, error, and synthetic-staging states.

- [ ] **Step 3: Add failing shell assertions**

Extend `StaffShellJourneyTest.php` with tests named:

- `owner shell renders Spinellanka brand and ordered navigation`
- `least privilege shell omits unauthorized groups`
- `synthetic staging shell renders a visible warning`

Authenticate the existing test owner/staff fixtures. Assert the ordered group labels and that unauthorized links are absent, not merely disabled.

- [ ] **Step 4: Run the shell test and confirm RED**

Run: `php artisan test tests/Feature/Identity/StaffShellJourneyTest.php`

Expected: new branding/order/banner assertions fail.

- [ ] **Step 5: Scaffold one official Filament theme**

Run: `php artisan make:filament-theme admin --skip-install --skip-build --no-interaction`

The required Tailwind/Vite packages already exist. Review generated changes before continuing; keep only the native theme source/Vite registration and do not churn `package.json`/`package-lock.json`, install a third-party theme/font, or run a second build here.

- [ ] **Step 6: Configure the panel without weakening security**

In `AdminPanelProvider`:

- set `public/images/brand/spinellanka_logo.png` as the light brand logo, `public/images/brand/logo4.png` as the dark brand logo, and “Spinellanka Operations” as the accessible brand name;
- change `primary` from Amber to `Color::hex('#0C1445')`; keep Filament Amber as `warning` and existing semantic success/danger colors;
- attach the Vite theme;
- retain sidebar collapse, login, MFA requirement, middleware, `EnsureActiveStaff`, and discovery;
- register existing resource group labels explicitly in workflow order: Overview; Operations; Catalog & Fleet; Offers & Promotions; Pricing & Policies; Privacy & Compliance; Audit & Security; Staff Administration; System;
- add a render hook for the synthetic-state banner only when current non-secret readiness reports synthetic staging state.

Do not add a second panel provider or navigation registry.

- [ ] **Step 7: Build the theme tokens and responsive shell**

Use CSS variables/classes scoped to Filament. Preserve native component sizing/focus; reduce excess whitespace without shrinking targets. Support light/dark. No Allo font override, gradient, chart palette, marketing image, or broad `!important` reset.

- [ ] **Step 8: Run focused shell/build checks**

```sh
php artisan test tests/Feature/Identity/StaffShellJourneyTest.php tests/Feature/Identity/MfaAuthenticationTest.php tests/Feature/Identity/StaffSecurityHeadersTest.php
npm run format:check
npm run build
```

Expected: all pass; Vite emits the Filament theme.

### Task 2: Add a real booking detail workspace and share existing actions

**Files:**
- Modify: `app/Filament/Resources/Operations/Bookings/BookingResource.php`
- Create: `app/Filament/Resources/Operations/Bookings/Pages/ViewBooking.php`
- Modify: `app/Filament/Resources/Operations/Bookings/Pages/ManageBookings.php`
- Modify: `app/Filament/Resources/Operations/Bookings/RelationManagers/PaymentTransactionsRelationManager.php`
- Existing/reuse: the other three Booking relation managers
- Modify: `tests/Feature/Booking/BookingFilamentTest.php`
- Modify: `tests/Feature/Booking/ProposalFilamentTest.php`
- Modify: `tests/Feature/Payment/PaymentFilamentTest.php`
- Modify: `tests/Feature/Messaging/MessageDeliveryFilamentTest.php`

**Interfaces:**
- Adds `BookingResource` page route `'view' => ViewBooking::route('/{record}')`.
- Adds shared builders:

```php
/** @return array<int, Action> */
public static function primaryLifecycleActions(): array;

/** @return array<int, Action> */
public static function secondaryLifecycleActions(): array;
```

- `ViewBooking extends ViewRecord` and uses `BookingResource`.

- [ ] **Step 1: Add failing booking-workspace tests**

Assert:

- authorized `booking.view` user receives 200 from `BookingResource::getUrl('view', ['record' => $booking])`;
- unauthorized user receives 403/route denial according to current policy;
- page renders reference, service/schedule, exact vehicle/driver state, current booking state, estimate/proposal/payment summary, and service-specific itinerary without exposing unauthorized raw contact data;
- Proposals, Financial Documents, and Message Deliveries relation managers are reachable according to their existing authorization;
- `PaymentTransactionsRelationManager::canViewForRecord(Model $ownerRecord, string $pageClass): bool` requires `Permission::PaymentView`; a booking-only user sees neither that manager, payment-only infolist amounts/gateway IDs, nor payment actions, while a payment-view user can;
- table reference/View action links to the page;
- current lifecycle visibility and reauthentication tests still pass.

- [ ] **Step 2: Run tests and confirm RED**

Run:

```sh
php artisan test tests/Feature/Booking/BookingFilamentTest.php tests/Feature/Booking/ProposalFilamentTest.php tests/Feature/Payment/PaymentFilamentTest.php tests/Feature/Messaging/MessageDeliveryFilamentTest.php
```

Expected: view route/page assertions fail; existing action tests remain green.

- [ ] **Step 3: Move action definitions once, without changing bodies**

Move the current inline booking row action builders into `primaryLifecycleActions()` and `secondaryLifecycleActions()` in the same resource. Keep every current name, visibility/authorization closure, form schema, confirmation, reauthentication call, audit behavior, and domain-service call byte-for-byte where practical.

Primary set: the currently valid review/confirm/decline/proposal next-step actions. Secondary set: inspect documents, cancellation, proposal revision, guest/driver token rotation, offline payment/refund, deliveries, driver assignment/access, and other lower-frequency actions.

Use:

- table: explicit View action plus one native ActionGroup containing both shared sets;
- detail page: visible primary actions individually plus one labeled More actions group for the secondary set.

Do not create duplicate action implementations.

- [ ] **Step 4: Add the native ViewRecord page and infolist**

Register `ViewBooking` after the index page. Add one `BookingResource::infolist(Schema $schema): Schema` organized into compact sections:

- request identity/status/timestamps;
- service-specific itinerary and Asia/Colombo schedule;
- exact vehicle and chauffeur/self-drive state;
- passenger/luggage and masked traveler contact according to existing permissions;
- estimate/proposal/payment state;
- hold/confirmation/audit-relevant facts.

Use native text/icon entries and existing model relationships; gate every payment-only entry/action with `Permission::PaymentView`. Override `PaymentTransactionsRelationManager::canViewForRecord()` with the same permission. Do not add a custom Blade workflow page.

- [ ] **Step 5: Group manual booking entry points**

In `ManageBookings`, wrap the existing four Airport Pickup, Airport Transfer, Ride, and Rent actions in one native ActionGroup labeled **New manual booking**. Preserve each existing form and handler; service order remains Ride, Rent, Airport Transfer, Airport Pickup in the menu.

- [ ] **Step 6: Run action/security regression tests**

```sh
php artisan test tests/Feature/Booking/BookingFilamentTest.php tests/Feature/Booking/ProposalFilamentTest.php tests/Feature/Booking/RentFilamentTest.php tests/Feature/Payment/PaymentFilamentTest.php tests/Feature/Messaging/MessageDeliveryFilamentTest.php
php artisan test tests/Feature/Identity/ReauthenticationTest.php tests/Feature/Audit/AuditImmutabilityTest.php
```

Expected: all pass; no lifecycle permission broadening.

---

## Increment C2 — Bounded Dashboard and Responsive Operations

### Task 3: Bound and sanitize operational alerts before dashboard reuse

**Files:**
- Modify: `app/Domain/Operations/Services/OperationsAlertService.php`
- Modify backward-compatibly: `app/Domain/Operations/DTOs/OperationalAlertDTO.php`
- Modify: `app/Filament/Pages/OperationsCalendar.php`
- Modify: `tests/Unit/Domain/Operations/OperationsAlertServiceTest.php`
- Create: `tests/Feature/Operations/OperationsAlertPrivacyTest.php`

**Interfaces:**

```php
/** @return array<int, OperationalAlertDTO> */
public function getActiveAlerts(
    ?Carbon $windowStart = null,
    ?Carbon $windowEnd = null,
    int $limitPerCategory = 10,
): array;

/** @return array<int, OperationalAlertDTO> */
public function getConflictAlerts(
    ?Carbon $windowStart = null,
    ?Carbon $windowEnd = null,
    int $limit = 10,
): array;
```

Existing category methods gain an optional `int $limit = 10`; existing no-argument calls remain valid. Append `public ?Carbon $sortAt = null` to `OperationalAlertDTO` so old construction remains valid while mixed categories can be ordered deterministically.

- [ ] **Step 1: Add failing bounds/privacy tests**

Seed more than 10 records per category plus old/out-of-window schedule history. Assert:

- conflict queries return only overlaps intersecting the supplied planning window and at most 10;
- unassigned trips query the next 48 hours in SQL and return at most 10;
- deadline, stale request, and failed delivery lists return at most 10 each;
- aggregate returns at most 50 after severity then `sortAt` ordering, with a deterministic mixed-category assertion;
- failed-delivery descriptions contain safe channel/reference/status only and omit recipient address/phone and raw provider error;
- a fleet-only calendar request never receives delivery/customer alerts.

- [ ] **Step 2: Run tests and confirm RED**

Run: `php artisan test tests/Unit/Domain/Operations/OperationsAlertServiceTest.php tests/Feature/Operations/OperationsAlertPrivacyTest.php`

Expected: caps/window/redaction/permission assertions fail against current unbounded behavior.

- [ ] **Step 3: Push bounds into SQL**

Add effective-start/effective-end window predicates before conflict joins. Filter unassigned confirmed chauffeured trips by the authoritative next-48-hour schedule window in SQL rather than loading all and filtering in PHP. Apply query limits before DTO mapping for every category. Populate `sortAt` with conflict start, trip start, deadline, request creation, or delivery failure time as appropriate; aggregate by severity, then `sortAt`, then cap at 50.

Default no-argument window: now in Asia/Colombo through +48 hours for upcoming work, while stale/deadline methods retain their documented age/deadline predicates. Do not add cache.

- [ ] **Step 4: Redact summaries and keep UI routing outside the domain**

Build failed-delivery descriptions without recipient/provider error values. Keep booking/vehicle/driver IDs on DTOs. Dashboard/calendar presentation converts IDs to permitted Filament links; `OperationsAlertService` does not import Filament resources or generate admin routes.

- [ ] **Step 5: Permission-filter calendar alerts**

If the viewer has only `fleet.view`, call only bounded conflict alerts. Booking-capable viewers may receive booking categories; payment/provider/customer details still require their own destination permission in presentation.

- [ ] **Step 6: Run focused tests**

```sh
php artisan test tests/Unit/Domain/Operations/OperationsAlertServiceTest.php tests/Feature/Operations/OperationsAlertPrivacyTest.php tests/Unit/Domain/Operations/OperationsScheduleProjectionServiceTest.php
```

Expected: all pass.

### Task 4: Build the role-aware operations dashboard

**Files:**
- Create: `app/Filament/Pages/Dashboard.php`
- Create: `app/Filament/Widgets/NeedsAttentionOverview.php`
- Create: `app/Filament/Widgets/OperationalAlertsWidget.php`
- Create: `app/Filament/Widgets/UpcomingOperationsWidget.php`
- Create: `app/Filament/Widgets/FleetReadinessWidget.php`
- Create: `app/Filament/Widgets/ProviderReadinessWidget.php`
- Create: `resources/views/filament/widgets/operational-alerts.blade.php`
- Create: `resources/views/filament/widgets/upcoming-operations.blade.php`
- Create: `resources/views/filament/widgets/fleet-readiness.blade.php`
- Create: `resources/views/filament/widgets/provider-readiness.blade.php`
- Modify: `app/Providers/Filament/AdminPanelProvider.php`
- Create: `tests/Feature/Filament/AdminDashboardTest.php`

**Interfaces:**
- Dashboard widgets implement static `canView()` using the same `Permission` enum required by their destination.
- Existing `OperationsAlertService`, `OperationsScheduleProjectionService`, and `ProviderReadinessService` are reused; no dashboard service/cache is created.

- [ ] **Step 1: Add failing dashboard role/data tests**

Test owner, booking-only staff, fleet-only staff, payment-capable staff, and least-privilege/unauthorized staff. Assert:

- visible counts/links match only permitted categories;
- Submitted and Under Review counts link to Bookings;
- failed/stale-pending payments appear only with `payment.view`;
- active critical incidents appear only with `incident.view`;
- failed messages/proposals/unassigned trips appear only with `booking.view`;
- fleet readiness appears only with `fleet.view`;
- provider readiness appears only with `config.manage`;
- alert links point to authorized booking/resource destinations;
- no raw key, recipient, provider error, private token, or customer PII is rendered;
- all list queries are capped by the service/task contract.

- [ ] **Step 2: Run dashboard tests and confirm RED**

Run: `php artisan test tests/Feature/Filament/AdminDashboardTest.php`

Expected: custom dashboard/widgets do not exist.

- [ ] **Step 3: Register one custom Dashboard page**

Extend Filament's native Dashboard, set its navigation group to **Overview**, and keep it first. In `AdminPanelProvider`, replace the explicitly registered `Filament\Pages\Dashboard::class` with `App\Filament\Pages\Dashboard::class` (do not register both). Define a responsive grid and widget order:

1. Needs attention overview;
2. Operational alerts;
3. Today/next 24 hours;
4. Fleet readiness;
5. Provider readiness.

Keep AccountWidget as currently registered. No chart or trend widget.

- [ ] **Step 4: Implement needs-attention counts with real states**

Use bounded Eloquent counts for:

- Submitted;
- Under Review;
- proposals expiring within two hours;
- failed or pending older-than-30-minutes payment transactions;
- failed message deliveries;
- incidents with `IncidentSeverity::Critical` and non-terminal status (`Reported`, `Investigating`, or `ActionRequired`);
- confirmed chauffeured trips within 48 hours without driver.

Every card is permission-gated and links to its existing authorized resource. Do not calculate percentage change or invent a target.

- [ ] **Step 5: Implement bounded operational lists**

- Alerts: first 10 permitted DTOs from Task 3, safe text, severity + non-color cue, authorized link derived in the widget.
- Upcoming: call current `OperationsScheduleProjectionService::projectAgenda(Carbon::now('Asia/Colombo'), 2, null)`, retain items intersecting the next 24 hours, cap the rendered list at 10, and show Asia/Colombo time, exact vehicle, driver/self-drive, and conflict state.
- Fleet readiness: at most five exact vehicles with current availability/status, assigned driver state, active block, and next scheduled use; no utilization percentage.
- Provider readiness: render `ProviderReadinessService::evaluateAll()` exactly as returned, owner/config-only and non-secret. When Increment B has added a Map tiles row, show it separately from Maps & Routes; Increment C does not require or synthesize that capability.

- [ ] **Step 6: Add concise empty/error states**

Empty means no current items in that bounded view, not global operational success. Provider/query failures render a safe unavailable message and link to the authorized source; they do not expose exception text.

- [ ] **Step 7: Run dashboard and security tests**

```sh
php artisan test tests/Feature/Filament/AdminDashboardTest.php tests/Feature/Identity/AuthorizationPolicyTest.php tests/Feature/Identity/StaffShellJourneyTest.php
```

Expected: all pass.

### Task 5: Make priority resource tables operational at narrow widths

**Files:**
- Modify: `app/Filament/Resources/Operations/Bookings/BookingResource.php`
- Modify: `app/Filament/Resources/Catalog/Vehicles/VehicleResource.php`
- Modify: `app/Filament/Resources/Catalog/Drivers/DriverResource.php`
- Modify: `app/Filament/Resources/Operations/ScheduleBlocks/ScheduleBlockResource.php`
- Modify: `app/Filament/Resources/Operations/Handovers/HandoverResource.php`
- Modify: `app/Filament/Resources/Operations/Incidents/IncidentResource.php`
- Modify: `app/Filament/Resources/Operations/MessageDeliveries/MessageDeliveryResource.php`
- Modify: `app/Filament/Resources/Operations/Payments/PaymentTransactionResource.php`
- Modify: `app/Filament/Resources/Offers/Deals/DealResource.php`
- Modify: `app/Filament/Resources/Offers/Promotions/PromotionResource.php`
- Modify: `app/Filament/Resources/Offers/Reviews/ReviewResource.php`
- Test: existing focused Filament tests for each domain

**Interfaces:**
- Uses only native Filament `toggleable(isToggledHiddenByDefault: true)`, wrapping, filters, default sort, and ActionGroup APIs.
- Preserves all current queries, policies, actions, and domain services except explicit bounded/eager-loading fixes proven necessary by tests.

- [ ] **Step 1: Record current essential/secondary columns before editing**

Use these compact defaults:

- Bookings: reference, service time, service, exact vehicle, status/urgency, next action.
- Vehicles: exact unit/plate, service eligibility/status, next block, actions.
- Drivers: name, assignment/availability state, actions; contact detail secondary.
- Schedule Blocks: vehicle, effective period, kind/status, conflict cue, actions.
- Handovers: booking/reference, scheduled time, current state, actions.
- Incidents: reference, severity, status, booking/vehicle context, actions.
- Deliveries: booking/reference, channel, safe status/attempt time, actions; recipient/error secondary and permission-bound.
- Payments: reference, booking, verified amount/currency, status, time, actions.
- Deals: title, service, published/demo state, actions.
- Promotions: name, verified value, window/active state, actions.
- Reviews: display identity, rating/state, verified/publication state, actions.

- [ ] **Step 2: Add/extend focused table assertions**

In existing domain tests, assert essential columns, filter behavior, grouped action availability, permission visibility, and no sensitive secondary field for unauthorized roles. Do not create screenshot assertions in Pest.

- [ ] **Step 3: Run focused tests and establish baseline**

```sh
php artisan test tests/Feature/Booking/BookingFilamentTest.php tests/Feature/Catalog/VehicleManagementTest.php tests/Feature/Filament/OffersResourceTest.php
php artisan test tests/Feature/Operations/IncidentManagementTest.php tests/Feature/Messaging/MessageDeliveryFilamentTest.php tests/Feature/Payment/PaymentFilamentTest.php
```

Expected: existing tests green; new column/action assertions red where configuration is absent.

- [ ] **Step 4: Apply native responsive table configuration**

For each resource:

- keep essential columns visible and wrapping;
- make secondary columns toggleable and hidden initially;
- preserve text/icon status in addition to color;
- group secondary row actions while keeping one obvious View/Edit/next action;
- add only real service/status/date filters supported by existing fields;
- keep consequential actions confirmed and reauthenticated exactly as today;
- prevent full-page overflow; table-local scroll is acceptable only where native Filament requires it.

Do not rewrite resource queries or forms merely for style.

- [ ] **Step 5: Run focused tests**

Repeat Step 3 commands plus `tests/Feature/Identity/AuthorizationPolicyTest.php`.

Expected: all pass.

### Task 6: Fix Operations Calendar mobile behavior and configuration hierarchy

**Files:**
- Modify: `app/Filament/Pages/OperationsCalendar.php`
- Modify: `resources/views/filament/pages/operations-calendar.blade.php`
- Modify: `resources/css/filament/admin/theme.css`
- Modify: `app/Filament/Pages/ConfigurationManagement.php`
- Modify: `resources/views/filament/pages/configuration-management.blade.php`
- Create: `tests/Feature/Operations/OperationsCalendarFilamentTest.php`
- Modify: `tests/Feature/Configuration/ConfigurationTransferTest.php`

**Interfaces:**
- `viewMode` remains one of `month|week|day|agenda` and is URL-backed.
- First load below 768px chooses Agenda only when no explicit mode exists.
- No-JS Month/Week uses a labeled local horizontal scroll region.

- [ ] **Step 1: Write failing calendar/config tests**

Assert:

- invalid mode is rejected to the documented default;
- explicit URL mode persists through previous/next/today actions;
- fleet-only users receive schedule/conflict data but no booking/delivery/customer alert detail;
- booking-backed calendar links use authorized ViewBooking route;
- Configuration Management renders every non-secret row returned by `ProviderReadinessService` without any key value; when the public/map increment is present, this naturally includes separate Map tiles and Maps & Routes rows;
- rollback still requires permission, confirmation, and reauthentication.

- [ ] **Step 2: Run tests and confirm RED**

Run: `php artisan test tests/Feature/Operations/OperationsCalendarFilamentTest.php tests/Feature/Configuration/ConfigurationTransferTest.php tests/Feature/Identity/ReauthenticationTest.php`

Expected: new URL/mobile/link/readiness assertions fail.

- [ ] **Step 3: Make mode explicit and stable**

Use Livewire's URL attribute for `viewMode`. Keep Month desktop default. Add a small Alpine initializer in the page root: if viewport is below 768px and URL has no explicit mode, call the existing `setViewMode('agenda')` once. Never override a user-selected/query mode.

- [ ] **Step 4: Move inline calendar CSS into the theme**

Desktop Month/Week retains seven columns with readable minimums/sticky headings. At narrow widths:

- Agenda/Day controls are visually primary;
- Month/Week stays available inside a labeled, keyboard-scrollable local overflow region;
- cells are never squeezed to unreadable widths;
- conflict/kind uses border pattern, icon/text, and color;
- controls remain 44×44px and visible at 200% zoom.

- [ ] **Step 5: Tune Configuration Management presentation only**

Keep all current permission, checksum/history, confirmation, rollback, reauthentication, and synthetic-export logic. Recompose whatever readiness rows `ProviderReadinessService` currently returns into scannable status rows (including both map rows when the public/map increment has shipped), and improve mobile table/empty-state hierarchy. Do not create env/key inputs.

- [ ] **Step 6: Run focused regression tests**

```sh
php artisan test tests/Feature/Operations/OperationsCalendarFilamentTest.php tests/Feature/Configuration/ConfigurationTransferTest.php tests/Feature/Identity/ReauthenticationTest.php
php artisan test tests/Unit/Domain/Operations/OperationsAlertServiceTest.php tests/Unit/Domain/Operations/OperationsScheduleProjectionServiceTest.php
```

Expected: all pass.

### Task 7: Render, verify, and stop at design approval

**Files:**
- Modify only defects found in Tasks 1–6 files.
- Do not modify: `DESIGN.md`, `.impeccable/design.json`.

- [ ] **Step 1: Launch with authorized disposable local accounts**

Use an existing local owner and least-privilege staff account through the repository-supported setup. Never create/print credentials through a blocked harness action and never use production credentials.

- [ ] **Step 2: Inspect authenticated routes at 1440 and 390px**

Cover Dashboard, Bookings, ViewBooking/relation managers, Calendar, Schedule Blocks, Handovers, Incidents, Message Deliveries, Payments, Vehicles, Drivers, Extras, Deals, Promotions, Reviews, Pricing, Rent Policy, Privacy, Audit, Configuration, and Staff Users as permitted.

- [ ] **Step 3: Exercise states and security**

Check light/dark, 200% zoom, keyboard/focus, sidebar collapse, long localized labels/routes/names, empty/loading/error, filters, toggle columns, action groups, modals, select/popover, reauthentication, and reduced motion. Confirm owner-only content is absent for staff, not just disabled.

- [ ] **Step 4: Inspect query/network/console behavior**

Use representative history volume. Confirm dashboard/calendar do not issue unbounded all-history reads or duplicate N+1 queries, and no browser console/failed asset errors occur. Do not add cache unless measurements prove the bounded queries still inadequate.

- [ ] **Step 5: Run Impeccable/design-taste finish review**

Run detector and app-screen inspector, review 1440/390 screenshots, and fix blocking in-scope findings. Do not add broad suppression or turn Operate surfaces into marketing UI.

- [ ] **Step 6: Run full required gates**

```sh
./scripts/check-environment
composer validate --strict
composer verify
npm run format:check
npm run build
composer audit --locked
npm audit --omit=dev
```

Report each independently. If unchanged `composer verify` still exhausts PHP's 128MB limit, report that command failed and separately run `php -d memory_limit=512M ./vendor/bin/pest`; do not claim Composer verification passed. Report existing locked Composer advisories separately and do not broaden dependency scope.

- [ ] **Step 7: Hand off and stop**

Report changed files, role matrix checked, route/screens inspected, query caps, test/build/audit outcomes, screenshot paths, and applied Modern Web Guidance. Stop for user approval. Do not synchronize `DESIGN.md`/`.impeccable/design.json`, commit, push, or open a PR.
