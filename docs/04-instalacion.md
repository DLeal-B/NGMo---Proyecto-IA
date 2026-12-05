# Instal·lació de NGMo

## Requisits

- Node.js LTS i npm.
- PHP 8.3 o superior, amb l’extensió `pdo_mysql`.
- Composer.
- Un servidor MySQL accessible.
- Git i un navegador actual.

## 1. Obtenir i compilar el projecte

```powershell
git clone https://github.com/DLeal-B/NGMo---Proyecto-IA.git NGMo
cd NGMo
npm ci
npm run build
```

## 2. Preparar Laravel i MySQL

Des de la carpeta arrel, creeu la base de dades i un usuari de MySQL amb permisos sobre aquesta base de dades. Per exemple, des del client de MySQL:

```sql
CREATE DATABASE ngmo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ngmo_app'@'127.0.0.1' IDENTIFIED BY 'canvia-aquesta-contrasenya';
GRANT ALL PRIVILEGES ON ngmo.* TO 'ngmo_app'@'127.0.0.1';
```

Després, prepareu Laravel:

```powershell
cd backend
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Editeu `backend/.env` i substituïu la configuració `DB_*` de l’exemple per la connexió MySQL i les dades del servidor i de l’usuari creats:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ngmo
DB_USERNAME=ngmo_app
DB_PASSWORD=canvia-aquesta-contrasenya
```

Després executeu les migracions i creeu els usuaris de demostració:

```powershell
php artisan config:clear
php artisan migrate:fresh --seed
```

Laravel desa les dades de l’aplicació a MySQL, a les taules `Users`, `Avisos` i `Delincuentes`, i gestiona les sessions en fitxers. `migrate:fresh --seed` elimina les dades existents abans de tornar a crear l’esquema i els tres usuaris inicials; no l’executeu si voleu conservar els avisos publicats.

## 3. Iniciar l’aplicació

Des de l’arrel del projecte:

```powershell
npm run dev
```

Laravel serveix la interfície i les accions del backend al mateix origen: `http://localhost:3000`. Per compilar els canvis de TypeScript, executeu `npm run build`.

## Usuaris de demostració

| Rol | Usuari | Contrasenya |
|---|---|---|
| Administrador | `admin` | `admin` |
| Policia | `policia` | `policia` |
| Usuari | `user` | `user` |

Aquestes credencials són exclusives de demostració. Canvieu-les abans de qualsevol desplegament real.

## Comprovacions

1. La pàgina principal mostra els avisos guardats i el mapa.
2. Es pot iniciar sessió amb un dels comptes de demostració.
3. Un usuari registrat pot publicar un avís.
4. El compte de policia pot certificar avisos.
5. El compte d’administració pot modificar i eliminar avisos.

## Problemes habituals

- **Error `could not find driver`:** activeu l’extensió `pdo_mysql` al `php.ini` que utilitza PHP CLI.
- **No es genera `dist/app.js`:** executeu `npm run build` des de l’arrel del repositori.
- **No es pot connectar a MySQL:** comproveu que el servidor està actiu, que els valors `DB_*` són correctes i que l’usuari té permisos sobre la base de dades.
