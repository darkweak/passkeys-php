<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v3');

if (isset($_SESSION['user']) && empty($_GET['force'])) {
    header('Location: /v3/dashboard.php');
    exit;
}

if (isset($_GET['go'])) {
    $provider = getOAuth2Provider();

    $authorizationUrl = $provider->getAuthorizationUrl([
        'scope' => 'openid email profile',
    ]);

    // On capture les éléments du flow pour la page inspect.php
    $_SESSION['oauth2state']      = $provider->getState();
    $_SESSION['oauth2pkce']       = $provider->getPkceCode();
    $_SESSION['oauth2auth_url']   = $authorizationUrl;

    header('Location: ' . $authorizationUrl);
    exit;
}

$error = $_GET['error'] ?? '';

render_header('v3', 'v3 — OIDC');
?>
<div class="container">
    <h1>Démo 3 — OIDC / OAuth2 (Keycloak)</h1>
    <div class="info">
        ✅ L'authentification est <strong>déléguée à un IdP</strong> (Keycloak ici).
        L'application n'a plus jamais le mot de passe en main. PKCE est activé (<code>S256</code>)
        pour protéger l'échange du code, même sans secret client (pour les SPA / mobiles).
    </div>

    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <p class="muted">Comptes Keycloak (mêmes mots de passe que les démos 1/2) :
        <code>alice</code>, <code>bob</code>, <code>carol</code>.</p>

    <div class="actions">
        <a class="button" href="/v3/login.php?go=1">Se connecter via Keycloak</a>
        <a class="button" href="http://localhost:8080/admin" target="_blank" style="background:#16a085">Console admin Keycloak (admin/admin)</a>
    </div>
</div>
<?php render_footer();
