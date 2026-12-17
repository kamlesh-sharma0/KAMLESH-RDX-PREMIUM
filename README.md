# KAMLESH RDX PREMIUM LOADER

BGMI / PUBG licence panel built on CodeIgniter 4. Blue/black interface, key
generation with per-key phone limits, reseller balances, referrals, and a JSON
connect API for the mod client.

## Features

- Username/password login; registration with an optional referral code.
- Key list with game, duration, expiry, and `devices / max_devices` usage.
- Key generation for owners, admins and resellers (balance-based pricing).
- Device limit enforcement on the connect API (`KEY SLOTS FULL!!` on overflow).
- Panel referral codes with saldo, expiry and level. Every code is single-use
  and locks to the username that registers with it.
- Server page for maintenance mode, mod name, mod status and feature toggles.
- Anyone with owner role can make another person a full owner from **Users →
  👑 MAKE OWNER**.
- The panel referral page follows the same roles: owner creates any level,
  admin creates reseller codes only and sees the codes they created, and a
  reseller cannot open the page.
- Panel keys use `<username><duration><random>`, for example
  `kamleshuser1D4B5bKkVF` for a 1-day key, and every key can still be custom.
- Blue/black theme that stacks key cards on phones.

## Branding

- Panel name: **KAMLESH RDX PREMIUM** (`BASE_NAME` in `app/Config/Constants.php`)
- Loader title: **KAMLESH RDX PREMIUM LOADER** (`BASE_NAME_FULL`)
- Logo: `public/logo-rdx.svg` — replace it with your own image, or keep the
  file name and drop in a new SVG/PNG.

## Local development

```sh
composer install
cp env .env          # create this from the framework's env example
php spark serve
```

PHP 8.1+ with `intl`, `mbstring`, `mysqli` (plus `pgsql` for PostgreSQL).

Database options:

- MySQL / MariaDB: import `database.sql`.
- PostgreSQL / Neon: import `database-pg.sql`.

`app/Database/db_bootstrap.php` picks the driver automatically: `DATABASE_URL`
set → PostgreSQL via the mysqli shim, otherwise native MySQLi using
`database.default.*` from `.env`.

Fresh install: no seeded users and no keys — register your own account first.

## Deployment

- Any PHP 8.1+ host with MySQL works: upload the project, create `.env`, import
  `database.sql`, then point the web root to `public/`.
- Docker / Render: `render.yaml` and `Dockerfile` are included. Set
  `DATABASE_URL` to a PostgreSQL connection string in the service dashboard.
- Keep `writable/` writable by the web server.

## Notes

- No anti-cheat bypass, HWID spoofing, or detection-evasion features are
  included.
- Email sending is optional; failed `mail()` calls are non-fatal.
- Sessions use files locally and the `ci_sessions` table on Render so logins
  survive container restarts.
