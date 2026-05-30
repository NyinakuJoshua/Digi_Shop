<?php
// ═══════════════════════════════════════════════════════════
//  Digi Shop — Social Auth Handler (OAuth 2.0)
//  Path: /digishop/social_auth.php
// ═══════════════════════════════════════════════════════════
session_start();
require_once 'admin/includes/db.php';
require_once 'oauth_config.php';

$provider = $_GET['provider'] ?? '';
$code     = $_GET['code']     ?? '';
$error    = $_GET['error']    ?? '';

if ($error) {
    header('Location: login.php?social_error=' . urlencode('Login was cancelled or failed. Please try again.'));
    exit();
}

// ── Helper: make HTTP request ─────────────────
function http_post(string $url, array $data): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_SSL_VERIFYPEER => false, // For localhost dev only
        CURLOPT_TIMEOUT        => 10,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ?: '';
}

function http_get(string $url, string $token = '', string $accept = 'application/json'): string {
    $ch = curl_init($url);
    $headers = ['Accept: ' . $accept];
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERAGENT      => 'DigiShop/1.0',
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ?: '';
}

// ── Find or create social user ────────────────
function loginOrCreateUser($conn, string $email, string $name, string $provider, string $provider_id): bool {
    if (!$email) return false;

    // Does user already exist?
    $stmt = $conn->prepare("SELECT id, name, role, status FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        if ($user['status'] === 'banned') return false;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['email']   = $email;
        $_SESSION['role']    = $user['role'];
    } else {
        // Create new account (no password needed for social login)
        $safe_name  = $conn->real_escape_string($name ?: explode('@', $email)[0]);
        $safe_email = $conn->real_escape_string($email);
        $safe_prov  = $conn->real_escape_string($provider);
        $safe_pid   = $conn->real_escape_string($provider_id);

        // Add social_provider columns if they don't exist yet
        $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS social_provider VARCHAR(30) DEFAULT NULL");
        $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS social_id VARCHAR(255) DEFAULT NULL");

        $conn->query("INSERT INTO users (name, email, password, role, social_provider, social_id)
            VALUES ('$safe_name', '$safe_email', '', 'customer', '$safe_prov', '$safe_pid')");

        $new_id = $conn->insert_id;
        $_SESSION['user_id'] = $new_id;
        $_SESSION['name']    = $name ?: explode('@', $email)[0];
        $_SESSION['email']   = $email;
        $_SESSION['role']    = 'customer';
    }
    return true;
}

// ══════════════════════════════════════════════
//  STEP 1: Redirect to provider (no code yet)
// ══════════════════════════════════════════════
if (!$code && $provider) {
    // Generate CSRF state token
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));

    switch ($provider) {

        case 'google':
            $params = http_build_query([
                'client_id'     => GOOGLE_CLIENT_ID,
                'redirect_uri'  => GOOGLE_REDIRECT_URI,
                'response_type' => 'code',
                'scope'         => 'openid email profile',
                'state'         => $_SESSION['oauth_state'],
                'access_type'   => 'online',
                'prompt'        => 'select_account',
            ]);
            header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
            exit();

        case 'facebook':
            $params = http_build_query([
                'client_id'     => FACEBOOK_APP_ID,
                'redirect_uri'  => FACEBOOK_REDIRECT_URI,
                'scope'         => 'email,public_profile',
                'state'         => $_SESSION['oauth_state'],
                'response_type' => 'code',
            ]);
            header('Location: https://www.facebook.com/v18.0/dialog/oauth?' . $params);
            exit();

        case 'github':
            $params = http_build_query([
                'client_id'    => GITHUB_CLIENT_ID,
                'redirect_uri' => GITHUB_REDIRECT_URI,
                'scope'        => 'user:email',
                'state'        => $_SESSION['oauth_state'],
            ]);
            header('Location: https://github.com/login/oauth/authorize?' . $params);
            exit();

        case 'apple':
            $params = http_build_query([
                'client_id'     => APPLE_CLIENT_ID,
                'redirect_uri'  => APPLE_REDIRECT_URI,
                'response_type' => 'code id_token',
                'scope'         => 'name email',
                'response_mode' => 'form_post',
                'state'         => $_SESSION['oauth_state'],
            ]);
            header('Location: https://appleid.apple.com/auth/authorize?' . $params);
            exit();

        default:
            header('Location: login.php');
            exit();
    }
}

