<?php

declare(strict_types=1);

namespace Rent;

/** All SQL for booking requests (prepared statements only). */
final class BookingRepository
{
    public const STATUSES = [
        'new' => 'Новая',
        'contacted' => 'Связались',
        'confirmed' => 'Подтверждена',
        'completed' => 'Завершена',
        'cancelled' => 'Отменена',
    ];

    public const TG_STATUSES = [
        'pending' => 'Ожидает',
        'sent' => 'Отправлено',
        'failed' => 'Ошибка',
    ];

    private \PDO $pdo;

    public function __construct(?\PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Db::pdo();
    }

    public function insert(array $row): int
    {
        $row['created_at'] ??= Db::now();
        $row['updated_at'] = $row['created_at'];
        $cols = array_keys($row);
        $sql = 'INSERT INTO booking_requests ('.implode(', ', $cols).') VALUES ('.implode(', ', array_fill(0, count($cols), '?')).')';
        $this->pdo->prepare($sql)->execute(array_values($row));
        $id = (int)$this->pdo->lastInsertId();
        $this->event($id, 'created', null, 'customer');

        return $id;
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM booking_requests WHERE id = ?');
        $st->execute([$id]);

        return $st->fetch() ?: null;
    }

    public function findByPublicId(string $publicId): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM booking_requests WHERE public_id = ?');
        $st->execute([$publicId]);

