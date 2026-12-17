# LankaRide launch plan

Owner decisions incorporated · 17 December 2026 · No production changes

**Goal** — Open lankaride.lk directly on the Ride form. Let travelers send inquiries without payment and give operations a reliable way to respond.

The name, domain, new cPanel and removal of Home come from the project owner. Numbers below refer to the seven requests in the 16 December client brief. The existing Laravel application already calculates distance, records submitted bookings and queues messages. Extend those flows.

## Launch decisions

| Decision | Decision | Why it matters |
|---|---|---|
| Display name | LankaRide | Affects logo, metadata, email sender and documents. The domain is settled. |
| Entry page | Redirect / to /booking/ride | Opens the working form directly. Keep /services/ride accessible. |
| Overlap | Allow overlapping Ride inquiries. Require operations to assign an available vehicle before confirmation. | Two people may request the same car at 9 am. Both get references. Only one can be assigned that car at that time. |
| Airport counts (proposed) | Use the deal's trip window. For undated offers propose today's date in Sri Lanka, visibly labeled. Count distinct confirmed vehicles, excluding inquiries, temporary holds and cancellations. | A booking tomorrow should not fill today's bar. Agree the time window and statuses before building. |
| Migration | Fresh production database. Add selected content from admin. | No bulk import of old records, accounts, uploads or secrets. |

## Delivery order

Start hosting assessment immediately. Develop each item locally with test providers. For each checkbox, add the failing behavior test first, implement the smallest change, rerun the test and review the diff separately.

### 1. New cPanel readiness

- [ ] Record the new account's document root, access method, database, DNS owner, mail setup and required launch content privately. Use scripts/cpanel-assess on the target and record all 11 results against docs/planning/05-cpanel-deployment-and-operations.md. Old host results do not qualify.
- [ ] Verify PHP 8.3+ with matching CLI, required extensions, database, storage permissions, HTTPS, one-minute cron and outbound provider access. Expose only public/. Validate a staging release with synthetic data and external sends disabled.

### 2. Name and first visit

- [ ] Extend tests/Feature/PublicPagesTest.php and Booking/LauncherPrefillHandoffTest.php under the same test directory. A fresh visit to / must reach the Ride inputs in one redirect with no Home screen. Test saved drafts, deal presets and direct links to all four services.
- [ ] Replace PublicHomeController's root mapping in routes/web.php, retain the home route name for existing links, and point logo and navigation to Ride. Remove the Home item. Audit the root index.html and server directory index so a static page cannot intercept requests.
- [ ] Update config/app.php, persisted branding, Blade layouts, admin, document templates, outgoing messages, metadata and icons. Set APP_URL to https://lankaride.lk at launch. Preserve internal identifiers, historical records and deployment variable names. Check mobile navigation and generated status links.

### 3. Inquiry checkout and admin-controlled PayHere · PDF 1 and owner update

