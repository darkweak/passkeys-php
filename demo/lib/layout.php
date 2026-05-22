<?php

const DEMOS = [
    'home' => ['label' => 'Accueil',          'path' => '/'],
    'v1'   => ['label' => '1. Plaintext',     'path' => '/v1/login.php'],
    'v2'   => ['label' => '2. Bcrypt',        'path' => '/v2/login.php'],
    'v3'   => ['label' => '3. OIDC',          'path' => '/v3/login.php'],
    'v4'   => ['label' => '4. Passkeys',      'path' => '/v4/login.php'],
];

function render_header(string $current, string $title): void
{
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($title) ?></title>
        <link rel="stylesheet" href="/style.css">
    </head>
    <body>
    <nav class="topbar">
        <span class="brand">🔐 Demo Auth PHP 2026</span>
        <?php foreach (DEMOS as $key => $demo): ?>
            <a href="<?= $demo['path'] ?>" class="<?= $key === $current ? 'active' : '' ?>">
                <?= htmlspecialchars($demo['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <main class="layout">
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    </body>
    </html>
    <?php
}

function start_session(string $namespace): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('auth_demo_' . $namespace);
    session_start();
}
