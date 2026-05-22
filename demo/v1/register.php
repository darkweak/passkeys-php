<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';

start_session('v1');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        $error = 'Tous les champs sont requis.';
    } else {
        try {
            // ⚠️ ANTI-PATTERN : on stocke la valeur telle quelle
            $stmt = getDb()->prepare(
                "INSERT INTO users (username, email, password_plain, password_hash)
                 VALUES (:u, :e, :pp, '')"
            );
            $stmt->execute([':u' => $username, ':e' => $email, ':pp' => $password]);
            $success = 'Compte créé. Vous pouvez maintenant vous connecter.';
        } catch (PDOException $e) {
            $error = 'Username ou email déjà pris.';
        }
    }
}

render_header('v1', 'v1 — Register');
?>
<div class="container">
    <h1>Démo 1 — Inscription</h1>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="post">
        <label>Username<input type="text" name="username" required></label>
        <label>Email<input type="email" name="email" required></label>
        <label>Mot de passe<input type="password" name="password" required></label>
        <button type="submit">S'inscrire</button>
    </form>

    <div class="actions">
        <a class="button" href="/v1/login.php">Login</a>
    </div>
</div>
<?php render_footer();
