<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';

$rows = getDb()->query("SELECT id, username, email, password_hash FROM users")->fetchAll(PDO::FETCH_ASSOC);

render_header('v2', 'v2 — Fuite SQL');
?>
<div class="container">
    <h1>💀 Même scénario : la table <code>users</code> a fuité</h1>

    <div class="info">
        ✅ Cette fois l'attaquant ne voit que des <strong>hashes salés</strong>. Pour retrouver
        les mots de passe il doit faire du <strong>brute-force ou du dictionnaire</strong>,
        un hash à la fois (le sel empêche les rainbow tables et la mutualisation des calculs).
    </div>

    <h2>SELECT * FROM users</h2>
    <table>
        <tr><th>id</th><th>username</th><th>email</th><th>password_hash</th></tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><code><?= htmlspecialchars($r['username']) ?></code></td>
                <td><?= htmlspecialchars($r['email']) ?></td>
                <td><code style="font-size:.75rem"><?= htmlspecialchars($r['password_hash']) ?></code></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Ce qu'on retient</h2>
    <ul>
        <li>L'algorithme (<code>$2y$</code> = bcrypt, <code>$argon2id$</code> = argon2id) est lisible
            dans le préfixe — c'est intentionnel et ce n'est pas un secret.</li>
        <li>Le sel est unique par utilisateur : deux fois le même mot de passe → deux hashes différents.</li>
        <li>Mais : un mot de passe <em>faible</em> reste cassable → page suivante.</li>
    </ul>

    <div class="actions">
        <a class="button" style="background:#e67e22" href="/v2/crack.php">Tenter un crack par dictionnaire</a>
    </div>
</div>
<?php render_footer();
