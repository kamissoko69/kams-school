# KAMSTECH SCHOOL

\<p align="center">
&#x20; \<strong>La gestion scolaire, simplement et intelligemment.\</strong>
\</p>

\<p align="center">
&#x20; Une plateforme SaaS de gestion scolaire multi-établissements développée par KAMSTECH GROUP.
\</p>

\<p align="center">
&#x20; \<img src="[https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel\&logoColor=white)" alt="Laravel 13">
&#x20; \<img src="[https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php\&logoColor=white)" alt="PHP 8.4">
&#x20; \<img src="[https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql\&logoColor=white)" alt="MySQL 8.4">
&#x20; \<img src="[https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker\&logoColor=white)" alt="Docker">
&#x20; \<img src="[https://img.shields.io/badge/Status-Active%20Development-success](https://img.shields.io/badge/Status-Active%20Development-success)" alt="Development">
\</p>

---

## Présentation

**KAMSTECH SCHOOL** est une solution SaaS de gestion scolaire conçue pour accompagner les établissements dans la gestion quotidienne de leurs activités administratives, pédagogiques et financières.

Développée par **KAMSTECH GROUP**, la plateforme repose sur une architecture centralisée permettant de gérer plusieurs établissements au sein d'une même application, tout en séparant leurs utilisateurs, leurs espaces de travail et leurs données.

L'objectif est de proposer aux établissements scolaires une solution moderne, accessible et adaptée aux réalités du système éducatif malien, avec une architecture pensée pour évoluer vers d'autres marchés.

### Notre vision

- Digitaliser les processus administratifs des établissements scolaires.
- Simplifier le suivi des élèves et du personnel.
- Automatiser les opérations pédagogiques et les calculs scolaires.
- Améliorer le suivi financier des établissements.
- Centraliser les informations dans un environnement sécurisé.
- Construire une plateforme évolutive capable d'accompagner plusieurs établissements.

---

## Fonctionnalités

### 1. Administration centrale

L'administration centrale permet à KAMSTECH GROUP de superviser les établissements enregistrés sur la plateforme.

- Tableau de bord central.
- Création et gestion des établissements.
- Modification des informations des établissements.
- Activation et désactivation des établissements.
- Création des comptes administrateurs d'établissement.
- Gestion des accès à l'administration centrale.

### 2. Gestion des établissements

Chaque établissement possède son propre espace de gestion.

- Tableau de bord scolaire.
- Configuration des paramètres de l'établissement.
- Gestion des années scolaires.
- Gestion des périodes scolaires.
- Organisation des cycles et niveaux.
- Gestion des classes.
- Gestion des matières.
- Affectation des matières aux classes.
- Affectation des enseignants aux matières et aux classes.

### 3. Gestion des élèves

- Enregistrement des élèves.
- Gestion des dossiers scolaires.
- Modification des informations.
- Affectation aux classes.
- Consultation des listes d'élèves.
- Importation des élèves depuis des fichiers compatibles.
- Prévisualisation des données avant confirmation de l'importation.

### 4. Gestion du personnel

- Enregistrement des employés.
- Gestion des informations du personnel.
- Modification des dossiers.
- Organisation du personnel de l'établissement.
- Affectation des enseignants aux classes et matières.
- Suivi des présences du personnel.

### 5. Gestion pédagogique

- Organisation des années scolaires.
- Gestion des périodes et trimestres.
- Gestion des matières et coefficients.
- Création des évaluations.
- Gestion des devoirs et compositions.
- Saisie et modification des notes.
- Calcul des moyennes.
- Classement des élèves.
- Génération des bulletins scolaires.
- Gestion des appréciations.

### 6. Bulletins scolaires maliens

KAMSTECH SCHOOL intègre un moteur de calcul des résultats scolaires prenant en compte les règles de calcul définies dans le projet pour les cycles du système éducatif malien.

**Premier cycle fondamental (1re à 6e année)**

Calcul de la moyenne générale à partir des moyennes des matières :

