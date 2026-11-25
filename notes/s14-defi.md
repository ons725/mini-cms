# Session 14 - Défi

Connexion enregistre le jeton toute seule : oui
Créer un article répond 201 sans copier le jeton : oui
Le fichier exporté ne contient aucun jeton : oui

Le dépôt est public. Que risquez-vous si le fichier exporté contient un jeton, et comment l'annuler ?
Un jeton Sanctum est une clé d'accès à l'API : quiconque le lira dans un dépôt public pourrait créer des articles, mettre à jour ou supprimer des articles, se connecter, etc. L'annuler : dans l'appli, lancer `php artisan tinker --execute="App\Models\PersonalAccessToken::where('token', Hash::make('<jeton>'))->delete();"` ou simplement créer un nouveau jeton pour la session (le vieux reste valide).

Pourquoi les écritures de l'API passent-elles par les Form Requests et PostPolicy plutôt que par des règles écrites dans Api\PostController ?
Comme le site : l'autorisation (403) passe avant la validation (422) et avant le contrôleur — c'est là que la PostPolicy répond pour un article précis et que les Form Requests refusent les utilisateurs sans droit ; le contrôleur ne répète pas les règles (voir session 12).
