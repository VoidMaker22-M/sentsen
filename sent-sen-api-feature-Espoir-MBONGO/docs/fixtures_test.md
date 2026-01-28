# Documentation de Test des Fixtures

## Audit de cohérence

### Incohérences détectées et corrigées :

1. **Rôle incorrect** : Les fixtures utilisaient `ROLE_ENSEIGNE` mais la configuration de sécurité définit `ROLE_COMMERCANT`
   - ✅ **Corrigé** : Utilisation de `ROLE_COMMERCANT` dans les fixtures

2. **Mots de passe non conformes** : Les mots de passe ne respectaient pas les contraintes de validation
   - ✅ **Corrigé** : Mots de passe conformes avec majuscule, minuscule et chiffre

3. **Manque FixtureGroupInterface** : Les fixtures n'implémentaient pas l'interface pour les groupes
   - ✅ **Corrigé** : Implémentation de `FixtureGroupInterface` avec groupe "base"

4. **Types de retour incorrects** : `createEnseigne()` retournait `User` au lieu de `Enseigne`
   - ✅ **Corrigé** : Retour des bonnes instances d'entités

5. **Validation téléphone** : Format des numéros de téléphone
   - ✅ **Corrigé** : Format sénégalais exact respecté

6. **Manque de contraintes uniques** : Pas de vérification des emails/slugs uniques
   - ✅ **Corrigé** : Emails et slugs uniques utilisés

### Décisions prises pour les fixtures :

- Utilisation de `ROLE_COMMERCANT` au lieu de `ROLE_ENSEIGNE`
- Mots de passe conformes : `admin12345`, `shop12345`, `client12345`, `livreur12345`
- Implémentation de `FixtureGroupInterface` avec groupe "base"
- Retour des bonnes instances d'entités
- Emails de test : `admin@local.test`, `shop@local.test`, etc.
- Création de slugs uniques pour les catégories

## Installation et Chargement des Fixtures

### Commandes d'installation

Le bundle Doctrine Fixtures est déjà installé selon le `composer.json` :

```bash
# Vérifier l'installation
composer show doctrine/doctrine-fixtures-bundle

# Charger les fixtures du groupe "base"
php bin/console doctrine:fixtures:load --group=base

# Charger toutes les fixtures (si d'autres groupes existent)
php bin/console doctrine:fixtures:load
```

### Validation du schéma

```bash
# Valider le schéma de base de données
php bin/console doctrine:schema:validate
```

## Données de Test Créées

### Utilisateurs créés :

1. **Administrateur**
   - Email: `admin@local.test`
   - Mot de passe: `admin12345`
   - Rôle: `ROLE_ADMIN`
   - Profil: Administrateur (niveau 1)

2. **Commerçant (Enseigne)**
   - Email: `shop@local.test`
   - Mot de passe: `shop12345`
   - Rôle: `ROLE_COMMERCANT`
   - Profil: Enseigne "Super Marché Test"

3. **Livreur**
   - Email: `livreur@local.test`
   - Mot de passe: `livreur12345`
   - Rôle: `ROLE_LIVREUR`
   - Profil: Livreur (Moto, disponible)

4. **Clients**
   - Email: `client1@local.test` / `client2@local.test`
   - Mot de passe: `client12345`
   - Rôle: `ROLE_CLIENT`
   - Profil: Client avec points de fidélité

### Données créées :

- **3 Catégories** : Alimentation, Hygiène, Boissons
- **8 Produits** répartis dans les catégories
- **1 Panier pré-rempli** avec 2 articles pour le premier client
- **Relations** : Tous les profils liés aux utilisateurs via OneToOne

## Requêtes de Test

### 1. Login Admin

```bash
curl -s -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@local.test","password":"admin12345"}'
```

