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
- Private Telegram bot for keys, balance and stats. It understands plain
  Hindi/Hinglish requests such as `1 din ka key 10 logo ke liye`.
- Bot access is owner-controlled. The owner adds a Chat ID (days + balance),
  removes it, and can create bot-only referral links with a chosen duration,
  money and account level (owner / admin / reseller). Referral creation
  follows the account role: an owner creates any level and sees all codes,
  an admin creates reseller referrals only and sees their own codes, and a
  reseller cannot create referrals. Owner-role accounts also get the user
  list with every linked Chat ID. Each referral shows the username and Chat
  ID of the person who redeemed it, and the creator is notified when their
  code is used. Referrals are redeemed with `/start CODE`; a new person first
  chooses their username (letters, numbers, spaces, symbols — anything
  readable), then the bot creates the account. Usernames can be changed later
  from the bot and the old keys follow the new name. A creator cannot redeem
  their own code. Panel and bot referrals stay separate.
- Anyone with owner role can make another person a full owner: **Users →
  👑 MAKE OWNER**, send the Chat ID, and that person gets owner level with
  Referral, Users, Broadcast and the same MAKE OWNER option. The main bot
  owner and your own Chat ID are protected from Delete User.
- Owner-only Telegram card in Settings (`settings#telegram`) and a Telegram
  logo link in the header connect the owner's Chat ID. No other role sees it.
- The panel referral page follows the same roles: owner creates any level,
  admin creates reseller codes only and sees the codes they created, and a
  reseller cannot open the page.
- Panel keys use `<username><duration><random>`, for example
  `kamleshuser1D4B5bKkVF` for a 1-day key, and every key can still be custom.
- A person who never registered on the panel can still use the bot once the
  owner grants permission; the bot creates a hidden wallet account for them.
- In the bot menu, role controls follow the account level: owner role gets
  Referral, Users (add / make owner / delete) and Broadcast, admin gets
  reseller referrals only, and reseller gets no referral button. The panel
  header keeps its owner-only Telegram controls.
- Owner-role **Broadcast** sends one message to every approved chat, and every
  incoming bot message is copied to the main owner chat (`8607810430` by
  default).
- Inline bot menu: buttons stay under their own message instead of covering
  the chat, and the old slash-command menu is removed.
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

Seeded accounts:

| user | password | role |
|---|---|---|
| `srcwala1` | `srcwala123` | owner/admin |
| `admin` | `admin123` | admin |
| `demo` | `demo123` | user |

Change these passwords before making the panel public.

## Telegram bot

Add these values to the environment (or `.env`):

```
TELEGRAM_BOT_TOKEN = <new bot token from @BotFather>
TELEGRAM_WEBHOOK_SECRET = <long random string>
TELEGRAM_BOT_USERNAME = <your bot username>
TELEGRAM_OWNER_ID = 8607810430
```

Then log in as the owner and open `/telegram/setup` once to register the
webhook. `/telegram/setup?action=info` shows the current webhook status.

Each panel needs its **own** bot token; two panels cannot share one webhook.

## Deployment

- Any PHP 8.1+ host with MySQL works: upload the project, create `.env`, import
  `database.sql`, then point the web root to `public/`.
- Docker / Render: `render.yaml` and `Dockerfile` are included. Set
  `DATABASE_URL` to a PostgreSQL connection string and add the Telegram
  variables in the service dashboard.
- Keep `writable/` writable by the web server.

## Notes

- No anti-cheat bypass, HWID spoofing, or detection-evasion features are
  included.
- Email sending is optional; failed `mail()` calls are non-fatal.
- Sessions use files locally and the `ci_sessions` table on Render so logins
  survive container restarts.
