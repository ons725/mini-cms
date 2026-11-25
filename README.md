# Mini-CMS

Projet fil rouge de l'Atelier Framework Côté Serveur (Laravel 13, PHP 8.3+), 3e année MDW, ISET Sidi Bouzid.

Auteur : Ons Maraghni, groupe MDW32.

Mini-CMS évoluera au fil du semestre vers une petite plateforme de publication : pages publiques, back-office authentifié, API JSON et tests Pest. Chaque session se termine par un tag Git (`lab-01`, `lab-01b`, puis un tag par session).


## État actuel (tag lab-03)

- Pages construites avec des composants Blade anonymes : `x-navbar`, `x-nav-link`, `x-post-card`, `x-alert`, `x-page-header`.
- Articles enregistrés dans une base SQLite et manipulés avec le modèle Eloquent `Post`.
- Liste des articles paginée et page de détail d'un article.
- Formulaire de création avec validation côté serveur.
- Premiers tests automatisés avec Pest.
- Articles toujours stockés dans un tableau PHP, sans base de données pour l'instant.


## Routes disponibles

| Méthode | URI | Réponse |
|---|---|---|
| GET | `/` | Vue `welcome` (page d'accueil par défaut de Laravel) |
| GET | `/bonjour` | Chaîne de texte « Bonjour MDW3 ! Voici ma première route Laravel 13. » |
| GET | `/bonjour-court` | Chaîne de texte, écrite avec une fonction fléchée |
| GET | `/bienvenue` | Vue `bienvenue` avec le nom de l'étudiant, le groupe et le cours |
| GET | `/version` | Chaîne avec la version de Laravel et celle de PHP |
| GET | `/heure` | Vue `heure` avec l'heure (format H:i) et la date (format d/m/Y) |
| GET | `/a-propos` | Vue `a-propos` avec le nom de l'auteur et le groupe |

## Prérequis

- PHP et Composer (PHP 8.3 ou plus depuis https://www.php.net/downloads, avec les extensions curl, fileinfo, mbstring, openssl, pdo_sqlite, sqlite3 et zip activées dans php.ini, et Composer depuis https://getcomposer.org).
- Node.js LTS et npm.
- Git.


## Installation

### Bash (Git Bash, macOS, Linux)

```bash
git clone https://github.com/VOTRE-UTILISATEUR/mini-cms.git
cd mini-cms
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
composer run dev
```

![Page d'accueil avec le layout](screenshots/s03-accueil.png)

![Liste des articles](screenshots/s03-articles.png)

![Détail d'un article](screenshots/s03-article.png)

### Session 04

![Liste des articles](screenshots/s04-articles.png)
## Routes de la Session 05

| Méthode | URI | Nom |
|---|---|---|
| GET | `/` | `home` |
| GET | `/heure` | `time` |
| GET | `/a-propos` | `about` |
| GET | `/posts` | `posts.index` |
| GET | `/posts/archive/{year}` | `posts.archive` |
| GET | `/posts/create` | `posts.create` |
| POST | `/posts` | `posts.store` |
| GET | `/posts/{post}` | `posts.show` |

## Tests

Pour exécuter les tests automatisés :

```bash
php artisan test

## Session 06 — Gestion complète des articles

### Fonctionnalités
- Création d'articles avec validation des champs.
- Modification des articles existants.
- Suppression avec confirmation.
- Gestion du titre, du slug, de l'extrait et du contenu.
- Publication ou conservation en brouillon.
- Filtrage des articles publiés avec le scope `published`.
- Pagination des archives par année.

### Tests automatisés
Le fichier `tests/Feature/PostWriteTest.php` couvre :
- La création d'un article.
- La validation du titre obligatoire.
- L'affichage du formulaire de modification.
- La modification d'un article et la conservation de son slug.
- Le refus d'un slug déjà utilisé.
- La suppression d'un article.

### Technologies
- Laravel
- PHP
- SQLite
- Blade
- Pest

### Commandes utiles
```bash
php artisan serve
php artisan test
php artisan route:list --name=posts
```

## Comparaison avec le starter kit Livewire

| Critère | Mini-CMS (authentification manuelle) | Starter kit Livewire |
|---|---|---|
| Routes d'authentification | `routes/web.php` | enregistrées par Fortify depuis son paquet ; absentes de `routes/web.php` |
| Inscription | `app/Http/Controllers/Auth/RegisterController.php` | `app/Actions/Fortify/CreateNewUser.php` (`Validator::make` puis `User::create`) et `resources/views/pages/auth/register.blade.php` |
| Connexion | `app/Http/Controllers/Auth/LoginController.php` | contrôleur de Fortify et `resources/views/pages/auth/login.blade.php` |
| Déconnexion | `app/Http/Controllers/Auth/LoginController.php` | route `logout` de Fortify ; les mêmes trois opérations dans `app/Livewire/Actions/Logout.php` |
| Limitation des tentatives | aucune | 5 tentatives par minute par e-mail et adresse IP (`app/Providers/FortifyServiceProvider.php`) |
| Mot de passe oublié | absent | `Features::resetPasswords()` dans `config/fortify.php` |
| Vérification de l'e-mail | `app/Http/Controllers/Auth/EmailVerificationPromptController.php` et routes `verification.notice` / `verification.verify` | `Features::emailVerification()`, `MustVerifyEmail` sur `User`, middleware `verified` sur `/dashboard` |
| Double authentification | absente | `Features::twoFactorAuthentication()` et `Features::passkeys()` |
| Rôles et autorisations | `routes/web.php` (groupes `admin`), `app/Http/Middleware/EnsureUserIsAdmin.php`, `app/Policies/PostPolicy.php`, Gates `manage-categories` / `manage-tags` | aucun : à écrire soi-même |
| Tests | `tests/Feature/AuthTest.php`, `tests/Feature/AuthorizationTest.php`, `tests/Feature/AdminAccessTest.php`, `tests/Feature/PostVisibilityTest.php` | 10 fichiers dans `tests/Feature` (Auth, Settings, Dashboard) ; écrits avec PHPUnit dans le dépôt |

Ce que je garderais du kit dans un vrai projet : l'authentification intégrée de Fortify (routes, contrôleurs et vues fournies) et les limites de tentatives de connexion.