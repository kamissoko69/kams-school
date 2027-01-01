# Décisions d'architecture — KAMSTECH SCHOOL

## Vision

KAMSTECH SCHOOL est un SaaS multi-établissements exploité par KAMSTECH GROUP. Une seule application centrale héberge plusieurs écoles. Chaque école dispose de son espace, de son identité visuelle, de ses utilisateurs et de ses données.

## Socle technique initial

- Laravel : backend, règles métier, authentification, validation et API éventuelles.
- MySQL 8.4 : persistance.
- PHP-FPM 8.4 + Nginx : exécution web.
- Blade + Tailwind + Vite : interface web initiale.
- Docker Compose : environnement reproductible.
- Node 24 : compilation des ressources front-end, exécutée à la demande.

On privilégie un monolithe modulaire Laravel au départ : plus simple à développer, tester et exploiter qu'une architecture microservices prématurée.

## Multi-tenant : règle de conception

Le choix « application centralisée » ne signifie pas que toutes les écoles partagent leurs données sans séparation.

Stratégie de départ proposée : base MySQL partagée avec une clé `school_id` sur chaque table métier appartenant à une école, et tables de plateforme distinctes pour l'administration centrale, les offres et les abonnements.

Garde-fous obligatoires avant toute donnée réelle :
1. Résoudre l'école depuis le domaine / sous-domaine ou un domaine personnalisé vérifié.
2. Définir un contexte tenant côté serveur pour chaque requête.
3. Ne jamais faire confiance à un `school_id` fourni librement par le navigateur.
4. Appliquer des scopes tenant-aware et des policies/permissions côté serveur.
5. Ajouter des contraintes uniques composites incluant `school_id` lorsque nécessaire.
6. Scoper aussi les fichiers, exports, tâches en arrière-plan, caches, notifications et recherches.
7. Tester systématiquement qu'un utilisateur de l'école A ne peut lire, modifier, exporter ou supprimer les données de l'école B.
8. Séparer explicitement les rôles plateforme des rôles propres à une école.

Un scope Eloquent seul n'est pas une frontière de sécurité suffisante : les contrôleurs, services, policies, jobs et tests doivent tous respecter le contexte tenant.

Si les exigences de clients importants le demandent, l'architecture pourra évoluer vers une base de données par école. Cette décision sera prise avant la commercialisation à grande échelle, pas au hasard au milieu du développement.

## Domaines envisagés

- `kamstech.com` : site de présentation de l'entreprise / du produit.
- `app.kamstech.com` : accès central à la plateforme.
- `ecole-slug.kamstech.com` : espace d'une école, après validation du domaine et du routage tenant.

Les domaines sont indicatifs et ne sont pas encore configurés.

## Modules métier

1. Plateforme : écoles, plans, abonnements, paiements, support, audit.
2. Identité et accès : utilisateurs, rôles, permissions, invitations, réinitialisation.
3. Configuration école : année scolaire, cycles, niveaux, classes, matières, coefficients.
4. Scolarité : élèves, responsables légaux, inscriptions, dossiers.
5. Personnel : enseignants et autres employés.
6. Pédagogie : emploi du temps, présence, évaluations, examens, notes, bulletins.
7. Finance : frais, échéanciers, factures, reçus, paiements, impayés.
8. Communication : annonces et notifications.
9. Pilotage : tableaux de bord, rapports et exports.
10. Portails : parents et élèves.

## Règles de développement

- Chaque fonctionnalité doit avoir migrations, modèles, validation, autorisation et tests.
- Les montants financiers utilisent des types décimaux / entiers en unité monétaire, jamais des flottants.
- Les dates scolaires doivent être gérées explicitement avec le fuseau horaire configuré.
- Les suppressions sensibles doivent être auditables.
- Les changements de schéma passent par des migrations versionnées.
- Les données personnelles doivent être limitées aux besoins réels de l'école.
- Les exports et pièces jointes doivent respecter le tenant courant.
