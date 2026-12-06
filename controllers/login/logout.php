<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || ($_POST['action'] ?? '') !== 'deconnexion'
    || !isValidCsrfToken($_POST['csrf_token'] ?? null)
) {
    header('Location: index.php?page=accueil');
    exit;
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookieParams = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => $cookieParams['secure'],
        'httponly' => $cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?? 'Lax',
    ]);
}

session_destroy();

header('Location: index.php?page=accueil');
exit;