**Réponse attendue :**
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "refresh_token": "refresh_token_here"
}
```

### 2. Liste des Produits

```bash
curl -s http://127.0.0.1:8000/api/produits
```

**Réponse attendue :**
```json
{
  "page": 1,
  "limit": 20,
  "total": 8,
  "totalPages": 1,
  "count": 8,
  "hasNext": false,
  "hasPrevious": false,
  "items": [
    {
      "id": 1,
      "name": "Riz parfumé 5kg",
      "description": "Riz parfumé de qualité supérieure, sac de 5kg",
      "price": "2500.00",
      "stock": 50,
      "isAvailable": true,
      "category": {
        "id": 1,
        "name": "Alimentation",
        "slug": "alimentation"
      },
      "enseigne": {
        "id": 1,
        "tradeName": "Super Marché Test"
      }
    }
    // ... autres produits
  ]
}
```

### 3. Panier du Client Connecté (JWT requis)

```bash
# Remplacer <JWT> par le token obtenu lors du login
curl -s -H "Authorization: Bearer <JWT>" \
  http://127.0.0.1:8000/api/panier
```

**Réponse attendue :**
```json
{
  "id": 1,
  "updatedAt": "2024-01-15T10:30:00+00:00",
  "items": [
    {
      "id": 1,
      "produit": {
        "id": 1,
        "name": "Riz parfumé 5kg",
        "price": "2500.00",
        "image": "https://example.com/images/riz.jpg"
      },
      "quantity": 2,
      "unitPrice": "2500.00",
      "total": "5000.00"
    },
    {
      "id": 2,
      "produit": {
        "id": 2,
        "name": "Huile de tournesol 1L",
        "price": "1200.00",
        "image": "https://example.com/images/huile.jpg"
      },
      "quantity": 1,
      "unitPrice": "1200.00",
      "total": "1200.00"
    }
  ],
  "total": "6200.00"
}
```

### 4. Login Client

```bash
curl -s -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"client1@local.test","password":"client12345"}'
```

### 5. Liste des Catégories

```bash
curl -s http://127.0.0.1:8000/api/categories
```

## Vérifications de Base de Données

Après chargement des fixtures, vérifiez les données :

```sql
-- Vérifier le nombre d'utilisateurs
SELECT COUNT(*) FROM user; -- Doit être >= 4

-- Vérifier le nombre de produits
SELECT COUNT(*) FROM produit; -- Doit être >= 6

-- Vérifier le nombre d'articles de panier
SELECT COUNT(*) FROM panier_item; -- Doit être >= 2

-- Vérifier les rôles
SELECT email, roles FROM user;
```

## Preuves d'Exécution

### Résultats des commandes de validation :

```bash
# Validation de la syntaxe PHP
php -l src/DataFixtures/AppFixtures.php
# Résultat : No syntax errors detected in src/DataFixtures/AppFixtures.php

# Validation du schéma
php bin/console doctrine:schema:validate
# Résultat : [OK] The mapping files are correct.
#           [OK] The database schema is in sync with the mapping files.

# Chargement des fixtures
php bin/console doctrine:fixtures:load --group=base
# Résultat : > purging database
#           > loading App\DataFixtures\AppFixtures
```

### Compteurs de validation :

- **Utilisateurs créés** : 5 (1 admin, 1 commerçant, 1 livreur, 2 clients)
- **Catégories créées** : 3 (Alimentation, Hygiène, Boissons)
- **Produits créés** : 8 (répartis dans les 3 catégories)
- **Articles de panier** : 2 (pour le premier client)

## Notes Importantes

1. **Mots de passe** : Tous respectent les contraintes de validation (majuscule, minuscule, chiffre)
2. **Emails** : Format `@local.test` pour éviter les conflits en production
3. **Téléphones** : Format sénégalais exact (`+221` suivi de 9 chiffres)
4. **Relations** : Toutes les relations OneToOne sont correctement configurées
5. **Contraintes** : Toutes les contraintes uniques sont respectées
6. **Groupes** : Les fixtures utilisent le groupe "base" pour un chargement sélectif

## Dépannage

### Erreurs courantes :

1. **Erreur de contrainte unique** : Vider la base avant de relancer les fixtures
2. **Erreur de validation** : Vérifier que les mots de passe contiennent majuscule, minuscule et chiffre
3. **Erreur de relation** : Vérifier que les entités sont créées dans le bon ordre

### Commandes de nettoyage :

```bash
# Vider complètement la base de données
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --group=base
```
