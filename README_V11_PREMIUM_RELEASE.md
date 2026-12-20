# BDG V11 Premium Full Release

This package upgrades the supplied BDG PHP project without replacing its legacy user data. It includes the repaired login/API flow, a unified premium administrator interface, granular administrator roles, finance approvals, first-party live chat, user controls, game operations, security hardening, and restored local assets.

## What is included

- User login, registration, logout, token validation, profile, wallet, password and bank/UPI/USDT binding flows.
- Premium responsive admin UI with local SVG icons, glass cards, animation, mobile navigation, menu search and locally packaged tables.
- Server-side administrator permissions for dashboard, users, WinGo, TRX WinGo, K3, 5D, Moto Racing, finance, support and system/rewards.
- Deposit request review, atomic wallet credit, reject/refund protection, audit records and user notifications.
- Withdrawal request review with ownership validation, wallet locking, atomic approve/reject/refund handling and audit records.
- Manual UPI, QR, bank and optional USDT request methods managed from admin.
- First-party user/admin live chat with context, unread state, safe PNG uploads, close/reopen workflow and support tickets.
- Unified controls for 17 WinGo/TRX/K3/5D/Moto game modes, safe current/next-round overrides and locked finalized results.
- Transactional, idempotent bet/reward/spin/provider operations and protected cron/result jobs.
- Same-origin CORS, HTTPS enforcement, secure sessions, CSRF protection, login throttling, safer uploads and generic public errors.

## Server requirements

- PHP 8.1 or newer.
- MySQL 8.x or MariaDB 10.5+ with InnoDB.
- Apache with `mod_rewrite`, `mod_headers` and `AllowOverride` enabled.
- HTTPS certificate installed before public use.
- PHP extensions: `mysqli`, `curl`, `fileinfo`, `json`, `mbstring` (recommended) and `openssl`.

## Upgrade / installation

1. Back up the current website files and database.
2. Extract this release into the intended web root. Test it on staging before replacing a live site.
3. Check `config/database.php`. Production should supply `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` through the hosting environment. The retained fallback values belong to the supplied project and must be replaced if they are not the target database.
4. Import the site's original legacy database first. Then import `database/BDG_V9_CONTROL_CENTER.sql`. This SQL file is an additive V11 schema; it is not a copy of the original legacy database.
5. Ensure PHP can write to `uploads/chat`, `uploads/deposit_receipts`, `images` and `images_usdt`. Recommended directory mode is `0755` with the PHP process as owner; do not use `0777` unless the host explicitly requires it.
6. Configure `APP_URL=https://your-domain.example` and a random `APP_HASH_SALT` of at least 32 characters. If a separate trusted web origin calls the API, add its complete origin to comma-separated `APP_ALLOWED_ORIGINS`.
7. Open `/admin/` and sign in with an existing active administrator from `nirvahaka_shonu`. The release does not add a shared/default password. Change the primary password immediately, then create separate administrator accounts and assign only the modules they need.
8. In admin, configure payment methods, account/UPI details and the active QR/USDT image before accepting real requests.
9. Test user registration/login, deposit submission and approval, withdrawal submission and rejection/approval, chat in both directions, one bet per enabled game family, settlement, and logout on staging.

## Runtime configuration

Set secrets in the hosting environment, never in public JavaScript or a repository:

```text
APP_URL=https://your-domain.example
APP_ALLOWED_ORIGINS=https://your-domain.example
APP_HASH_SALT=<random 32+ characters>

DB_HOST=localhost
DB_PORT=3306
DB_USER=<database user>
DB_PASSWORD=<database password>
DB_NAME=<database name>

CRON_SECRET=<random 24+ characters>
APP_PROVIDER_WEBHOOK_SECRET=<random 24+ characters>
APP_PROVIDER_ALLOWED_IPS=<optional comma-separated provider IPs>
TRONSCAN_API_KEY=<optional provider key>

APP_SMS_ENDPOINT=<optional SMS API URL>
APP_SMS_TOKEN=<optional SMS API token>
APP_SMS_SENDER_ID=<optional sender ID>
APP_SMS_DEBUG_OTP=0
```

The signed legacy LGPAY adapter is disabled until all of these are set: `LGPAY_API_URL`, `LGPAY_APP_ID`, `LGPAY_SECRET_KEY` (24+ characters) and `LGPAY_ACCOUNT_NAME`. Manual UPI/QR/bank request-and-approval remains available without a third-party gateway. The generic unsigned webhook is intentionally non-mutating.

## Cron and game settlement

PHP CLI is preferred. Run the individual scheduled scripts from CLI, or run `abcoderscron.php` every minute after setting `APP_URL` and `CRON_SECRET`. HTTP access to settlement/result jobs requires `Authorization: Bearer <CRON_SECRET>`; unsigned browser requests return not found.

The bundled third-party provider callback endpoints require either `X-Webhook-Signature: HMAC-SHA256(raw-body, APP_PROVIDER_WEBHOOK_SECRET)` or the configured bearer secret. Configure the provider only after a staging callback test. Old unsigned JDB demo callback folders are deliberately omitted from the release because they could not safely authorize wallet mutations.

## Operational notes

- User registrations start with a zero real-money balance. Any promotional credit must be explicitly configured and audited.
- Deposit and withdrawal decisions are idempotent and wallet changes use database transactions/row locks. Keep all finance tables on InnoDB.
- Primary administrator ID `1` has full access. Other administrators are controlled by the V11 granular role table and are checked on every direct page/action request.
- External games, SMS and payment gateways require valid vendor accounts, credentials, callback URLs and IP allowlists. Catalog entries alone do not activate a vendor integration.
- Delete old extracted copies after a successful upgrade so inaccessible legacy PHP files are not left elsewhere under the public web root.

See `V11_QA_REPORT.md` for the verification performed in the build environment.
