<?php

declare(strict_types=1);

namespace Rent;

/**
 * Telegram Bot API client for booking notifications (same bot/chat as the original site: TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID).
 *
 * TELEGRAM_MODE:
 *   live – real HTTP call to TELEGRAM_API_BASE (default https://api.telegram.org). Production.
 *   log  – no network; the message is appended to storage/logs/telegram-outbox.log and a fake message id is returned.
 *          Default when APP_ENV != production, so development can never message the business chat by accident.
 *   off  – never sends; every request stays "pending" (e.g. during maintenance). Retry later from admin/CLI.
 * For end-to-end tests point TELEGRAM_API_BASE at bin/mock-telegram.php (mode live + fake token).
 *
 * The token is never logged, never echoed and never sent to the browser.
 */
final class Telegram
{
    public static function mode(): string
    {
        $mode = Config::get('TELEGRAM_MODE', Config::isDev() ? 'log' : 'live');
        if (!in_array($mode, ['live', 'log', 'off'], true)) {
            $mode = 'off';
        }
        // Safety net: a dev environment only talks to a real API when explicitly allowed.
        if ($mode === 'live' && Config::isDev() && self::apiBase() === 'https://api.telegram.org' && !Config::bool('TELEGRAM_ALLOW_REAL_IN_DEV')) {
            return 'log';
        }

        return $mode;
    }

    /** @return array{ok:bool, message_id:?int, error:?string} */
    public static function send(string $html): array
    {
        $mode = self::mode();
        if ($mode === 'off') {
            return ['ok' => false, 'message_id' => null, 'error' => 'telegram_disabled'];
        }
        if ($mode === 'log') {
            $id = random_int(100000, 999999);
            @file_put_contents(APP_ROOT.'/storage/logs/telegram-outbox.log',
                '--- '.date('c')." message_id=$id\n".$html."\n\n", FILE_APPEND | LOCK_EX);

            return ['ok' => true, 'message_id' => $id, 'error' => null];
        }

        $token = Config::get('TELEGRAM_BOT_TOKEN');
        $chatId = Config::get('TELEGRAM_CHAT_ID');
        if ($token === '' || $chatId === '') {
            return ['ok' => false, 'message_id' => null, 'error' => 'telegram_not_configured'];
        }

        $url = self::apiBase().'/bot'.$token.'/sendMessage';
        $body = http_build_query([
            'chat_id' => $chatId,
            'parse_mode' => 'HTML',
            'text' => $html,
            'disable_web_page_preview' => 'true',
        ]);

        [$status, $response, $transportError] = self::post($url, $body);
        if ($response === null) {
            return ['ok' => false, 'message_id' => null, 'error' => 'network: '.self::scrub($transportError, $token)];
        }
        $json = json_decode($response, true);
        if (is_array($json) && !empty($json['ok'])) {
            return ['ok' => true, 'message_id' => (int)($json['result']['message_id'] ?? 0) ?: null, 'error' => null];
        }
        $desc = is_array($json) ? (string)($json['description'] ?? '') : 'invalid response';

        return ['ok' => false, 'message_id' => null, 'error' => 'http '.$status.': '.self::scrub(mb_substr($desc, 0, 150), $token)];
    }

    /**
     * Diagnostics without posting to the chat: getMe (token valid?) + getChat (can the bot see the chat?).
     * @return array{ok:bool, detail:string}
     */
    public static function check(): array
    {
        $token = Config::get('TELEGRAM_BOT_TOKEN');
        $chatId = Config::get('TELEGRAM_CHAT_ID');
        if ($token === '' || $chatId === '') {
            return ['ok' => false, 'detail' => 'TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID not set in .env'];
        }
        [$st, $res, $err] = self::post(self::apiBase().'/bot'.$token.'/getMe', '');
        $me = json_decode((string)$res, true);
        if (empty($me['ok'])) {
            return ['ok' => false, 'detail' => 'token rejected by Telegram (getMe: '.($res === null ? self::scrub($err, $token) : 'HTTP '.$st.' '.($me['description'] ?? '')).')'];
        }
        [$st, $res] = self::post(self::apiBase().'/bot'.$token.'/getChat', http_build_query(['chat_id' => $chatId]));
        $chat = json_decode((string)$res, true);
        if (empty($chat['ok'])) {
            return ['ok' => false, 'detail' => 'bot @'.$me['result']['username'].' cannot access chat '.$chatId.' ('.($chat['description'] ?? 'HTTP '.$st).') — add the bot to the chat / check the chat id'];
        }

        return ['ok' => true, 'detail' => 'bot @'.$me['result']['username'].' → chat "'.($chat['result']['title'] ?? $chat['result']['username'] ?? $chatId).'"'];
    }

    private static function apiBase(): string
    {
        return rtrim(Config::get('TELEGRAM_API_BASE', 'https://api.telegram.org'), '/');
    }

    /** @return array{0:int,1:?string,2:string} status, body|null, transport error */
    private static function post(string $url, string $body): array
    {
        $timeout = Config::int('TELEGRAM_TIMEOUT', 8);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $res = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $err = curl_error($ch);

            return [$status, $res === false ? null : (string)$res, $err];
        }

        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $body,
            'timeout' => $timeout,
            'ignore_errors' => true,
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        $status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                $status = (int)$m[1];
            }
        }

        return [$status, $res === false ? null : $res, $res === false ? 'request failed' : ''];
    }

    private static function scrub(string $s, string $token): string
    {
        return $token === '' ? $s : str_replace($token, '***', $s);
    }
}
