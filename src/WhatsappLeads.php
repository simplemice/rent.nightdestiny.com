<?php

declare(strict_types=1);

namespace Rent;

/**
 * WhatsApp button clicks. A row means "the visitor clicked a WhatsApp link and the browser tried to open WhatsApp" —
 * NOT that a message was sent or a conversation happened. No phone numbers, names or IP addresses are stored; the
 * session id is a random per-tab token generated in the browser.
 */
final class WhatsappLeads
{
    public const PER_PAGE = 30;
    public const DEVICES = ['mobile' => 'Мобильный', 'tablet' => 'Планшет', 'desktop' => 'Компьютер'];
    public const BUTTONS = [
        'header' => 'Шапка сайта', 'footer' => 'Подвал (иконка)', 'floating_button' => 'Плавающая кнопка',
        'footer_service_yacht' => 'Подвал: яхты', 'footer_service_tours' => 'Подвал: туры',
        'footer_service_exchange' => 'Подвал: обмен валюты', 'footer_service_visa' => 'Подвал: визы',
        'home_contact_card' => 'Главная: карточка контактов', 'contact_page' => 'Страница контактов',
        'booking_page' => 'Страница заявки', 'booking_form_result' => 'Форма заявки (после отправки)',
        'booking_result' => 'Результат заявки', 'car_unavailable' => 'Авто: занято на даты',
        'catalog_empty' => 'Каталог: ничего не найдено', 'page_404' => 'Страница 404', 'page_error' => 'Страница ошибки', 'other' => 'Другое',
    ];

    public function __construct(private ?\PDO $pdo = null)
    {
        $this->pdo ??= Db::pdo();
    }

    // ------------------------------------------------------------------ recording

    public static function deviceFromUa(string $ua): string
    {
        if (preg_match('/iPad|Tablet|PlayBook|Silk|Kindle/i', $ua) || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)) {
            return 'tablet';
        }
        if (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone|BlackBerry|Opera Mini/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public static function isBot(string $ua): bool
    {
        return $ua === '' || (bool)preg_match('/bot|crawl|spider|slurp|headless|lighthouse|curl|wget|python|httpclient|monitor|preview|facebookexternalhit/i', $ua);
    }

    /** Clean one field: strip control chars, collapse whitespace, cut to $max characters. */
    private static function clean(mixed $v, int $max): string
    {
        $v = is_scalar($v) ? (string)$v : '';
        $v = (string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v);

        return mb_substr(trim((string)preg_replace('/\s+/u', ' ', $v)), 0, $max);
    }

    /**
     * Validate + store one click. Returns 'saved', 'duplicate' or 'invalid'. Never throws on bad input.
     * @param array<string,mixed> $in decoded JSON from the browser
     */
    public function record(array $in, string $ua, ?Catalog $catalog = null): string
    {
        $eventId = self::clean($in['event_id'] ?? '', 40);
        $session = self::clean($in['session'] ?? '', 32);
        if (!preg_match('/^[a-f0-9]{16,40}$/', $eventId) || ($session !== '' && !preg_match('/^[a-f0-9]{8,32}$/', $session))) {
            return 'invalid';
        }
        if (($in['event'] ?? 'whatsapp_click') !== 'whatsapp_click') {
            return 'invalid';
        }
        $page = self::clean($in['page'] ?? '', 300);
        if ($page === '' || $page[0] !== '/') {
            return 'invalid';
        }
        $loc = strtolower(self::clean($in['location'] ?? '', 40));
        $loc = preg_match('/^[a-z0-9_]{1,40}$/', $loc) ? $loc : 'other';
        $carId = is_scalar($in['car_id'] ?? null) ? (int)$in['car_id'] : 0;
        $carName = self::clean($in['car'] ?? '', 120);
        if ($carId > 0 && $catalog && ($c = $catalog->car($carId))) {
            $carName = (string)$c['name'];   // trust the catalogue, not the browser
        } elseif ($carId > 0 && $catalog) {
            $carId = 0;
        }
        $ref = self::clean($in['referrer'] ?? '', 300);
        if ($ref !== '' && !preg_match('#^https?://#i', $ref)) {
            $ref = '';
        }
        $lang = in_array($in['lang'] ?? '', ['en', 'ru'], true) ? (string)$in['lang'] : '';

        try {
            $this->pdo->prepare('INSERT INTO whatsapp_clicks (event_id, event_type, created_at, page_url, page_title, button_location, car_id, car_name, message, device, referrer, session_id, lang)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
                $eventId, 'whatsapp_click', Db::now(), $page, self::clean($in['title'] ?? '', 200), $loc,
                $carId > 0 ? $carId : null, $carName, self::clean($in['message'] ?? '', 600), self::deviceFromUa($ua), $ref, $session, $lang,
            ]);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE') || str_contains($e->getMessage(), 'Duplicate') || $e->getCode() === '23000') {
                return 'duplicate';
            }
            throw $e;
        }

