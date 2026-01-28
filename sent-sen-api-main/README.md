# SENT-SEN API - Application de Commerce Multi-Enseignes

## 📋 Description

SENT-SEN est une application de commerce multi-enseignes avec service de livraison intégré. Cette API backend développée avec Symfony 7.1 permet de gérer :

- **Multi-enseignes** : Gestion de plusieurs commerces sur une seule plateforme
- **Catalogue de produits** : Catégorisation hiérarchique et recherche avancée
- **Panier et commandes** : Gestion complète du processus d'achat
- **Système de livraison** : Attribution automatique et suivi en temps réel
- **Paiements** : Support de plusieurs méthodes (OM, WAVE, FREE Money, CASH)
- **Notifications** : Système de notifications en temps réel

## 🏗️ Architecture

### Entités Principales

- **User** : Utilisateur de base avec système de rôles
- **Client** : Profil client avec points de fidélité
- **Enseigne** : Commerce avec gestion des produits
- **Livreur** : Livreur avec géolocalisation
- **Administrateur** : Gestionnaire de la plateforme
- **Produit** : Produits avec stock et catégorisation
- **Commande** : Commandes avec sous-commandes par enseigne
- **Livraison** : Suivi des livraisons avec statuts

### Système de Rôles

- `ROLE_CLIENT` : Accès client (panier, commandes)
- `ROLE_ADMIN` : Accès administrateur (métriques, logs)
- Rôles spécialisés pour enseignes et livreurs

## 🚀 Fonctionnalités Implémentées

### ✅ Authentification et Sécurité
- **JWT Authentication** : Tokens sécurisés avec TTL configurable
- **Validation des données** : DTOs avec contraintes Symfony Validator
- **Gestion d'erreurs centralisée** : Réponses JSON standardisées
- **CORS configuré** : Support des appels cross-origin

### ✅ Gestion des Produits
- **Catalogue optimisé** : Requêtes avec jointures pour éviter N+1
- **Recherche et filtrage** : Par nom, catégorie, enseigne
- **Pagination** : Support complet avec métadonnées
- **Gestion du stock** : Mise à jour automatique lors des commandes

### ✅ Système de Panier
- **Panier persistant** : Sauvegarde automatique par client
- **Validation du stock** : Vérification en temps réel
- **Calcul des totaux** : Snapshot des prix au moment de l'ajout
- **Gestion des quantités** : Ajout/modification/suppression

### ✅ Processus de Commande
- **Création automatique** : Depuis le panier avec validation
- **Sous-commandes** : Séparation par enseigne pour la préparation
- **Codes de sécurité** : QR Code et PIN pour la livraison
- **Calcul des frais** : Livraison avec réductions fidélité

### ✅ Système de Livraison
- **Attribution automatique** : Algorithme de sélection des livreurs
- **Suivi en temps réel** : Géolocalisation et statuts
- **Validation de livraison** : Codes PIN/QR pour confirmation
- **Gestion des statuts** : Workflow complet de livraison

### ✅ Paiements
- **Multi-méthodes** : OM, WAVE, FREE Money, CASH
- **Statuts de transaction** : Suivi complet du processus
- **Références** : Traçabilité des paiements
- **Webhooks** : Support pour les notifications externes

### ✅ Administration
- **Métriques en temps réel** : Commandes, taux de succès, paniers abandonnés
- **Logs d'événements** : Audit trail complet
- **Gestion des utilisateurs** : Administration des rôles

## 🛠️ Technologies Utilisées

- **Symfony 7.1** : Framework PHP moderne
- **Doctrine ORM** : Mapping objet-relationnel
- **PostgreSQL** : Base de données relationnelle
- **JWT** : Authentification stateless
- **OpenAPI/Swagger** : Documentation API interactive
- **PHPUnit** : Tests unitaires et d'intégration

## 📁 Structure du Projet

```
src/
├── Controller/          # Contrôleurs API
│   ├── AuthController.php
│   ├── CatalogueController.php
│   ├── PanierController.php
│   ├── CommandeController.php
│   ├── LivraisonController.php
│   ├── PaiementController.php
│   ├── EnseigneController.php
│   ├── NotificationController.php
│   └── AdminController.php
├── Entity/             # Entités Doctrine
├── Repository/         # Repositories optimisés
├── DTO/               # Data Transfer Objects
├── Service/           # Services métier
├── EventListener/     # Gestionnaires d'événements
└── Tests/            # Tests unitaires et d'intégration
```

## 🔧 Installation

### Prérequis
- PHP 8.2+
- Composer
- PostgreSQL
- Symfony CLI (optionnel)

### Étapes d'installation

