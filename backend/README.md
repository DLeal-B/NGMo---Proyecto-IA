# Backend Laravel de NGMo

El backend conserva les rutes JSON que utilitza el frontend i persisteix les dades a MySQL. La configuració de connexió és a `.env`; consulteu la [guia d’instal·lació](../docs/04-instalacion.md).

```powershell
Copy-Item .env.example .env
# Configureu les dades MySQL a .env
composer install
php artisan key:generate
php artisan migrate
php artisan ngmo:import-sqlite
php artisan serve --host=localhost --port=5180
```

La importació llegeix `database/legacy-ngmo.sqlite` i conserva els identificadors i les relacions de les dades prèvies.

Després de configurar MySQL i importar les dades, podeu iniciar frontend i backend junts des de l’arrel amb `npm run dev`. Per iniciar només Laravel, utilitzeu `php artisan serve --host=localhost --port=5180`.

## Proves

```powershell
php artisan test
```