        return $st->fetch() ?: null;
    }

    public function findByIdempotencyKey(string $key): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM booking_requests WHERE idempotency_key = ?');
        $st->execute([$key]);

        return $st->fetch() ?: null;
    }

    /**
     * Same customer + identical rental details submitted recently → treat as the same request (double click, back button,
     * two tabs). A corrected request (other dates, place or extras) is NOT a duplicate and is stored as a new request.
     */
    public function findRecentDuplicate(array $row, int $minutes = 30): ?array
    {
        $since = date('Y-m-d H:i:s', time() - $minutes * 60);
        $st = $this->pdo->prepare('SELECT * FROM booking_requests WHERE customer_phone = ? AND car_id = ? AND pickup_at = ? AND return_at = ?
            AND pickup_location_id = ? AND return_location_id = ? AND opt_insurance = ? AND opt_child_seat = ? AND opt_sim = ? AND created_at >= ?
            ORDER BY id DESC LIMIT 1');
        $st->execute([$row['customer_phone'], $row['car_id'], $row['pickup_at'], $row['return_at'], $row['pickup_location_id'], $row['return_location_id'],
            $row['opt_insurance'], $row['opt_child_seat'], $row['opt_sim'], $since]);

        return $st->fetch() ?: null;
    }

    public function publicIdExists(string $publicId): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM booking_requests WHERE public_id = ?');
        $st->execute([$publicId]);

        return (bool)$st->fetchColumn();
    }

    public function markTelegram(int $id, array $result): void
    {
        $now = Db::now();
        if ($result['ok']) {
            $this->pdo->prepare("UPDATE booking_requests SET telegram_status = 'sent', telegram_message_id = ?, telegram_last_error = NULL,
                telegram_attempts = telegram_attempts + 1, telegram_sent_at = ?, updated_at = ? WHERE id = ?")
                ->execute([$result['message_id'], $now, $now, $id]);
            $this->event($id, 'telegram_sent', $result['message_id'] ? 'message_id '.$result['message_id'] : null, 'system');
        } else {
            $error = mb_substr((string)$result['error'], 0, 250);
            $status = $result['error'] === 'telegram_disabled' ? 'pending' : 'failed';
            $this->pdo->prepare('UPDATE booking_requests SET telegram_status = ?, telegram_last_error = ?,
                telegram_attempts = telegram_attempts + 1, updated_at = ? WHERE id = ?')
                ->execute([$status, $error, $now, $id]);
            $this->event($id, 'telegram_failed', $error, 'system');
        }
    }

    /**
     * Atomically claim a request for (re)delivery so two retries (admin + cron) never send twice.
     * Returns true only for the caller that switched it to the internal 'sending' state.
     */
    public function claimForSending(int $id): bool
    {
        $st = $this->pdo->prepare("UPDATE booking_requests SET telegram_status = 'sending', updated_at = ? WHERE id = ? AND telegram_status IN ('pending', 'failed')");
        $st->execute([Db::now(), $id]);

        return $st->rowCount() === 1;
    }

    /** Requests stuck in 'sending' (process died mid-request) go back to 'failed' after 10 minutes. */
    public function releaseStale(): void
    {
        $this->pdo->prepare("UPDATE booking_requests SET telegram_status = 'failed', telegram_last_error = 'interrupted' WHERE telegram_status = 'sending' AND updated_at < ?")
            ->execute([date('Y-m-d H:i:s', time() - 600)]);
    }

    public function updateStatus(int $id, string $status, string $actor): bool
    {
        if (!isset(self::STATUSES[$status])) {
            return false;
        }
        $old = $this->find($id);
        if (!$old || $old['status'] === $status) {
            return false;
        }
        $this->pdo->prepare('UPDATE booking_requests SET status = ?, updated_at = ? WHERE id = ?')->execute([$status, Db::now(), $id]);
        $this->event($id, 'status', $old['status'].' → '.$status, $actor);

        return true;
    }

    /** Permanently delete requests (their history events are removed by ON DELETE CASCADE / explicitly for SQLite safety). */
    public function delete(array $ids): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return 0;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $this->pdo->prepare("DELETE FROM booking_events WHERE booking_id IN ($in)")->execute($ids);
        $st = $this->pdo->prepare("DELETE FROM booking_requests WHERE id IN ($in)");
        $st->execute($ids);

        return $st->rowCount();
    }

    public function event(int $bookingId, string $type, ?string $detail, ?string $actor): void
    {
        $this->pdo->prepare('INSERT INTO booking_events (booking_id, type, detail, actor, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$bookingId, $type, $detail, $actor, Db::now()]);
    }

    public function events(int $bookingId): array
    {
        $st = $this->pdo->prepare('SELECT * FROM booking_events WHERE booking_id = ? ORDER BY id');
        $st->execute([$bookingId]);

        return $st->fetchAll();
    }

    /** @return array{rows:list<array>, total:int} */
    public function search(array $f, int $page = 1, int $perPage = 30): array
    {
        $where = [];
        $args = [];
        if (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $where[] = 'status = ?';
            $args[] = $f['status'];
        }
        if (!empty($f['telegram']) && isset(self::TG_STATUSES[$f['telegram']])) {
            if ($f['telegram'] === 'failed') {
                $where[] = "telegram_status IN ('failed', 'sending')";
            } else {
                $where[] = 'telegram_status = ?';
                $args[] = $f['telegram'];
            }
        }
        if (!empty($f['q']) && is_string($f['q'])) {
            $q = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr(trim($f['q']), 0, 60)).'%';   // portable LIKE escaping (SQLite + MySQL)
            $where[] = "(public_id LIKE ? ESCAPE '!' OR customer_name LIKE ? ESCAPE '!' OR customer_phone LIKE ? ESCAPE '!' OR car_name LIKE ? ESCAPE '!')";
            array_push($args, $q, $q, $q, $q);
        }
        $sqlWhere = $where ? ' WHERE '.implode(' AND ', $where) : '';
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM booking_requests'.$sqlWhere);
        $st->execute($args);
        $total = (int)$st->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $st = $this->pdo->prepare('SELECT * FROM booking_requests'.$sqlWhere.' ORDER BY id DESC LIMIT '.(int)$perPage.' OFFSET '.(int)$offset);
        $st->execute($args);

        return ['rows' => $st->fetchAll(), 'total' => $total];
    }

    /** @return array<string,int> */
    public function counts(): array
    {
        $out = array_fill_keys(array_keys(self::STATUSES), 0);
        foreach ($this->pdo->query('SELECT status, COUNT(*) c FROM booking_requests GROUP BY status') as $r) {
            $out[$r['status']] = (int)$r['c'];
        }
        $out['tg_failed'] = (int)$this->pdo->query("SELECT COUNT(*) FROM booking_requests WHERE telegram_status IN ('failed','pending','sending')")->fetchColumn();

        return $out;
    }

    /** @return list<int> */
    public function undeliveredIds(int $limit = 50): array
    {
        $st = $this->pdo->prepare("SELECT id FROM booking_requests WHERE telegram_status IN ('pending', 'failed') ORDER BY id LIMIT ".(int)$limit);
        $st->execute();

        return array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
    }
}
