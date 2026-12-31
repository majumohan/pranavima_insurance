<?php
declare(strict_types=1);

/**
 * Pranavima Advisor Contact Form API
 * Endpoint: POST /pranavima/backend/api/advisor-contact.php
 */

// Never leak PHP warnings/notices/stack traces into JSON responses
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../config/database.php';

/**
 * Sends a standardized JSON response and exits.
 *
 * @param int   $statusCode HTTP status code
 * @param array $payload    Response body
 */
function sendJson(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Simple file-based per-IP rate limiter for spam protection.
 * Allows up to $maxRequests within $windowSeconds per client IP.
 */
function isRateLimited(string $clientIp, int $maxRequests = 10, int $windowSeconds = 60): bool
{
    $safeKey = hash('sha256', $clientIp !== '' ? $clientIp : 'unknown');
    $rateFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'pranavima_advisor_rl_' . $safeKey . '.json';

    $fh = @fopen($rateFile, 'c+');
    if ($fh === false) {
        // Fail open if temp directory is not writable so legitimate users are not blocked
        return false;
    }

    $now = time();
    $limited = false;

    if (flock($fh, LOCK_EX)) {
        $raw = stream_get_contents($fh);
        $timestamps = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        // Keep only timestamps inside the active window
        $timestamps = array_values(array_filter(
            $timestamps,
            static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
        ));

        if (count($timestamps) >= $maxRequests) {
            $limited = true;
        } else {
            $timestamps[] = $now;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($timestamps));
        }

        fflush($fh);
        flock($fh, LOCK_UN);
    }

    fclose($fh);
    return $limited;
}

// 1. Accept POST requests only
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method !== 'POST') {
    header('Allow: POST');
    sendJson(405, [
        'success' => false,
        'message' => 'Method not allowed. Please send a POST request.',
    ]);
}

// 2. Reject oversized payloads (basic DoS/spam guard)
$maxBytes = 4096;
$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > $maxBytes) {
    sendJson(413, [
        'success' => false,
        'message' => 'Request payload is too large.',
    ]);
}

// 3. Enforce JSON Content-Type when provided
$contentType = strtolower(trim($_SERVER['CONTENT_TYPE'] ?? ''));
if ($contentType !== '' && !str_contains($contentType, 'application/json')) {
    sendJson(415, [
        'success' => false,
        'message' => 'Unsupported Media Type. Please send application/json.',
    ]);
}

// 4. Read and decode JSON body
$rawBody = file_get_contents('php://input');
if ($rawBody === false || trim($rawBody) === '') {
    sendJson(400, [
        'success' => false,
        'message' => 'Request body cannot be empty.',
    ]);
}
if (strlen($rawBody) > $maxBytes) {
    sendJson(413, [
        'success' => false,
        'message' => 'Request payload is too large.',
    ]);
}

$data = json_decode($rawBody, true);
if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
    sendJson(400, [
        'success' => false,
        'message' => 'Invalid JSON request payload.',
    ]);
}

// 5. Spam protection: honeypot field check (bots often fill hidden "website" fields)
$honeypot = trim((string) ($data['website'] ?? ''));
if ($honeypot !== '') {
    sendJson(400, [
        'success' => false,
        'message' => 'Invalid submission detected.',
    ]);
}

// 6. Spam protection: per-IP rate limiting (10 requests per minute)
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
if (isRateLimited($clientIp, 10, 60)) {
    sendJson(429, [
        'success' => false,
        'message' => 'Too many requests. Please wait a minute and try again.',
    ]);
}

// 7. Extract and normalize inputs
$rawName = $data['full_name'] ?? '';
$rawMobile = $data['mobile_number'] ?? '';
$rawCity = $data['city'] ?? '';
$rawSource = $data['source'] ?? 'advisor_contact';

if (!is_string($rawName) || !is_string($rawMobile) || !is_string($rawCity) || !is_string($rawSource)) {
    sendJson(400, [
        'success' => false,
        'message' => 'Invalid input data types.',
    ]);
}

$allowedSources = ['advisor_contact', 'register_modal'];
$source = in_array(trim($rawSource), $allowedSources, true) ? trim($rawSource) : 'advisor_contact';

