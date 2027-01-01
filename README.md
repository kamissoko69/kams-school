# KAMSTECH SCHOOL

Socle technique initial du SaaS de gestion scolaire de KAMSTECH GROUP.

## Prérequis

- Docker Desktop démarré avec le moteur Linux/WSL2
- Docker Compose v2+
- VS Code (recommandé)

PHP et Composer ne doivent pas être installés sur Windows : ils sont fournis par le conteneur PHP.

## 1. Préparer le projet

À la racine du dossier :

```powershell
Copy-Item .env.example .env
```

Pour un environnement local uniquement, les mots de passe de `.env` peuvent rester ceux de démonstration. Ils devront impérativement être remplacés avant tout déploiement public.

## 2. Construire l'image PHP

```powershell
docker compose build
```

## 3. Installer Laravel dans le dossier src

Le dossier `src` est volontairement vide au départ. Cette commande télécharge le dernier Laravel stable et l'installe dans le conteneur :

```powershell
docker compose run --rm --no-deps app composer create-project laravel/laravel . --prefer-dist
```

Ne lance cette commande qu'une seule fois, lorsque `src` est vide.

## 4. Démarrer les services

```powershell
docker compose up -d
```

Vérifier :

```powershell
docker compose ps
docker compose logs --tail=80
```

## 5. Générer la clé Laravel et préparer la base

```powershell
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Ouvrir ensuite :

http://localhost:8080

## 6. Installer / compiler les ressources front-end

Après l'installation Laravel :

```powershell
docker compose run --rm node npm install
docker compose run --rm node npm run build
```

Pour le développement avec Vite :

```powershell
docker compose run --rm --service-ports node npm run dev -- --host 0.0.0.0
```

## Commandes utiles

```powershell
docker compose ps
docker compose logs -f app
docker compose logs -f nginx
docker compose logs -f db
docker compose exec app php artisan
docker compose down
```

`docker compose down` conserve les données MySQL.

ATTENTION : `docker compose down -v` supprime aussi le volume MySQL et donc toutes les données locales de cette instance. Ne l'utilise que si tu veux réellement réinitialiser la base.

## Architecture

Lire `docs/ARCHITECTURE.md` avant de commencer les modules métier et `docs/ROADMAP.md` pour l'ordre de développement.

## Important

Ce dépôt est un socle de développement local, pas encore une configuration de production. Avant une mise en ligne, il faudra notamment gérer les secrets, HTTPS, sauvegardes testées, supervision, migrations, files de tâches, durcissement Nginx/PHP et tests de sécurité multi-écoles.
