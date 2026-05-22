<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/../v2/auth.php';
require_once __DIR__ . '/config.php';

start_session('v4');

if (isset($_GET['reset'])) {
    unset($_SESSION['pending_user']);
    header('Location: /v4/register.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = findUserByUsername($username);
    if ($user && getPasswordHasher()->verify($user['password_hash'], $password)) {
        // On stocke en session le user pour la cérémonie WebAuthn ci-après
        $_SESSION['pending_user'] = ['id' => (int)$user['id'], 'username' => $user['username']];
    } else {
        $error = 'Identifiants invalides.';
    }
}

$pending = $_SESSION['pending_user'] ?? null;

render_header('v4', 'v4 — Inscription d\'une passkey');
?>
<div class="container">
    <h1>Inscrire une passkey sur un compte</h1>

    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if (!$pending): ?>
        <div class="info">Confirmez d'abord vos identifiants (mêmes que pour la démo 2 — alice / bob / carol).</div>
        <form method="post">
            <label>Username<input type="text" name="username" required autofocus></label>
            <label>Mot de passe<input type="password" name="password" required></label>
            <button type="submit">Continuer</button>
        </form>
    <?php else: ?>
        <div class="success">Compte vérifié : <strong><?= htmlspecialchars($pending['username']) ?></strong></div>
        <p>Cliquez ci-dessous pour créer la passkey via votre authenticator (Touch ID / Windows Hello / clé YubiKey…).</p>

        <div id="error" class="error" hidden></div>
        <button onclick="registerForPending()">🔐 Créer la passkey</button>

        <p class="links"><a href="?reset=1">Recommencer avec un autre compte</a></p>

        <script src="/v4/app.js"></script>
    <?php endif; ?>
</div>
<?php render_footer();
