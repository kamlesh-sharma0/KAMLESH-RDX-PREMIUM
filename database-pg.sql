-- KAMLESH RDX PREMIUM — PostgreSQL (Neon) schema + seed data
-- MySQL version stays in database.sql (used by InfinityFree package).
-- Note: "Feature" and "Referral" keep their original case because the
-- CodeIgniter models quote those identifiers with double quotes.

BEGIN;

DROP TABLE IF EXISTS "Feature" CASCADE;
CREATE TABLE "Feature" (
  id          serial PRIMARY KEY,
  "ESP"       varchar(10) DEFAULT 'on',
  "SilentAim" varchar(10) DEFAULT 'on',
  "AIM"       varchar(10) DEFAULT 'on',
  "Item"      varchar(10) DEFAULT 'on',
  "Memory"    varchar(10) DEFAULT 'on',
  "BulletTrack" varchar(10) DEFAULT 'on',
  "Floating"  varchar(10) DEFAULT 'on',
  "Setting"   varchar(10) DEFAULT 'on'
);

DROP TABLE IF EXISTS _ftext CASCADE;
CREATE TABLE _ftext (
  id      serial PRIMARY KEY,
  _status varchar(20) DEFAULT 'Safe',
  _ftext  varchar(255) DEFAULT 'KAMLESH RDX PREMIUM LOADER'
);

DROP TABLE IF EXISTS credit CASCADE;
CREATE TABLE credit (
  id         serial PRIMARY KEY,
  credits    integer NOT NULL DEFAULT 0,
  created_at timestamp DEFAULT NULL,
  updated_at timestamp DEFAULT NULL
);

DROP TABLE IF EXISTS history CASCADE;
CREATE TABLE history (
  id_history serial PRIMARY KEY,
  keys_id    integer DEFAULT NULL,
  user_do    varchar(25) DEFAULT NULL,
  info       varchar(255) DEFAULT NULL,
  created_at timestamp DEFAULT NULL,
  updated_at timestamp DEFAULT NULL
);

DROP TABLE IF EXISTS keys_code CASCADE;
CREATE TABLE keys_code (
  id_keys      serial PRIMARY KEY,
  game         varchar(100) DEFAULT NULL,
  user_key     varchar(100) NOT NULL UNIQUE,
  duration     integer NOT NULL DEFAULT 1,
  expired_date timestamp DEFAULT NULL,
  max_devices  integer NOT NULL DEFAULT 1,
  devices      text DEFAULT NULL,
  status       integer NOT NULL DEFAULT 1,
  registrator  varchar(25) DEFAULT NULL,
  created_at   timestamp DEFAULT NULL,
  updated_at   timestamp DEFAULT NULL
);

DROP TABLE IF EXISTS lib CASCADE;
CREATE TABLE lib (
  id        serial PRIMARY KEY,
  file      varchar(255) DEFAULT NULL,
  file_type varchar(100) DEFAULT NULL,
  file_size integer DEFAULT NULL,
  "time"    timestamp DEFAULT NULL,
  token     varchar(255) DEFAULT NULL
);

DROP TABLE IF EXISTS modname CASCADE;
CREATE TABLE modname (
  id      serial PRIMARY KEY,
  modname varchar(100) DEFAULT 'KAMLESH RDX PREMIUM LOADER'
);

DROP TABLE IF EXISTS onoff CASCADE;
CREATE TABLE onoff (
  id      serial PRIMARY KEY,
  status  varchar(10) DEFAULT 'off',
  myinput varchar(255) DEFAULT 'Server is Under Maintenance'
);

DROP TABLE IF EXISTS referral_code CASCADE;
CREATE TABLE referral_code (
  id_reff        serial PRIMARY KEY,
  code           varchar(255) NOT NULL,
  "Referral"     varchar(50) NOT NULL UNIQUE,
  set_saldo      integer NOT NULL DEFAULT 0,
  level          integer NOT NULL DEFAULT 3,
  unlimited      smallint NOT NULL DEFAULT 0,
  used_count     integer NOT NULL DEFAULT 0,
  used_by        varchar(25) DEFAULT NULL,
  created_by     varchar(25) DEFAULT NULL,
  acc_expiration timestamp DEFAULT NULL,
  created_at     timestamp DEFAULT NULL,
  updated_at     timestamp DEFAULT NULL
);

