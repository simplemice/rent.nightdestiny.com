<?php

declare(strict_types=1);

namespace Rent\Admin;

use Rent\BookingRepository;
use Rent\BookingService;
use Rent\Catalog;
use Rent\CatalogStore;
use Rent\Currency;
use Rent\Db;
use Rent\Pricing;
use Rent\Security;
use Rent\Telegram;
use Rent\View;
use Rent\WhatsappLeads;

/**
 * Booking-request admin: list/filter/search, request details + history, status changes, Telegram retry.
 * Session auth (password_hash/verify), CSRF on every POST, login rate limit, idle timeout, no-store/noindex headers.
 */
final class Controller
{
    private const IDLE_SECONDS = 7200;

    private BookingRepository $repo;

    public function __construct()
    {
        $this->repo = new BookingRepository();
    }

    public function handle(string $method, string $path): void
    {
        Security::startSession(true);
        \Rent\I18n::set('ru');   // the admin panel is in Russian
        $path = rtrim($path, '/') ?: '/admin';

        if ($path === '/admin/login') {
            $method === 'POST' ? $this->login() : $this->loginForm();

            return;
        }
        $user = $this->user();
        if (!$user) {
            $this->redirect('/admin/login');

            return;
        }
        if ($method === 'POST' && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            http_response_code(413);
            echo 'Файл слишком большой для сервера (лимит PHP post_max_size). Уменьшите фото или увеличьте лимит. <a href="javascript:history.back()">Назад</a>';

            return;
        }
        if ($method === 'POST' && !Security::checkCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo 'Сессия устарела. Вернитесь назад и обновите страницу.';

            return;
        }

        match (true) {
            $path === '/admin' && $method === 'GET' => $this->index($user),
            $path === '/admin/logout' && $method === 'POST' => $this->logout(),
            $path === '/admin/retry-failed' && $method === 'POST' => $this->retryAll($user),
            (bool)preg_match('#^/admin/requests/(\d+)$#', $path, $m) && $method === 'GET' => $this->show((int)$m[1], $user),
            (bool)preg_match('#^/admin/requests/(\d+)/status$#', $path, $m) && $method === 'POST' => $this->setStatus((int)$m[1], $user),
            (bool)preg_match('#^/admin/requests/(\d+)/retry$#', $path, $m) && $method === 'POST' => $this->retry((int)$m[1], $user),
            (bool)preg_match('#^/admin/requests/(\d+)/delete$#', $path, $m) && $method === 'POST' => $this->deleteRequests([(int)$m[1]], $user),
            $path === '/admin/requests/bulk-delete' && $method === 'POST' => $this->deleteRequests((array)($_POST['ids'] ?? []), $user),
            // ---- catalogue (universal CRUD, see Resources) ----
            (bool)preg_match('#^/admin/(cars|regions|seasons)$#', $path, $m) && $method === 'GET' => $this->crudList($m[1], $user),
            (bool)preg_match('#^/admin/(cars|regions|seasons)/(new|\d+)$#', $path, $m) => $this->crudForm($m[1], $m[2] === 'new' ? null : (int)$m[2], $method, $user),
            (bool)preg_match('#^/admin/(cars|regions|seasons)/(\d+)/delete$#', $path, $m) && $method === 'POST' => $this->crudDelete($m[1], (int)$m[2], $user),
            $path === '/admin/whatsapp' && $method === 'GET' => $this->whatsapp($user),
            $path === '/admin/whatsapp/export' && $method === 'GET' => $this->whatsappExport(),
            $path === '/admin/settings' => $this->settings($method, $user),
            $path === '/admin/currency' && $method === 'POST' => $this->currency($user),
            $path === '/admin/price-preview' && $method === 'GET' => $this->pricePreview(),
            $path === '/admin/users' => $this->users($method, $user),
            default => $this->notFound(),
        };
    }

    private function loginForm(?string $error = null): void
    {
        $this->render('login', ['error' => $error, 'csrf' => Security::csrfToken()], null);
    }

