<?php

/*
 * Ordered, append-only schema migrations. Never edit an applied migration — add a new one.
 * Each migration has SQL for SQLite and MySQL/MariaDB (>= 10.3 / MySQL >= 5.7).
 * Dates are stored as 'Y-m-d H:i:s' in APP_TIMEZONE (Asia/Bangkok), matching how staff read them.
 */


/*
 * One-off: THB becomes the base currency. Converts the USD catalogue values that already exist in the database
 * (car price + deposit, delivery fees, child seat, SIM) to THB — rate × USD, rounded to 10 baht — and keeps the original
 * USD numbers in usd_price_backup. Old booking requests stay as they were (their `currency` column says USD).
 * Rate: the stored automatic rate if there is one, otherwise FX_FALLBACK_RATE (default 34).
 */
$usdToThb = static function (\PDO $pdo): void {
    $rate = null;
    try {
        $r = $pdo->query('SELECT rate FROM fx_state WHERE id = 1')->fetchColumn();
        $rate = \Rent\Currency::valid($r) ? (float)$r : null;
    } catch (\Throwable $e) {
    }
    $rate ??= \Rent\Currency::fallback();
    $now = \Rent\Db::now();
    $pdo->exec('CREATE TABLE IF NOT EXISTS usd_price_backup (tbl VARCHAR(20) NOT NULL, row_id VARCHAR(64) NOT NULL, col VARCHAR(20) NOT NULL, usd_value DECIMAL(12,4) NOT NULL, rate DECIMAL(12,6) NOT NULL, created_at VARCHAR(19) NOT NULL)');
    $bak = $pdo->prepare('INSERT INTO usd_price_backup (tbl, row_id, col, usd_value, rate, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $jobs = [
        ['cars', 'id', ['price', 'deposit'], ''],
        ['regions', 'id', ['price'], ''],
        ['settings', 'name', ['value'], " WHERE name IN ('baby_chair', 'sim')"],
    ];
    foreach ($jobs as [$tbl, $key, $cols, $where]) {
        foreach ($pdo->query("SELECT $key, ".implode(', ', $cols)." FROM $tbl$where")->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            foreach ($cols as $col) {
                $bak->execute([$tbl, (string)$row[$key], $col, (float)$row[$col], $rate, $now]);
                $pdo->prepare("UPDATE $tbl SET $col = ? WHERE $key = ?")->execute([$tbl === 'settings' ? (string)\Rent\Currency::toBase($row[$col], $rate) : \Rent\Currency::toBase($row[$col], $rate), $row[$key]]);
            }
        }
    }
};