1. **Cloner le projet**
```bash
git clone <repository-url>
cd sent-sen-api
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configuration de l'environnement**
```bash
cp .env .env.local
# Éditer .env.local avec vos paramètres
```

4. **Configuration de la base de données**
```bash
# Créer la base de données
php bin/console doctrine:database:create

# Exécuter les migrations
php bin/console doctrine:migrations:migrate
```

5. **Générer les clés JWT**
```bash
php bin/console lexik:jwt:generate-keypair
```

6. **Lancer le serveur**
```bash
symfony serve
# ou
php -S localhost:8000 -t public
```

## 📚 Documentation API

La documentation API est disponible via Swagger UI :
- **URL** : `http://localhost:8000/api/doc`
- **Format** : OpenAPI 3.0
- **Authentification** : Bearer Token (JWT)

### Endpoints Principaux

#### Authentification
- `POST /api/auth/register` - Inscription
- `POST /api/auth/login` - Connexion
- `GET /api/users/me` - Profil utilisateur

#### Catalogue
- `GET /api/categories` - Liste des catégories
- `GET /api/produits` - Liste des produits (avec filtres)
- `GET /api/produits/{id}` - Détail d'un produit

#### Panier
- `GET /api/panier` - Récupérer le panier
- `POST /api/panier/items` - Ajouter un article
- `PATCH /api/panier/items/{id}` - Modifier la quantité
- `DELETE /api/panier/items/{id}` - Supprimer un article

#### Commandes
- `POST /api/commandes` - Créer une commande
- `GET /api/commandes` - Liste des commandes
- `GET /api/commandes/{id}` - Détail d'une commande
- `POST /api/commandes/{id}/annuler` - Annuler une commande

#### Livraison
- `GET /api/livreur/assignations` - Assignations du livreur
- `POST /api/livraisons/{id}/pickup` - Marquer comme récupéré
- `POST /api/livraisons/{id}/position` - Mettre à jour la position
- `POST /api/livraisons/{id}/cloturer` - Clôturer la livraison

## 🧪 Tests

### Lancer les tests
```bash
# Tous les tests
php bin/phpunit

# Tests spécifiques
php bin/phpunit tests/Service/ValidationServiceTest.php
php bin/phpunit tests/Controller/AuthControllerTest.php
```

### Couverture des tests
- **Services** : ValidationService, ApiResponseService
- **Contrôleurs** : AuthController (tests d'intégration)
- **DTOs** : Validation des données d'entrée

## 🔒 Sécurité

### Authentification
- **JWT Tokens** : TTL de 3600 secondes
- **Clés asymétriques** : RSA pour la signature
- **Refresh tokens** : Support pour le renouvellement

### Validation
- **Contraintes Symfony** : Validation robuste des données
- **Sanitisation** : Protection contre les injections
- **Rate limiting** : Protection contre les abus

### CORS
- **Origines configurées** : Contrôle des domaines autorisés
- **Méthodes autorisées** : GET, POST, PUT, PATCH, DELETE
- **Headers** : Content-Type, Authorization

## 📊 Monitoring et Logs

### Métriques Administrateur
- Commandes du jour
- Taux de succès des paiements
- Paniers abandonnés
- Logs d'événements

### Logs d'Application
- **Monolog** : Logs structurés
- **EventLog** : Audit trail des actions
- **Niveaux** : DEBUG, INFO, WARNING, ERROR

## 🚀 Déploiement

### Environnement de Production
1. **Variables d'environnement** : Configuration sécurisée
2. **Base de données** : PostgreSQL optimisé
3. **Cache** : Redis pour les performances
4. **Logs** : Centralisation avec ELK Stack

### Docker (optionnel)
```bash
# Build et run avec Docker Compose
docker-compose up -d
```

## 🤝 Contribution

### Standards de Code
- **PSR-12** : Standards de codage PHP
- **PHPStan** : Analyse statique
- **PHP-CS-Fixer** : Formatage automatique

### Workflow
1. Fork du projet
2. Création d'une branche feature
3. Tests et validation
4. Pull request avec description détaillée

## 📝 Changelog

### Version 1.0.0 (Actuelle)
- ✅ Système d'authentification JWT
- ✅ Gestion complète des produits et catégories
- ✅ Panier persistant avec validation
- ✅ Processus de commande automatisé
- ✅ Système de livraison avec suivi
- ✅ Paiements multi-méthodes
- ✅ Administration et métriques
- ✅ Tests unitaires et d'intégration
- ✅ Documentation API complète
- ✅ Gestion d'erreurs centralisée
- ✅ Optimisation des requêtes

## 📞 Support

Pour toute question ou problème :
- **Email** : support@sentsen.com
- **Documentation** : `/api/doc`
- **Issues** : GitHub Issues

## 📄 Licence

Ce projet est sous licence propriétaire. Tous droits réservés.

---

**SENT-SEN API** - Développé avec ❤️ en Symfony 7.1
