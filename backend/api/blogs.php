<?php
declare(strict_types=1);

/**
 * Pranavima Published Blogs / Knowledge Hub API
 * Endpoint: GET /pranavima/backend/api/blogs.php
 * Returns published posts managed in backend/admin/dashboard.php.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../config/db.php';

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Please send a GET request.']);
    exit;
}

if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit;
}

try {
    $slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';

    if ($slug !== '') {
        $stmt = $pdo->prepare(
            "SELECT id, title, slug, excerpt, content, category_name, category_slug,
                    featured_image, author_name, published_date, read_time, is_popular
             FROM blogs
             WHERE status = 'published' AND slug = :slug
             LIMIT 1"
        );
        $stmt->execute(['slug' => $slug]);
        $post = $stmt->fetch();
        if (!$post) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Article not found.']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $post], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $stmt = $pdo->query(
        "SELECT id, title, slug, excerpt, content, category_name, category_slug,
                featured_image, author_name, published_date, read_time, is_popular
         FROM blogs
         WHERE status = 'published'
         ORDER BY is_popular DESC, published_date DESC, id DESC"
    );
    $posts = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'count' => count($posts),
        'data' => $posts,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (PDOException $e) {
    error_log('[Pranavima API][blogs] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load articles right now.']);
}
