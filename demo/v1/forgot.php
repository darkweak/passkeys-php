<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';

$error = '';
$leakedPassword = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $user = findUserByEmail($email);
    if ($user) {
        // ⚠️ ANTI-PATTERN : on est capable de RENVOYER le mot de passe en clair.
        // Si vous pouvez le faire, c'est qu'il est mal stocké.
        $leakedPassword = $user['password_plain'];
    } else {
        $error = "Aucun compte avec cet email.";
    }
}

render_header('v1', 'v1 — Mot de passe oublié');
?>
<div class="container">
    <h1>Démo 1 — Mot de passe oublié</h1>
    <div class="warning">
        ⚠️ Si une application peut vous <strong>renvoyer votre mot de passe par email</strong>,
        c'est qu'elle le stocke en clair (ou réversiblement). C'est un signal d'alarme immédiat.
    </div>

    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($leakedPassword !== null): ?>
        <div class="success">
            Votre mot de passe est : <strong><code><?= htmlspecialchars($leakedPassword) ?></code></strong>
        </div>
    <?php endif; ?>

    <form method="post">
        <label>Email<input type="email" name="email" required></label>
        <button type="submit">Récupérer mon mot de passe</button>
    </form>

    <div class="actions">
        <a class="button" href="/v1/login.php">Retour login</a>
    </div>
</div>
<?php render_footer();
