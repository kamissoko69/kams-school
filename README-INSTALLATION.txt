KAMSTECH SCHOOL — CORE V1
=========================

Cible : Laravel 13 / PHP 8.4 / MySQL 8.4.
Ce paquet ajoute le premier noyau SaaS : authentification administrateur plateforme,
gestion des établissements, domaines, abonnements de base et rattachements utilisateurs.

IMPORTANT
- Sauvegarder le dossier src avant application.
- Ne pas supprimer le volume Docker MySQL.
- Ne pas remplacer .env.
- Cette version crée les migrations, modèles, contrôleurs, middleware, routes, vues et seeders.

1) Extraire le contenu du ZIP dans le dossier racine :
   C:\Users\...\Desktop\Kams School Pro
   Le dossier "src" du ZIP doit fusionner avec le dossier "src" existant.
   Accepter le remplacement de routes/web.php et DatabaseSeeder.php si demandé.
   Les autres fichiers sont nouveaux.

2) Dans src/.env, ajouter ces deux lignes avec des valeurs personnelles :
   KAMSTECH_ADMIN_EMAIL=admin@kamstech.local
   KAMSTECH_ADMIN_PASSWORD=Remplacer-Par-Un-Mot-De-Passe-Long-Et-Unique

   Ne jamais publier ce fichier ni partager ce mot de passe.

3) Depuis PowerShell, à la racine Kams School Pro :
   docker compose exec app php artisan migrate
   docker compose exec app php artisan db:seed
   docker compose exec app php artisan optimize:clear

4) Ouvrir :
   http://localhost:8080/admin/login

5) Se connecter avec l'adresse et le mot de passe définis dans src/.env.

ROUTES
- /admin/login : connexion
- /admin : tableau de bord
- /admin/schools : liste des établissements
- /admin/schools/create : création
- /admin/schools/{school}/edit : modification
- /admin/logout : déconnexion (POST)

SÉCURITÉ ET LIMITES DE CETTE VERSION
- L'accès central est protégé par le rôle platform_admin.
- Le compte initial est créé par le seeder depuis les variables d'environnement.
- Les écoles sont identifiées par UUID public et slug unique.
- Les domaines sont uniques.
- La table school_user permet les appartenances multiples et rôles par école.
- Le middleware d'école est fourni mais n'est pas encore activé sur les routes centrales.
- Les abonnements sont un socle de données, pas une facturation automatisée.
- Ne pas déployer en production en l'état : HTTPS, configuration de production,
  politique de sauvegarde/restauration, tests d'isolation, audit complet et durcissement
  de l'authentification restent à réaliser.
