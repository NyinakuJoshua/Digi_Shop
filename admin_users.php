<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once 'auth.php';

$user = get_auth_user($conn);
if (!$user || $user['role'] !== 'admin' || $user['status'] !== 'active') {
    http_response_code(401);
    echo json_encode(['error' => 'Admin authorization required.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $role = trim($_GET['role'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $search = trim($_GET['q'] ?? '');

    $where = ['1=1'];
    if ($role) {
        $safeRole = $conn->real_escape_string($role);
        $where[] = "role = '$safeRole'";
    }
    if ($status) {
        $safeStatus = $conn->real_escape_string($status);
        $where[] = "status = '$safeStatus'";
    }
    if ($search) {
        $safeSearch = $conn->real_escape_string("%$search%");
        $where[] = "(name LIKE '$safeSearch' OR email LIKE '$safeSearch')";
    }
    $whereSql = implode(' AND ', $where);

    $result = $conn->query("SELECT id, name, email, role, status, created_at FROM users WHERE $whereSql ORDER BY created_at DESC");
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    echo json_encode(['users' => $users]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $body['action'] ?? '';
    $userId = (int)($body['user_id'] ?? 0);

    if (!$userId || !in_array($action, ['ban', 'activate'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request.']);
        exit();
    }

    $target = $conn->query("SELECT role FROM users WHERE id = $userId")->fetch_assoc();
    if (!$target) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found.']);
        exit();
    }
    if ($target['role'] === 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin accounts cannot be changed here.']);
        exit();
    }

    $newStatus = $action === 'ban' ? 'banned' : 'active';
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $newStatus, $userId);
    $stmt->execute();

    echo json_encode(['message' => $action === 'ban' ? 'User banned successfully.' : 'User activated successfully.']);
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);
