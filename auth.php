<?php
// ─────────────────────────────────────────────
//  Digi Shop API — Auth
//  Path: /digishop/api/auth.php
// ─────────────────────────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once '../admin/includes/db.php';
require_once '../admin/includes/settings.php';

// ── JWT helpers (simple HMAC-based) ──────────
define('JWT_SECRET', 'digishop_secret_key_change_in_production');

function jwt_encode(array $payload): string {
    $header  = base64_encode(json_encode(['alg'=>'HS256','typ'=>'JWT']));
    $payload = base64_encode(json_encode($payload));
    $sig     = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    return "$header.$payload.$sig";
}

function jwt_decode(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$header, $payload, $sig] = $parts;
    $expected = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));
    if (!hash_equals($expected, $sig)) return null;
    $data = json_decode(base64_decode($payload), true);
    if (isset($data['exp']) && $data['exp'] < time()) return null;
    return $data;
}

function get_auth_user($conn): ?array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s+(.+)/', $header, $m)) return null;
    $payload = jwt_decode($m[1]);
    if (!$payload || !isset($payload['user_id'])) return null;
    $id = (int)$payload['user_id'];
    return $conn->query("SELECT id, name, email, role, status FROM users WHERE id=$id")->fetch_assoc();
}

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? ($_GET['action'] ?? '');

// ── GET ME ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'me') {
    $user = get_auth_user($conn);
    if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit(); }
    echo json_encode(['user' => $user]);
    exit();
}

// ── POST ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // LOGIN
    if ($action === 'login') {
        $email    = trim($body['email']    ?? '');
        $password = trim($body['password'] ?? '');

        if (!$email || !$password) {
            http_response_code(400);
            echo json_encode(['error' => 'Email and password are required.']);
            exit();
        }

        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user)                               { http_response_code(401); echo json_encode(['error' => 'No account found with that email.']); exit(); }
        if ($user['status'] === 'banned')         { http_response_code(403); echo json_encode(['error' => 'Your account has been suspended.']);  exit(); }
        if (!password_verify($password, $user['password'])) { http_response_code(401); echo json_encode(['error' => 'Incorrect password.']); exit(); }

        $token = jwt_encode(['user_id' => $user['id'], 'role' => $user['role'], 'exp' => time() + (60 * 60 * 24 * 30)]);
        unset($user['password']);
        echo json_encode(['user' => $user, 'token' => $token]);
        exit();
    }

    // REGISTER
    if ($action === 'register') {
        $name     = trim($body['name']     ?? '');
        $email    = trim($body['email']    ?? '');
        $password = trim($body['password'] ?? '');

        if (!$name || !$email || !$password)       { http_response_code(400); echo json_encode(['error' => 'All fields are required.']); exit(); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { http_response_code(400); echo json_encode(['error' => 'Invalid email address.']); exit(); }
        if (strlen($password) < 6)                 { http_response_code(400); echo json_encode(['error' => 'Password must be at least 6 characters.']); exit(); }

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) { http_response_code(409); echo json_encode(['error' => 'An account with that email already exists.']); exit(); }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
        $stmt->bind_param('sss', $name, $email, $hash);
        $stmt->execute();
        $new_id = $conn->insert_id;

        $token = jwt_encode(['user_id' => $new_id, 'role' => 'customer', 'exp' => time() + (60 * 60 * 24 * 30)]);
        echo json_encode(['user' => ['id'=>$new_id,'name'=>$name,'email'=>$email,'role'=>'customer'], 'token' => $token]);
        exit();
    }

    if ($action === 'change_password') {
        $user = get_auth_user($conn);
        if (!$user) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit(); }

        $currentPassword = trim($body['current_password'] ?? '');
        $newPassword = trim($body['new_password'] ?? '');
        $confirmPassword = trim($body['confirm_password'] ?? '');

        if (!$currentPassword || !$newPassword || !$confirmPassword) {
            http_response_code(400);
            echo json_encode(['error' => 'All password fields are required.']);
            exit();
        }
        if (strlen($newPassword) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'New password must be at least 6 characters.']);
            exit();
        }
        if ($newPassword !== $confirmPassword) {
            http_response_code(400);
            echo json_encode(['error' => 'Passwords do not match.']);
            exit();
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $dbUser = $stmt->get_result()->fetch_assoc();

        if (!$dbUser || !password_verify($currentPassword, $dbUser['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Current password is incorrect.']);
            exit();
        }

        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param('si', $hash, $user['id']);
        $stmt->execute();

        echo json_encode(['message' => 'Password updated successfully.']);
        exit();
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request.']);
?>
