<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function sis_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sis_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function sis_require_login(): void
{
    if (empty($_SESSION['username'])) {
        header('Location: signin.php');
        exit;
    }
}
