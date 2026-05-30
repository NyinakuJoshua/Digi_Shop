<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once '../admin/includes/settings.php';

define('JWT_SECRET', 'digishop_secret_key_change_in_production');

function jwt_decode_settings(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$header, $payload, $sig] = $parts;
    $expected = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    if (!hash_equals($expected, $sig)) return null;
    $data = json_decode(base64_decode($payload), true);
    if (isset($data['exp']) && $data['exp'] < time()) return null;
    return $data;
}

function get_api_admin_user(mysqli $conn): ?array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s+(.+)/', $header, $m)) return null;
    $payload = jwt_decode_settings($m[1]);
    if (!$payload || !isset($payload['user_id'])) return null;
    $id = (int)$payload['user_id'];
    $user = $conn->query("SELECT id, name, email, role, status FROM users WHERE id = $id")->fetch_assoc();
    if (!$user || $user['role'] !== 'admin' || $user['status'] !== 'active') return null;
    return $user;
}

$user = get_api_admin_user($conn);
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Admin authorization required.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['settings' => get_admin_settings($conn)]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $result = save_admin_settings($conn, $body, (int)$user['id']);
    if (!$result['ok']) {
        http_response_code(400);
        echo json_encode(['error' => $result['error']]);
        exit();
    }

    echo json_encode(['message' => 'Settings saved successfully.', 'settings' => $result['settings']]);
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);
