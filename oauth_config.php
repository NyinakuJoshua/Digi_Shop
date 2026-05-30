<?php
// ═══════════════════════════════════════════════════════════
//  Digi Shop — OAuth Configuration
//  Path: /digishop/oauth_config.php
//
//  HOW TO GET YOUR CREDENTIALS:
//  ─────────────────────────────
//  GOOGLE:
//    1. Go to https://console.cloud.google.com
//    2. Create a project → APIs & Services → Credentials
//    3. Create OAuth 2.0 Client ID (Web application)
//    4. Add Authorized redirect URI:
//       http://localhost/digishop/social_auth.php?provider=google
//
//  FACEBOOK:
//    1. Go to https://developers.facebook.com
//    2. Create App → Facebook Login → Settings
//    3. Add Valid OAuth Redirect URI:
//       http://localhost/digishop/social_auth.php?provider=facebook
//
//  GITHUB:
//    1. Go to https://github.com/settings/developers
//    2. New OAuth App
//    3. Callback URL:
//       http://localhost/digishop/social_auth.php?provider=github
//
//  APPLE:
//    Apple Sign In requires a paid Apple Developer account ($99/yr)
//    and HTTPS. For school project, leave as mock or skip.
// ═══════════════════════════════════════════════════════════

define('APP_URL', 'http://localhost/digishop');  // ← Change this for production

// ── GOOGLE ───────────────────────────────────────────────
define('GOOGLE_CLIENT_ID',     'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI',  APP_URL . '/social_auth.php?provider=google');

// ── FACEBOOK ─────────────────────────────────────────────
define('FACEBOOK_APP_ID',      'YOUR_FACEBOOK_APP_ID');
define('FACEBOOK_APP_SECRET',  'YOUR_FACEBOOK_APP_SECRET');
define('FACEBOOK_REDIRECT_URI',APP_URL . '/social_auth.php?provider=facebook');

// ── GITHUB ───────────────────────────────────────────────
define('GITHUB_CLIENT_ID',     'YOUR_GITHUB_CLIENT_ID');
define('GITHUB_CLIENT_SECRET', 'YOUR_GITHUB_CLIENT_SECRET');
define('GITHUB_REDIRECT_URI',  APP_URL . '/social_auth.php?provider=github');

// ── APPLE (requires HTTPS + Apple Developer account) ─────
define('APPLE_CLIENT_ID',      'YOUR_APPLE_SERVICE_ID');       // e.g. com.yourapp.service
define('APPLE_TEAM_ID',        'YOUR_APPLE_TEAM_ID');
define('APPLE_KEY_ID',         'YOUR_APPLE_KEY_ID');
define('APPLE_PRIVATE_KEY',    '');  // Paste your .p8 key content here
define('APPLE_REDIRECT_URI',   APP_URL . '/social_auth.php?provider=apple');
?>