    private function login(): void
    {
        if (!Security::checkCsrf($_POST['_csrf'] ?? null)) {
            $this->loginForm('Сессия устарела, попробуйте ещё раз.');

            return;
        }
        $username = is_string($_POST['username'] ?? null) ? mb_substr(trim($_POST['username']), 0, 64) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $bucket = 'login|'.Security::ipHash();
        if (!Security::rateLimit($bucket, 5, 900)) {
            http_response_code(429);
            $this->loginForm('Слишком много попыток. Подождите 15 минут.');

            return;
        }

        $st = Db::pdo()->prepare('SELECT * FROM admin_users WHERE username = ? AND is_active = 1');
        $st->execute([$username]);
        $user = $st->fetch();
        // Always run password_verify (constant-ish time whether or not the user exists).
        $hash = $user['password_hash'] ?? password_hash(random_bytes(12), PASSWORD_DEFAULT);
        if (!password_verify($password, $hash) || !$user) {
            usleep(300000);
            $this->loginForm('Неверный логин или пароль.');

            return;
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::pdo()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        session_regenerate_id(true);
        $_SESSION = ['admin_id' => (int)$user['id'], 'admin_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
        Db::pdo()->prepare('UPDATE admin_users SET last_login_at = ? WHERE id = ?')->execute([Db::now(), $user['id']]);
        Security::resetRateLimit($bucket);
        $this->redirect('/admin/');
    }

    private function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
        $this->redirect('/admin/login');
    }

    private function user(): ?array
    {
        $id = $_SESSION['admin_id'] ?? null;
        if (!$id || (time() - (int)($_SESSION['admin_seen'] ?? 0)) > self::IDLE_SECONDS) {
            return null;
        }
        $st = Db::pdo()->prepare('SELECT id, username FROM admin_users WHERE id = ? AND is_active = 1');
        $st->execute([$id]);
        $u = $st->fetch() ?: null;
        if ($u) {
            $_SESSION['admin_seen'] = time();
        }

        return $u;
    }

    private function index(array $user): void
    {
        $filters = [
            'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
            'telegram' => is_string($_GET['telegram'] ?? null) ? $_GET['telegram'] : '',
            'q' => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $res = $this->repo->search($filters, $page);
        $seasonsEnd = Catalog::instance()->seasonsEnd();

        $this->render('list', [
            'user' => $user,
            'rows' => $res['rows'],
            'total' => $res['total'],
            'page' => $page,
            'filters' => $filters,
            'counts' => $this->repo->counts(),
            'flash' => $this->flash(),
            'telegramMode' => Telegram::mode(),
            'seasonsWarning' => $seasonsEnd && $seasonsEnd < new \DateTimeImmutable('+60 days') ? $seasonsEnd : null,
        ]);
    }

    private function show(int $id, array $user): void
    {
        $b = $this->repo->find($id);
        if (!$b) {
            $this->notFound();

            return;
        }
        $this->render('show', ['user' => $user, 'b' => $b, 'events' => $this->repo->events($id), 'flash' => $this->flash(), 'telegramMode' => Telegram::mode()]);
    }

    private function setStatus(int $id, array $user): void
    {
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        $ok = $this->repo->updateStatus($id, $status, $user['username']);
        $this->flash($ok ? 'Статус обновлён.' : 'Статус не изменён.');
        $this->redirect('/admin/requests/'.$id);
    }

    private function retry(int $id, array $user): void
    {
        $b = $this->repo->find($id);
        if ($b && $b['telegram_status'] === 'sent' && empty($_POST['force'])) {
            $this->flash('Уже доставлено в Telegram — повторная отправка не нужна.');
        } elseif ($b) {
            $this->repo->event($id, 'retry_requested', null, $user['username']);
            if ($b['telegram_status'] === 'sent') {
                // explicit "send again" (e.g. message was deleted in the chat): re-open then deliver once
                Db::pdo()->prepare("UPDATE booking_requests SET telegram_status = 'failed' WHERE id = ? AND telegram_status = 'sent'")->execute([$id]);
            }
            $after = $this->service()->deliver($id, true);
            $this->flash($after && $after['telegram_status'] === 'sent' ? 'Отправлено в Telegram.' : 'Не удалось отправить: '.($after['telegram_last_error'] ?? ''));
        }
        $this->redirect('/admin/requests/'.$id);
    }

    private function retryAll(array $user): void
    {
        $r = $this->service()->retryUndelivered();
        $this->flash("Повторная отправка: успешно {$r['sent']}, ошибок {$r['failed']}.");
        $this->redirect('/admin/');
    }

    // ------------------------------------------------------------------ booking delete

    private function deleteRequests(array $ids, array $user): void
    {
        $n = $this->repo->delete($ids);
        error_log('[admin] '.$user['username'].' deleted '.$n.' booking request(s)');
        $this->flash($n ? "Удалено заявок: $n." : 'Ничего не выбрано.');
        $this->redirect('/admin/');
    }

    // ------------------------------------------------------------------ universal CRUD

    /** @return array<string,string> */
    private function waFilters(): array
    {
        $g = static fn (string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';

        return ['from' => $g('from'), 'to' => $g('to'), 'car' => $g('car'), 'device' => $g('device'), 'page' => $g('page_url'), 'button' => $g('button'), 'q' => mb_substr($g('q'), 0, 100)];
    }

    private function whatsapp(array $user): void
    {
        $leads = new WhatsappLeads();
        $filters = $this->waFilters();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $res = $leads->search($filters, $page);

        $this->render('whatsapp', [
            'user' => $user, 'rows' => $res['rows'], 'total' => $res['total'], 'page' => $page, 'filters' => $filters,
            'summary' => $leads->summary(), 'options' => $leads->options(), 'flash' => $this->flash(),
            'telegramMode' => Telegram::mode(),
        ]);
    }

    /** CSV of everything matching the current filters (UTF-8 with BOM so Excel opens Cyrillic correctly). */
    private function whatsappExport(): void
    {
        $cell = static function (mixed $v): string {
            $v = (string)$v;

            return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;   // neutralise spreadsheet formulas
        };
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="whatsapp-clicks-'.date('Y-m-d').'.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID события', 'Дата', 'Время', 'Тип', 'Страница', 'Заголовок страницы', 'Кнопка', 'ID авто', 'Автомобиль', 'Сообщение', 'Устройство', 'Откуда пришёл', 'Сессия', 'Язык'], ';', '"', '');
        foreach ((new WhatsappLeads())->export($this->waFilters()) as $r) {
            $t = strtotime((string)$r['created_at']);
            fputcsv($out, array_map($cell, [$r['event_id'], date('Y-m-d', $t), date('H:i:s', $t), $r['event_type'], $r['page_url'], $r['page_title'],
                $r['button_location'], $r['car_id'], $r['car_name'], $r['message'], $r['device'], $r['referrer'], $r['session_id'], $r['lang']]), ';', '"', '');
        }
        fclose($out);
    }

    private function crudList(string $name, array $user): void
    {
        $res = Resources::get($name);
        $crud = new Crud($res);
        $extra = [];
        if ($name === 'cars') {
            // "Now" column: the per-day price customers see today (after discount × current season).
            $cat = Catalog::instance();
            $pricing = new Pricing($cat);
            foreach ($crud->all() as $row) {
                $c = $cat->car((int)$row['id']);
                $pd = $c ? $pricing->quote($c, \Rent\Rental::defaults($cat))['per_day'] : null;
                $extra[$row['id']] = $pd === null ? '—' : View::money($pd).' · '.View::usd($pd);
            }
        }
        $this->render('crud-list', ['user' => $user, 'name' => $name, 'res' => $res, 'rows' => $crud->all(), 'extra' => $extra,
            'flash' => $this->flash(), 'seasonsWarning' => $this->seasonsWarning()]);
    }

    private function crudForm(string $name, ?int $id, string $method, array $user): void
    {
        $res = Resources::get($name);
        $crud = new Crud($res);
        $row = $id ? $crud->find($id) : $crud->blank();
        if (!$row) {
            $this->notFound();

            return;
        }
        $errors = [];
        if ($method === 'POST') {
            [$newId, $errors, $data] = $crud->save($id, $_POST, $_FILES);
            if (!$errors) {
                error_log('[admin] '.$user['username'].' saved '.$name.' #'.$newId);
                $this->flash('Сохранено.');
                $this->redirect('/admin/'.$name.'/'.(!empty($_POST['_stay']) ? $newId : ''));

                return;
            }
            $row = array_merge($row, $data, array_intersect_key($_POST, $res['fields']));
        }
        $this->render('crud-form', ['user' => $user, 'name' => $name, 'res' => $res, 'row' => $row, 'errors' => $errors, 'flash' => $this->flash()]);
    }

    private function crudDelete(string $name, int $id, array $user): void
    {
        $err = (new Crud(Resources::get($name)))->delete($id);
        if (!$err) {
            error_log('[admin] '.$user['username'].' deleted '.$name.' #'.$id);
        }
        $this->flash($err ?? 'Удалено.');
        $this->redirect('/admin/'.$name.'/');
    }

    private function settings(string $method, array $user): void
    {
        $store = CatalogStore::default();
        $fields = Resources::settings();
        $values = $store->settings();
        $errors = [];
        if ($method === 'POST') {
            foreach ($fields as $k => $f) {
                $v = str_replace(',', '.', trim((string)($_POST[$k] ?? '')));
                if (!is_numeric($v) || (isset($f['min']) && $v < $f['min']) || (isset($f['max']) && $v > $f['max'])) {
                    $errors[$k] = 'Введите число'.(isset($f['min']) ? ' от '.$f['min'] : '').(isset($f['max']) ? ' до '.$f['max'] : '').'.';
                }
                $values[$k] = $v;
            }
            if (!$errors) {
                foreach ($fields as $k => $f) {
                    $store->saveSetting($k, (string)($values[$k] + 0));
                }
                $this->flash('Настройки сохранены.');
                $this->redirect('/admin/settings');

                return;
            }
        }
        $this->render('settings', ['user' => $user, 'fields' => $fields, 'values' => $values, 'errors' => $errors, 'flash' => $this->flash(),
            'fx' => Currency::state(), 'fxSource' => Currency::source(), 'fxRate' => Currency::rate(), 'fxDue' => Currency::due()]);
    }

    /** Exchange-rate controls: save (auto on/off, interval, manual override) or refresh now. */
    private function currency(array $user): void
    {
        if (($_POST['do'] ?? '') === 'refresh') {
            $r = Currency::refresh(true);
            error_log('[admin] '.$user['username'].' refreshed FX rate: '.($r['ok'] ? 'ok' : 'failed'));
            $this->flash($r['message']);
        } else {
            $manual = ($_POST['mode'] ?? 'auto') === 'manual';
            $rate = str_replace(',', '.', trim((string)($_POST['manual_rate'] ?? '')));
            $err = Currency::saveSettings(!empty($_POST['auto_enabled']), (int)($_POST['interval_h'] ?? 24), $manual, is_numeric($rate) ? (float)$rate : null);
            if ($err === null) {
                error_log('[admin] '.$user['username'].' saved FX settings (manual='.(int)$manual.')');
            }
            $this->flash($err ?? 'Настройки курса сохранены.');
        }
        $this->redirect('/admin/settings#fx');
    }

    /** JSON: server-rendered price preview (same templates and conversion as the public site), EN and RU versions. */
    private function pricePreview(): void
    {
        $num = static fn (string $k, float $d) => is_numeric(str_replace(',', '.', (string)($_GET[$k] ?? ''))) ? (float)str_replace(',', '.', (string)$_GET[$k]) : $d;
        $price = max(0.0, min(1000000.0, $num('price', 0)));
        $discount = (int)max(0, min(90, $num('discount', 0)));
        $deposit = max(0.0, $num('deposit', 0));
        $rate = isset($_GET['rate']) && $_GET['rate'] !== '' ? $num('rate', 0) : null;

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($price <= 0) {
            echo json_encode(['html' => '<p class="muted small">Укажите базовую цену в батах — здесь появится предпросмотр.</p>'], JSON_UNESCAPED_UNICODE);

            return;
        }
        $cat = Catalog::instance();
        $q = (new Pricing($cat))->quote(['price' => $price, 'discount' => $discount, 'deposit' => $deposit], \Rent\Rental::defaults($cat));
        $html = Currency::usingRate($rate, function () use ($q, $price, $discount, $deposit) {
            $r = Currency::rate();
            $src = Currency::source();
            $card = '';
            foreach (['en' => 'Сайт (English)', 'ru' => 'Сайт (русская версия)'] as $lang => $title) {
                \Rent\I18n::set($lang);
                $card .= '<div class="fx-card"><p class="muted small">'.View::e($title).'</p>'
                    .($q['discount_percent'] ? '<span class="tag tag--gold">−'.$q['discount_percent'].'%</span>' : '')
                    .View::partial('partials/price', ['perDay' => $q['per_day'], 'perDayOld' => $q['per_day_old'],
                        'note' => $deposit > 0 ? View::e(__('price.deposit', View::moneyUsd($deposit))) : '']).'</div>';
            }
            \Rent\I18n::set('ru');
            $afterDiscount = $discount ? ceil($price * (1 - $discount / 100)) : $price;
            $ratio = $afterDiscount > 0 ? round($q['per_day'] / $afterDiscount, 3) : 1;
            $rows = [
                ['Базовая цена (THB)', View::money($price)],
                ['После скидки'.($discount ? ' '.$discount.'%' : ''), View::money($afterDiscount)],
                ['Сезонный коэффициент сейчас', '× '.rtrim(rtrim(number_format($ratio, 3, '.', ''), '0'), '.')],
                ['Цена за сутки для клиента (THB)', '<b>'.View::money($q['per_day']).'</b>'.($q['per_day_old'] ? ' <s class="muted">'.View::money($q['per_day_old']).'</s>' : '')],
                ['Курс (только для справочной цены в USD)', '1 USD = '.rtrim(rtrim(number_format($r, 4, '.', ''), '0'), '.').' THB <span class="muted">('.['manual' => 'вручную', 'auto' => 'авто', 'fallback' => 'резервный'][$src].')</span>'],
                ['Справочно в USD (считается автоматически)', '<b>'.View::usd($q['per_day']).'</b>'.($q['per_day_old'] ? ' <s class="muted">'.View::usd($q['per_day_old']).'</s>' : '')],
            ];
            $out = '<dl class="fx-rows">';
            foreach ($rows as [$k, $v]) {
                $out .= '<div><dt>'.View::e($k).'</dt><dd>'.$v.'</dd></div>';
            }

            return $out.'</dl><div class="fx-cards">'.$card.'</div>';
        });
        echo json_encode(['html' => $html], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function users(string $method, array $user): void
    {
        $pdo = Db::pdo();
        if ($method === 'POST') {
            $action = (string)($_POST['action'] ?? '');
            $uid = (int)($_POST['id'] ?? 0);
            $pass = (string)($_POST['password'] ?? '');
            if (in_array($action, ['add', 'password'], true) && strlen($pass) < 12) {
                $this->flash('Пароль — минимум 12 символов.');
            } elseif ($action === 'add') {
                $name = trim((string)($_POST['username'] ?? ''));
                if (!preg_match('/^[a-zA-Z0-9_.-]{3,64}$/', $name)) {
                    $this->flash('Логин: 3–64 символа, латиница/цифры/._-');
                } else {
                    try {
                        $pdo->prepare('INSERT INTO admin_users (username, password_hash, created_at) VALUES (?, ?, ?)')->execute([$name, password_hash($pass, PASSWORD_DEFAULT), Db::now()]);
                        $this->flash("Пользователь $name добавлен.");
                    } catch (\PDOException) {
                        $this->flash('Такой логин уже есть.');
                    }
                }
            } elseif ($action === 'password' && $uid) {
                $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
                $this->flash('Пароль изменён.');
            } elseif ($action === 'toggle' && $uid && $uid !== (int)$user['id']) {
                $pdo->prepare('UPDATE admin_users SET is_active = 1 - is_active WHERE id = ?')->execute([$uid]);
                $this->flash('Доступ изменён.');
            } elseif ($action === 'toggle') {
                $this->flash('Нельзя отключить самого себя.');
            }
            $this->redirect('/admin/users');

            return;
        }
        $rows = $pdo->query('SELECT id, username, is_active, last_login_at, created_at FROM admin_users ORDER BY id')->fetchAll();
        $this->render('users', ['user' => $user, 'rows' => $rows, 'flash' => $this->flash()]);
    }

    private function seasonsWarning(): ?\DateTimeImmutable
    {
        $end = Catalog::instance()->seasonsEnd();

        return $end && $end < new \DateTimeImmutable('+60 days') ? $end : null;
    }

    private function service(): BookingService
    {
        $c = Catalog::instance();

        return new BookingService($c, new Pricing($c), $this->repo);
    }

    private function flash(?string $msg = null): ?string
    {
        if ($msg !== null) {
            $_SESSION['flash'] = $msg;

            return null;
        }
        $m = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $m;
    }

    private function render(string $tpl, array $vars, ?string $layout = 'admin/layout'): void
    {
        header('Content-Type: text/html; charset=utf-8');
        $vars['csrf'] ??= Security::csrfToken();
        echo View::render('admin/'.$tpl, $vars, $layout);
    }

    private function redirect(string $to): void
    {
        header('Location: '.$to, true, 303);
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo 'Not found';
    }
}
