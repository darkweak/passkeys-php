<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/auth.php';

start_session('v2');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = findUserByUsername($username);

    if ($user && getPasswordHasher()->verify($user['password_hash'], $password)) {
        $_SESSION['user'] = ['id' => $user['id'], 'username' => $user['username'], 'email' => $user['email']];
        header('Location: /v2/dashboard.php');
        exit;
    }
    $error = 'Identifiants invalides.';
}

render_header('v2', 'v2 — Login (bcrypt)');
?>
<div class="container">
    <h1>Démo 2 — Login avec hashing</h1>
    <div class="info">
        ✅ Mots de passe hashés via <code>symfony/password-hasher</code> (algo <code>auto</code> →
        argon2id si dispo, sinon bcrypt). Le hash est <strong>salé</strong> et <strong>coûteux</strong>
        à calculer pour ralentir le brute-force.
    </div>

    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post">
        <label>Username<input type="text" name="username" required autofocus></label>
        <label>Mot de passe<input type="password" name="password" required></label>
        <button type="submit">Se connecter</button>
    </form>

    <div class="actions">
        <a class="button" href="/v2/register.php">Créer un compte</a>
        <a class="button" style="background:#c0392b" href="/v2/leak.php">Voir la fuite SQL (hashes)</a>
        <a class="button" style="background:#e67e22" href="/v2/crack.php">Tenter un crack</a>
    </div>
</div>
<?php render_footer();