DROP TABLE IF EXISTS users CASCADE;
CREATE TABLE users (
  id_users         serial PRIMARY KEY,
  username         varchar(25) NOT NULL UNIQUE,
  fullname         varchar(25) NOT NULL UNIQUE,
  saldo            integer NOT NULL DEFAULT 0,
  level            integer NOT NULL DEFAULT 3,
  status           integer NOT NULL DEFAULT 1,
  uplink           varchar(25) DEFAULT NULL,
  password         varchar(255) NOT NULL,
  user_ip          varchar(45) DEFAULT NULL,
  expiration_date  timestamp DEFAULT NULL,
  email            varchar(40) DEFAULT NULL,
  reset_link_token varchar(255) DEFAULT NULL,
  exp_date         timestamp DEFAULT NULL,
  created_at       timestamp DEFAULT NULL,
  updated_at       timestamp DEFAULT NULL
);

-- ---------------------------------------------------------------
-- Seed data (same as MySQL dump)
-- ---------------------------------------------------------------

INSERT INTO "Feature" (id, "ESP", "SilentAim", "AIM", "Item", "Memory", "BulletTrack", "Floating", "Setting") VALUES
(1, 'on', 'on', 'on', 'on', 'on', 'on', 'on', 'on');

INSERT INTO _ftext (id, _status, _ftext) VALUES
(1, 'Safe', 'KAMLESH RDX PREMIUM LOADER');

INSERT INTO credit (id, credits, created_at, updated_at) VALUES
(1, 100, '2026-12-13 11:28:48', '2026-12-13 11:28:48');

