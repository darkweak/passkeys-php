<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';

start_session('v1');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // ⚠️ ANTI-PATTERN : comparaison directe sur la colonne plaintext
    $stmt = getDb()->prepare("SELECT * FROM users WHERE username = :u AND password_plain = :p");
    $stmt->execute([':u' => $username, ':p' => $password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['user'] = ['id' => $user['id'], 'username' => $user['username'], 'email' => $user['email']];
        header('Location: /v1/dashboard.php');
        exit;
    }
    $error = 'Identifiants invalides.';
}

render_header('v1', 'v1 — Login (plaintext)');
?>
<div class="container">
    <h1>Démo 1 — Login (plaintext)</h1>
    <div class="warning">
        ⚠️ Cette démo stocke les mots de passe en clair en base. Il s'agit d'un anti-pattern.
        À utiliser uniquement pour illustrer la fuite ci-dessous.
    </div>

    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post">
        <label>Username<input type="text" name="username" required autofocus></label>
        <label>Mot de passe<input type="password" name="password" required></label>
        <button type="submit">Se connecter</button>
    </form>

    <div class="actions">
        <a class="button" href="/v1/register.php">Créer un compte</a>
        <a class="button" href="/v1/forgot.php">Mot de passe oublié</a>
        <a class="button" style="background:#c0392b" href="/v1/leak.php">⚠️ Voir la fuite SQL</a>
    </div>
</div>
<?php render_footer();
