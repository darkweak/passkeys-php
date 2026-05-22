# Demo Auth PHP 2026

Démos pédagogiques pour la conférence **« Mots de passe, SSO et Passkeys »**.
Quatre applications PHP qui illustrent, du pire au meilleur, l'évolution de
l'authentification web — et ce qu'il faut (ou ne faut plus) faire en 2026.

Chaque démo partage les mêmes comptes seedés et la même base SQLite, de sorte
qu'on peut comparer les approches sur un terrain identique.

## Les quatre démos

| # | Démo | Approche | Points clés |
|---|------|----------|-------------|
| **v1** | Mots de passe en clair | Stockage `plaintext` en base | Une fuite SQL et c'est *game over*. Anti-pattern absolu. |
| **v2** | Hashing | `symfony/password-hasher` (bcrypt/argon2) | Mieux, mais un mot de passe faible reste cassable par dictionnaire. |
| **v3** | OIDC / OAuth2 | `league/oauth2-client` + PKCE, IdP Keycloak | Authentification déléguée à un fournisseur d'identité. |
| **v4** | WebAuthn / Passkeys | `web-auth/webauthn-lib` | Cryptographie asymétrique liée à l'origine. Résiste au phishing par construction. |

### Pages « preuves »

Chaque démo expose des pages qui montrent concrètement ses forces et faiblesses :

- `/v1/leak.php` — fuite SQL : tous les mots de passe en clair
- `/v2/leak.php` — fuite SQL : hashes bcrypt
- `/v2/crack.php` — brute-force par dictionnaire
- `/v3/inspect.php` — inspection du flow OIDC (PKCE, tokens, claims)
- `http://phishing.localhost/v4/phishing.php` — tentative de phishing depuis une origine différente (les passkeys refusent de signer)

## Comptes seedés

Les mêmes identifiants existent dans les quatre démos :

| Username | Mot de passe | Profil |
|----------|--------------|--------|
| `alice` | `Password1!` | Mot de passe « moyen », présent dans les listes top-1k |
| `bob` | `7$kRm!Lp9-qVxZ2` | Mot de passe fort, généré aléatoirement |
| `carol` | `12345` | Mot de passe trivial, cassé instantanément |

## Stack technique

- **PHP 8.4** servi par [FrankenPHP](https://frankenphp.dev/) (worker Caddy)
- **Caddy** pour le routage et le HTTPS (origines `localhost` et `phishing.localhost`)
- **SQLite** comme base de données (`demo/data/users.db`), créée et seedée automatiquement au premier accès
- **Keycloak** comme fournisseur d'identité OIDC pour la démo v3
- **Composer** pour les dépendances PHP

## Démarrage

### Avec Docker (recommandé)

```bash
docker compose up --build
```

Le service `app` lance `composer install` puis FrankenPHP ; le service
`keycloak` importe automatiquement le realm `demo`.

Accès :

- **Application** : http://localhost
- **Origine « phishing »** (démo v4) : http://phishing.localhost
- **Console Keycloak** : http://localhost:8080 (admin / `admin`)

> Pour que `phishing.localhost` résolve, ajoutez-le à votre `/etc/hosts` si
> votre système ne gère pas automatiquement les sous-domaines `.localhost` :
>
> ```
> 127.0.0.1   localhost phishing.localhost
> ```

### En local sans Docker

Nécessite PHP ≥ 8.4 (extensions `pdo_sqlite`, `intl`), Composer, et un Keycloak
joignable pour la démo v3.

```bash
cd demo
composer install
php -S localhost:8000   # ou un serveur compatible
```

La base SQLite est créée et seedée au premier chargement d'une page.

## Configuration

| Démo | Fichier | Réglages |
|------|---------|----------|
| v3 (OIDC) | `demo/v3/config.php` | URLs Keycloak (`KC_PUBLIC` / `KC_INTERNAL`), `client_id`, `client_secret`, redirect URI |
| v4 (Passkeys) | `demo/v4/config.php` | Relying Party ID (`RP_ID = localhost`) et nom |

Le realm Keycloak est défini dans `demo/v3/keycloak/realm-export.json` et importé
au démarrage du conteneur.

## Structure du projet

```
.
├── Caddyfile               # routage Caddy (localhost + phishing.localhost)
├── Dockerfile              # image FrankenPHP + extensions PHP
├── docker-compose.yml      # services app + keycloak
└── demo/
    ├── index.php           # page d'accueil
    ├── lib/
    │   ├── db.php          # connexion SQLite, schéma, seed des comptes
    │   └── layout.php      # header/footer, navigation, sessions
    ├── v1/                 # mots de passe en clair
    ├── v2/                 # hashing bcrypt/argon2
    ├── v3/                 # OIDC / OAuth2 (Keycloak)
    │   └── keycloak/       # export du realm
    └── v4/                 # WebAuthn / Passkeys
        └── api/            # endpoints register/login (options + verify)
```

## Avertissement

⚠️ Code **pédagogique** uniquement. Les démos v1 et v2 contiennent des
anti-patterns volontaires (stockage en clair, pages de fuite, secrets en dur).
Ne réutilisez rien de tout ceci en production.
