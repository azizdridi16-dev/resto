# 📋 Rapport de tests — Marketplace de restaurants (Délice d'Or)

**Date :** 02/11/2026
**Environnement :** PHP 8.3.36 · Laravel 12 · MariaDB 10.11 (XAMPP, `127.0.0.1:3306`, DB `resto`) · serveur `php artisan serve` (`127.0.0.1:8000`)
**Résultat global :** ✅ **171 vérifications E2E + 2 tests PHPUnit — 0 échec**

> **Note sur l'état actuel :** ce rapport conserve les résultats d'une version antérieure. La migration `2026_11_02_000003_drop_reservations_table` retire les réservations ; les tests et fonctionnalités de réservation décrits ci-dessous ne correspondent donc plus au code actuel. Les demandes de table sont orientées vers le formulaire de contact.

---

## 1. Résumé

| Suite | Objet | Résultat |
|---|---|---|
| `flows_e2e.php` | T-01…T-04, T-06, T-09…T-14 : pages, rôles, CRUD, audit, réservations | **67 PASS / 0 FAIL** |
| `checkout_e2e.php` | T-05 + F-09 → F-17 : panier → commande → suivi | **29 PASS / 0 FAIL** |
| `chatbot_e2e.php` | F-06 : entités, scoring, recommandations | **12/12 OK** |
| `marketplace_e2e.php` | Marketplace multi-restaurants + espace partenaire | **63 PASS / 0 FAIL** |
| `php vendor/bin/phpunit` | Suite formelle Laravel | **OK (2 tests, 2 assertions)** |
| Lint `php -l` | `app/`, `resources/`, `routes/`, `database/`, `config/`, `tests/` | **0 erreur** |

---

## 2. Marketplace multi-restaurants — `marketplace_e2e` (63 checks)

### 2.1 Pages publiques (16)

- `GET /restaurants` → 200, affiche les 4 restaurants, prix en **DT**, **aucun euro résiduel**
- `?q=napoli` → résultat filtré
- `GET /restaurant/pizzeria-napoli` → 200 : ses offres uniquement (pas celles des autres), prix DT
- `GET /restaurant/delice-dor` → 200 : les **3 photos de pizza** sont servies
- `GET /restaurant/inconnu` → 404

### 2.2 Espace restaurant / plateforme (10)

- Invité sur `/espace-restaurant` → renvoi vers `/espace-restaurant/connexion`
- Connexion gérant (`napoli@napoli.tn`) → tableau de bord avec **son** restaurant
- **Un partenaire est refusé de `/admin`** et de `/admin/restaurants` (renvoyé vers son espace)
- Un admin accède à `/admin`, voit la liste des tenants, et **est renvoyé de `/espace-restaurant` vers `/admin`**

### 2.3 CRUD d'offres par le partenaire (14)

- Création → 302, offre **rattachée à Napoli**, visible sur sa page publique, absente de l'annuaire
- **Téléversement d'image** (multipart) → fichier sous `storage/app/public/products/`, servi publiquement en 200
- Modification (routes liées par **slug**) → prix mis à jour
- Publication / retrait en ligne → l'offre disparaît puis réapparaît de la page publique

### 2.4 Isolation multi-tenants — T-09 / T-10 (12)

- Édition, mise à jour, bascule et suppression d'une offre **d'un autre restaurant → 403**
- L'offre étrangère reste intacte (nom et prix inchangés)
- Commandes de démonstration présentes pour chaque tenant
- Le gérant voit **ses** commandes et **jamais** celles des autres ; fiche d'une commande étrangère → 403
- Le partenaire n'accède pas à la fiche admin d'une commande

### 2.5 Règle « un panier = un restaurant » (4)

- Premier ajout (Napoli) → succès
- Ajout d'un article d'un **autre** restaurant → **422** avec message explicite
- Le panier ne contient toujours que l'article Napoli

### 2.6 Commande rattachée (7)

