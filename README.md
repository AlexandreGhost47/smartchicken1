# SmartChicken API

API REST Laravel pour la gestion d’une exploitation avicole. Elle gère les utilisateurs, les rôles et permissions, les blocs, les vaccins, les produits et les commandes.

## Installation

Prérequis : PHP 8.5, Composer, MariaDB ou SQLite, et Node.js uniquement pour le test HTTP de charge.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

Configurez `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `.env` avant la migration. Gardez `.env` et `JWT_SECRET` hors de Git. Pour les tests, PHPUnit utilise SQLite en mémoire.

Compte créé par le seeder : `admin` / `password123`. Changez ce mot de passe avant d’exposer une instance à d’autres personnes. Les rôles fournis sont `admin`, `gerant`, `employe` et `client`.

## Authentification

Les deux mécanismes acceptent `login_user` ou l’adresse `email` comme identifiant. Tous les appels API doivent envoyer `Accept: application/json`.

### Sanctum

```http
POST /api/auth/login
Content-Type: application/json

{"identifiant":"admin","password":"password123"}
```

La réponse fournit un jeton Bearer et l’utilisateur. Envoyez `Authorization: Bearer <token>` ensuite. `GET /api/auth/me` renvoie le compte connecté; `POST /api/auth/logout` révoque immédiatement le jeton courant. Les jetons expirent après 24 heures par défaut (`SANCTUM_EXPIRATION`, en minutes).

L’inscription `POST /api/auth/register` crée un compte avec le rôle `client`. Le corps requiert `nom_user`, `email`, `login_user`, `password` et `password_confirmation`; le mot de passe doit avoir au moins huit caractères, des lettres et des chiffres.

Les anciens chemins `/api/login`, `/api/me` et `/api/logout` restent disponibles comme alias Sanctum. `/api/user` retourne aussi l’utilisateur authentifié via Sanctum ou JWT.

### JWT

```http
POST /api/jwt/login
Content-Type: application/json

{"identifiant":"admin","password":"password123"}
```

`GET /api/jwt/me` lit le compte associé au jeton, `POST /api/jwt/refresh` le renouvelle, et `POST /api/jwt/logout` le place sur la liste noire. Le JWT expire après 60 minutes par défaut; la fenêtre de renouvellement est configurée par `JWT_REFRESH_TTL` dans `config/jwt.php`.

Les comptes inactifs ou suspendus ne peuvent pas se connecter. Les jetons existants de ces comptes sont aussi refusés sur les routes protégées.

## Rôles et permissions

Les routes d’écriture et d’administration sont contrôlées par les permissions enregistrées dans `permissions` et liées aux rôles :

| Rôle | Permissions du seeder |
| --- | --- |
| `admin` | utilisateurs, produits, commandes, blocs et vaccins |
| `gerant` | produits, commandes, blocs et vaccins |
| `employe` | produits et commandes |
| `client` | lecture du catalogue et commandes propres |

`GET /api/roles` est limité à `users.gerer`. Les clients ne voient que leurs commandes. Les gestionnaires voient toutes les commandes et peuvent en changer le statut. Une commande validée réduit le stock; annuler une commande validée restaure les quantités.

## Routes API

Toutes les routes sont préfixées par `/api`. Les paramètres de pagination utilisent `page` et `per_page` (maximum 100).

| Méthode | Route | Accès |
| --- | --- | --- |
| `GET` | `/ping` | public |
| `POST` | `/auth/register`, `/auth/login`, `/login` | public, limitation de débit |
| `GET`, `POST` | `/auth/me`, `/auth/logout` | Sanctum |
| `GET`, `POST` | `/me`, `/logout` | alias Sanctum |
| `GET` | `/user` | Sanctum ou JWT |
| `POST` | `/jwt/login`, `/jwt/refresh` | public, limitation de débit |
| `GET`, `POST` | `/jwt/me`, `/jwt/logout` | JWT |
| `GET` | `/produits`, `/produits/{produit}` | public |
| `POST`, `PUT/PATCH`, `DELETE` | `/produits`, `/produits/{produit}` | `produits.gerer` |
| `GET` | `/blocs`, `/blocs/{bloc}` | connecté |
| `POST`, `PUT/PATCH`, `DELETE` | `/blocs`, `/blocs/{bloc}` | `blocs.gerer` |
| `POST`, `DELETE` | `/blocs/{bloc}/vaccins`, `/blocs/{bloc}/vaccins/{vaccin}` | `vaccins.gerer` |
| `GET` | `/vaccins`, `/vaccins/{vaccin}` | connecté |
| `POST`, `PUT/PATCH`, `DELETE` | `/vaccins`, `/vaccins/{vaccin}` | `vaccins.gerer` |
| `GET`, `POST` | `/commandes`, `/commandes/{commande}` | connecté, propriétaire pour la lecture |
| `PATCH` | `/commandes/{commande}/statut` | `commandes.gerer` |
| `DELETE` | `/commandes/{commande}` | propriétaire, commande en attente |
| `GET`, `POST`, `PUT/PATCH`, `DELETE` | `/users`, `/users/{user}` | `users.gerer` |
| `GET` | `/roles` | `users.gerer` |

### Catalogue et filtres

`GET /api/produits` accepte `bloc_id`, `type_produit`, `search`, `en_stock`, `tri`, `ordre`, `page` et `per_page`. Les tris autorisés sont `created_at`, `prix_produit` et `label_produit`; `ordre` accepte `asc` ou `desc`.

Exemple :

```http
GET /api/produits?type_produit=aliment&en_stock=1&tri=prix_produit&ordre=desc&per_page=20
```

### Création d’une commande

Le serveur calcule le total à partir des prix courants et conserve le prix unitaire dans chaque ligne. Le client fournit uniquement les produits et quantités :

```json
{
  "lignes": [
    {"produit_id": 1, "quantite": 3},
    {"produit_id": 2, "quantite": 1}
  ]
}
```

## Réponses et erreurs

Les listes paginées contiennent `data`, `links` et `meta`. Les écritures renvoient une Resource JSON; une suppression réussie renvoie `204 No Content`.

| Code | Sens dans l’API |
| --- | --- |
| `401` | jeton absent, invalide ou expiré; identifiants incorrects |
| `403` | compte inactif ou permission insuffisante |
| `404` | ressource introuvable |
| `409` | suppression incompatible avec des dépendances ou le statut de la commande |
| `422` | validation invalide ou stock insuffisant |
| `429` | trop de tentatives de connexion |

## Tests

```sh
php artisan test
php artisan test --group=charge
```

Les tests utilisent SQLite en mémoire. Le groupe `charge` lance explicitement `ChargeSeeder` pour mesurer les requêtes et les réponses sur un jeu de données volumineux. Le seeder n’est jamais appelé automatiquement par l’application; évitez de l’exécuter sur une base réelle.

## Tests HTTP de charge

Ces mesures utilisent un serveur local de développement et une base de démonstration isolée. Ne lancez pas les scénarios d’écriture contre la production. Le seeder prend par défaut 2 000 clients, 20 gérants, 10 000 produits et 5 000 commandes; les nombres peuvent être réglés avec `CHARGE_CLIENTS`, `CHARGE_GERANTS`, `CHARGE_PRODUITS` et `CHARGE_COMMANDES` dans `.env`.

```sh
php artisan db:seed --class=ChargeSeeder
php artisan serve
```

Dans un second terminal, installez temporairement `loadtest` via `npx` et mesurez le catalogue :

```sh
npx --yes loadtest -n 2000 -c 10 "http://127.0.0.1:8000/api/produits?per_page=20"
```

Pour les commandes protégées, connectez-vous sur `/api/auth/login`, puis remplacez `TOKEN` par le jeton client reçu :

```sh
npx --yes loadtest -n 1000 -c 10 \
  -H "Authorization: Bearer TOKEN" -H "Accept: application/json" \
  "http://127.0.0.1:8000/api/commandes?per_page=20"
