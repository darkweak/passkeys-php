<?php
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/db.php';

// Force la création + seed de la DB au premier passage
getDb();

render_header('home', 'Demo Auth PHP 2026');
?>
<div class="container">
    <h1>Mots de passe, SSO et Passkeys</h1>
    <p>Quatre démos pédagogiques pour la conférence : du pire au meilleur, ce qu'il faut (et ne faut plus) faire en 2026.</p>
    <p class="muted">Comptes seedés (mêmes identifiants dans les 4 démos) :</p>
    <table>
        <tr><th>Username</th><th>Mot de passe</th><th>Profil</th></tr>
        <?php foreach (SEED_USERS as $u): ?>
            <tr>
                <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                <td><code><?= htmlspecialchars($u['password']) ?></code></td>
                <td class="muted"><?= htmlspecialchars($u['note']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="cards">
    <a class="card v1" href="/v1/login.php">
        <div class="num">Démo 1</div>
        <div class="title">Mots de passe en clair</div>
        <div class="desc">Stockage plaintext en base. Une fuite SQL et c'est game over. Anti-pattern absolu.</div>
    </a>
    <a class="card v2" href="/v2/login.php">
        <div class="num">Démo 2</div>
        <div class="title">Hashing avec bcrypt/argon2</div>
        <div class="desc"><code>symfony/password-hasher</code>. Mieux, mais le mot de passe faible reste cassable.</div>
    </a>
    <a class="card v3" href="/v3/login.php">
        <div class="num">Démo 3</div>
        <div class="title">OIDC / OAuth2 (Keycloak)</div>
        <div class="desc">Authentification déléguée à un IdP. <code>league/oauth2-client</code> + PKCE.</div>
    </a>
    <a class="card v4" href="/v4/login.php">
        <div class="num">Démo 4</div>
        <div class="title">WebAuthn / Passkeys</div>
        <div class="desc">Cryptographie asymétrique liée à l'origine. Résiste au phishing par construction.</div>
    </a>
</div>

<div class="container">
    <h2>Pages « preuves » de chaque démo</h2>
    <ul>
        <li><a href="/v1/leak.php">v1 — fuite SQL : tous les mots de passe en clair</a></li>
        <li><a href="/v2/leak.php">v2 — fuite SQL : hashes bcrypt</a></li>
        <li><a href="/v2/crack.php">v2 — démo brute-force par dictionnaire</a></li>
        <li><a href="/v3/inspect.php">v3 — inspection du flow OIDC (PKCE, tokens, claims)</a></li>
        <li><a href="http://phishing.localhost/v4/phishing.php">v4 — tentative de phishing (origine différente)</a></li>
    </ul>
</div>
<?php render_footer();
