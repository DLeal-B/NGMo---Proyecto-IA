# Instal·lació de NGMo

## Requisits

- Node.js LTS i npm.
- PHP 8.3 o superior, amb les extensions `pdo_mysql` i `pdo_sqlite`.
- Composer.
- MySQL 8 o compatible.
- Git i un navegador actual.

## 1. Obtenir i compilar el projecte

```powershell
git clone https://github.com/DLeal-B/NGMo---Proyecto-IA.git NGMo
cd NGMo
npm ci
npm run build
```

## 2. Preparar MySQL

Inicieu MySQL i creeu la base de dades i un usuari exclusiu per a l’aplicació. Podeu executar aquestes ordres a MySQL Workbench connectat amb un compte administrador:

```sql
CREATE DATABASE ngmo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ngmo_app'@'localhost' IDENTIFIED BY 'elige-una-clave-segura';
GRANT ALL PRIVILEGES ON ngmo.* TO 'ngmo_app'@'localhost';
```

Des de la carpeta arrel del repositori:

```powershell
cd backend
Copy-Item .env.example .env
```

Editeu `backend/.env`: manteniu `DB_CONNECTION=mysql`, `DB_DATABASE=ngmo` i `DB_USERNAME=ngmo_app`; poseu a `DB_PASSWORD` la mateixa contrasenya que vau utilitzar en crear l’usuari. No utilitzeu `root` per a l’aplicació.

## 3. Instal·lar Laravel i transferir les dades SQLite

Des de `backend`:

```powershell
composer install
php artisan key:generate
php artisan migrate
php artisan ngmo:import-sqlite
```

La importació llegeix `backend/database/legacy-ngmo.sqlite`, que conté la base SQLite anterior. Migra els usuaris, avisos, persones i sessions conservant identificadors i relacions. Les contrasenyes en text pla de l’origen es guarden com hashes segurs a MySQL. L’ordre és important: executeu `migrate` abans d’importar i no executeu `db:seed` abans de la importació.

L’importador es pot tornar a executar: no duplica registres idèntics i cancel·la tota la transacció quan troba un ID que ja existeix amb dades diferents. Per importar un altre fitxer, indiqueu-ne la ruta:

```powershell
php artisan ngmo:import-sqlite C:\backups\ngmo.db
```

La base SQLite d’origen es conserva com a còpia de migració; l’aplicació en funcionament només utilitza MySQL.

## 4. Iniciar frontend i backend junts

Des de l’arrel del repositori, executeu:

```powershell
npm run dev
```

El comandament inicia els dos serveis: el frontend a `http://localhost:3000` i Laravel a `http://localhost:5180/api`. Atureu processos `npm run dev` anteriors abans d’iniciar-los.

## 5. Comprovacions

1. La pàgina principal mostra els avisos importats i el mapa.
2. Es pot iniciar sessió amb un compte importat.
3. Un usuari registrat pot publicar un avís.
4. El compte de policia pot certificar avisos.
5. El compte d’administració pot modificar i eliminar avisos.

Els comptes de demostració originals són `admin` i `policia`, amb contrasenya inicial `1234`. Canvieu aquestes contrasenyes abans de qualsevol desplegament real.

## Problemes habituals

- **Error de connexió MySQL:** reviseu que el servei MySQL estigui actiu i que les credencials de `backend/.env` siguin correctes.
- **Error `could not find driver`:** activeu `pdo_mysql` i `pdo_sqlite` al `php.ini` que utilitza PHP CLI.
- **No es genera `dist/app.js`:** executeu `npm run build` des de l’arrel del repositori.
- **El frontend mostra `Failed to fetch`:** atureu servidors antics i inicieu els dos serveis amb `npm run dev`; Laravel ha d’estar escoltant a `localhost:5180`.
- **Error d’accés a MySQL:** reviseu `DB_USERNAME` i `DB_PASSWORD` a `backend/.env`, executeu `php artisan migrate` i després `php artisan ngmo:import-sqlite`.
- **`Access denied for user 'root' ... (using password: NO)`:** l’aplicació encara està configurada amb `root` sense contrasenya. Creeu `ngmo_app` amb les ordres anteriors i actualitzeu `DB_USERNAME`/`DB_PASSWORD` a `backend/.env`.
- **El frontend no carrega dades:** confirmeu que Laravel estigui escoltant al port `5180` i que el frontend s’obri des de `localhost:3000` o `127.0.0.1:3000`.
- **No es recuperen les dades anteriors:** verifiqueu que existeixi `backend/database/legacy-ngmo.sqlite` i torneu a executar `php artisan ngmo:import-sqlite`.