INSERT INTO history (id_history, keys_id, user_do, info, created_at, updated_at) VALUES
(1, 1, 'admin',    'Generated|RDX-8F2K-9QX4-7T1M|30|3',   '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(2, 2, 'admin',    'Generated|RDX-4H7L-2W9C-6R3P|7|1',    '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(3, 9, 'srcwala1', 'Generated|RDX-2026-VIP1-0001|30|3',  '2026-12-13 11:34:25', '2026-12-13 11:34:25');

INSERT INTO keys_code (id_keys, game, user_key, duration, expired_date, max_devices, devices, status, registrator, created_at, updated_at) VALUES
(1, 'BGMI', 'RDX-8F2K-9QX4-7T1M',         30, NULL,                        3, NULL,                         1, 'admin',    '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(2, 'BGMI', 'RDX-4H7L-2W9C-6R3P',          7, '2027-01-10 23:59:59',       1, 'device-pixel7',              1, 'admin',    '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(3, 'BGMI', 'RDX-1A5N-8V2Z-4K9D',         30, '2026-12-20 23:59:59',       2, 'device-old',                 0, 'admin',    '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(4, 'BGMI', 'RDX-7K2M-4Q8X-9W1L',         30, '2027-01-12 23:59:59',       3, 'pixel7-a1b2,galaxy-s21-f6g7',1, 'admin',    '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(5, 'BGMI', 'RDX-3R9T-6Y2U-8I4O',         15, '2026-12-28 23:59:59',       2, 'oneplus-9a-77cc',            1, 'reseller', '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(6, 'BGMI', 'RDX-5P1S-7D3F-9G2H',          7, NULL,                        1, NULL,                         1, 'reseller', '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(7, 'BGMI', 'RDX-2L6K-8J4H-1N7B',         30, NULL,                        5, NULL,                         1, 'admin',    '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(8, 'BGMI', 'RDX-9Z3X-5C1V-7B2N',          1, '2026-12-10 23:59:59',       1, 'old-device-xx',              0, 'admin',    '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(9, 'BGMI', 'RDX-2026-VIP1-0001',        30, NULL,                        3, NULL,                         1, 'srcwala1', '2026-12-13 11:34:25', '2026-12-13 11:34:25');

INSERT INTO lib (id, file, file_type, file_size, "time", token) VALUES
(1, NULL, NULL, NULL, NULL, '3c44cd40bf74f63c03ff53d83179ab93235');

INSERT INTO modname (id, modname) VALUES
(1, 'KAMLESH RDX PREMIUM LOADER');

INSERT INTO onoff (id, status, myinput) VALUES
(1, 'off', 'Server is Under Maintenance');

INSERT INTO referral_code (id_reff, code, "Referral", set_saldo, level, unlimited, used_count, used_by, created_by, acc_expiration, created_at, updated_at) VALUES
(1, '480d13190847f7f0386f1dd49917ff60', 'REF2026',        0,          3, 0, 0, NULL, 'admin',    '2027-12-31 23:59:59', '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(3, '398d8ff1fb1d83acdc233107d9809fa0', '@KAMLESHMODZZ',  100, 3, 0, 0, NULL, 'srcwala1', '2027-12-31 23:59:59', '2026-12-13 12:35:14', '2026-12-13 12:40:16');

INSERT INTO users (id_users, username, fullname, saldo, level, status, uplink, password, user_ip, expiration_date, email, reset_link_token, exp_date, created_at, updated_at) VALUES
(1, 'admin',    'Admin',        500, 1, 1, NULL,    '$2y$08$sHgPYMYO4P93rZe.k7/zp.MammwKSC15GWuU0.KLaVpOCe1/8kteS', '127.0.0.1', '2027-12-31 23:59:59', 'admin@example.com',    NULL, NULL, '2026-12-13 11:28:48', '2026-12-13 11:28:48'),
(2, 'demo',     'Demo User',      0, 3, 1, 'admin', '$2y$08$yDmdSoa7PVdIXt69M64/xOrxjJeLmJo8AJN1bUfGO62Xt0FAawBOq', '127.0.0.1', '2027-06-30 23:59:59', 'demo@example.com',     NULL, NULL, '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(3, 'reseller', 'Reseller One', 250, 2, 1, 'admin', '$2y$08$cpl0fYuWiVnu7UpZYCGLauCDSJxVk5/GK4imkbPtJP33BxH/nXajO', '127.0.0.1', '2027-09-30 23:59:59', 'reseller@example.com', NULL, NULL, '2026-12-13 11:34:02', '2026-12-13 11:34:02'),
(4, 'srcwala1', 'Srcwala1',     100, 1, 1, NULL,    '$2y$08$8bdqswtDnn6vD1Yw6eE8/eswj8Xgb/lbJdm79fpVaiPpjBBj8GVFO', '127.0.0.1', '2028-01-01 23:59:59', 'srcwala1@example.com', NULL, NULL, '2026-12-13 11:34:25', '2026-12-13 11:34:25');

DROP TABLE IF EXISTS telegram_links CASCADE;
CREATE TABLE telegram_links (
  telegram_id      bigint PRIMARY KEY,
  id_users         integer DEFAULT NULL,
  username         varchar(25) DEFAULT NULL,
  linked_at        timestamp DEFAULT NULL,
  fail_count       integer NOT NULL DEFAULT 0,
  last_fail_at     timestamp DEFAULT NULL,
  last_command_at  timestamp DEFAULT NULL,
  last_text        varchar(64) DEFAULT NULL,
  created_at       timestamp DEFAULT NULL,
  updated_at       timestamp DEFAULT NULL
);

DROP TABLE IF EXISTS telegram_link_codes CASCADE;
CREATE TABLE telegram_link_codes (
  code             varchar(12) PRIMARY KEY,
  id_users         integer NOT NULL,
  expires_at       timestamp NOT NULL,
  created_at       timestamp DEFAULT NULL
);

-- Advance sequences past the explicit IDs above.
SELECT setval(pg_get_serial_sequence('"Feature"',     'id'),       (SELECT MAX(id)       FROM "Feature"));
SELECT setval(pg_get_serial_sequence('_ftext',        'id'),       (SELECT MAX(id)       FROM _ftext));
SELECT setval(pg_get_serial_sequence('credit',        'id'),       (SELECT MAX(id)       FROM credit));
SELECT setval(pg_get_serial_sequence('history',       'id_history'), (SELECT MAX(id_history) FROM history));
SELECT setval(pg_get_serial_sequence('keys_code',     'id_keys'),  (SELECT MAX(id_keys)  FROM keys_code));
SELECT setval(pg_get_serial_sequence('lib',           'id'),       (SELECT MAX(id)       FROM lib));
SELECT setval(pg_get_serial_sequence('modname',       'id'),       (SELECT MAX(id)       FROM modname));
SELECT setval(pg_get_serial_sequence('onoff',         'id'),       (SELECT MAX(id)       FROM onoff));
SELECT setval(pg_get_serial_sequence('referral_code', 'id_reff'),  (SELECT MAX(id_reff)  FROM referral_code));
SELECT setval(pg_get_serial_sequence('users',         'id_users'), (SELECT MAX(id_users) FROM users));

COMMIT;
