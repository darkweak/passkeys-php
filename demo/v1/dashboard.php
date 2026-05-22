<?php
require_once __DIR__ . '/../lib/layout.php';
start_session('v1');

if (!isset($_SESSION['user'])) {
    header('Location: /v1/login.php');
    exit;
}

$user = $_SESSION['user'];

render_header('v1', 'v1 — Dashboard');
?>
<div class="container">
    <h1>Bienvenue <?= htmlspecialchars($user['username']) ?> 👋</h1>
    <p>Email : <?= htmlspecialchars($user['email']) ?></p>
    <p class="muted">Authentification : <strong>username + mot de passe en clair (démo 1)</strong></p>

    <div class="actions">
        <a class="button" href="/v1/logout.php">Logout</a>
        <a class="button" style="background:#c0392b" href="/v1/leak.php">⚠️ Voir la fuite SQL</a>
    </div>
</div>
<?php render_footer();
