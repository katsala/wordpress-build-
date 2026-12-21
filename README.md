# NextPay Core (v0.3.0) — built on CardSphere Core

WordPress plugin: a multi-currency financial platform. **Plugin folder, main file, PHP namespace (`CardSphere\`), database tables (`cs_*`), option keys, capabilities and the `cardsphere/v1` REST routes are intentionally unchanged**, so an existing CardSphere install upgrades in place with no data loss and no second plugin to conflict with. Customer- and staff-facing branding is now **NextPay**.

**Status: sandbox / pre-production.** Logic is tested by 4 suites against SQLite with a wpdb shim, **and** an HTTP end-to-end suite (`tests/e2e/`) was run against real WordPress 6.4 + MariaDB 10.11 with the NextPay theme (activation, migration, REST, transfers, signed webhooks, conversion, payment links, ledger balance). It has not been run on a production host, and **no live payment, bank, remittance or crypto provider is connected**. See *Outstanding before production*.

## Upgrade from CardSphere (safe migration)
1. Back up the database and the private upload directory.
2. Replace the `cardsphere-core/` plugin folder with this one (same folder name) and keep it active. On the next request `Migrations::maybe_upgrade()` runs DB version 3 → 4: **additive only** (13 new tables, seeded currencies/crypto assets). No CardSphere table, row, column or ledger entry is modified.
3. Existing balances are preserved by design: USDT keeps the original ledger account codes (`user:{id}:available`), so every historic balance shows up as the **USDT wallet**. New currencies use `user:{id}:available:{CUR}`. The ledger now balances **per currency** per journal.
4. Capabilities and roles re-sync automatically (version 0.3.0). *Settings → Setup* can create the new **NextPay** dashboard page (`[nextpay_app]`).
5. Rollback: deactivate and restore the previous plugin folder — old code ignores the new tables. `Migrations::rollback_nextpay()` drops a new table **only if it is empty**; tables holding data are kept so no financial record is deleted.

## What is retained from CardSphere (unchanged behaviour)
Registration/login/email verification/password recovery, profiles, manual KYC review, gift card submission and staff review/approval (idempotent, no double credit, audited code reveal), brands and rates, USDT ledger and withdrawals with dual approval, fraud flags, support tickets, notifications, staff roles and granular permissions, encryption/private file storage, rate limiting, audit log, staff portal (`/admin/`), REST `cardsphere/v1`, theme integration, privacy exporter/eraser, and the original test suites.

## What is new
| Area | Implemented | Notes |
|---|---|---|
| Multi-currency wallets | Yes | Admin enables currencies (USDT on; USD/EUR/GBP/NGN/CAD/AUD seeded off). Per-currency precision, available/reserved, statements. Integer minor units, no floats |
| Ledger | Yes | Per-asset balanced journals, idempotency keys, compensating reversals, FX position and fee accounts |
| Deposits | Core only | `WalletHub::credit_deposit()` credits idempotently; it is called only from verified provider confirmations. No provider deposit UI yet |
| Internal sends | Yes | Wallet-to-wallet, row-locked, idempotent |
| Currency exchange | Yes | Admin-recorded rates (with source), margin in bps, fee rule, single-use expiring quotes, balanced journal in both currencies |
| International + domestic transfers | Yes (sandbox) | Recipients (encrypted account numbers, IBAN check), quote → confirm, reserve → provider → verified webhook → settle/release, review holds (amount/velocity/new recipient), staff approve/reject, reversal by compensating journal, limits and fees |
| Provider architecture | Yes | `ProviderInterface`, registry, signed-webhook endpoint, sandbox adapter. **No live adapters** |
| Gift cards | Retained | Settlement is still **USDT**; customers can convert USDT to other enabled currencies via Currency exchange. A configurable settlement currency is **not** implemented |
| Crypto | Partial | Admin-controlled assets, indicative market data (CoinGecko, optional), labelled **simulated** sandbox orders (no ledger/balance effect). **Buying/selling/custody/deposits/withdrawals are not implemented and always off** |
| Business + payment links + QR | Partial | Application/review, business-linked links, server-generated references, QR payload string (render it with any QR library). Paid only by a real wallet payment. **Team access/permissions not implemented**; no card/bank collection adapters |
| Customer dashboard | Yes | `[nextpay_app]`: Overview, Wallets, Send, Receive, Exchange, Recipients, Gift cards, Crypto, Business, Transactions. The original CardSphere pages and theme still work |
| Operations Centre | Partial | NextPay Ops overview, Transfers, Currencies & fees, Providers, Business, Crypto (new capabilities `cs_view_transfers`, `cs_manage_currencies`, `cs_approve_transfers`, `cs_reverse_transfers`, `cs_manage_providers`, `cs_manage_business`, `cs_manage_crypto`, plus a "Payments & transfers" preset). Existing screens cover gift cards, KYC, withdrawals, fraud, support, staff, audit |

## NOT implemented (read this)
Two-factor authentication, session/device management, authenticator-app codes, statements/receipt downloads (PDF/CSV), automated KYC/AML screening providers, AI support assistant, email-template editor, team access for business accounts, per-country payment-corridor catalogue (the provider adapter decides what it supports), live rates feed (rates are admin-recorded), and everything listed under *Crypto* above. These were in the brief; they are deliberately not claimed here.

## Outstanding before production
Real provider adapters and credentials; regulatory licences/approvals for each service and country; MySQL staging test including concurrency; security review; completing the Setup readiness checklist; decide fee/limit/margin policy; 2FA.

## Docs
* `docs/REST_API.md` — `nextpay/v1` endpoints.
* `docs/INTEGRATION.md` — provider adapter contract, webhook signing, credentials, go-live checklist.

## Testing
```
php tests/run.php                  # pure logic (original)
php tests/integration_ledger.php   # ledger/gift card/withdrawal logic (original)
php tests/staff_and_keys.php       # staff + keys (original)
php tests/nextpay_integration.php  # 93 checks: multi-currency ledger, legacy USDT preserved, deposits, P2P, FX, recipients,
                                   # transfers (quote/confirm/webhook/fail/review/limits/reversal), payment requests, business, crypto
php tests/render_portal.php        # staff portal render smoke test
python3 tests/e2e/wordpress_e2e.py # real WordPress + MySQL (see tests/e2e/README.md)
```
The SQLite suites prove logic; the E2E suite proves it on real MySQL for sequential flows. **Concurrent** requests (two confirms at once) are protected by row locks but have not been load-tested.

---
# Original CardSphere Core documentation (still accurate for the retained features)

# Card Sphere Core (v0.1.2)

WordPress plugin: gift card submissions reviewed by staff, paid out as **USDT only** into an internal double-entry ledger, with optional withdrawals to the customer's own wallet.

**Status: first build. Not production-ready.** It has been linted and unit/integration tested in a sandbox (see *Testing*), but it has **never been run inside a real WordPress + MySQL install**. Do the checks in *Before going live* first.

## Install
1. Copy `cardsphere-core/` to `wp-content/plugins/` and activate (PHP ≥ 7.4, WP ≥ 6.2, HTTPS).
2. Add to `wp-config.php` **before** activating live traffic:
   ```php
   define( 'CS_ENCRYPTION_KEY', 'base64:' . '<php -r "echo base64_encode(random_bytes(32));">' );
   define( 'CS_PRIVATE_DIR', '/path/outside/public_html/cardsphere-private' );
   ```
   Back the key up separately. Losing it makes stored gift card codes and KYC data unreadable.
3. **Card Sphere → Setup & readiness**: create the application pages, then work down the checklist.
4. **Settings**: choose settlement mode (`manual` or `disabled`) and enable the USDT networks you actually operate, with limits.
5. **Brands**, then **Rates** (a brand shows to customers only when active *and* it has an active rate).
6. Create staff users with the narrow Card Sphere roles (see below). The WordPress *administrator* role is granted every Card Sphere capability so the owner can bootstrap; use dedicated staff accounts day to day.

## Shortcodes (put one per page; the Setup screen can create them)
`[cardsphere_login]` `[cardsphere_register]` `[cardsphere_dashboard]` `[cardsphere_kyc]` `[cardsphere_sell_gift_card]` `[cardsphere_transactions]` `[cardsphere_wallet]` `[cardsphere_withdrawals]` `[cardsphere_rates]` `[cardsphere_notifications]` `[cardsphere_support]` `[cardsphere_profile]`

The app is vanilla JS (`public/js/cs-app.js`) rendering with `textContent` only. Styles are namespaced under `.cs-app` / `.cs-admin` and do not touch theme styles. Light mode default, dark mode persisted in `localStorage` and applied before paint.

## REST API — `/wp-json/cardsphere/v1/`
Public: `GET brands`, `GET rates`, `GET networks`, `POST auth/register`, `POST auth/login`, `POST auth/forgot`.
Authenticated (always scoped to the current user): `GET|POST me`, `POST me/password`, `POST me/email`, `GET dashboard`, `GET|POST kyc`, `POST giftcards`, `GET transactions[/{ref}]`, `POST transactions/{ref}/respond`, `GET wallet`, `GET ledger`, `GET|POST addresses`, `DELETE addresses/{id}`, `GET|POST withdrawals`, `GET notifications`, `POST notifications/read`, `GET|POST tickets`, `GET tickets/{ref}`, `POST tickets/{ref}/reply`.
Staff operations are **not** REST endpoints: they are nonce-protected admin screens (`Card Sphere` menu) and every service re-checks the capability.

## Roles
Platform Administrator, Operations Manager, Gift Card Reviewer, KYC Reviewer, Finance Operator, Support Agent, Risk Reviewer, Customer. Capabilities are `cs_*` (see `includes/Security/Capabilities.php`). Gift card codes are visible only to `cs_approve_giftcards`, via an audited reveal.

## Money model
- USDT only; integer micro-units (6 decimals); no floats. Input with >6 decimals is rejected, never rounded.
- Append-only double-entry ledger; every journal must sum to zero; idempotency keys are unique. Balance = sum of entries.
- Gift card approval, withdrawal reserve/release/settle all run in a DB transaction with row locks.
- A withdrawal is only *completed* after a staff member records a real transaction reference. A failed/rejected one releases the reservation exactly once.
- Adjustments: requested by one person, approved by a different one, posted as a journal.
- Reconciliation only reports; it never edits balances.

## Security notes
Passwords use WordPress hashing; verification tokens are stored hashed, expire, and are single-use; login/register/forgot/submit are rate-limited; registration and forgot-password do not reveal whether an email exists; customers cannot enter wp-admin. Uploads are validated by file signature, randomly renamed, stored privately and streamed only through a permission-checked, audited route. Gift card codes and KYC details are AES-256-GCM encrypted with a key from `wp-config.php`; a keyed HMAC digest detects duplicate cards. Login history stores IP and a truncated user agent (disclose this in your privacy policy).

## NOT implemented (read this)
- **Two-factor authentication** (the UI never shows it as enabled).
- **Automated KYC provider, malware scanning, QR-code decoding.** KYC is manual review; a stored QR image is never treated as verification.
- **Settlement provider adapter / blockchain broadcasting.** Manual settlement only.
- **Address ownership verification.** New addresses are held (default 24h) but remain "unverified".
- Ticket attachments, rate CSV *import* (export exists), email-template editor, delivery log/retry UI, brand/rate bulk tools, reports & CSV exports beyond rates, active-session/device management, per-role document scoping beyond capabilities, user-facing announcements.
- No backups, server cron, or SMTP are configured by the plugin; the readiness checklist asks you to confirm them.
- The privacy eraser deletes files, addresses, notifications and KYC details but **retains** ledger, gift card and withdrawal records.

## Testing
```
php tests/run.php                 # pure logic: money, state machines, encryption, tokens, upload sniffing
php tests/integration_ledger.php  # real service classes against SQLite with a wpdb shim (ledger, approval, withdrawals)
python3 tools/build-css.py        # rebuild public/css/sphereui.css from assets/scss/sphereui.scss without Node
```
The integration test uses SQLite and a small shim (FOR UPDATE removed). It proves the logic, **not** MySQL locking under real concurrency.

## Before going live
Install on a staging WordPress with MySQL/MariaDB and verify: activation creates all tables; two simultaneous approvals of one card credit once; two simultaneous withdrawal requests cannot over-reserve; uploads are not reachable by URL; emails arrive; `CS_PRIVATE_DIR` is outside the web root; backups restore. Have a security review done before handling real money or identity documents, and take legal advice on KYC/AML and gift card resale obligations for your jurisdictions.

## Card Sphere theme integration (v0.1.3)
With the companion **Card Sphere theme** active, the theme renders every account screen (sign in, register, dashboard, sell, transactions, wallet/withdrawals, rates, KYC, notifications, support, settings) from this plugin's REST API. The Setup screen adopts pages the theme already created instead of duplicating them, the plugin's own SphereUI shortcode layout remains as a fallback when the theme is not active, and `GET kyc` now reports `selfie_required` and `max_upload_bytes`; `POST giftcards` returns `created_at`. Not implemented (and not shown by the theme): withdrawal confirmation codes, fee preview, ticket attachments, sessions/2FA, mobile waitlist route, server-side transaction filters.

## Admin portal and sub-admins (v0.2.0)
Staff sign in at **`/admin/login`** (or `/?cs_portal=login` if permalinks are "Plain") and never need wp-login or wp-admin. The portal uses the same Card Sphere design as the customer pages (assets bundled in `public/portal/`, copied from the theme, so it also works if the theme is switched). WordPress administrators can sign in with their usual credentials; staff accounts that only hold Card Sphere roles are redirected away from wp-admin.
- **Staff & permissions** (super admin only): create sub-admins with a role preset (Gift card trading, KYC, Support, Finance & withdrawals, HR / people, Risk & compliance, Custom) and tick exactly which sections they may use. Sub-admins cannot create staff or change their own permissions; `cs_manage_staff` is not delegable. New accounts get a one-time temporary password (shown once, not stored, and a forced change at first sign-in); accounts can be disabled (ends sessions) or have the password reset. Staff can reset their own password from `/admin/forgot`.
- **Withdrawals switch**: Withdrawals → ON/OFF (permission `cs_toggle_withdrawals`), with the message customers see when off, plus per-network enable and min/max limits. Requests already queued are unaffected by switching off. Every switch is audited.
- **KYC**: reviewers can approve/reject/request resubmission directly from "submitted". If `CS_ENCRYPTION_KEY` is not in wp-config.php the plugin now generates a key file in the private directory so KYC and gift-card submissions work; Setup keeps flagging this as weaker than a wp-config key (the key sits on the same server as the data) and the data cannot be re-keyed automatically, so set the wp-config key before accepting real data.
Not implemented: 2FA for staff, IP allow-lists, session/device management for staff.
