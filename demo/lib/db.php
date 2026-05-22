<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;

const DB_FILE = __DIR__ . '/../data/users.db';

const SEED_USERS = [
    [
        'username' => 'alice',
        'email'    => 'alice@example.com',
        'password' => 'Password1!',
        'note'     => 'mot de passe « moyen » : trouvé dans les top-1k listes',
    ],
    [
        'username' => 'bob',
        'email'    => 'bob@example.com',
        'password' => '7$kRm!Lp9-qVxZ2',
        'note'     => 'mot de passe fort, généré aléatoirement',
    ],
    [
        'username' => 'carol',
        'email'    => 'carol@example.com',
        'password' => '12345',
        'note'     => 'mot de passe trivial : cassé instantanément',
    ],
];

function getDb(): PDO
{
    static $db = null;
    if ($db !== null) {
        return $db;
    }

    $first = !file_exists(DB_FILE);

    $db = new PDO('sqlite:' . DB_FILE);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON');

    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password_plain TEXT NOT NULL,
        password_hash TEXT NOT NULL,
        oidc_sub TEXT
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS webauthn_credentials (
        credential_id TEXT PRIMARY KEY,
        user_id INTEGER NOT NULL,
        credential_source TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    if ($first) {
        seedUsers($db);
    }

    return $db;
}

function seedUsers(PDO $db): void
{
    $hasher = (new PasswordHasherFactory(['common' => ['algorithm' => 'auto']]))
        ->getPasswordHasher('common');

    $stmt = $db->prepare("INSERT INTO users (username, email, password_plain, password_hash)
                          VALUES (:u, :e, :pp, :ph)");

    foreach (SEED_USERS as $u) {
        $stmt->execute([
            ':u'  => $u['username'],
            ':e'  => $u['email'],
            ':pp' => $u['password'],
            ':ph' => $hasher->hash($u['password']),
        ]);
    }
}

function findUserByUsername(string $username): array|false
{
    $stmt = getDb()->prepare("SELECT * FROM users WHERE username = :u");
    $stmt->execute([':u' => $username]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function findUserByEmail(string $email): array|false
{
    $stmt = getDb()->prepare("SELECT * FROM users WHERE email = :e");
    $stmt->execute([':e' => $email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function findOrCreateUserByOidcSub(string $sub, string $username, string $email): array
{
    $db = getDb();

    $stmt = $db->prepare("SELECT * FROM users WHERE oidc_sub = :s");
    $stmt->execute([':s' => $sub]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        return $user;
    }

    // Lier au compte local existant si l'username matche (alice, bob, carol)
    $stmt = $db->prepare("SELECT * FROM users WHERE username = :u");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $db->prepare("UPDATE users SET oidc_sub = :s WHERE id = :id")
           ->execute([':s' => $sub, ':id' => $user['id']]);
        $user['oidc_sub'] = $sub;
        return $user;
    }

    // Compte OIDC inconnu en local : on l'auto-provisionne sans mot de passe local utilisable
    $db->prepare("INSERT INTO users (username, email, password_plain, password_hash, oidc_sub)
                  VALUES (:u, :e, '', '', :s)")
       ->execute([':u' => $username, ':e' => $email, ':s' => $sub]);

    $stmt = $db->prepare("SELECT * FROM users WHERE oidc_sub = :s");
    $stmt->execute([':s' => $sub]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
