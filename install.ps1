$ErrorActionPreference = "Stop"

Write-Host "=== KAMSTECH SCHOOL : initialisation locale ===" -ForegroundColor Cyan

if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    Write-Host "Fichier .env Docker créé."
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    throw "Docker est introuvable. Démarre Docker Desktop et réessaie."
}

docker info *> $null
if ($LASTEXITCODE -ne 0) {
    throw "Le moteur Docker ne répond pas. Démarre Docker Desktop."
}

if ((Test-Path "src\artisan") -or (Get-ChildItem "src" -Force | Where-Object { $_.Name -ne ".gitkeep" })) {
    throw "Le dossier src n'est pas vide. Pour éviter d'écraser ton code, le script s'arrête."
}

docker compose build
if ($LASTEXITCODE -ne 0) { throw "Échec de la construction Docker." }

docker compose run --rm --no-deps app composer create-project laravel/laravel . --prefer-dist
if ($LASTEXITCODE -ne 0) { throw "Échec de l'installation Laravel." }

docker compose up -d
if ($LASTEXITCODE -ne 0) { throw "Échec du démarrage des services." }

docker compose exec app php artisan key:generate
if ($LASTEXITCODE -ne 0) { throw "Échec de la génération de APP_KEY." }

docker compose exec app php artisan migrate
if ($LASTEXITCODE -ne 0) { throw "Échec des migrations initiales." }

Write-Host ""
Write-Host "Installation terminée. Ouvre http://localhost:8080" -ForegroundColor Green
Write-Host "Vérifie les services avec : docker compose ps"
