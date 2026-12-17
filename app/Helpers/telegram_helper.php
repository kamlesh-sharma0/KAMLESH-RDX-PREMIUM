<?php

/**
 * Shared Telegram storage helpers.
 *
 * The bot and the website settings page both use these functions so the
 * link-code table is created exactly the same way on MySQL and PostgreSQL.
 */

if (! function_exists('telegram_ensure_schema')) {
    /**
     * Create the bot tables on first use. Safe to call on every request.
     */
    function telegram_ensure_schema($db): void
    {
        static $done = false;

        if ($done) {
            return;
        }

        $isPostgres = strtolower((string) $db->DBDriver) === 'postgre';

        if (! $db->tableExists('telegram_links')) {
            if ($isPostgres) {
                $db->query(
                    'CREATE TABLE IF NOT EXISTS telegram_links (
                        telegram_id BIGINT PRIMARY KEY,
                        id_users INTEGER DEFAULT NULL,
                        username VARCHAR(25) DEFAULT NULL,
                        linked_at TIMESTAMP DEFAULT NULL,
                        fail_count INTEGER NOT NULL DEFAULT 0,
                        last_fail_at TIMESTAMP DEFAULT NULL,
                        last_command_at TIMESTAMP DEFAULT NULL,
                        last_text VARCHAR(64) DEFAULT NULL,
                        created_at TIMESTAMP DEFAULT NULL,
                        updated_at TIMESTAMP DEFAULT NULL
                    )'
                );
            } else {
                $db->query(
                    'CREATE TABLE IF NOT EXISTS telegram_links (
                        telegram_id BIGINT PRIMARY KEY,
                        id_users INT DEFAULT NULL,
                        username VARCHAR(25) DEFAULT NULL,
                        linked_at DATETIME DEFAULT NULL,
                        fail_count INT NOT NULL DEFAULT 0,
                        last_fail_at DATETIME DEFAULT NULL,
                        last_command_at DATETIME DEFAULT NULL,
                        last_text VARCHAR(64) DEFAULT NULL,
                        created_at DATETIME DEFAULT NULL,
                        updated_at DATETIME DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
                );
            }
        } elseif (! $db->fieldExists('last_text', 'telegram_links')) {
            // Installs created before the duplicate-command guard.
            $db->query('ALTER TABLE telegram_links ADD COLUMN last_text VARCHAR(64) DEFAULT NULL');
        }

        if (! $db->tableExists('telegram_link_codes')) {
            if ($isPostgres) {
                $db->query(
                    'CREATE TABLE IF NOT EXISTS telegram_link_codes (
                        code VARCHAR(12) PRIMARY KEY,
                        id_users INTEGER NOT NULL,
                        expires_at TIMESTAMP NOT NULL,
                        created_at TIMESTAMP DEFAULT NULL
                    )'
                );
            } else {
                $db->query(
                    'CREATE TABLE IF NOT EXISTS telegram_link_codes (
                        code VARCHAR(12) PRIMARY KEY,
                        id_users INT NOT NULL,
                        expires_at DATETIME NOT NULL,
                        created_at DATETIME DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
                );
            }
        }

        // Bot-only referral codes. Owner creates them in Telegram and sets the
        // days + starting balance that a new bot user should receive. These
        // codes are never read by the website, so panel and bot referrals stay
        // fully separate.
        if (! $db->tableExists('telegram_referrals')) {
            if ($isPostgres) {
                $db->query(
                    'CREATE TABLE IF NOT EXISTS telegram_referrals (
                        code VARCHAR(16) PRIMARY KEY,
                        days INTEGER NOT NULL DEFAULT 7,
                        money INTEGER NOT NULL DEFAULT 0,
                        level INTEGER NOT NULL DEFAULT 3,
                        created_by VARCHAR(64) DEFAULT NULL,
                        used_by BIGINT DEFAULT NULL,
                        used_at TIMESTAMP DEFAULT NULL,
                        created_at TIMESTAMP DEFAULT NULL
                    )'
                );
            } else {
                $db->query(
                    'CREATE TABLE IF NOT EXISTS telegram_referrals (
                        code VARCHAR(16) PRIMARY KEY,
                        days INT NOT NULL DEFAULT 7,
                        money INT NOT NULL DEFAULT 0,
                        level INT NOT NULL DEFAULT 3,
                        created_by VARCHAR(64) DEFAULT NULL,
                        used_by BIGINT DEFAULT NULL,
                        used_at DATETIME DEFAULT NULL,
                        created_at DATETIME DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
                );
            }
        } elseif (! $db->fieldExists('level', 'telegram_referrals')) {
            // Referrals created before the level option was added.
            $db->query('ALTER TABLE telegram_referrals ADD COLUMN level INTEGER NOT NULL DEFAULT 3');
        }

        $done = true;
    }
}

if (! function_exists('telegram_create_link_code')) {
    /**
     * Generate a one-time linking code for a panel account.
     *
     * @return array{code:string,expires_at:string}
     */
    function telegram_create_link_code($db, int $idUsers, int $ttlSeconds = 600): array
    {
        telegram_ensure_schema($db);

        // One active code per account: generating a new code invalidates the old one.
        $db->table('telegram_link_codes')->where('id_users', $idUsers)->delete();

        $now       = time();
        $expiresAt = date('Y-m-d H:i:s', $now + max(60, $ttlSeconds));
        $code      = '';

        for ($i = 0; $i < 10; $i++) {
            $candidate = (string) random_int(100000, 999999);
            $exists    = $db->table('telegram_link_codes')->where('code', $candidate)->countAllResults();
            if (! $exists) {
                $code = $candidate;
                break;
            }
        }

        if ($code === '') {
            throw new \RuntimeException('Could not create a unique Telegram link code');
        }

        $db->table('telegram_link_codes')->insert([
            'code'       => $code,
            'id_users'   => $idUsers,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s', $now),
        ]);

        return ['code' => $code, 'expires_at' => $expiresAt];
    }
}
