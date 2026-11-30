# 🍽️ Délice d'Or — Marketplace de restaurants (Tunisie)

Application **Laravel 12 + MySQL** entièrement en français, conçue selon le
**cahier des charges v1.0** : commandes en ligne, gestion
administrative, journal d'audit et **chatbot intelligent intégré** (règles
internées, aucun service externe).

Le produit s'articule autour de quatre espaces, à la manière de **Glovo en Tunisie** :

| Espace | URL | Qui ? | Rôle |
|---|---|---|---|
| **Marketplace publique** | `/restaurants`, `/restaurant/{slug}` | tous les visiteurs | annuaire des restaurants + menu d'un restaurant, panier, commande |
| **Espace restaurant** | `/espace-restaurant` | les gérants partenaires | publient **leurs** offres, suivent **leurs** commandes |
| **Espace livreur** | `/espace-livreur` | les livreurs connectés | partagent leur position, prennent les commandes prêtes proches et terminent les livraisons |
| **Espace staff** | `/admin` | la plateforme (admin/staff) | pilote les restaurants, le catalogue, les commandes, les livreurs et les messages |

**Devise : dinar tunisien (DT)** — tous les montants s'affichent en `0,000 DT`.

---

## 1. Installation

### Prérequis

- PHP ≥ 8.3 (extensions : `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`)
- MySQL / MariaDB (testé : XAMPP MariaDB 10.11 — `127.0.0.1:3306`)
- Composer

### Étapes

```bash
composer install --no-scripts          # puis :
cp .env.example .env
php artisan key:generate
php artisan migrate --seed             # restaurants, offres, commandes de démo
php artisan storage:link               # images téléversées par les partenaires
php artisan serve --host=127.0.0.1 --port=8000
```

Ouvrir **http://127.0.0.1:8000**.

Pour mettre à jour une base existante, sauvegardez-la puis exécutez
`php artisan migrate` : les migrations de livraison ajoutent des colonnes et
ne suppriment pas les commandes, restaurants ou comptes déjà enregistrés.
N'utilisez pas `migrate:fresh` sur une base contenant des données à conserver.

> Les 3 photos de pizza fournies (`pizza1.jpg`, `pizza2.jpg`, `pizza3.jpg`) sont
> copiées dans `public/images/products/` et rattachées au seeder
> (`pizza-pepperoni`, `quattro-formaggi`, `pizza-margherita`).

### Comptes de démonstration

| Espace | E-mail | Mot de passe |
|---|---|---|
| Plateforme (`/admin`) | `admin@delice-dor.fr` | `Admin1234` |
| Plateforme — staff | `staff@delice-dor.fr` | `Staff1234` |
| Partenaire — Délice d'Or | `delice@delice-dor.tn` | `Admin1234` |
| Partenaire — Pizzeria Napoli | `napoli@napoli.tn` | `Napoli1234` |
| Partenaire — Chez Fares | `fares@chez-fares.tn` | `Fares1234` |
| Partenaire — La Calypso | `calypso@la-calypso.tn` | `Calypso1234` |
| Livreur démo | `driver@delice-dor.tn` | `Livreur1234` |

---

## 2. Architecture

### 2.1 Un panier = un restaurant (règle marketplace)

`CartService::conflictsWith()` refuse l'ajout d'un article d'un autre
restaurant : l'ajout renvoie **422 JSON** (AJAX) avec un message explicite, ou
un flash d'erreur (formulaire classique). `OrderService` rattache ensuite la
commande au restaurant propriétaire des articles (`orders.restaurant_id`).

### 2.2 Multi-tenants

- Table `restaurants` (slug, logo, cover, cuisine, ville, commission…)
- Colonnes `restaurant_id` **nullable** sur `users`, `products` et `orders`
  — `NULL` = données historiques de la maison mère
