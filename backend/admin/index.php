<?php
declare(strict_types=1);

/**
 * Pranavima Insurance Broking
 * Entrypoint redirect for /backend/admin/
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
    ]);
}

if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

header('Location: login.php');
exit();
