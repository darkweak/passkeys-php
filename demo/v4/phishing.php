<?php
// ⚠️ Cette page est servie depuis http://phishing.localhost (origine ≠ localhost).
// Elle imite "localhost" pour montrer que :
//  - Avec un mot de passe : l'utilisateur le tape sur le faux site → l'attaquant gagne.
//  - Avec une passkey : le navigateur refuse de signer (rpId ≠ origine).

require_once __DIR__ . '/../lib/layout.php';

$origin = $_SERVER['HTTP_HOST'] ?? '???';
$challenge = base64_encode(random_bytes(32));

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demo Auth PHP 2026 — Login</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<nav class="topbar">
    <span class="brand">🔐 Demo Auth PHP 2026</span>
    <a href="/v4/login.php">Login</a>
    <span style="margin-left:auto;background:#c0392b;padding:.2rem .5rem;border-radius:4px;font-size:.8rem">
        ⚠️ Origine actuelle : <code><?= htmlspecialchars($origin) ?></code> (FAUX SITE)
    </span>
</nav>
<main class="layout">

<div class="container">
    <h1>⚠️ Page de phishing</h1>

    <div class="error">
        Vous êtes sur <strong><?= htmlspecialchars($origin) ?></strong>, pas sur <code>localhost</code>.
        Sur un vrai phishing, l'utilisateur n'aurait pas remarqué la différence
        (typosquatting type <code>g00gle.com</code> par exemple).
    </div>

    <h2>1) Côté mot de passe : l'attaque réussit 😱</h2>
    <p>Le formulaire ci-dessous a la même tête que le vrai login. Si l'utilisateur saisit ses identifiants,
        l'attaquant les capture (ici on les affiche dans la console pour la démo).</p>
    <form onsubmit="capture(event)">
        <label>Username<input type="text" id="ph-user" placeholder="alice / bob / carol"></label>
        <label>Mot de passe<input type="password" id="ph-pass"></label>
        <button type="submit" class="danger">Se connecter</button>
    </form>
    <pre id="captured" style="display:none"></pre>

    <hr>

    <h2>2) Côté passkey : l'attaque échoue ✅</h2>
    <p>Le faux site essaye d'utiliser votre passkey enregistrée pour <code>localhost</code>. Le navigateur
       <strong>refuse</strong> car l'origine actuelle (<code><?= htmlspecialchars($origin) ?></code>) ne correspond pas.</p>

    <button onclick="tryStealPasskey()" class="danger">🔑 Tenter d'utiliser la passkey</button>
    <pre id="passkey-result" style="display:none"></pre>

    <h3>Pourquoi ça marche</h3>
    <ul>
        <li>Lors de l'enregistrement, le navigateur a lié la passkey à l'<strong>origine</strong> (RP ID = <code>localhost</code>).</li>
        <li>L'API <code>navigator.credentials.get</code> refuse si l'<code>rpId</code> demandé n'est pas un suffixe de l'origine actuelle.</li>
        <li>Même si l'attaquant intercepte le challenge, la signature ne peut pas être produite depuis ce domaine.</li>
        <li>👉 La résistance au phishing est <strong>structurelle</strong>, pas comportementale.</li>
    </ul>
</div>

<script>
function capture(e) {
    e.preventDefault();
    const u = document.getElementById('ph-user').value;
    const p = document.getElementById('ph-pass').value;
    const out = document.getElementById('captured');
    out.style.display = 'block';
    out.textContent = "💀 Identifiants capturés par le faux site :\n\n  username: " + u + "\n  password: " + p;
    console.warn('phishing captured:', u, p);
}

const challenge = Uint8Array.from(atob('<?= $challenge ?>'), c => c.charCodeAt(0));

async function tryStealPasskey() {
    const out = document.getElementById('passkey-result');
    out.style.display = 'block';
    out.textContent = 'Tentative en cours…';

    try {
        const cred = await navigator.credentials.get({
            publicKey: {
                challenge,
                rpId: 'localhost',
                userVerification: 'preferred',
                timeout: 30000,
            },
        });
        out.textContent = '⚠️ Le navigateur a accepté (inattendu) : ' + cred.id;
    } catch (e) {
        out.textContent =
            '✅ Le navigateur a refusé (attendu) :\n\n  ' + e.name + ' : ' + e.message +
            '\n\nLe rpId demandé (localhost) n\'est pas un suffixe enregistrable de l\'origine actuelle (<?= htmlspecialchars($origin) ?>).';
    }
}
</script>

</main>
</body>
</html>
