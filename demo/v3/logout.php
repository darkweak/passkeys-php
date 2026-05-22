<?php
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v3');

$idToken = $_SESSION['oauth2_id_token'] ?? '';
$_SESSION = [];
session_destroy();

// RP-initiated logout (OIDC)
$logoutUrl = 'http://localhost:8080/realms/demo/protocol/openid-connect/logout?'
    . http_build_query([
        'client_id'                => KC_CLIENT_ID,
        'post_logout_redirect_uri' => POST_LOGOUT_URI,
        'id_token_hint'            => $idToken,
    ]);

header('Location: ' . $logoutUrl);
exit;
