<?php
require_once __DIR__ . '/../lib/layout.php';
start_session('v2');

if (!isset($_SESSION['user'])) {
    header('Location: /v2/login.php');
    exit;
}

$user = $_SESSION['user'];

render_header('v2', 'v2 — Dashboard');
?>
<div class="container">
    <h1>Bienvenue <?= htmlspecialchars($user['username']) ?> 👋</h1>
    <p>Email : <?= htmlspecialchars($user['email']) ?></p>
    <p class="muted">Authentification : <strong>username + mot de passe hashé (démo 2)</strong></p>

    <div class="actions">
        <a class="button" href="/v2/logout.php">Logout</a>
        <a class="button" href="/v4/register.php">Ajouter une passkey à ce compte (démo 4)</a>
    </div>
</div>
<?php render_footer();
