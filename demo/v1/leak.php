<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';

$rows = getDb()->query("SELECT id, username, email, password_plain FROM users")->fetchAll(PDO::FETCH_ASSOC);

render_header('v1', 'v1 — Fuite SQL');
?>
<div class="container">
    <h1>💀 Scénario : un attaquant a dumpé votre table <code>users</code></h1>

    <div class="error">
        Tous les mots de passe sont visibles <strong>en clair</strong>.
        <br>L'attaquant a maintenant aussi des comptes Gmail / banque / etc. de vos utilisateurs
        (la majorité des gens réutilisent leur mot de passe).
    </div>

    <h2>SELECT * FROM users</h2>
    <table>
        <tr><th>id</th><th>username</th><th>email</th><th>password_plain</th></tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><code><?= htmlspecialchars($r['username']) ?></code></td>
                <td><?= htmlspecialchars($r['email']) ?></td>
                <td><code style="color:#c0392b"><?= htmlspecialchars($r['password_plain']) ?></code></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Ce qu'on retient</h2>
    <ul>
        <li>Une simple injection SQL, un backup mal protégé, un dump leaké → 100% des comptes compromis.</li>
        <li>Aggravé par la <strong>réutilisation de mots de passe</strong> sur d'autres sites.</li>
        <li>Souvent corrélé : envoyer le mot de passe par email (page <a href="/v1/forgot.php">forgot.php</a>) est le symptôme.</li>
    </ul>

    <h3>À retenir</h3>
    <p>Ne stockez <strong>jamais</strong> un mot de passe en clair, même temporairement. Passez à la démo 2.</p>

    <div class="actions">
        <a class="button" href="/v2/login.php">Voir la démo 2 (bcrypt)</a>
    </div>
</div>
<?php render_footer();
