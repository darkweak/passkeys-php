<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v4');

if (!isset($_SESSION['user'])) {
    header('Location: /v4/login.php');
    exit;
}

$user = $_SESSION['user'];

$stmt = getDb()->prepare("SELECT credential_id, created_at FROM webauthn_credentials WHERE user_id = :uid ORDER BY created_at DESC");
$stmt->execute([':uid' => $user['id']]);
$credentials = $stmt->fetchAll(PDO::FETCH_ASSOC);

render_header('v4', 'v4 — Dashboard');
?>
<div class="container">
    <h1>Bienvenue <?= htmlspecialchars($user['username']) ?> 👋</h1>
    <p class="muted">Authentification : <strong>WebAuthn / Passkey (démo 4)</strong></p>

    <h2>Passkeys enregistrées (<?= count($credentials) ?>)</h2>
    <?php if (empty($credentials)): ?>
        <p>Aucune passkey enregistrée pour ce compte.</p>
    <?php else: ?>
        <table>
            <tr><th>Credential ID (tronqué)</th><th>Créée le</th></tr>
            <?php foreach ($credentials as $c): ?>
                <tr>
                    <td><code><?= htmlspecialchars(substr($c['credential_id'], 0, 32)) ?>…</code></td>
                    <td><?= htmlspecialchars($c['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <div class="actions">
        <a class="button" href="http://phishing.localhost/v4/phishing.php">⚠️ Tester depuis le faux site</a>
        <a class="button" href="/v4/logout.php">Logout</a>
    </div>
</div>
<?php render_footer();
