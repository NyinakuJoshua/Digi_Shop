<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once 'auth.php';

function slugify_api_category(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'category';
}

$user = get_auth_user($conn);
if (!$user || $user['role'] !== 'admin' || $user['status'] !== 'active') {
    http_response_code(401);
    echo json_encode(['error' => 'Admin authorization required.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $conn->query("
        SELECT c.id, c.name, c.slug, COUNT(p.id) AS product_count
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        GROUP BY c.id, c.name, c.slug
        ORDER BY c.name ASC
    ");
    $categories = [];
    while ($row = $result->fetch_assoc()) $categories[] = $row;
    echo json_encode(['categories' => $categories]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $body['action'] ?? '';

    if ($action === 'add') {
        $name = trim($body['name'] ?? '');
        $slug = slugify_api_category($body['slug'] ?? $name);

        if ($name === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Category name is required.']);
            exit();
        }

        $stmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'Category slug already exists.']);
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->bind_param('ss', $name, $slug);
        $stmt->execute();
        echo json_encode(['message' => 'Category added successfully.']);
        exit();
    }

    if ($action === 'delete') {
        $categoryId = (int)($body['category_id'] ?? 0);
        if (!$categoryId) {
            http_response_code(400);
            echo json_encode(['error' => 'Category ID is required.']);
            exit();
        }
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param('i', $categoryId);
        $stmt->execute();
        echo json_encode(['message' => 'Category deleted successfully.']);
        exit();
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request.']);
