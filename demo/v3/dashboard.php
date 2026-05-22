<?php
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v3');

if (!isset($_SESSION['user'])) {
    header('Location: /v3/login.php');
    exit;
}

$user = $_SESSION['user'];
$claims = decodeJwtClaims($_SESSION['oauth2_id_token'] ?? '');

render_header('v3', 'v3 — Dashboard');
?>
<div class="container">
    <h1>Bienvenue <?= htmlspecialchars($user['username']) ?> 👋</h1>
    <p>Email : <?= htmlspecialchars($user['email']) ?></p>
    <p>Subject (sub) : <code><?= htmlspecialchars($user['sub']) ?></code></p>
    <p class="muted">Authentification : <strong>OIDC / Authorization Code Flow + PKCE (démo 3)</strong></p>

    <h2>Quelques claims de l'ID token</h2>
    <table>
        <?php foreach (['iss', 'aud', 'exp', 'iat', 'preferred_username', 'email', 'email_verified'] as $k): ?>
            <?php if (isset($claims[$k])): ?>
                <tr>
                    <th><?= $k ?></th>
                    <td><code><?= htmlspecialchars(is_array($claims[$k]) ? json_encode($claims[$k]) : (string)$claims[$k]) ?></code></td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </table>

    <div class="actions">
        <a class="button" href="/v3/inspect.php" style="background:#16a085">🔍 Inspecter le flow OIDC</a>
        <a class="button" href="/v3/logout.php">Logout</a>
    </div>
</div>
<?php render_footer();