return [
    '2026_11_29_001_init' => [
        'sqlite' => [
            "CREATE TABLE booking_requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                public_id TEXT NOT NULL UNIQUE,
                idempotency_key TEXT NOT NULL UNIQUE,
                status TEXT NOT NULL DEFAULT 'new',
                customer_name TEXT NOT NULL,
                customer_phone TEXT NOT NULL,
                customer_email TEXT NULL,
                customer_messenger TEXT NULL,
                customer_comment TEXT NULL,
                car_id INTEGER NOT NULL,
                car_name TEXT NOT NULL,
                car_snapshot TEXT NOT NULL,
                pickup_location_id INTEGER NOT NULL,
                pickup_location TEXT NOT NULL,
                return_location_id INTEGER NOT NULL,
                return_location TEXT NOT NULL,
                pickup_at TEXT NOT NULL,
                return_at TEXT NOT NULL,
                days INTEGER NOT NULL,
                opt_insurance INTEGER NOT NULL DEFAULT 0,
                opt_child_seat INTEGER NOT NULL DEFAULT 0,
                opt_sim INTEGER NOT NULL DEFAULT 0,
                price_per_day REAL NOT NULL,
                price_rent REAL NOT NULL,
                discount_percent INTEGER NOT NULL DEFAULT 0,
                price_delivery REAL NOT NULL,
                price_options REAL NOT NULL,
                price_total REAL NOT NULL,
                deposit REAL NOT NULL,
                currency TEXT NOT NULL DEFAULT 'USD',
                telegram_status TEXT NOT NULL DEFAULT 'pending',
                telegram_message_id INTEGER NULL,
                telegram_attempts INTEGER NOT NULL DEFAULT 0,
                telegram_last_error TEXT NULL,
                telegram_sent_at TEXT NULL,
                source TEXT NOT NULL DEFAULT 'web',
                ip_hash TEXT NULL,
                user_agent TEXT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )",
            'CREATE INDEX idx_br_status ON booking_requests(status)',
            'CREATE INDEX idx_br_tg ON booking_requests(telegram_status)',
            'CREATE INDEX idx_br_created ON booking_requests(created_at)',
            'CREATE INDEX idx_br_dupe ON booking_requests(customer_phone, car_id, pickup_at)',
            "CREATE TABLE booking_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                booking_id INTEGER NOT NULL REFERENCES booking_requests(id) ON DELETE CASCADE,
                type TEXT NOT NULL,
                detail TEXT NULL,
                actor TEXT NULL,
                created_at TEXT NOT NULL
            )",
            'CREATE INDEX idx_be_booking ON booking_events(booking_id)',
            "CREATE TABLE admin_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                last_login_at TEXT NULL,
                created_at TEXT NOT NULL
            )",
            "CREATE TABLE rate_limits (
                bucket TEXT PRIMARY KEY,
                hits INTEGER NOT NULL,
                reset_at INTEGER NOT NULL
            )",
        ],
        'mysql' => [
            "CREATE TABLE booking_requests (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                public_id VARCHAR(32) NOT NULL UNIQUE,
                idempotency_key VARCHAR(64) NOT NULL UNIQUE,
                status VARCHAR(16) NOT NULL DEFAULT 'new',
                customer_name VARCHAR(120) NOT NULL,
                customer_phone VARCHAR(32) NOT NULL,
                customer_email VARCHAR(190) NULL,
                customer_messenger VARCHAR(64) NULL,
                customer_comment TEXT NULL,
                car_id INT NOT NULL,
                car_name VARCHAR(120) NOT NULL,
                car_snapshot TEXT NOT NULL,
                pickup_location_id INT NOT NULL,
                pickup_location VARCHAR(120) NOT NULL,
                return_location_id INT NOT NULL,
                return_location VARCHAR(120) NOT NULL,
                pickup_at DATETIME NOT NULL,
                return_at DATETIME NOT NULL,
                days INT NOT NULL,
                opt_insurance TINYINT(1) NOT NULL DEFAULT 0,
                opt_child_seat TINYINT(1) NOT NULL DEFAULT 0,
                opt_sim TINYINT(1) NOT NULL DEFAULT 0,
                price_per_day DECIMAL(10,2) NOT NULL,
                price_rent DECIMAL(10,2) NOT NULL,
                discount_percent INT NOT NULL DEFAULT 0,
                price_delivery DECIMAL(10,2) NOT NULL,
                price_options DECIMAL(10,2) NOT NULL,
                price_total DECIMAL(10,2) NOT NULL,
                deposit DECIMAL(10,2) NOT NULL,
                currency CHAR(3) NOT NULL DEFAULT 'USD',
                telegram_status VARCHAR(16) NOT NULL DEFAULT 'pending',
                telegram_message_id BIGINT NULL,
                telegram_attempts INT NOT NULL DEFAULT 0,
                telegram_last_error VARCHAR(255) NULL,
                telegram_sent_at DATETIME NULL,
                source VARCHAR(16) NOT NULL DEFAULT 'web',
                ip_hash CHAR(64) NULL,
                user_agent VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                INDEX idx_br_status (status),
                INDEX idx_br_tg (telegram_status),
                INDEX idx_br_created (created_at),
                INDEX idx_br_dupe (customer_phone, car_id, pickup_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE booking_events (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                booking_id INT UNSIGNED NOT NULL,
                type VARCHAR(32) NOT NULL,
                detail VARCHAR(255) NULL,
                actor VARCHAR(64) NULL,
                created_at DATETIME NOT NULL,
                INDEX idx_be_booking (booking_id),
                CONSTRAINT fk_be_booking FOREIGN KEY (booking_id) REFERENCES booking_requests(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE admin_users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(64) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                last_login_at DATETIME NULL,
                created_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE rate_limits (
                bucket VARCHAR(128) PRIMARY KEY,
                hits INT NOT NULL,
                reset_at INT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],
    ],
    '2026_11_30_002_booking_locale' => [
        'sqlite' => ["ALTER TABLE booking_requests ADD COLUMN locale TEXT NOT NULL DEFAULT 'ru'"],
        'mysql' => ["ALTER TABLE booking_requests ADD COLUMN locale VARCHAR(5) NOT NULL DEFAULT 'ru' AFTER customer_comment"],
    ],
    // Lead attribution for SEO/GEO measurement: first landing page of the visit + external referrer domain (no personal data).
    '2026_11_30_003_booking_attribution' => [
        'sqlite' => [
            'ALTER TABLE booking_requests ADD COLUMN landing_page TEXT NULL',
            'ALTER TABLE booking_requests ADD COLUMN referrer_host TEXT NULL',
        ],
        'mysql' => [
            'ALTER TABLE booking_requests ADD COLUMN landing_page VARCHAR(255) NULL, ADD COLUMN referrer_host VARCHAR(120) NULL',
        ],
    ],
    // Catalogue managed in the admin panel (cars, delivery areas, seasons, settings). Seeded once from data/*.php.
    '2026_11_30_004_catalog' => [
        'sqlite' => [
            "CREATE TABLE cars (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                model TEXT NOT NULL DEFAULT '',
                slug TEXT NOT NULL UNIQUE,
                category TEXT NOT NULL DEFAULT 'sedan',
                premium INTEGER NOT NULL DEFAULT 0,
                year INTEGER NULL,
                engine TEXT NOT NULL DEFAULT '',
                transmission TEXT NOT NULL DEFAULT 'auto',
                ac INTEGER NOT NULL DEFAULT 1,
                fuel TEXT NOT NULL DEFAULT '',
                consumption TEXT NOT NULL DEFAULT '',
                seats INTEGER NULL,
                multimedia TEXT NOT NULL DEFAULT '',
                rating TEXT NOT NULL DEFAULT '',
                price REAL NOT NULL,
                discount INTEGER NOT NULL DEFAULT 0,
                deposit REAL NOT NULL DEFAULT 0,
                available_from TEXT NULL,
                available_to TEXT NULL,
                image TEXT NOT NULL DEFAULT '',
                gallery TEXT NOT NULL DEFAULT '[]',
                active INTEGER NOT NULL DEFAULT 1,
                sort INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )",
            "CREATE TABLE regions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                price REAL NOT NULL,
                active INTEGER NOT NULL DEFAULT 1,
                sort INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )",
            "CREATE TABLE seasons (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                start_date TEXT NOT NULL,
                end_date TEXT NOT NULL,
                ratio REAL NOT NULL,
                updated_at TEXT NOT NULL
            )",
            "CREATE TABLE settings (
                name TEXT PRIMARY KEY,
                value TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )",
        ],
        'mysql' => [
            "CREATE TABLE cars (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                model VARCHAR(120) NOT NULL DEFAULT '',
                slug VARCHAR(120) NOT NULL UNIQUE,
                category VARCHAR(20) NOT NULL DEFAULT 'sedan',
                premium TINYINT(1) NOT NULL DEFAULT 0,
                year SMALLINT NULL,
                engine VARCHAR(20) NOT NULL DEFAULT '',
                transmission VARCHAR(20) NOT NULL DEFAULT 'auto',
                ac TINYINT(1) NOT NULL DEFAULT 1,
                fuel VARCHAR(40) NOT NULL DEFAULT '',
                consumption VARCHAR(40) NOT NULL DEFAULT '',
                seats TINYINT NULL,
                multimedia VARCHAR(120) NOT NULL DEFAULT '',
                rating VARCHAR(20) NOT NULL DEFAULT '',
                price DECIMAL(10,2) NOT NULL,
                discount INT NOT NULL DEFAULT 0,
                deposit DECIMAL(10,2) NOT NULL DEFAULT 0,
                available_from DATETIME NULL,
                available_to DATETIME NULL,
                image VARCHAR(255) NOT NULL DEFAULT '',
                gallery TEXT NOT NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort INT NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE regions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                sort INT NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE seasons (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                ratio DECIMAL(6,3) NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE settings (
                name VARCHAR(64) PRIMARY KEY,
                value TEXT NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],
    ],
    // Currency: THB is the displayed (primary) currency, prices stay stored in USD. One row of exchange-rate state + the rate
    // that was shown to the customer on each booking request.
    '2026_12_02_005_currency' => [
        'sqlite' => [
            "CREATE TABLE fx_state (
                id INTEGER PRIMARY KEY,
                auto_enabled INTEGER NOT NULL DEFAULT 1,
                interval_h INTEGER NOT NULL DEFAULT 24,
                manual_on INTEGER NOT NULL DEFAULT 0,
                manual_rate REAL NULL,
                rate REAL NULL,
                provider TEXT NOT NULL DEFAULT '',
                fetched_at TEXT NULL,
                attempt_at TEXT NULL,
                status TEXT NOT NULL DEFAULT '',
                error TEXT NOT NULL DEFAULT '',
                updated_at TEXT NOT NULL
            )",
            "INSERT INTO fx_state (id, updated_at) VALUES (1, datetime('now'))",
            'ALTER TABLE booking_requests ADD COLUMN fx_rate REAL NULL',
        ],
        'mysql' => [
            "CREATE TABLE fx_state (
                id INT UNSIGNED PRIMARY KEY,
                auto_enabled TINYINT(1) NOT NULL DEFAULT 1,
                interval_h INT NOT NULL DEFAULT 24,
                manual_on TINYINT(1) NOT NULL DEFAULT 0,
                manual_rate DECIMAL(12,6) NULL,
                rate DECIMAL(12,6) NULL,
                provider VARCHAR(60) NOT NULL DEFAULT '',
                fetched_at DATETIME NULL,
                attempt_at DATETIME NULL,
                status VARCHAR(10) NOT NULL DEFAULT '',
                error VARCHAR(255) NOT NULL DEFAULT '',
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            'INSERT INTO fx_state (id, updated_at) VALUES (1, NOW())',
            'ALTER TABLE booking_requests ADD COLUMN fx_rate DECIMAL(12,6) NULL',
        ],
    ],
    '2026_12_02_006_thb_base' => [
        'sqlite' => [$usdToThb],
        'mysql' => [$usdToThb],
    ],
    '2026_12_03_007_whatsapp_clicks' => [
        'sqlite' => [
            "CREATE TABLE whatsapp_clicks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id TEXT NOT NULL UNIQUE,
                event_type TEXT NOT NULL DEFAULT 'whatsapp_click',
                created_at TEXT NOT NULL,
                page_url TEXT NOT NULL DEFAULT '',
                page_title TEXT NOT NULL DEFAULT '',
                button_location TEXT NOT NULL DEFAULT '',
                car_id INTEGER NULL,
                car_name TEXT NOT NULL DEFAULT '',
                message TEXT NOT NULL DEFAULT '',
                device TEXT NOT NULL DEFAULT 'desktop',
                referrer TEXT NOT NULL DEFAULT '',
                session_id TEXT NOT NULL DEFAULT '',
                lang TEXT NOT NULL DEFAULT ''
            )",
            'CREATE INDEX idx_wa_created ON whatsapp_clicks (created_at)',
            'CREATE INDEX idx_wa_car ON whatsapp_clicks (car_name)',
        ],
        'mysql' => [
            "CREATE TABLE whatsapp_clicks (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                event_id VARCHAR(40) NOT NULL,
                event_type VARCHAR(30) NOT NULL DEFAULT 'whatsapp_click',
                created_at DATETIME NOT NULL,
                page_url VARCHAR(300) NOT NULL DEFAULT '',
                page_title VARCHAR(200) NOT NULL DEFAULT '',
                button_location VARCHAR(40) NOT NULL DEFAULT '',
                car_id INT UNSIGNED NULL,
                car_name VARCHAR(120) NOT NULL DEFAULT '',
                message VARCHAR(600) NOT NULL DEFAULT '',
                device VARCHAR(10) NOT NULL DEFAULT 'desktop',
                referrer VARCHAR(300) NOT NULL DEFAULT '',
                session_id VARCHAR(32) NOT NULL DEFAULT '',
                lang VARCHAR(5) NOT NULL DEFAULT '',
                UNIQUE KEY uq_wa_event (event_id),
                KEY idx_wa_created (created_at),
                KEY idx_wa_car (car_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ],
    ],
];