```

Pour vérifier la concurrence du stock, utilisez un produit de test avec 50 unités et un compte client sur cette base locale. Enregistrez le corps dans `commande.json` avec son vrai identifiant produit :

```json
{"lignes":[{"produit_id":1,"quantite":1}]}
```

```sh
npx --yes loadtest -n 100 -c 10 -m POST -T application/json \
  -p commande.json -H "Authorization: Bearer TOKEN" \
  -H "Accept: application/json" http://127.0.0.1:8000/api/commandes
```

Avec 50 unités, le résultat attendu est 50 commandes créées, 50 réponses `422` pour stock insuffisant, puis un stock égal à zéro. Notez le nombre total de réponses en erreur, le débit (`Effective rps`), la latence moyenne et le P99 (`99%`). Les réponses `422` sont attendues dans ce scénario; toute réponse `5xx` doit être investiguée. Les résultats dépendent de la machine et du moteur de base, donc aucune mesure locale de référence n’est incluse ici.

### Concurrence du stock sur MariaDB

Le test suivant est strictement limité au schéma dédié `smartchicken_concurrency_test`; le seeder refuse toute autre base ou le mode production. Il crée 100 commandes en attente sur le produit réglé à 50 unités, puis en valide les commandes simultanément :

```sh
SMARTCHICKEN_ALLOW_CONCURRENCY_SEED=true DB_DATABASE=smartchicken_concurrency_test \
  php artisan db:seed --class=ConcurrentStockSeeder --force
DB_DATABASE=smartchicken_concurrency_test PHP_CLI_SERVER_WORKERS=4 \
  php artisan serve --host=127.0.0.1 --port=8765
```

Le seeder affiche l’identifiant du produit. Dans un second terminal :

```sh
SMARTCHICKEN_API_URL=http://127.0.0.1:8765/api \
SMARTCHICKEN_STOCK_PRODUCT_ID=ID_AFFICHE \
  node tests/Feature/Performance/concurrent-stock.mjs
```

Le script affiche les validations réussies, les refus `422`, le stock final et la durée. Il échoue si le résultat diffère de 50 validations, 50 refus et un stock final nul. Ne remplacez pas `DB_DATABASE` par celui de l’application courante.

## Index et performance

La migration d’index ajoute un index composite sur `type_produit, prix_produit`, un index sur `bloc_id, created_at`, et un index de tri sur `created_at, id`. Comparez une requête filtrée avant et après ces index avec `EXPLAIN` sur MariaDB et consignez séparément les mesures de votre machine.
