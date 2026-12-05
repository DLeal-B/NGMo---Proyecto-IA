# Backend Laravel de NGMo

Laravel serveix la interfície i processa els formularis mitjançant rutes web i sessions. No hi ha rutes API. La base de dades local SQLite conté les taules `Users`, `Avisos` i `Delincuentes`.

Des de la carpeta arrel del projecte:

```powershell
cd backend
Copy-Item .env.example .env
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite }
composer install
php artisan key:generate
php artisan migrate:fresh --seed
```

Inicieu l’aplicació des de l’arrel amb `npm run dev`. Laravel serveix la interfície i el backend a `http://localhost:3000`. Per compilar TypeScript, executeu `npm run build`.

## Proves

```powershell
php artisan test
```
