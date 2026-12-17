<?php

/**
 * Imports database-pg.sql on first boot.
 *
 * Render gives the service an internal DATABASE_URL. The first deploy of a
 * brand new database has no tables, so this script creates the schema once and
 * then does nothing on later boots.
 */

$url = getenv('DATABASE_URL') ?: '';
if ($url === '') {
    fwrite(STDERR, "import-schema: DATABASE_URL not set, skipping\n");
    exit(0);
}

$parts = parse_url($url);
if ($parts === false || empty($parts['host'])) {
    fwrite(STDERR, "import-schema: invalid DATABASE_URL\n");
    exit(0);
}

$escape = static function (string $value): string {
    return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
};

$dsn = sprintf(
    "host=%s port=%s dbname=%s user=%s password='%s' sslmode=require connect_timeout=10",
    $parts['host'],
    $parts['port'] ?? 5432,
    ltrim($parts['path'] ?? '', '/') ?: 'postgres',
    $escape($parts['user'] ?? ''),
    $escape($parts['pass'] ?? '')
);

$conn = false;
for ($attempt = 1; $attempt <= 12; $attempt++) {
    $conn = @pg_connect($dsn);
    if ($conn !== false) {
        break;
    }
    sleep(5);
}

if ($conn === false) {
    fwrite(STDERR, "import-schema: could not connect to PostgreSQL\n");
    exit(0);
}

$existing = @pg_query($conn, "SELECT to_regclass('public.users') AS t");
$row      = $existing ? pg_fetch_assoc($existing) : null;

if (!$row || $row['t'] === null) {
    $sqlFile = '/var/www/html/database-pg.sql';
    $sql     = @file_get_contents($sqlFile);

    if ($sql === false) {
        fwrite(STDERR, "import-schema: database-pg.sql missing\n");
        exit(0);
    }

    $result = @pg_query($conn, $sql);
    if ($result === false) {
        fwrite(STDERR, 'import-schema: ' . pg_last_error($conn) . "\n");
        exit(0);
    }

    echo "import-schema: schema imported\n";
} else {
    echo "import-schema: schema already present\n";
}

@pg_query($conn, <<<'SQL'
CREATE TABLE IF NOT EXISTS ci_sessions (
    id         varchar(128) NOT NULL PRIMARY KEY,
    ip_address varchar(45)  NOT NULL DEFAULT '0.0.0.0',
    timestamp  timestamptz  NOT NULL DEFAULT now(),
    data       bytea        NOT NULL
)
SQL);

@pg_query($conn, 'CREATE INDEX IF NOT EXISTS ci_sessions_timestamp ON ci_sessions (timestamp)');

// The old "unlimited" referral option was removed. Convert any legacy row
// created before that change into a normal single-use code.
@pg_query($conn, <<<'SQL'
UPDATE referral_code
SET unlimited = 0,
    set_saldo = CASE WHEN set_saldo > 1000000 THEN 100 ELSE set_saldo END,
    acc_expiration = CASE WHEN acc_expiration > '2028-01-01' THEN '2027-12-31 23:59:59' ELSE acc_expiration END
WHERE unlimited <> 0
   OR set_saldo >= 2000000000
SQL);

pg_close($conn);
