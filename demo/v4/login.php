<?php
require_once __DIR__ . '/../lib/layout.php';
require_once __DIR__ . '/config.php';

start_session('v4');

if (isset($_SESSION['user']) && empty($_GET['force'])) {
    header('Location: /v4/dashboard.php');
    exit;
}

render_header('v4', 'v4 — Passkeys');
?>
<div class="container">
    <h1>Démo 4 — WebAuthn / Passkeys</h1>

    <div class="info">
        ✅ <strong>Passwordless</strong> : la clé privée ne quitte jamais l'appareil (Touch ID, Windows Hello,
        clé YubiKey…). Le serveur ne stocke qu'une <strong>clé publique</strong>.<br>
        ✅ <strong>Anti-phishing par construction</strong> : le navigateur refuse de signer
        si l'origine ne correspond pas à celle de l'enregistrement.
    </div>

    <div id="error" class="error" hidden></div>
    <div id="success" class="success" hidden></div>

    <h2>Se connecter avec une passkey</h2>
    <label>Username (laisser vide pour login « discoverable »)
        <input type="text" id="login-username" placeholder="alice / bob / carol">
    </label>
    <button onclick="login()">🔑 Login avec passkey</button>

    <hr>

    <h2>Première fois ? Inscrire une passkey</h2>
    <p class="muted">Liez une passkey à un compte existant (alice/bob/carol) en confirmant son mot de passe.</p>
    <a class="button" href="/v4/register.php">Ajouter une passkey à un compte</a>

    <hr>

    <h2>Démo phishing</h2>
    <p>Une fois une passkey enregistrée, ouvrez la page de phishing pour voir le navigateur la refuser :</p>
    <a class="button danger" href="http://phishing.localhost/v4/phishing.php">⚠️ Aller sur le « faux » site</a>
</div>

<script src="/v4/app.js"></script>
<?php render_footer();
