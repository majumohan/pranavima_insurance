<?php
declare(strict_types=1);

/**
 * Pranavima Contact Us Page Lead Submission API
 * Endpoint: POST /pranavima/backend/api/contact-lead.php
 * Saves into the `leads` table displayed in backend/admin/dashboard.php.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../config/db.php';

function sendJson(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function isRateLimited(string $clientIp, int $maxRequests = 10, int $windowSeconds = 60): bool
{
    $safeKey = hash('sha256', $clientIp !== '' ? $clientIp : 'unknown');
    $rateFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'pranavima_lead_rl_' . $safeKey . '.json';

    $fh = @fopen($rateFile, 'c+');
    if ($fh === false) {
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

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    sendJson(405, ['success' => false, 'message' => 'Method not allowed. Please send a POST request.']);
}

$maxBytes = 8192;
$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > $maxBytes) {
    sendJson(413, ['success' => false, 'message' => 'Request payload is too large.']);
}

$contentType = strtolower(trim($_SERVER['CONTENT_TYPE'] ?? ''));
if ($contentType !== '' && !str_contains($contentType, 'application/json')) {
    sendJson(415, ['success' => false, 'message' => 'Unsupported Media Type. Please send application/json.']);
}

$rawBody = file_get_contents('php://input');
if ($rawBody === false || trim($rawBody) === '') {
    sendJson(400, ['success' => false, 'message' => 'Request body cannot be empty.']);
}
if (strlen($rawBody) > $maxBytes) {
    sendJson(413, ['success' => false, 'message' => 'Request payload is too large.']);
}

$data = json_decode($rawBody, true);
if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
    sendJson(400, ['success' => false, 'message' => 'Invalid JSON request payload.']);
}

// Honeypot check
if (trim((string) ($data['website'] ?? '')) !== '') {
    sendJson(400, ['success' => false, 'message' => 'Invalid submission detected.']);
}

if (isRateLimited((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 10, 60)) {
    sendJson(429, ['success' => false, 'message' => 'Too many requests. Please wait a minute and try again.']);
}

$rawName = $data['name'] ?? '';
$rawPhone = $data['phone'] ?? '';
$rawEmail = $data['email'] ?? '';
$rawTopic = $data['insurance_type'] ?? 'General Inquiry';
$rawMessage = $data['message'] ?? '';

if (!is_string($rawName) || !is_string($rawPhone) || !is_string($rawEmail) || !is_string($rawTopic) || !is_string($rawMessage)) {
    sendJson(400, ['success' => false, 'message' => 'Invalid input data types.']);
}

$name = preg_replace('/\s+/u', ' ', trim($rawName)) ?? '';
$phone = trim($rawPhone);
$email = trim($rawEmail);
$insuranceType = preg_replace('/\s+/u', ' ', trim($rawTopic)) ?? 'General Inquiry';
if ($insuranceType === '') {
    $insuranceType = 'General Inquiry';
}
$message = trim($rawMessage);

$errors = [];

$nameLen = mb_strlen($name, 'UTF-8');
if ($nameLen < 2 || $nameLen > 150 || !preg_match("/^[\p{L}\p{M}\s.'-]+$/u", $name)) {
    $errors['name'] = 'Please enter a valid full name.';
}

if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
    $errors['phone'] = 'Please enter a valid 10-digit Indian mobile number.';
}

if ($email !== '' && (mb_strlen($email, 'UTF-8') > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $errors['email'] = 'Please enter a valid email address.';
}

if (mb_strlen($insuranceType, 'UTF-8') > 100) {
    $errors['insurance_type'] = 'Inquiry topic is too long.';
}

$msgLen = mb_strlen($message, 'UTF-8');
if ($msgLen < 6 || $msgLen > 2000) {
    $errors['message'] = 'Please share a message between 6 and 2000 characters.';
}

if (!empty($errors)) {
    $first = reset($errors);
    sendJson(422, [
        'success' => false,
        'message' => is_string($first) ? $first : 'Please check the highlighted fields.',
        'errors' => $errors,
    ]);
}

if (!$pdo) {
    sendJson(500, ['success' => false, 'message' => 'Database connection is unavailable. Please try again later.']);
}

try {
    $dupStmt = $pdo->prepare(
        'SELECT id FROM leads
         WHERE phone = :phone AND message = :message AND created_at >= (NOW() - INTERVAL 30 SECOND)
         LIMIT 1'
    );
    $dupStmt->execute(['phone' => $phone, 'message' => $message]);
    if ($dupStmt->fetch()) {
        sendJson(409, [
            'success' => false,
            'message' => 'Your message was just received. Please wait a moment before submitting again.',
        ]);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO leads (name, email, phone, insurance_type, message)
         VALUES (:name, :email, :phone, :insurance_type, :message)'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'insurance_type' => $insuranceType,
        'message' => $message,
    ]);

    sendJson(201, [
        'success' => true,
        'message' => 'Message received! Our Pranavima team will reach out shortly.',
        'data' => [
            'id' => (int) $pdo->lastInsertId(),
            'name' => $name,
            'phone' => $phone,
            'insurance_type' => $insuranceType,
        ],
    ]);
} catch (PDOException $e) {
    error_log('[Pranavima API][contact-lead] ' . $e->getMessage());
    sendJson(500, ['success' => false, 'message' => 'We could not save your message right now. Please try again shortly.']);
}