        return 'saved';
    }

    // ------------------------------------------------------------------ reading (admin)

    /** @return array{0:string,1:list<mixed>} */
    private function where(array $f): array
    {
        $w = [];
        $p = [];
        if (($f['from'] ?? '') !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) {
            $w[] = 'created_at >= ?';
            $p[] = $f['from'].' 00:00:00';
        }
        if (($f['to'] ?? '') !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to'])) {
            $w[] = 'created_at <= ?';
            $p[] = $f['to'].' 23:59:59';
        }
        if (($f['car'] ?? '') !== '') {
            $w[] = 'car_name = ?';
            $p[] = $f['car'];
        }
        if (isset(self::DEVICES[$f['device'] ?? ''])) {
            $w[] = 'device = ?';
            $p[] = $f['device'];
        }
        if (($f['page'] ?? '') !== '') {
            $w[] = 'page_url = ?';
            $p[] = $f['page'];
        }
        if (($f['button'] ?? '') !== '') {
            $w[] = 'button_location = ?';
            $p[] = $f['button'];
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $w[] = "(message LIKE ? ESCAPE '\\' OR page_url LIKE ? ESCAPE '\\' OR page_title LIKE ? ESCAPE '\\' OR car_name LIKE ? ESCAPE '\\' OR session_id LIKE ? ESCAPE '\\' OR button_location LIKE ? ESCAPE '\\')";
            array_push($p, $like, $like, $like, $like, $like, $like);
        }

        return [$w ? ' WHERE '.implode(' AND ', $w) : '', $p];
    }

    /** @return array{rows:list<array>,total:int} */
    public function search(array $filters, int $page = 1): array
    {
        [$where, $p] = $this->where($filters);
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM whatsapp_clicks'.$where);
        $st->execute($p);
        $total = (int)$st->fetchColumn();
        $st = $this->pdo->prepare('SELECT * FROM whatsapp_clicks'.$where.' ORDER BY created_at DESC, id DESC LIMIT '.self::PER_PAGE.' OFFSET '.(max(1, $page) - 1) * self::PER_PAGE);
        $st->execute($p);

        return ['rows' => $st->fetchAll(), 'total' => $total];
    }

    /** Every row matching the filters, newest first (CSV export). */
    public function export(array $filters): \Generator
    {
        [$where, $p] = $this->where($filters);
        $st = $this->pdo->prepare('SELECT * FROM whatsapp_clicks'.$where.' ORDER BY created_at DESC, id DESC');
        $st->execute($p);
        while ($r = $st->fetch()) {
            yield $r;
        }
    }

    private function scalar(string $sql, array $p = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($p);

        return (int)$st->fetchColumn();
    }

    /** @return array<string,mixed> */
    public function summary(?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone(Config::get('APP_TIMEZONE', 'Asia/Bangkok')));
        $today = $now->format('Y-m-d');
        $weekStart = $now->modify('monday this week')->format('Y-m-d');
        $monthStart = $now->format('Y-m-01');
        $since = static fn (string $d) => [$d.' 00:00:00'];

        $top = function (string $col, int $n = 5, string $extra = ''): array {
            $st = $this->pdo->query("SELECT $col AS k, COUNT(*) AS n FROM whatsapp_clicks WHERE $col <> '' $extra GROUP BY $col ORDER BY n DESC, k LIMIT $n");

            return $st->fetchAll();
        };

        // daily (last 14 days), weekly (last 8 weeks), monthly (last 6 months) — bucketed in PHP: portable across SQLite/MySQL
        $daily = [];
        for ($i = 13; $i >= 0; $i--) {
            $daily[$now->modify("-$i days")->format('Y-m-d')] = 0;
        }
        $weekly = [];
        for ($i = 7; $i >= 0; $i--) {
            $weekly[$now->modify('monday this week')->modify("-$i weeks")->format('Y-m-d')] = 0;
        }
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthly[$now->modify('first day of this month')->modify("-$i months")->format('Y-m')] = 0;
        }
        $first = array_key_first($weekly) < array_key_first($monthly).'-01' ? array_key_first($weekly) : array_key_first($monthly).'-01';
        $st = $this->pdo->prepare('SELECT SUBSTR(created_at, 1, 10) AS d, COUNT(*) AS n FROM whatsapp_clicks WHERE created_at >= ? GROUP BY SUBSTR(created_at, 1, 10)');
        $st->execute([$first.' 00:00:00']);
        foreach ($st->fetchAll() as $r) {
            $d = new \DateTimeImmutable($r['d']);
            $n = (int)$r['n'];
            if (isset($daily[$r['d']])) {
                $daily[$r['d']] += $n;
            }
            $wk = $d->modify('monday this week')->format('Y-m-d');
            if (isset($weekly[$wk])) {
                $weekly[$wk] += $n;
            }
            if (isset($monthly[substr($r['d'], 0, 7)])) {
                $monthly[substr($r['d'], 0, 7)] += $n;
            }
        }

        return [
            'total' => $this->scalar('SELECT COUNT(*) FROM whatsapp_clicks'),
            'today' => $this->scalar('SELECT COUNT(*) FROM whatsapp_clicks WHERE created_at >= ?', $since($today)),
            'week' => $this->scalar('SELECT COUNT(*) FROM whatsapp_clicks WHERE created_at >= ?', $since($weekStart)),
            'month' => $this->scalar('SELECT COUNT(*) FROM whatsapp_clicks WHERE created_at >= ?', $since($monthStart)),
            'sessions' => $this->scalar("SELECT COUNT(DISTINCT session_id) FROM whatsapp_clicks WHERE session_id <> ''"),
            'top_cars' => $top('car_name'),
            'top_pages' => $top('page_url'),
            'daily' => $daily, 'weekly' => $weekly, 'monthly' => $monthly,
        ];
    }

    /** Distinct values for the filter drop-downs. @return array{cars:list<string>,pages:list<string>} */
    public function options(): array
    {
        return [
            'cars' => $this->pdo->query("SELECT DISTINCT car_name FROM whatsapp_clicks WHERE car_name <> '' ORDER BY car_name")->fetchAll(\PDO::FETCH_COLUMN),
            'pages' => $this->pdo->query('SELECT page_url FROM whatsapp_clicks GROUP BY page_url ORDER BY COUNT(*) DESC, page_url LIMIT 100')->fetchAll(\PDO::FETCH_COLUMN),
        ];
    }
}
