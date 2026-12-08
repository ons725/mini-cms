# Mini-CMS

## Description

Mini-CMS est le projet fil rouge de l'Atelier Framework Côté Serveur (Laravel 13, PHP 8.3 ou plus), réalisé par Ons Maraghni, groupe MDW32, à l'ISET Sidi Bouzid.

C'est une petite plateforme de publication d'articles : un site public en Blade, un back-office authentifié pour rédiger et publier, une zone d'administration pour les catégories et les étiquettes, et une API JSON protégée par jetons Sanctum. La base de données est SQLite, le développement et la correction se font donc sans serveur de base de données à installer.

## Fonctionnalités

- **Site public** : page d'accueil, page « à propos », page de l'heure, liste des articles publiés (paginée), page de détail d'un article, archive par année, pages par catégorie (`/posts/categorie/{slug}`) et par étiquette (`/posts/tag/{slug}`). Un brouillon n'est visible que par son auteur (ou un administrateur).
- **Comptes utilisateurs** : inscription, connexion, déconnexion, vérification de l'e-mail, réinitialisation et confirmation du mot de passe, modification du profil. Deux rôles existent : `author` et `admin`.
- **Back-office** (utilisateur connecté) : création, modification et suppression d'articles avec validation côté serveur et messages en français, activation/désactivation de la publication, messages flash de confirmation.
- **Administration** (`/admin`, réservée aux administrateurs) : gestion complète des catégories et des étiquettes.
- **API JSON** : lecture publique des articles, catégories et étiquettes ; écriture réservée à l'utilisateur connecté par jeton, modification et suppression réservées au propriétaire de l'article (voir la documentation de l'API ci-dessous).
- **Tests automatisés** Pest : pages publiques, authentification, autorisations, CRUD du back-office et de l'administration, API en lecture et en écriture.

## Installation

Prérequis : PHP 8.3 ou plus, Composer 2, Node.js LTS, Git. La base est SQLite : le fichier `.env.example` utilise déjà `DB_CONNECTION=sqlite`, il reste seulement à créer le fichier de base de données (Artisan le propose pendant la migration, répondez « yes »).

### Bash

```bash
git clone https://github.com/ons725/mini-cms.git
cd mini-cms
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan test
composer run dev
```

### PowerShell

```powershell
git clone https://github.com/ons725/mini-cms.git
cd mini-cms
composer install
npm install
npm run build
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan test
composer run dev
```

Le site est ensuite accessible sur `http://localhost:8000` (l'adresse `http://127.0.0.1:8000` est équivalente). `npm run build` n'est pas facultatif : le layout charge ses fichiers avec `@vite`, et sans cette étape les pages affichées par les tests échouent sur un clone qui n'a jamais été construit.

## Comptes de test

Le seeder (`migrate:fresh --seed`) crée les comptes suivants :

| E-mail | Mot de passe | Rôle |
|---|---|---|
| `test@example.com` | `password` | `admin` (compte « Test User ») |

Ce compte administrateur peut tout faire dans le back-office, gérer les catégories et les étiquettes dans `/admin`, et modifier ou supprimer n'importe quel article. Le seeder crée aussi deux comptes `author` supplémentaires, avec des e-mails générés aléatoirement et le même mot de passe `password` ; seul le compte ci-dessus a un e-mail fixe, donc c'est celui à utiliser pour les essais et pour la connexion à l'API. Vous pouvez aussi créer votre propre compte depuis la page d'inscription du site.

## API

### Endpoints

Les routes sont déclarées dans `routes/api.php`. La lecture est publique, l'écriture demande un jeton (voir la section suivante).

| Méthode | URI | Accès | Description |
|---|---|---|---|
| POST | `/api/login` | public | Connexion, renvoie un jeton Bearer |
| POST | `/api/logout` | jeton | Déconnexion : révoque le jeton courant |
| GET | `/api/user` | jeton | Utilisateur connecté |
| GET | `/api/posts` | public | Articles publiés, paginés (`data`, `links`, `meta`) |
| GET | `/api/posts/{post}` | public | Un article (un brouillon exige d'être son auteur ou administrateur) |
| POST | `/api/posts` | jeton | Créer un article, devient la propriété de l'utilisateur connecté |
| PUT, PATCH | `/api/posts/{post}` | jeton + propriétaire | Modifier un article |
| DELETE | `/api/posts/{post}` | jeton + propriétaire | Supprimer un article |
| GET | `/api/categories` | public | Catégories, avec `posts_count` (articles publiés) |
| GET | `/api/categories/{category}` | public | Une catégorie, avec `posts_count` |
| GET | `/api/tags` | public | Étiquettes, avec `posts_count` (articles publiés) |
| GET | `/api/tags/{tag}` | public | Une étiquette, avec `posts_count` |

Détails de la liste des articles (`GET /api/posts`) :

- seuls les articles publiés sont renvoyés, du plus récent au plus ancien ;
- filtre `?category=<slug>` : uniquement les articles de cette catégorie ;
- filtre `?tag=<slug>` : uniquement les articles qui portent cette étiquette ;
- paramètre `per_page` : nombre d'articles par page, entre 1 et 50 (5 par défaut).

Corps attendu pour créer ou modifier un article (POST, PUT, PATCH) :

```json
{
  "title": "Mon article",
  "slug": "mon-article",
  "excerpt": "Un court résumé",
  "body": "Le contenu complet de l'article, en au moins 20 caractères.",
  "is_published": true,
  "category_id": 1,
  "tags": [1, 2]
}
```

`title`, `slug` (en lettres minuscules, chiffres et tirets, unique) et `body` sont obligatoires ; `excerpt`, `is_published`, `category_id` et `tags` (tableau d'identifiants d'étiquettes existantes) sont facultatifs. Les réponses de lecture utilisent une clé `data` ; les catégories et les étiquettes ne sont pas paginées, les articles le sont.

### Authentification par jeton

L'API utilise les jetons Sanctum, pas la session du site. Pour obtenir un jeton, appelez `POST /api/login` avec un corps JSON `{"email": ..., "password": ...}` et l'en-tête `Accept: application/json` : la réponse `201` contient le jeton en clair, une seule fois :

```json
{ "token": "VOTRE_JETON", "token_type": "Bearer" }
```

Ensuite, envoyez ce jeton dans l'en-tête `Authorization: Bearer VOTRE_JETON` de chaque requête protégée. `POST /api/logout` révoque le jeton courant : il ne fonctionne plus ensuite, les autres jetons du même utilisateur ne sont pas touchés. Ne commitez jamais un vrai jeton dans Git : utilisez un espace réservé comme `VOTRE_JETON` dans la documentation.

Une collection Postman du Mini-CMS est fournie dans `docs/postman/mini-cms.postman_collection.json` : elle utilise les variables `{{base_url}}` et `{{token}}`, et la requête de connexion enregistre automatiquement le jeton reçu dans la variable `token`. Pensez à vider la valeur de `token` avant de ré-exporter la collection.

### Codes d'erreur

| Code | Signification dans cette API |
|---|---|
| `200` | Lecture ou modification réussie |
| `201` | Connexion réussie (jeton renvoyé) ou article créé |
| `204` | Déconnexion ou suppression réussie, sans corps de réponse |
| `401` | Jeton absent, invalide ou révoqué sur une route protégée |
| `403` | Jeton valide, mais l'utilisateur n'est pas le propriétaire de l'article (ou pas l'auteur d'un brouillon consulté via `show`) |
| `404` | Article, catégorie ou étiquette inconnue (réponse JSON avec une clé `message`) |
| `422` | Données invalides : corps manquant ou incorrect, identifiants de connexion faux, `per_page` hors limites, slug de filtre `category`/`tag` inconnu. Les messages de validation sont en français |

L'ordre `401`, puis `403`, puis `422` est logique : d'abord on vérifie qui appelle, ensuite ce que cette personne a le droit de faire, et seulement après la validité des données envoyées.

### Exemple curl.exe

Connexion avec le compte de test (le jeton est renvoyé dans la réponse) :

```text
curl.exe -X POST -H "Accept: application/json" -H "Content-Type: application/json" -d "{\"email\":\"test@example.com\",\"password\":\"password\"}" http://localhost:8000/api/login
```

Déconnexion avec le jeton obtenu — remarquez que la commande n'affiche rien, car la réponse `204` n'a pas de corps :

```text
curl.exe -X POST -H "Accept: application/json" -H "Authorization: Bearer VOTRE_JETON" http://localhost:8000/api/logout
```

## Captures d'écran

Page d'accueil du site :

![Page d'accueil](screenshots/s03-accueil.png)

Liste des articles :

![Liste des articles](screenshots/s03-articles.png)

Page d'un article :

![Page d'un article](screenshots/s03-article.png)

Liste des articles dans le back-office :

![Liste des articles dans le back-office](screenshots/s04-articles.png)

## Choix d'architecture

### Pourquoi les écritures de l'API passent par PostPolicy

Les écritures passent par `PostPolicy` parce que la question n'est pas « les données sont-elles valides ? » mais « cette personne a-t-elle le droit de toucher à cet article précis ? ». Le jeton Sanctum répond à la première question d'identité (qui appelle, sinon `401`), la Form Request répond à la validité (`422`), et la Policy répond au droit (`403`). Concrètement, `PostPolicy::update()` n'autorise que l'auteur de l'article ou un administrateur, `delete()` réutilise la même règle, et `create()` autorise tout utilisateur connecté.

Dans le code, `UpdatePostRequest::authorize()` demande `can('update', $post)` avant même de valider le corps, et `destroy()` commence par `Gate::authorize('delete', $post)`. L'ajout se fait côté serveur : `store()` crée l'article à partir de l'utilisateur authentifié, donc un client ne peut pas publier sous le nom de quelqu'un d'autre simplement en envoyant un `user_id`. Comme la même Policy sert aussi au back-office web, la règle « seul l'auteur (ou un admin) modifie un article » n'existe qu'à un seul endroit : si je devais la changer, je changerais la Policy, pas chaque contrôleur. Le contrôleur `Api\PostController` reste léger, sans validation écrite à la main et sans `try/catch`.

### Pourquoi preventLazyLoading est activé

Par défaut, Eloquent charge une relation en silence quand une Resource y accède, même si le contrôleur ne l'a jamais chargée. Sur une liste, cela produit le problème N+1 : une requête pour la liste, puis une requête supplémentaire pour chaque ligne qui a besoin de sa catégorie ou de son auteur. Le résultat reste juste, mais le nombre de requêtes dépend des données et les lenteurs deviennent invisibles dans le code.

J'ai activé `Model::preventLazyLoading(! app()->isProduction())` dans `AppServiceProvider::boot()` : en développement et dans les tests, accéder à une relation non chargée lève immédiatement une exception « Attempted to lazy load… » au lieu de lancer une requête cachée. Cela m'oblige à écrire les chargements explicitement là où les données sont récupérées : `with('user', 'category')` avant la pagination des articles, `withCount()` pour les compteurs des catégories et des étiquettes, et `whenLoaded()` / `whenCounted()` dans les Resources pour ne publier que ce qui a été chargé. Le prix à payer est une erreur bruyante quand j'oublie un chargement ; en échange, chaque liste a un nombre de requêtes fixe et prévisible, et le comportement ne dépend plus de l'ordre d'accès aux attributs dans la vue. Ici il est désactivé en production (`! app()->isProduction()`), donc c'est un filet de sécurité pendant le développement et les tests plutôt qu'un risque d'erreur affichée aux visiteurs.

### Pourquoi l'API utilise des jetons et non la session

Le site web et l'API ne s'adressent pas aux mêmes clients. Les pages du site sont vues dans un navigateur qui conserve un cookie de session et renvoie un jeton CSRF à chaque formulaire : la session y est naturelle. En revanche, un client d'API comme Postman, `curl.exe`, ou une future application mobile n'a pas de navigateur, et lui demander de gérer un cookie de session plus un jeton CSRF serait fragile et inutile.

Avec Sanctum, le client envoie explicitement l'en-tête `Authorization: Bearer …` à chaque requête : l'appel est autonome, la même commande donne toujours la même réponse, et je peux révoquer l'accès d'un seul appareil avec `POST /api/logout` (qui supprime le jeton courant) sans déconnecter les autres. Le jeton en clair n'est montré qu'à la connexion ; en base, Sanctum ne stocke que son empreinte. Le revers de ce choix : un jeton n'est pas lié à un navigateur, donc quiconque le récupère peut se faire passer pour l'utilisateur. C'est pour cela qu'un vrai jeton ne doit jamais apparaître dans le code ni dans Git (d'où `VOTRE_JETON` dans les exemples), et qu'en production réelle l'API devrait être servie en HTTPS. La session du site reste utilisée pour le back-office web, les deux mécanismes coexistent sans se mélanger.