Moyenne générale = Somme des moyennes / Nombre de matières.

**Deuxième cycle fondamental (7e à 9e année) et lycée (10e à 12e année)**

Calcul de la moyenne de chaque matière :

MG = (MOY.CL + 2 × N.COMPO) / 3

Calcul de la moyenne générale pondérée :

Moyenne générale = Σ(MG × Coefficient) / Σ(Coefficients).

Fonctionnalités associées :

- Calcul automatique des moyennes.
- Prise en compte des coefficients.
- Calcul des points.
- Classement des élèves.
- Gestion des ex æquo.
- Appréciations et mentions.
- Statistiques de classe.
- Prise en compte des absences et retards.
- Impression des bulletins individuels.
- Impression des bulletins de classe.

*Les règles doivent être validées avec les textes scolaires applicables avant toute utilisation officielle par un établissement.*

### 7. Gestion des présences et absences

- Enregistrement des présences des élèves.
- Suivi de l'historique des présences.
- Gestion des absences.
- Justification des absences.
- Gestion des retards.
- Suivi des présences du personnel.
- Intégration du bilan des absences dans les bulletins.

### 8. Gestion financière

Le module financier permet de suivre les opérations financières liées à la scolarité.

- Gestion des niveaux tarifaires.
- Définition des frais scolaires.
- Gestion des contrats de frais des élèves.
- Gestion des frais supplémentaires.
- Création des échéanciers.
- Gestion des factures.
- Enregistrement des paiements.
- Gestion des reçus.
- Gestion des remboursements.
- Gestion des annulations de paiements.
- Consultation des rapports financiers.

### 9. Sécurité et gestion des accès

La plateforme intègre une gestion des rôles et des autorisations.

Les rôles définis comprennent :

| Rôle                      | Responsabilité                 |
| ------------------------- | ------------------------------ |
| Administrateur plateforme | Administration centrale        |
| Administrateur école      | Gestion de l'établissement     |
| Directeur                 | Supervision de l'établissement |
| Enseignant                | Activités pédagogiques         |
| Comptable                 | Opérations financières         |
| Surveillant               | Suivi et supervision           |

Les rôles parent et élève sont également prévus dans le modèle des rôles de la plateforme.

Les mécanismes de sécurité comprennent notamment :

- Authentification.
- Protection des espaces privés.
- Contrôle des accès par rôle.
- Vérification de l'appartenance à un établissement.
- Protection des routes sensibles.
- Limitation des tentatives de connexion.
- Journalisation des événements d'audit.

---

## Architecture technique

KAMSTECH SCHOOL utilise une architecture monolithique modulaire basée sur Laravel.

### Technologies utilisées

| Technologie    | Utilisation                |
| -------------- | -------------------------- |
| PHP 8.4        | Langage backend            |
| Laravel 13     | Framework applicatif       |
| MySQL 8.4      | Base de données            |
| Nginx          | Serveur web                |
| PHP-FPM        | Exécution PHP              |
| Blade          | Templates de l'interface   |
| Tailwind CSS 4 | Styles de l'interface      |
| Vite 8         | Compilation des ressources |
| Node.js 24     | Environnement frontend     |
| Docker         | Conteneurisation           |
| Docker Compose | Orchestration locale       |
| PHPUnit 12     | Tests automatisés          |

### Architecture Docker

L'environnement de développement repose sur plusieurs services :

- **App :** application Laravel exécutée avec PHP-FPM.
- **Nginx :** réception et traitement des requêtes HTTP.
- **DB :** serveur de base de données MySQL.
- **Node :** compilation et développement des ressources frontend.

Le service Node est lancé à la demande à travers le profil Docker `tools`.

### Schéma simplifié

```text
              UTILISATEUR
                   |
                   v
             SERVEUR NGINX
                   |
                   v
              PHP-FPM
                   |
                   v
            APPLICATION LARAVEL
                   |
          +--------+--------+
          |                 |
          v                 v
     BASE MYSQL       LOGIQUE MÉTIER
                          |
            +-------------+-------------+
            |             |             |
            v             v             v
         SCOLARITÉ     FINANCES     PÉDAGOGIE
```

