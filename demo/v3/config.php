<?php

require_once __DIR__ . '/../vendor/autoload.php';

use League\OAuth2\Client\Provider\GenericProvider;

// URL côté navigateur (browser → Keycloak directement)
const KC_PUBLIC = 'http://localhost:8080/realms/demo';
// URL côté serveur (PHP → Keycloak via le réseau Docker)
const KC_INTERNAL = 'http://keycloak:8080/realms/demo';

const REDIRECT_URI = 'http://localhost/v3/callback.php';
const POST_LOGOUT_URI = 'http://localhost/v3/login.php';

const KC_CLIENT_ID = 'php-app';
const KC_CLIENT_SECRET = 'php-app-secret';

function getOAuth2Provider(): GenericProvider
{
    return new GenericProvider([
        'clientId'                => KC_CLIENT_ID,
        'clientSecret'            => KC_CLIENT_SECRET,
        'redirectUri'             => REDIRECT_URI,
        'urlAuthorize'            => KC_PUBLIC . '/protocol/openid-connect/auth',
        'urlAccessToken'          => KC_INTERNAL . '/protocol/openid-connect/token',
        'urlResourceOwnerDetails' => KC_INTERNAL . '/protocol/openid-connect/userinfo',
        'pkceMethod'              => 'S256',
    ]);
}

function decodeJwtClaims(string $jwt): array
{
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        return [];
    }
    $payload = base64_decode(strtr($parts[1], '-_', '+/'));
    return json_decode($payload, true) ?: [];
}

function decodeJwtHeader(string $jwt): array
{
    $parts = explode('.', $jwt);
    if (count($parts) < 1) {
        return [];
    }
    $header = base64_decode(strtr($parts[0], '-_', '+/'));
    return json_decode($header, true) ?: [];
}
