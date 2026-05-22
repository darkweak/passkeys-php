<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        $error = 'Tous les champs sont requis.';
    } elseif (strlen($password) < 8) {
        $error = 'Mot de passe trop court (8 caractères minimum).';
    } else {
        try {
            $stmt = getDb()->prepare(
                "INSERT INTO users (username, email, password_plain, password_hash)
                 VALUES (:u, :e, '', :ph)"
            );
            $stmt->execute([
                ':u'  => $username,
                ':e'  => $email,
                ':ph' => getPasswordHasher()->hash($password),
            ]);
            $success = 'Compte créé. Vous pouvez maintenant vous connecter.';
        } catch (PDOException $e) {
            $error = 'Username ou email déjà pris.';
        }
    }
}

render_header('v2', 'v2 — Register');
?>
<div class="container">
    <h1>Démo 2 — Inscription</h1>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="post">
        <label>Username<input type="text" name="username" required></label>
        <label>Email<input type="email" name="email" required></label>
        <label>Mot de passe (8+ caractères)<input type="password" name="password" required></label>
        <button type="submit">S'inscrire</button>
    </form>

    <div class="actions">
        <a class="button" href="/v2/login.php">Login</a>
    </div>
</div>
<?php render_footer();
