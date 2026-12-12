---
version: 1
slug: "app-providers-filament-admin-panel-provider-php"
primary_target: "app/Providers/Filament/AdminPanelProvider.php"
related_targets:
  - "resources/css/filament/admin/theme.css"
  - "vite.config.js"
  - "resources/views/filament/components/synthetic-state-banner.blade.php"
  - "app/Filament/Pages/Dashboard.php"
  - "app/Filament/Resources/Operations/Bookings/BookingResource.php"
  - "app/Filament/Resources/Operations/Bookings/Pages/ViewBooking.php"
  - "app/Filament/Pages/OperationsCalendar.php"
  - "app/Filament/Pages/ConfigurationManagement.php"
---

# Surface brief — Spinellanka Operations (Filament 5 Admin Shell)

## Scope and mode

- Mode: Operate
- Audience: Spinellanka Owner/Admin and staff with explicit role-scoped permissions (`booking.*`, `payment.*`, `fleet.*`, `incident.*`, `config.*`, `privacy.*`, `audit.*`)
- Job: triage pending requests, manage schedules and handovers, review incidents/deliveries/payments as permitted, inspect system readiness, and execute audited operational state transitions safely
- Primary action: act on next-up bookings, unresolved operational alerts, and schedule conflicts within least-privilege boundaries
- Proof: bounded SQL alert queries, explicit permission gates on every widget/entry/relation manager, immutable audit trails, MFA & reauthentication protection on sensitive mutations

## Direction contract

**THESIS:** Restrained native Filament 5 command center — clarity, scanability, tabular precision, and least-privilege discipline outrank ornament. No marketing hero, gradients, glassmorphism, custom SPA wrapper, or charting library chrome.

**OWN-WORLD TOKENS:**
- **Typeface:** Native Filament sans typeface (do NOT override with display or Allo marketing fonts).
- **Palette:** Spinel Navy (`#0C1445`) primary focus/action/active chrome, Ceylon Amber (`Color::Amber`) strictly for warnings/pending/attention cues, semantic green/red for status/errors on light (`#f8fafc`/`#ffffff`) and dark (`#0f172a`/`#1e293b`) flat data surfaces with 1px structural borders.
- **Navigation order:** `Overview`, `Operations`, `Catalog & Fleet`, `Offers & Promotions`, `Pricing & Policies`, `Privacy & Compliance`, `Audit & Security`, `Staff Administration`, `System`. Unauthorized groups and destinations are omitted entirely, not merely disabled.
- **States & Zoom:** Readable across 1440px desktop, 390px mobile (Agenda default on mobile calendar, mobile-essential resource table columns + toggleable secondary columns), 200% browser zoom, light and dark color schemes, plus an explicit warning banner whenever staging synthetic fixtures are active (`! app()->isProduction()`).