---

## Installation et lancement

### Prérequis

- Windows 10/11 ou environnement Linux compatible.
- Docker Desktop.
- Docker Desktop configuré avec WSL2 et le moteur Linux.
- Docker Compose v2 ou supérieur.
- Git.
- Visual Studio Code (recommandé).

**PHP, Composer, MySQL et Node.js ne nécessitent pas d'installation locale pour cet environnement : ils sont fournis ou exécutés dans les conteneurs correspondants.**

### 1. Cloner le dépôt

```powershell
git clone https://github.com/kamissoko69/kams-school.git

cd kams-school
```

### 2. Préparer les fichiers d'environnement

À la racine du projet :

```powershell
Copy-Item .env.example .env
```

Dans le dossier `src` :

```powershell
Copy-Item src/.env.example src/.env
```

Le premier fichier configure Docker Compose.

Le second configure l'application Laravel.

Les fichiers `.env` sont exclus du dépôt Git et ne doivent jamais être publiés.

### 3. Construire les conteneurs

```powershell
docker compose build
```

### 4. Démarrer les services

```powershell
docker compose up -d
```

Vérifier leur état :

```powershell
docker compose ps
```

Consulter les journaux :

```powershell
docker compose logs --tail=80
```

### 5. Installer les dépendances PHP

```powershell
docker compose exec app composer install
```

### 6. Générer la clé Laravel

```powershell
docker compose exec app php artisan key:generate
```

### 7. Exécuter les migrations

```powershell
docker compose exec app php artisan migrate
```

### 8. Installer les dépendances frontend

```powershell
docker compose --profile tools run --rm node npm ci
```

### 9. Compiler les ressources

```powershell
docker compose --profile tools run --rm node npm run build
```

### 10. Accéder à l'application

Ouvrir dans le navigateur :

