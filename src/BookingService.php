<?php

declare(strict_types=1);

namespace Rent;

/**
 * Booking request workflow:
 *   validate → identify car → price quote → generate request id → STORE → send Telegram → record delivery status → answer.
 * The request is stored before Telegram is contacted, so a Telegram outage never loses a customer request.
 * Duplicate protection: idempotency key per rendered form (unique index) + same phone/car/pick-up within 30 min.
 */
final class BookingService
{
    public function __construct(
        private Catalog $catalog,
        private Pricing $pricing,
        private BookingRepository $repo,
    ) {
    }

    /**
     * @param array $in raw POST data
     * @return array{ok:bool, code:string, errors?:array<string,string>, booking?:array, duplicate?:bool}
     *   code: created | duplicate | invalid | spam | rate_limited | csrf | error
     */
    public function submit(array $in): array
    {
        // --- anti-abuse (cheap checks first) ---
        if (!Security::checkCsrf($in['_csrf'] ?? null)) {
            return ['ok' => false, 'code' => 'csrf'];
        }
        if (!empty($in['website'])) {           // honeypot field, invisible to humans
            return ['ok' => false, 'code' => 'spam'];
        }
        if (Security::checkFormStamp($in['_ts'] ?? null) !== null) {
            return ['ok' => false, 'code' => 'spam'];
        }

        // --- idempotency: the same form posted twice returns the first result ---
        $key = is_string($in['_idem'] ?? null) && preg_match('/^[a-f0-9]{32}$/', $in['_idem']) ? $in['_idem'] : null;
        if ($key === null) {
            return ['ok' => false, 'code' => 'invalid', 'errors' => ['form' => __('v.form_old')]];
        }
        if ($existing = $this->repo->findByIdempotencyKey($key)) {
            return ['ok' => true, 'code' => 'duplicate', 'duplicate' => true, 'booking' => $existing];
        }

        // --- validation ---
        $errors = [];
        $name = self::text($in['name'] ?? '', 120);
        if (mb_strlen($name) < 2) {
            $errors['name'] = __('v.name');
        }
        $phone = self::text($in['phone'] ?? '', 40);
        $phoneDigits = preg_replace('/\D+/', '', $phone);
        if (!preg_match('/^\+?[0-9 ()\-]{6,25}$/', $phone) || strlen((string)$phoneDigits) < 6 || strlen((string)$phoneDigits) > 15) {
            $errors['phone'] = __('v.phone');
        }
        $email = self::text($in['email'] ?? '', 190);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('v.email');
        }
        $messenger = self::text($in['messenger'] ?? '', 64);
        $comment = self::text($in['comment'] ?? '', 1000, true);

        $carId = is_scalar($in['car'] ?? null) ? (int)$in['car'] : 0;
        $car = $this->catalog->car($carId);
        if (!$car) {
            $errors['car'] = __('v.car');
        }

        $rental = Rental::strict($in, $this->catalog);
        $errors += $rental->errors;
        if ($car && !$rental->errors && !$this->catalog->isAvailable($car, $rental->from, $rental->to)) {
            $errors['car'] = __('v.car_unavailable');
        }
        if ($errors) {
            return ['ok' => false, 'code' => 'invalid', 'errors' => $errors];
        }

        // --- rate limit (after validation so typos don't burn the quota) ---
        $ip = Security::ipHash();
        if (!Security::rateLimit('book10m|'.$ip, Config::int('BOOKING_LIMIT_10MIN', 5), 600)
            || !Security::rateLimit('bookday|'.$ip, Config::int('BOOKING_LIMIT_DAY', 20), 86400)) {
            return ['ok' => false, 'code' => 'rate_limited'];
        }

        $pickupAt = $rental->from->format('Y-m-d H:i:s');

