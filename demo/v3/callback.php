<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v3');

if (empty($_GET['code'])) {
    header('Location: /v3/login.php?error=missing_code');
    exit;
}

if (empty($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth2state'] ?? '')) {
    unset($_SESSION['oauth2state']);
    header('Location: /v3/login.php?error=invalid_state');
    exit;
}

$_SESSION['oauth2auth_code'] = $_GET['code'];

$provider = getOAuth2Provider();
$provider->setPkceCode($_SESSION['oauth2pkce'] ?? '');

try {
    $token = $provider->getAccessToken('authorization_code', [
        'code' => $_GET['code'],
    ]);

    $values = $token->getValues();

    $_SESSION['oauth2_access_token']  = $token->getToken();
    $_SESSION['oauth2_id_token']      = $values['id_token']      ?? '';
    $_SESSION['oauth2_refresh_token'] = $token->getRefreshToken() ?? '';
    $_SESSION['oauth2_expires']       = $token->getExpires();

    $claims = decodeJwtClaims($_SESSION['oauth2_id_token']);

    $sub      = $claims['sub']                 ?? '';
    $username = $claims['preferred_username']  ?? '';
    $email    = $claims['email']               ?? '';

    if ($sub === '' || $username === '') {
        throw new RuntimeException('ID token sans sub/preferred_username.');
    }

    $user = findOrCreateUserByOidcSub($sub, $username, $email);

    $_SESSION['user'] = [
        'id'       => $user['id'],
        'username' => $user['username'],
        'email'    => $user['email'],
        'sub'      => $sub,
    ];

    header('Location: /v3/dashboard.php');
    exit;
} catch (Throwable $e) {
    header('Location: /v3/login.php?error=' . urlencode($e->getMessage()));
    exit;
}
