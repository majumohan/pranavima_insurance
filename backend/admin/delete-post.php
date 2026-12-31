<?php
/**
 * Pranavima Insurance Broking
 * Delete Blog Post Script (POST + CSRF protected)
 */

require_once 'auth.php';
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php?status=error");
    exit();
}

$token = (string) ($_POST['csrf_token'] ?? '');
if (!hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
    header("Location: dashboard.php?status=error");
    exit();
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id > 0 && $pdo) {
    try {
        $stmt = $pdo->prepare("DELETE FROM blogs WHERE id = :id");
        $stmt->execute(['id' => $id]);

        header("Location: dashboard.php?status=deleted");
        exit();
    } catch (PDOException $e) {
        error_log("Failed to delete post: " . $e->getMessage());
        header("Location: dashboard.php?status=error");
        exit();
    }
}

header("Location: dashboard.php?status=error");
exit();