- Deux gardiens (`bootstrap/app.php`) :
  - `restaurant` → `EnsureRestaurantAccess` : ouvre `/espace-restaurant`
    au gérant **uniquement** (sinon → connexion) ;
  - `platform` → `EnsurePlatformAccess` : **expulse** les comptes `restaurant`
    de `/admin` (ils n'y ont aucun accès, ni lecture ni écriture)
- Isolation : `Restaurant\ProductController` et `Restaurant\OrderController`
  vérifient la propriété (`denyUnlessOwned` → **403**) avant toute modification

### 2.3 Livraison et affectation des livreurs

- Le gérant confirme et prépare la commande, puis la marque **prête**.
- Le système attribue la course au livreur actif le plus proche dans un rayon
 de 15 km, à condition qu'il soit disponible, connecté et partage sa position.
- Le livreur ouvre `/espace-livreur`, passe en ligne et autorise la
 géolocalisation. Il confirme la récupération puis la livraison.
- Le client suit l'état sur sa page de commande, peut activer les notifications
 du navigateur et reçoit des e-mails de statut si un e-mail a été renseigné et
 qu'un transport SMTP est configuré.
- L'administrateur crée les comptes livreur dans **Admin → Utilisateurs** et
 saisit les coordonnées de chaque restaurant dans sa fiche. Sans coordonnées
 GPS, aucune affectation à proximité n'est faite. La position du livreur est
 actualisée tant que son tableau de bord reste ouvert.
 - Pour la recette, le compte livreur de démonstration est créé par le seeder ;
   changez ses identifiants avant toute exposition publique.

### 2.4 Trois layouts

`layouts/app.blade.php` (public), `layouts/admin.blade.php` (sidebar
plateforme), `layouts/restaurant.blade.php` (espace partenaire).

### 2.5 Rôles et permissions (T-09 / T-10)

`users.role ENUM('admin','staff','restaurant','driver')` + `Gate::define('manage', …)` :
les gérants partenaires et livreurs sont **exclus** de l'administration
plateforme et n'accèdent qu'à leur propre espace.

### 2.6 Chatbot (F-06)

`app/Services/Chatbot/ChatbotService.php` — moteur local de recommandation :

- entités détectées en français : catégorie, régime (`végétarien`, `sans
  gluten`…), budget (`moins de 15 euros` / `15 dt` / `15 dinars`), occasion,
  envie (`faim`, `pizza`, `dessert`…)
- scoring pondéré (budget, catégory match, tags, note, popularité)
- réponse composée + **cartes produit cliquables** (ajout direct au panier
  depuis la conversation, avec la règle « un panier = un restaurant »)
- intentions secondaires : horaires, livraison, retrait, paiement et contact

Les salutations, recommandations et questions ouvertes peuvent également
utiliser Google Gemini, avec le contexte récent de la conversation. Les
réponses factuelles sur les horaires, l'adresse, les prix et les commandes,
ainsi que les actions du panier, restent contrôlées par le moteur local. Pour
activer Gemini, copiez votre clé API dans `.env` (jamais dans le JavaScript ou
une variable `VITE_*`) :

```dotenv
GEMINI_API_KEY=collez_votre_cle_api_ici
GEMINI_MODEL=gemini-flash-latest
```

Puis exécutez `php artisan config:clear` et redémarrez le serveur Laravel.
Sans clé, le chatbot continue de fonctionner avec ses réponses locales. Les
questions ouvertes envoyées à Gemini sont traitées par Google; évitez d'y
inclure des informations personnelles.

### 2.7 Devise

`app/helpers.php` (`money()`, `money_plain()`) — enregistré via
`composer.json → autoload.files`. Format : `number_format($x, 3, ',', ' ') . ' DT'`.

---

## 3. Fonctionnalités couvertes

- **F-01 → F-05** : accueil, annuaire `/restaurants`, fiche
  `/restaurant/{slug}`, carte filtrable, contact
- **F-06** : chatbot intelligent (voir §2.5)
- **F-07** : menu par catégorie, recherche temps réel
- **F-08** : panier, quantités, **recalcul serveur** (T-05 : les prix envoyés
  par le navigateur sont ignorés)
- **F-09 → F-15** : commande (retrait/livraison), zones et frais, créneaux,
  validation stricte, confirmation par référence unique
- **F-16 / F-17** : cycle de statuts (`received → confirmed → preparing →
  ready → delivering → done`, annulation avant prise en charge) + journal
  horodaté avec auteur
- **Administration** : dashboard, produits, catégories, commandes,
  gestion des livreurs, messages, paramètres métier, **tenants marketplace**,
  **journal d'audit**
- **Sécurité (§11)** : CSRF, validation systématique, échappement Blade,
  hachage bcrypt, rate-limiting de connexion, contrôle d'accès par rôle,
  journalisation des actions sensibles

---

## 4. Tests

### 4.1 PHPUnit

```bash
php artisan test
```

The E2E scripts cited in [RAPPORT_DE_TESTS.md](./RAPPORT_DE_TESTS.md) are not included in this repository; those results describe a previous project state.

---

## 5. Comptes et rôles (rappel)

```
admin    → /admin complet (+ tenants marketplace)
staff    → /admin restreint (pas les tenants)
restaurant → JAMAIS /admin ; uniquement /espace-restaurant
driver   → uniquement /espace-livreur
```

For real customer e-mails, set `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`,
`MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS` in `.env`. The default
`log` mail transport does not deliver messages externally.

---

## 6. Commandes utiles

```bash
php artisan migrate --seed     # première installation uniquement
php artisan db:seed --force    # idempotent : n'ajoute que ce qui manque
php artisan view:clear         # après modification d'une vue
php artisan route:list          # toutes les routes
```

---

## 7. Notes techniques

- Session en base, cache et files d'attente en base (`SESSION_DRIVER=database`)
- Bootstrap 5.3.3 en local (`public/vendor/bootstrap`), CSS maison
  (`public/css/app.css`), JS maison (`public/js/app.js`, `public/js/chatbot.js`)
- Images : `public/images/…` pour le seeder, `storage/app/public/…` pour les
  téléversements des partenaires (symlink `public/storage`)
- `Product`, `Restaurant`, `Category` se lient par **slug** dans les routes