- Commande validée → fiche unique, `orders.restaurant_id = Napoli`
- Panier vidé après commande
- Le gérant retrouve la commande ; **la plateforme voit la même commande**
- Compteur incrémenté

---

## 3. Panier / commande / suivi — `checkout_e2e` (29)

- **T-05** : les prix **forgés** par le navigateur (`0.01`, `999.99`) sont ignorés — sous-total recalculé côté serveur
- Panier vide → commande refusée, aucune création
- Retrait : total = sous-total (aucun frais), statut initial `received`, articles liés, **somme des lignes = sous-total**
- Livraison : frais de zone ajoutés, adresse et zone persistées
- **Montant minimum de zone** appliqué (refus sous 15 DT pour « Centre-ville »)
- Livraison sans adresse → refusée, aucune commande créée
- **F-13 suivi** : référence connue → redirection vers la fiche publique ; référence inconnue → message « Commande introuvable » sans fuite d'information
- Fiche commande publique sans authentification → 200 avec référence et total

---

## 4. Réservations & parcours — `flows_e2e` (67)

- T-07 : date passée refusée, aucune réservation créée
- T-08 : créneau hors horaires refusé · T-08b : `party_size` > 30 refusé
- Capacité par créneau (pending/confirmed) et **capacité propre à chaque restaurant**
- T-01…T-04, T-06 : pages publiques, viewport responsive, absence de fuite d'erreur
- T-09…T-14 : rôles, CRUD, permissions, journal d'audit
- Pages clés : `/`, `/carte`, `/apropos`, `/contact`, `/panier`, `/reservation`, `/suivre-ma-commande`, `/admin/connexion`

---

## 5. Chatbot — `chatbot_e2e` (12/12)

- Détection des entités : catégorie, régime, budget, occasion, envie
- Budget accepté en `euros`, **`dt` / `tnd` / `dinars`**
- Recommandations scorées, prix actuels, **restaurant affiché par carte**
- Message « un panier = un restaurant » dans les réponses à plusieurs restaurants
- Intentions secondaires : horaires, livraison, réservation, paiement, contact, repli

---

## 6. PHPUnit (2)

- `ExampleTest` (Feature, `RefreshDatabase`) : `GET /` → 200 ✅
- `ExampleTest` (Unit) ✅
- Migration `add_restaurant_role_to_users` rendue portable : le `ALTER … MODIFY ENUM`
  n'est exécuté que sur **MySQL** (les tests tournent sur SQLite en mémoire)

---

## 7. Corrections apportées pendant la recette

| # | Symptôme | Cause | Correction |
|---|---|---|---|
| 1 | 500 sur l'espace partenaire | `User::restaurant()` : `BelongsTo` non importé (type résolu dans `App\Models`) | import ajouté |
| 2 | `Call to undefined method …::route()` | `$this->route()` n'existe pas dans un contrôleur | `request()->route()` (3 contrôleurs) |
| 3 | 404/405 sur CRUD offre | routes liées par **slug**, test envoyant des id | URLs en slug |
| 4 | 405 sur bascule | helper de test : POST seulement si corps non vide | corps non vide |
| 5 | Commandes partenaires absentes | seeder : lot unique conditionné à `Order::count() === 0` | lot par restaurant, idempotent par nom client + réconciliation SQL |
| 6 | Commande livraison refusée | panier sous le **montant minimum de zone** (11,80 < 15 DT) | panier de test au-dessus du seuil |
| 7 | Suivi : 200 au lieu d'une redirection | `track()` rendait la vue | redirection vers la fiche canonical + erreur « introuvable » |
| 8 | Échec PHPUnit | migration ENUM en SQL MySQL brut | garde `driverName === 'mysql'` |

---

## 8. Limites connues / hors périmètre

- Paiement en ligne non branché (paiement à la retrait/livraison, cf. § F-11)
- Pas de notification e-mail/SMS (le chatbot et les pages couvrent le parcours)
- Commission marketplace : colonne présente, calcul non appliqué aux totaux