$fullName = preg_replace('/\s+/u', ' ', trim($rawName)) ?? '';
$mobileNumber = trim($rawMobile);
$city = preg_replace('/\s+/u', ' ', trim($rawCity)) ?? '';

// 8. Server-side validation
$errors = [];

// Full Name validation
$nameLength = mb_strlen($fullName, 'UTF-8');
if ($fullName === '') {
    $errors['full_name'] = 'Full name is required.';
} elseif ($nameLength < 2 || $nameLength > 150) {
    $errors['full_name'] = 'Full name must be between 2 and 150 characters.';
} elseif (!preg_match("/^[\p{L}\p{M}\s.'-]+$/u", $fullName)) {
    $errors['full_name'] = 'Full name contains invalid characters.';
}

// Mobile Number validation (strict 10-digit Indian mobile starting with 6-9)
if ($mobileNumber === '') {
    $errors['mobile_number'] = 'Mobile number is required.';
} elseif (!preg_match('/^[6-9]\d{9}$/', $mobileNumber)) {
    $errors['mobile_number'] = 'Please enter a valid 10-digit mobile number.';
}

// City validation
$cityLength = mb_strlen($city, 'UTF-8');
if ($city === '') {
    $errors['city'] = 'City is required.';
} elseif ($cityLength < 2 || $cityLength > 100) {
    $errors['city'] = 'City must be between 2 and 100 characters.';
} elseif (!preg_match("/^[\p{L}\p{M}\s().'-]+$/u", $city)) {
    $errors['city'] = 'City contains invalid characters.';
}

if (!empty($errors)) {
    $firstError = reset($errors);
    sendJson(422, [
        'success' => false,
        'message' => is_string($firstError) ? $firstError : 'Please check the highlighted fields.',
        'errors' => $errors,
    ]);
}

// 9. Database operations using prepared statements
$conn = null;
try {
    $conn = getDatabaseConnection();

    // Prevent accidental rapid duplicate submissions (same mobile + city within 30 seconds)
    $dupStmt = $conn->prepare(
        'SELECT id FROM advisor_contacts
         WHERE mobile_number = ? AND city = ? AND created_at >= (NOW() - INTERVAL 30 SECOND)
         LIMIT 1'
    );
    $dupStmt->bind_param('ss', $mobileNumber, $city);
    $dupStmt->execute();
    $dupResult = $dupStmt->get_result();
    $isDuplicate = $dupResult !== false && $dupResult->num_rows > 0;
    $dupStmt->close();

    if ($isDuplicate) {
        sendJson(409, [
            'success' => false,
            'message' => 'Your request was just received. Please wait a moment before submitting again.',
        ]);
    }

    $insertStmt = $conn->prepare(
        'INSERT INTO advisor_contacts (full_name, mobile_number, city, source) VALUES (?, ?, ?, ?)'
    );
    $insertStmt->bind_param('ssss', $fullName, $mobileNumber, $city, $source);
    $insertStmt->execute();
    $insertedId = (int) $conn->insert_id;
    $insertStmt->close();

    sendJson(201, [
        'success' => true,
        'message' => $source === 'register_modal'
            ? 'Thank you! Your advisor registration details have been submitted successfully.'
            : 'Thank you! Your advisor contact details have been submitted successfully.',
        'data' => [
            'id' => $insertedId,
            'full_name' => $fullName,
            'mobile_number' => $mobileNumber,
            'city' => $city,
            'source' => $source,
        ],
    ]);
} catch (mysqli_sql_exception $e) {
    // Log detailed error server-side; never expose internal details to client
    error_log('[Pranavima API][advisor-contact] MySQL error (' . $e->getCode() . '): ' . $e->getMessage());
    sendJson(500, [
        'success' => false,
        'message' => 'We could not save your details right now. Please try again shortly.',
    ]);
} catch (Throwable $e) {
    error_log('[Pranavima API][advisor-contact] Unexpected error: ' . $e->getMessage());
    sendJson(500, [
        'success' => false,
        'message' => 'An unexpected server error occurred. Please try again shortly.',
    ]);
} finally {
    if ($conn instanceof mysqli) {
        $conn->close();
    }
}
