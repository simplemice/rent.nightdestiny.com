<?php

declare(strict_types=1);

namespace Rent\Admin;

use Rent\BookingRepository;
use Rent\BookingService;
use Rent\Catalog;
use Rent\Db;
use Rent\Pricing;
use Rent\Security;
use Rent\Telegram;
use Rent\View;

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