        // --- store ---
        $q = $this->pricing->quote($car, $rental);
        $row = [
            'public_id' => $this->newPublicId(),
            'idempotency_key' => $key,
            'status' => 'new',
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email ?: null,
            'customer_messenger' => $messenger ?: null,
            'customer_comment' => $comment ?: null,
            'car_id' => $carId,
            'car_name' => $car['name'],
            'car_snapshot' => json_encode(array_intersect_key($car, array_flip(['model', 'type', 'year', 'engine', 'fuel', 'seats', 'price', 'deposit', 'discount', 'image'])), JSON_UNESCAPED_UNICODE),
            'pickup_location_id' => $rental->pickupId,
            'pickup_location' => $this->catalog->region($rental->pickupId)['name'],
            'return_location_id' => $rental->returnId,
            'return_location' => $this->catalog->region($rental->returnId)['name'],
            'pickup_at' => $pickupAt,
            'return_at' => $rental->to->format('Y-m-d H:i:s'),
            'days' => $q['days'],
            'opt_insurance' => (int)$rental->insurance,
            'opt_child_seat' => (int)$rental->childSeat,
            'opt_sim' => (int)$rental->sim,
            'price_per_day' => $q['per_day'],
            'price_rent' => $q['rent'],
            'discount_percent' => $q['discount_percent'],
            'price_delivery' => $q['delivery'],
            'price_options' => $q['options'],
            'price_total' => $q['total'],
            'deposit' => $q['deposit'],
            'currency' => 'THB',
            'fx_rate' => Currency::rate(),   // USD→THB rate at booking time (for the reference USD amounts)
            'telegram_status' => 'pending',
            'locale' => I18n::locale(),
            'landing_page' => self::landing($in['_landing'] ?? null),
            'referrer_host' => self::refHost($in['_ref'] ?? null),
            'ip_hash' => $ip,
            'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ];

        if ($dupe = $this->repo->findRecentDuplicate($row)) {
            return ['ok' => true, 'code' => 'duplicate', 'duplicate' => true, 'booking' => $dupe];
        }

        try {
            $id = $this->repo->insert($row);
        } catch (\PDOException $e) {
            // Unique idempotency key violated by a concurrent double-submit → return the first one.
            if ($existing = $this->repo->findByIdempotencyKey($key)) {
                return ['ok' => true, 'code' => 'duplicate', 'duplicate' => true, 'booking' => $existing];
            }
            throw $e;
        }

        // --- notify (never throws; failure is recorded and retryable) ---
        $this->deliver($id);

        return ['ok' => true, 'code' => 'created', 'booking' => $this->repo->find($id)];
    }

    /**
     * Send (or re-send) the Telegram notification for a stored request. Safe to call concurrently:
     * only the caller that claims the row sends; a request already 'sent' is never sent again.
     */
    public function deliver(int $id, bool $isRetry = false): ?array
    {
        if (!$this->repo->claimForSending($id)) {
            return $this->repo->find($id);
        }
        $booking = $this->repo->find($id);
        try {
            $result = Telegram::send(BookingMessage::render($booking, $isRetry));
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'message_id' => null, 'error' => 'exception: '.get_class($e)];
        }
        $this->repo->markTelegram($id, $result);
        if (!$result['ok'] && $result['error'] !== 'telegram_disabled') {
            // No personal data in the log: request id + error only.
            error_log('[booking] telegram delivery failed for '.$booking['public_id'].': '.$result['error']);
        }

        return $this->repo->find($id);
    }

    /** @return array{sent:int, failed:int} */
    public function retryUndelivered(int $limit = 50): array
    {
        $this->repo->releaseStale();
        $sent = $failed = 0;
        foreach ($this->repo->undeliveredIds($limit) as $id) {
            $b = $this->deliver($id, true);
            ($b && $b['telegram_status'] === 'sent') ? $sent++ : $failed++;
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /** Human-friendly unique id, e.g. ND-261129-7KQ4 (date + 4 chars without look-alike letters). */
    private function newPublicId(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        for ($i = 0; $i < 20; $i++) {
            $suffix = '';
            for ($j = 0; $j < ($i < 10 ? 4 : 6); $j++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $id = 'ND-'.date('ymd').'-'.$suffix;
            if (!$this->repo->publicIdExists($id)) {
                return $id;
            }
        }
        throw new \RuntimeException('Could not allocate request id');
    }

    /** First page of the visit (path + query, same site only), captured by site.js. */
    private static function landing(mixed $v): ?string
    {
        if (!is_string($v) || $v === '' || $v[0] !== '/' || str_starts_with($v, '//')) {
            return null;
        }

        return mb_substr((string)preg_replace('/[^\x21-\x7E]/', '', $v), 0, 255) ?: null;
    }

    /** External referrer domain only (e.g. "www.google.com", "chatgpt.com"); never the full URL. */
    private static function refHost(mixed $v): ?string
    {
        if (!is_string($v) || !preg_match('/^[a-z0-9.-]{3,120}$/i', $v)) {
            return null;
        }

        return strtolower($v);
    }

    private static function text(mixed $v, int $max, bool $multiline = false): string
    {
        if (!is_scalar($v)) {
            return '';
        }
        $s = (string)$v;
        if (!mb_check_encoding($s, 'UTF-8')) {
            return '';
        }
        $s = $multiline
            ? preg_replace('/[^\P{C}\n]/u', '', str_replace("\r\n", "\n", $s))
            : preg_replace('/\p{C}+/u', ' ', $s);
        $s = trim((string)preg_replace($multiline ? '/[ \t]+/' : '/\s+/', ' ', (string)$s));

        return mb_substr($s, 0, $max);
    }
}