- [ ] Extend each Booking/*WebFlowTest and Feature/Payment coverage. Assert “Send Inquiry” creates one Submitted record with a private status link, no charge or gateway session, even on retry.
- [ ] Extend app/Filament/Pages/ProviderSettings.php, SiteSettingsRegistry and RuntimeProviderConfig with an explicit “Enable online payments” switch, off by default. Keep the existing PayHere merchant fields and sandbox control. Disabling payments retains credentials. Restrict changes to authorized admins and audit changes without secrets.
- [ ] Enforce the switch in booking views, PaymentCheckoutController and PaymentService. Off means Send Inquiry only, including after a direct checkout POST. Never substitute simulated payments in production. Require PayHere, complete credentials and live mode for production activation. Apply changes without redeployment.
- [ ] Proposed timing when enabled — retain the existing accepted-proposal flow. Offer PayHere for the agreed deposit or full amount on the private status page. Charging immediately at inquiry submission would require a separate decision on price and availability before assignment.
- [ ] Exercise PayHereHostedPaymentGateway and PayHereWebhookVerifier with HostedPaymentTest and PaymentWebhookTest. Test sandbox success, cancellation, failed payment, invalid signature, mismatched amount/currency and duplicate notifications. A browser return alone must never mark a booking paid. Turning payments off must still allow verified notifications for transactions already started.
- [ ] Verify admin permissions, persistence and off → on → off in staging. Test the public HTTPS notification endpoint /webhooks/payment/payhere with sandbox credentials. Record results before live activation. Launch with the switch off.

### 4. Ride distance and overlapping requests · PDF 2–3

- [ ] In RideWebFlowTest cover one way, stops, return and missing distance. Reuse RideBookingController's outbound and return kilometers in resources/views/booking/ride/contact.blade.php and the submitted summary. Show 12.4 + 8.1 as 20.5 km beside route and vehicle. Flag incomplete estimates instead of displaying zero.
- [ ] Extend RideSuitabilityServiceTest, RideTwoLegHoldTest and BookingSubmissionServiceTest with two independent sessions requesting the same vehicle and time. Include an existing booking and a temporary hold. Both sessions must finish. Reject inactive or undersized vehicles.
- [ ] Update RideSuitabilityService and RideBookingController through search, selection, release and submit. Replace exclusive Ride inquiry holds with validated session selections. BookingSubmissionService::submitRide currently converts holds into schedule blocks for both legs. Defer exclusive allocation to assignment, check downstream lifecycle assumptions and test simultaneous confirmations. Preserve quote integrity, expiration and repeat-submit protection. Run Availability and non-Ride flow tests unchanged.

### 5. Operational alerts · PDF 4–5

- [ ] Extend Feature/Messaging outbox, adapter and retry tests for each service. After commit, queue separate customer and operations emails and an operations WhatsApp alert. Rollback sends nothing. A provider outage leaves the inquiry accessible. Retry only failed deliveries and track results per recipient.
- [ ] Reuse OutboxService, MessageDeliveryService, PostmarkTransactionalMailer and MetaWhatsAppSender. Customer email includes reference, itinerary, vehicle, distance or estimate and private status link. Operations email includes full contact and itinerary. WhatsApp includes reference, service, vehicle, local date/time and customer number. Customer WhatsApp stays optional.
- [ ] Obtain operations inbox and WhatsApp destination, verified sender, provider access and approved template through secure configuration. If the host only supplies SMTP, scope an SMTP adapter. Verify cron drains the queue and check actual receipt with designated test recipients before launch.

### 6. Fleet and airport cards · PDF 6–7

- [ ] Update resources/views/fleet/index.blade.php and scoped resources/css/app.css rules. Reduce image height, padding and type spacing. Check 360, 768 and 1440 px widths for legible specs, uncropped controls and three or four desktop columns.
- [ ] Add Feature/Offers cases for both airport services and /deals. Share one bulk count calculation across PublicServiceController and DealController. Render accessible text and proportional fill in resources/views/partials/package-card.blade.php. Three distinct booked vehicles among five eligible vehicles yields 60%. Test duplicate bookings, cancellations, full capacity, zero fleet and unrelated cards. Label the metric booked if other restrictions prevent interpreting the remainder as available.

### 7. Release and rollback

- [ ] Run php artisan test against an isolated test database and npm run build. Rehearse scripts/package-release and scripts/deploy-release on staging. Verify all four journeys, private links, admin access, counts and message delivery. Capture results before switching DNS.
- [ ] Provision a new database, storage and unique application key. Run production migrations and DatabaseSeeder (roles and permissions only). Create the production administrator securely. Exclude demo users, synthetic fixtures, sample reviews and previous bookings.
- [ ] Enter selected launch data through admin. Check service settings, vehicles and photos, capacities, pricing, coverage, airport deals, contact details and provider settings. Confirm a real route returns an eligible vehicle and a valid estimate. Verify inquiry-only mode and disable public installer access.
- [ ] Back up the prepared production database and files, record previous DNS values and preserve mail records. Start one scheduler, verify TLS, then switch web DNS. Repeat smoke checks and monitor failed jobs, inquiries and alerts.
- [ ] If submissions fail, pause new writes, preserve all production inquiries and roll back the release or restore prior web DNS. Keep the new database intact and reconcile requests before reopening. Never replace it with the old site's data.
