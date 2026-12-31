<?php
declare(strict_types=1);

/**
 * Local Admin Dashboard Credentials Configuration
 * Change the password before deploying outside local development.
 */

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

const ADMIN_USERNAME = 'admin';
// bcrypt hash for: Pranavima@2026
const ADMIN_PASSWORD_HASH = '$2y$10$KLfsCpjMY4ACF8XESOwhdOOXGLsWfXoUzsmQSIN4OZt7HVO51Y4S.';