[http://localhost:8080](http://localhost:8080)

L'application est alors accessible sur l'environnement local.

---

## Commandes utiles

### Docker

```powershell
# Afficher les services
docker compose ps

# Démarrer les services
docker compose up -d

# Arrêter les services
docker compose down

# Reconstruire les images
docker compose build

# Consulter les journaux
docker compose logs --tail=100

# Suivre les logs Laravel
docker compose logs -f app

# Suivre les logs Nginx
docker compose logs -f nginx

# Suivre les logs MySQL
docker compose logs -f db
```

### Laravel

```powershell
# Afficher les commandes Artisan
docker compose exec app php artisan

# Vérifier les routes
docker compose exec app php artisan route:list

# Afficher les migrations
docker compose exec app php artisan migrate:status

# Exécuter les migrations
docker compose exec app php artisan migrate

# Vider les caches
docker compose exec app php artisan optimize:clear
```

### Frontend

```powershell
# Compiler les ressources
docker compose --profile tools run --rm node npm run build

# Lancer Vite en développement
docker compose --profile tools run --rm --service-ports node npm run dev -- --host 0.0.0.0
```

### Tests

```powershell
# Exécuter les tests automatisés
docker compose exec app php artisan test
```

Les tests sont organisés en deux catégories :

- Tests unitaires.
- Tests fonctionnels (Feature Tests).

---

## Structure du projet

```text
kams-school/
│
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       └── conf.d/
│           └── app.ini
│
├── docs/
│   ├── ARCHITECTURE.md
│   └── ROADMAP.md
│
├── src/
│   ├── app/
│   │   ├── Exports/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   └── Middleware/
│   │   ├── Imports/
│   │   ├── Models/
│   │   ├── Providers/
│   │   ├── Services/
│   │   └── Support/
│   │
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   │
│   ├── public/
│   ├── resources/
│   │   ├── css/
│   │   ├── js/
│   │   └── views/
│   │
│   ├── routes/
│   ├── storage/
│   ├── tests/
│   ├── composer.json
│   ├── package.json
│   └── artisan
│
├── .dockerignore
├── .env.example
├── .gitignore
├── Dockerfile
├── docker-compose.yml
├── install.ps1
└── README.md
```

---

## Architecture multi-établissements

KAMSTECH SCHOOL est conçu autour d'une plateforme centralisée permettant de gérer plusieurs établissements.

Chaque établissement dispose de ses propres informations, utilisateurs, classes, élèves et données métier.

La séparation des données repose notamment sur :

- L'identification de l'établissement.
- Les relations entre les données et leur établissement.
- Les contrôles d'accès côté serveur.
- Les middlewares dédiés aux espaces scolaires.
- Les vérifications des autorisations.

L'objectif est de garantir qu'un établissement ne puisse pas accéder aux informations d'un autre établissement.

Cette isolation doit continuer à être vérifiée par des tests de sécurité à chaque évolution importante.

---

## Sauvegarde et données

La base de données MySQL utilise un volume Docker persistant.

Pour arrêter les services sans supprimer les données :

```powershell
docker compose down
```

Pour redémarrer :

```powershell
docker compose up -d
```

**Attention :**

```powershell
docker compose down -v
```

Cette commande supprime également les volumes associés au projet et peut donc entraîner la perte des données MySQL locales.

Ne l'utilise pas sans avoir préalablement sauvegardé les données.

---

## Sécurité et environnement de production

L'environnement Docker fourni est destiné au développement local.

Avant toute mise en production, plusieurs opérations sont indispensables :

- Remplacement de tous les mots de passe de démonstration.
- Configuration sécurisée des variables d'environnement.
- Désactivation du mode debug.
- Configuration du nom de domaine.
- Mise en place du HTTPS.
- Sécurisation de Nginx et PHP-FPM.
- Configuration des sauvegardes automatiques.
- Tests de restauration des sauvegardes.
- Vérification de l'isolation entre établissements.
- Vérification des permissions et des rôles.
- Tests de charge.
- Mise en place d'une supervision.
- Configuration des tâches en arrière-plan et des files d'attente selon les besoins.

La publication du code sur GitHub ne signifie pas que l'application est déjà déployée en production.

---

## Documentation complémentaire

Les documents suivants accompagnent le développement :

| Document                  | Description                                   |
| ------------------------- | --------------------------------------------- |
| `docs/ARCHITECTURE.md`    | Vision et décisions architecturales           |
| `docs/ROADMAP.md`         | Feuille de route du projet                    |
| `README-INSTALLATION.txt` | Instructions d'installation                   |
| `GEMINI.md`               | Contexte et instructions de travail du projet |

---

## Feuille de route

Les évolutions envisagées pour KAMSTECH SCHOOL comprennent :

- Finalisation et renforcement de l'isolation multi-établissements.
- Extension des fonctionnalités pédagogiques.
- Amélioration des bulletins scolaires.
- Développement des espaces parents et élèves.
- Notifications et communication.
- Gestion des abonnements SaaS.
- Personnalisation de l'identité visuelle par établissement.
- Paiement des abonnements.
- Déploiement sur une infrastructure cloud.
- Sauvegardes et supervision de production.
- Optimisation des performances et de la sécurité.

Les évolutions seront intégrées progressivement, avec validation fonctionnelle et technique.

---

## À propos de KAMSTECH GROUP

**KAMSTECH GROUP** développe des solutions numériques destinées à accompagner la transformation digitale des organisations et des entreprises.

KAMSTECH SCHOOL s'inscrit dans cette vision : mettre la technologie au service des établissements scolaires et faciliter leur transition vers une gestion numérique moderne.

**Projet :** KAMSTECH SCHOOL
**Organisation :** KAMSTECH GROUP
**Dépôt GitHub :** [https://github.com/kamissoko69/kams-school](https://github.com/kamissoko69/kams-school)

---

\<p align="center">   \<strong>KAMSTECH SCHOOL\</strong>\<br>   Digitaliser la gestion scolaire. Simplifier le quotidien. Préparer l'avenir. \</p>