// ══════════════════════════════════════════════
//  STEP 2: Handle callback (code returned)
// ══════════════════════════════════════════════
if ($code && $provider) {

    // Validate CSRF state
    $state = $_GET['state'] ?? $_POST['state'] ?? '';
    if ($state !== ($_SESSION['oauth_state'] ?? '')) {
        header('Location: login.php?social_error=' . urlencode('Invalid state. Please try again.'));
        exit();
    }
    unset($_SESSION['oauth_state']);

    $social_email = '';
    $social_name  = '';
    $social_id    = '';

    switch ($provider) {

        // ── GOOGLE ───────────────────────────
        case 'google':
            $token_res = json_decode(http_post('https://oauth2.googleapis.com/token', [
                'code'          => $code,
                'client_id'     => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => GOOGLE_REDIRECT_URI,
                'grant_type'    => 'authorization_code',
            ]), true);

            if (empty($token_res['access_token'])) {
                header('Location: login.php?social_error=' . urlencode('Google login failed. Check your credentials.'));
                exit();
            }

            $user_info = json_decode(http_get('https://www.googleapis.com/oauth2/v3/userinfo', $token_res['access_token']), true);
            $social_email = $user_info['email']   ?? '';
            $social_name  = $user_info['name']    ?? '';
            $social_id    = $user_info['sub']      ?? '';
            break;

        // ── FACEBOOK ─────────────────────────
        case 'facebook':
            $token_res = json_decode(http_get(
                'https://graph.facebook.com/v18.0/oauth/access_token?' . http_build_query([
                    'client_id'     => FACEBOOK_APP_ID,
                    'client_secret' => FACEBOOK_APP_SECRET,
                    'redirect_uri'  => FACEBOOK_REDIRECT_URI,
                    'code'          => $code,
                ])
            ), true);

            if (empty($token_res['access_token'])) {
                header('Location: login.php?social_error=' . urlencode('Facebook login failed.'));
                exit();
            }

            $user_info = json_decode(http_get(
                'https://graph.facebook.com/me?fields=id,name,email&access_token=' . $token_res['access_token']
            ), true);
            $social_email = $user_info['email'] ?? '';
            $social_name  = $user_info['name']  ?? '';
            $social_id    = $user_info['id']     ?? '';
            break;

        // ── GITHUB ───────────────────────────
        case 'github':
            $token_res = http_post('https://github.com/login/oauth/access_token', [
                'client_id'     => GITHUB_CLIENT_ID,
                'client_secret' => GITHUB_CLIENT_SECRET,
                'code'          => $code,
                'redirect_uri'  => GITHUB_REDIRECT_URI,
            ]);
            parse_str($token_res, $token_data);
            $access_token = $token_data['access_token'] ?? '';

            if (!$access_token) {
                header('Location: login.php?social_error=' . urlencode('GitHub login failed.'));
                exit();
            }

            $user_info = json_decode(http_get('https://api.github.com/user', $access_token), true);
            $social_name  = $user_info['name'] ?? $user_info['login'] ?? '';
            $social_id    = (string)($user_info['id'] ?? '');

            // GitHub may hide email — fetch separately
            if (empty($user_info['email'])) {
                $emails = json_decode(http_get('https://api.github.com/user/emails', $access_token), true);
                foreach ((array)$emails as $e) {
                    if (!empty($e['primary']) && !empty($e['verified'])) {
                        $social_email = $e['email'];
                        break;
                    }
                }
            } else {
                $social_email = $user_info['email'];
            }
            break;

        // ── APPLE ────────────────────────────
        case 'apple':
            // Apple sends user info only on FIRST login via POST
            $id_token = $_POST['id_token'] ?? '';
            if ($id_token) {
                // Decode JWT payload (base64) — no signature verification for demo
                $parts   = explode('.', $id_token);
                $payload = json_decode(base64_decode(strtr($parts[1] ?? '', '-_', '+/')), true);
                $social_email = $payload['email'] ?? '';
                $social_id    = $payload['sub']   ?? '';
            }
            // Apple sends name only on very first auth
            $user_json = $_POST['user'] ?? '';
            if ($user_json) {
                $user_data   = json_decode($user_json, true);
                $social_name = trim(($user_data['name']['firstName'] ?? '') . ' ' . ($user_data['name']['lastName'] ?? ''));
            }
            break;
    }

    // ── Log user in or create account ────────
    if (!$social_email) {
        header('Location: login.php?social_error=' . urlencode('Could not retrieve your email from ' . ucfirst($provider) . '. Please use email/password login.'));
        exit();
    }

    if (loginOrCreateUser($conn, $social_email, $social_name, $provider, $social_id)) {
        $dest = ($_SESSION['role'] === 'admin') ? 'admin/index.php' : 'index.php';
        header('Location: ' . $dest);
    } else {
        header('Location: login.php?social_error=' . urlencode('Your account has been suspended.'));
    }
    exit();
}

// Fallback
header('Location: login.php');
exit();
?>
