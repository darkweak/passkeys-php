<?php
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v3');

if (!isset($_SESSION['user'])) {
    header('Location: /v3/login.php');
    exit;
}

$authUrl       = $_SESSION['oauth2auth_url']      ?? '';
$state         = $_SESSION['oauth2state']         ?? '';
$pkceVerifier  = $_SESSION['oauth2pkce']          ?? '';
$pkceChallenge = $pkceVerifier !== ''
    ? rtrim(strtr(base64_encode(hash('sha256', $pkceVerifier, true)), '+/', '-_'), '=')
    : '';
$authCode      = $_SESSION['oauth2auth_code']     ?? '';
$accessToken   = $_SESSION['oauth2_access_token'] ?? '';
$idToken       = $_SESSION['oauth2_id_token']     ?? '';
$refreshToken  = $_SESSION['oauth2_refresh_token'] ?? '';
$expires       = $_SESSION['oauth2_expires']      ?? null;

$idHeader = $idToken ? decodeJwtHeader($idToken) : [];
$idClaims = $idToken ? decodeJwtClaims($idToken) : [];
$atHeader = $accessToken ? decodeJwtHeader($accessToken) : [];
$atClaims = $accessToken ? decodeJwtClaims($accessToken) : [];

// Découpage de l'URL d'autorisation pour l'afficher proprement
$authUrlParts = [];
if ($authUrl !== '') {
    $parsed = parse_url($authUrl);
    parse_str($parsed['query'] ?? '', $authUrlParts);
}

render_header('v3', 'v3 — Inspect OIDC');
?>
<div class="container">
    <h1>🔍 Inspection du flow OIDC + PKCE</h1>

    <div class="info">
        L'utilisateur a été authentifié par Keycloak. L'application n'a jamais vu son mot de passe.
        Voici ce qui s'est échangé.
    </div>

    <h2>1. Requête d'autorisation (browser → Keycloak)</h2>
    <p class="muted">URL de redirection construite par <code>league/oauth2-client</code> :</p>
    <pre><?= htmlspecialchars($authUrl) ?></pre>
    <table>
        <tr><th>response_type</th><td><code><?= htmlspecialchars($authUrlParts['response_type'] ?? '') ?></code></td></tr>
        <tr><th>client_id</th><td><code><?= htmlspecialchars($authUrlParts['client_id'] ?? '') ?></code></td></tr>
        <tr><th>redirect_uri</th><td><code><?= htmlspecialchars($authUrlParts['redirect_uri'] ?? '') ?></code></td></tr>
        <tr><th>scope</th><td><code><?= htmlspecialchars($authUrlParts['scope'] ?? '') ?></code></td></tr>
        <tr><th>state</th><td><code><?= htmlspecialchars($authUrlParts['state'] ?? '') ?></code> <span class="muted">(anti-CSRF)</span></td></tr>
        <tr><th>code_challenge</th><td><code><?= htmlspecialchars($authUrlParts['code_challenge'] ?? '') ?></code></td></tr>
        <tr><th>code_challenge_method</th><td><code><?= htmlspecialchars($authUrlParts['code_challenge_method'] ?? '') ?></code></td></tr>
    </table>

    <h2>2. PKCE — verifier (jamais envoyé en GET)</h2>
    <p class="muted">Le verifier reste côté client. Seul son SHA-256 (challenge) est envoyé en clair.</p>
    <table>
        <tr><th>code_verifier</th><td><code><?= htmlspecialchars($pkceVerifier) ?></code></td></tr>
        <tr><th>code_challenge (SHA-256)</th><td><code><?= htmlspecialchars($pkceChallenge) ?></code></td></tr>
    </table>

    <h2>3. Autorisation reçue de Keycloak (?code=…)</h2>
    <table>
        <tr><th>code</th><td><code><?= htmlspecialchars($authCode) ?></code> <span class="muted">(usage unique, courte durée)</span></td></tr>
        <tr><th>state</th><td><code><?= htmlspecialchars($state) ?></code> <span class="muted">(vérifié == celui envoyé)</span></td></tr>
    </table>

    <h2>4. Échange code → tokens (PHP → Keycloak)</h2>
    <p class="muted">Échange <code>POST /token</code> avec le code, le verifier PKCE, et le secret client (confidential client ici).</p>

    <h3>Access token (JWT)</h3>
    <pre><?= htmlspecialchars($accessToken) ?></pre>
    <h3>Access token — header</h3>
    <pre><?= htmlspecialchars(json_encode($atHeader, JSON_PRETTY_PRINT)) ?></pre>
    <h3>Access token — claims</h3>
    <pre><?= htmlspecialchars(json_encode($atClaims, JSON_PRETTY_PRINT)) ?></pre>

    <h3>ID token (JWT)</h3>
    <pre><?= htmlspecialchars($idToken) ?></pre>
    <h3>ID token — header</h3>
    <pre><?= htmlspecialchars(json_encode($idHeader, JSON_PRETTY_PRINT)) ?></pre>
    <h3>ID token — claims</h3>
    <pre><?= htmlspecialchars(json_encode($idClaims, JSON_PRETTY_PRINT)) ?></pre>

    <h3>Refresh token</h3>
    <pre><?= htmlspecialchars($refreshToken) ?></pre>
    <p class="muted">Expiration access token : <?= $expires ? date('Y-m-d H:i:s', $expires) : '—' ?></p>

    <h2>Avantages</h2>
    <ul>
        <li>L'application ne voit jamais le mot de passe.</li>
        <li>L'IdP gère MFA, fédération, politique de mots de passe, révocation centralisée.</li>
        <li>SSO : se connecter une fois → accès à toutes les apps fédérées.</li>
        <li>Les tokens sont scopés et expirent.</li>
    </ul>
    <h2>Inconvénients / pièges</h2>
    <ul>
        <li>Complexité accrue : gestion des sessions IdP, refresh, logout (RP-initiated logout).</li>
        <li>Dépendance à l'IdP : si Keycloak est down, plus personne ne se connecte.</li>
        <li>Confusion fréquente : <strong>access token ≠ ID token</strong>, scopes vs claims.</li>
        <li>⚠️ Phishing reste possible : un utilisateur peut taper son mdp Keycloak sur un faux Keycloak.</li>
    </ul>

    <div class="actions">
        <a class="button" href="/v4/login.php">Voir la démo 4 (Passkeys)</a>
    </div>
</div>
<?php render_footer();
