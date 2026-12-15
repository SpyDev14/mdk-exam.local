<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // Для защиты от кражи cookie
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function isLoggedIn(): bool
{
    startSession();
    return isset($_SESSION['user_id']);
}

/** Редирект на login.php, если пользователь не авторизован. */
function requireAuth(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/** Экранирование HTML чтобы избежать инъекции зловредного HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** CSRF-токен для защиты от CSRF атак. */
function csrfToken(): string
{
    startSession();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verifyCsrf(?string $token): bool
{
    startSession();
    return !empty($_SESSION['csrf'])
        && is_string($token)
        && hash_equals($_SESSION['csrf'], $token);
}

function setFlash(string $key, string $message): void
{
    startSession();
    $_SESSION['flash'][$key] = $message;
}

function getFlash(string $key): ?string
{
    startSession();
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

/**
 * Построчно парсит .env файл в словарь.
 * Формат:      KEY=VALUE
 * Комментарии: # что-то
 */
function loadEnv(string $path): array
{
    if (!is_file($path)) { return []; }

    $vars = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') { continue; }
        $pos = strpos($line, '=');
        if ($pos === false) { continue; }
        $key   = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));

        $vars[$key] = $value;
    }

    return $vars;
}
