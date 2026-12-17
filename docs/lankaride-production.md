# LankaRide production launch

Use the new cPanel account for lankaride.lk. Keep its files, credentials and database separate from staging. The repository's push workflow targets staging and installs synthetic records. Never repoint that environment at production.

## First deployment

1. Check PHP web and CLI parity (8.3 or newer), extensions, MySQL access, TLS, storage, cron, symlinks and document-root control using scripts/cpanel-assess. Record the results for the new host.
2. Use /home/lankari1/lankaride as the proposed private base directory outside public_html. Prepare .incoming, releases, shared/storage/app/public, shared/storage/framework/{cache/data,sessions,views} and shared/storage/logs. Set the domain document root to current/public under that base.
3. Create shared/.env from production.env.example. Use a new random application key, an empty MySQL database and a dedicated database user. Set the following values. Keep all secrets out of the release archive and Git.

```dotenv
APP_NAME=LankaRide
APP_ENV=production
APP_URL=https://lankaride.lk
APP_DEBUG=false
APP_DEMO_MODE=false
APP_INSTALL_ENABLED=false
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
PAYMENT_GATEWAY=payhere
PAYHERE_SANDBOX=false
```

4. Upload release.tar.gz and its SHA-256 file to .incoming. Place scripts/deploy-activate.php in shared. Verify the checksum. Upload deploy-request.json last with a unique release ID and the actual CLI binary for the account.

```json
{"release_id":"lankaride-001","target_environment":"production","php_bin":"/usr/local/bin/ea-php83"}
```

5. Run shared/deploy-activate.php with that PHP binary and inspect .incoming/deploy-result-lankaride-001.json. It migrates the database and seeds only roles and permissions in production. Verify current points to the release. Verify public/storage points to shared/storage/app/public. From current run php artisan staff:create-owner. Enroll the owner in MFA. Schedule php artisan schedule:run every minute from current so queued alerts and expiry jobs run.
6. Add the selected vehicles, driver assignments, pricing rules, exchange rates, airport offers, photography and business details from admin. Check the legal company name, registrations and public contact details before publishing. Do not import old bookings, demo users or reviews.

## Provider settings

- The host is biz70.lhws.net and the cPanel user is lankari1. Use +94713778888 for public WhatsApp and operations alerts. The operations inbox is deferred.
- Configure route estimation and verify a one-way and return distance. The final summary shows “To be confirmed” when a route estimate is incomplete.
- In Transactional Email enter the verified Postmark sender, server token and operations inbox. In WhatsApp Business enter the Meta sender ID, system token, supported API version and destination with country code. The fallback environment keys are STAFF_ALERT_EMAIL and STAFF_ALERT_WHATSAPP.
- Approve staff_new_booking_alert_v1 in Meta with positional fields in this order — reference, service, local start time, vehicle and customer phone. Submit a controlled inquiry, verify both inboxes and WhatsApp, and inspect delivery records. Cron timing affects delivery latency.
- Keep Enable online payments off at launch. Verify PayHere on staging with sandbox credentials and an accessible HTTPS callback. Test an accepted proposal, cancellation, successful notification and duplicate notification. When ready, enter production merchant credentials in Hosted Payment Gateway, choose PayHere, disable sandbox and enable online payments. Verify https://lankaride.lk/webhooks/payment/payhere can receive notifications. Turn off the switch to stop new checkouts without clearing credentials.

## Cutover and recovery

Back up DNS and the prepared database. Preserve mail records. Verify the Ride redirect, both airport pages, Offers, Fleet, private inquiry links, owner login and delivery logs on the target before switching traffic. Keep the old host available. If submissions fail, pause writes, preserve new inquiries, restore prior web DNS or a known good release and reconcile requests before reopening.

## Live host layout verified 17 December 2026

The primary domain uses public_html. This host returned 403 for public symlinks. Keep the regular public_html/index.php wrapper pointing to /home/lankari1/lankaride/current/public/index.php and preserve the cPanel PHP 8.3 handler in .htaccess. The first release is releases/first. Update public build assets alongside future releases, retaining older hashed assets until cutover is verified. Never replace public_html/storage. The private shared/storage/app/public link points to that directory. Keep private media in shared/storage/app/private. Do not rerun the first-install scripts. The final header fit adjustment was applied to the live Blade view after activation and is included in the refreshed local archive.

The cron entry runs /usr/local/bin/ea-php83 artisan schedule:run every minute from /home/lankari1/lankaride/current. Scheduler output goes to shared/storage/logs/scheduler.log.
