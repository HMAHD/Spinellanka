# Spinellanka Installation & Site-Management Phase Design

## 1. Threat Controls (`/install`)
- **Explicit opt-in gate:** All `/install` routes return `404` unless `config('installer.enabled')` (`APP_INSTALL_ENABLED=true`) AND the app is not already installed (`installation_states.status === 'installed'` OR immutable `storage/app/private/installed.lock` exists).
- **HTTPS transport requirement:** Non-local requests over plain HTTP return `403` before token verification.
- **High-entropy setup token:** `APP_INSTALL_TOKEN` must be supplied in environment configuration and at least 32 characters (`503` if misconfigured). Query-string tokens are ignored; unlocking requires CSRF-protected `POST /install/unlock` compared via `hash_equals` and rate-limited (`5/min`).
- **No web shell / `.env` mutation:** Zero Composer, npm, or shell process execution and zero web rewriting of `.env`.
- **Preflight & locked migrations:** Server-side checks validate PHP >= 8.3, required extensions, writable `storage/` and `bootstrap/cache/`, DB connection, queue/cron/mail readiness, public storage link, and Vite `public/build/manifest.json`. Migrations + `RoleAndPermissionSeeder` execute inside an atomic cache lock (`Cache::lock('spinellanka:install:migrate', 120)`).
- **Owner-only provisioning:** Enforces 12+ character mixed-case/alphanumeric/symbol password and blocks `admin@gmail.com` / `admin` in production. Timezone stays pinned to `Asia/Colombo`.

## 2. Allowlisted Encrypted Settings & Precedence
- Only allowlisted keys in `SiteSettingsRegistry` can be read/written (`site`, `contact`, `security`, `maps`, `map_tiles`, `whatsapp`, `mailer`, `payments`, `analytics`, `error_reporting`, `backups`).
- **Precedence:** Non-empty DB `site_settings` override `config(...)` / `.env` defaults; clearing a DB setting transparently falls back to `.env`/`config(...)`. Cache key `site_settings.runtime_map` invalidates immediately on every save/clear.
- **Secret isolation:** Secret keys store ciphertext in `value_encrypted` (`Crypt::encryptString`), null out `value_plain`, store optional `value_last4`, never return plaintext to Livewire/UI/exports/logs, require Owner permission + password reauthentication + confirmation + CSRF + throttling to save, and run non-mutating **Test Connection** probes with SSRF host validation.

## 3. Production-Safe Starter Content vs. Synthetic Staging Data
- Staging fixtures (`SYNTH-%`, `synth-%`) remain strictly excluded in production (`StagingSyntheticFixturesSeeder`, `excludeSyntheticInProduction`).
- Production starter content (`StarterContentService` / `spinellanka:install-starter-content`) is idempotent, creates approved generic service packages (`starter-*`) and showcase offers (`STARTER-*`) marked `is_sample = true` until Owner-verified (`verified_at`), and never fabricates bookings, travelers, payments, reviews, fleet units, drivers, prices, licences, availability, or ratings.
- Unverified sample promotions (`isSampleUnverified()`) are ignored by `PromotionResolver` in production.

## 4. Audited MFA Policy & Demo Account Guard
- `MfaPolicyService` defaults to `required` outside `local` (with Owner override persisted via `security.mfa_policy` after password reauthentication, warning, reason, and audit event).
- Switching policy to `optional` preserves enrolled users' TOTP secrets; resetting an individual account's MFA clears secret + recovery codes, increments `token_version`, revokes active sessions via `SessionRevocationService`, and records `security.mfa.disabled`.
- `admin@gmail.com` (`DemoAdminSeeder`) is strictly blocked outside local/testing + `APP_DEMO_MODE=true`, marked `is_demo_account` + `must_change_password`, visibly labeled `Demo`, and intercepted by `EnsurePasswordReplaced` until replaced.

## 5. Owner-Only Brand & Managed Media Pipeline
- `BrandMediaRegistry` + `BrandMediaService` manage header light/dark logos, footer logo, favicon, homepage hero, service heroes, deal defaults, destinations, alt text, provenance, and support details with MIME/dimension/size checks, strict XML/DOM SVG sanitization, EXIF stripping, and WebP/AVIF derivative generation on `public` disk, degrading cleanly to approved defaults.

## 6. Filament Admin Completeness Audit Fixes
- Gate `FinancialDocumentsRelationManager` and `FinancialDocumentController::staffView()` strictly on `Permission::PaymentView`.
- Gate `ProposalsRelationManager` (`booking.view`) and `MessageDeliveriesRelationManager` (`booking.view || booking.review || booking.confirm`).
- Fix `LegalHoldResource::schema()` -> `form()` so `ViewAction` renders hold metadata, and enforce `ReauthService` + confirmation + `AuditView` on `releaseHold`.
- Standardize `Offer` & `Pricing/Policy` resources on Gate `->can(...)` authorization with explicit `canView`/`canCreate`/`canEdit`/`canDelete`.

