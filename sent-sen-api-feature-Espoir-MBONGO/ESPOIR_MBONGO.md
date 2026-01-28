# BONJOUR MONSIEUR ESPOIT MBONGO

Ce fichier vous servira à comprendre le projet, les fichiers qui le composes et à vouspréciser vos futures tâches.

# Description de l'application

L'application se nomme SENT SEN. SENT SEN est un marketplace des différentes enseignes dans le secteur du consommable au Sénégal. Le client a la possibilité de commander plusieurs produits de différentes enseignes en même temps et à la fin possède un panier unique avec un prix de livraison unique qui est calculé de manière dynamique en fonction de la distance entre les différentes enseigne et lui. Le client a la possibilité de payer ses commandes directement en ligne mais peut aussi payer à la livraison.

# Composition du système (SENT SEN):

SENT SEN est un système composé de:

    - Interface administration (développée avec React);
    - Interface mobile pour les utilisateurs courant (développé avec Flutter);
    - API REST (développé aved Symfony);
    - Base de donnée (PostgreSQL).

Chaque sous-système se trouve dans des répertoire dédié et ne sont pas accessible directement.

# Composition du système backend:

**LANGAGE**: PHP

**FRAMEWORK**: Symfony 7

**PREREQUIS POUR TRAVAIL**: 
    - PHP 8.2+
    - Composer 2.0+
    - PostgreSQL 16+
    - Redis (optionnel, recommandé pour la production)
    - Nginx ou Apache
    - SSL/TLS Certificate

## Installation

### 1. Installation des Dépendances

```bash
# Installation des dépendances de production
composer install --no-dev --optimize-autoloader --no-interaction

# Optimisation de l'autoloader
composer dump-autoload --optimize --classmap-authoritative
```

### 2. Configuration JWT

```bash
# Génération des clés JWT
php bin/console lexik:jwt:generate-keypair

# Vérification des permissions
chmod 600 config/jwt/private.pem
chmod 644 config/jwt/public.pem
```

### 3. Base de Données

```bash
# Création de la base de données
php bin/console doctrine:database:create

# Exécution des migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Validation du schéma
php bin/console doctrine:schema:validate
```

## PACKAGE NECESSAIRE
    - **Entity**: Contient toute les entités mis en place dans le système
    - **Controller**: Contient tous les controller du système
    - **Service**: Contient tous les services de l'application
    - **Config**: contient toute les configuration nécessaire au bon fonctionnement du backend

# TACHES DE MONSIEUR MBONGO

- **TACHES PRINCIPALES**: Consulter, auditer, améliorer le système d'administrations (élément Admin)

- **TACHES SECONDAIRES**:
    - Vérifier l'intégrité de tous les packages
    - Fournir des avis et améliorations pour le système complet de l'API REST
    - Répertorié les erreurs ou incohérences dans les fichiers existants
    - Fournir des rapports réguliers sur l'avancée du travail.

- **INTERDICTION**:
    - Modifier des fichiers (autres que concernant l'ADMIN), sans signalement au préalable
    - Divulger ou transférer les codes sources à une personne tiers
    - Saboter volontairement le fonctionnement du système
    - Ne pas effectuer les tâches principales qui lui ont été attribué. 

# INFORMATIONS
Chaque package possède un fichier.md détaillant les composantes qui s'y trouvent. Cependant, si vous avez des préoccupation veuillez le signaler aux coordonnées suivantes:

**NUMERO**: +221 77 355 02 60
**MAIL**: raymedhi2@gmail.com
**PERSONNE PHYSIQUE**: MANKELE MEDHI RAY