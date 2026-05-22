<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/auth.php';

set_time_limit(30);

const DICTIONARY = [
    '123456', '12345', '123456789', 'password', 'qwerty', 'azerty', '111111',
    '1234567', '12345678', '1234', '000000', '666666', '654321', 'iloveyou',
    'Password1!', 'Password!', 'Password123', 'Password123!', 'P@ssw0rd',
    'P@ssword1', 'admin123', 'root', 'toor', 'test', 'test123', 'guest',
];

$action = $_GET['action'] ?? '';
$results = [];

if ($action === 'crack') {
    $rows = getDb()->query("SELECT id, username, password_hash FROM users")->fetchAll(PDO::FETCH_ASSOC);
    $hasher = getPasswordHasher();

    foreach ($rows as $row) {
        $start = microtime(true);
        $cracked = null;
        $attempts = 0;
        foreach (DICTIONARY as $candidate) {
            $attempts++;
            if ($hasher->verify($row['password_hash'], $candidate)) {
                $cracked = $candidate;
                break;
            }
        }
        $results[] = [
            'username' => $row['username'],
            'cracked'  => $cracked,
            'attempts' => $attempts,
            'time_ms'  => (microtime(true) - $start) * 1000,
        ];
    }
}

render_header('v2', 'v2 — Démo de crack');
?>
<div class="container">
    <h1>🔨 Démo : brute-force par dictionnaire</h1>

    <div class="info">
        On prend les hashes de la <a href="/v2/leak.php">fuite</a> et on essaie chaque mot
        de passe d'un dictionnaire de <strong><?= count(DICTIONARY) ?></strong> entrées
        (top mots de passe les plus courants).
        <br><strong>bcrypt/argon2id ralentit</strong> chaque essai (≈ 10–100 ms),
        ce qui rend l'attaque coûteuse — mais pas impossible sur un mot de passe faible.
    </div>

    <?php if ($action !== 'crack'): ?>
        <div class="actions">
            <a class="button danger" href="/v2/crack.php?action=crack">Lancer l'attaque</a>
        </div>
    <?php else: ?>
        <h2>Résultats</h2>
        <table>
            <tr>
                <th>Utilisateur</th>
                <th>Statut</th>
                <th>Mot de passe trouvé</th>
                <th>Tentatives</th>
                <th>Temps</th>
            </tr>
            <?php foreach ($results as $r): ?>
                <tr>
                    <td><code><?= htmlspecialchars($r['username']) ?></code></td>
                    <td>
                        <?php if ($r['cracked'] !== null): ?>
                            <span style="color:#c0392b">💀 cassé</span>
                        <?php else: ?>
                            <span style="color:#16613a">✅ résiste</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['cracked'] !== null): ?>
                            <code style="color:#c0392b"><?= htmlspecialchars($r['cracked']) ?></code>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $r['attempts'] ?></td>
                    <td><?= number_format($r['time_ms'], 0) ?> ms</td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h2>Ce qu'on retient</h2>
        <ul>
            <li><code>carol</code> (mot de passe trivial) tombe en quelques essais.</li>
            <li><code>alice</code> (mot de passe « moyen », souvent réutilisé) tombe avec un dictionnaire un peu plus large.</li>
            <li><code>bob</code> (mot de passe fort généré aléatoirement) résiste — mais si l'attaquant est patient et a un GPU,
                il finira par y arriver pour un mot de passe humain.</li>
            <li>👉 La <strong>force du mot de passe utilisateur</strong> reste le maillon faible. D'où l'intérêt de
                déléguer (démo 3) ou de sortir des mots de passe (démo 4).</li>
        </ul>

        <div class="actions">
            <a class="button" href="/v3/login.php">Voir la démo 3 (OIDC)</a>
        </div>
    <?php endif; ?>
</div>
<?php render_footer();
