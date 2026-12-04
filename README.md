# NGMo — Xarxa ciutadana de seguretat

**NGMo** és una aplicació web de seguretat ciutadana que permet consultar avisos d’incidents propers, publicar noves alertes i veure-les sobre un mapa interactiu. Els usuaris poden registrar-se i iniciar sessió, la policia pot certificar avisos i l’administració pot modificar o eliminar els registres.

El prototip cobreix diferents rols i funcions: mapa i ubicació, filtres per tipus d’incident, avisos certificats, panells policial i administratiu, persistència de dades i rànquings comunitaris.

## Captures de funcionament

### Portada i creació d’avisos

![Portada i botó per crear un avís](docs/Imagenes/image-1.png)

### Formulari d’un nou avís

![Formulari per publicar un avís](docs/Imagenes/image-2.png)

### Gestió policial i certificació

![Panell policial amb la funció Certificar](docs/Imagenes/image-8.png)

### Administració dels avisos

![Panell d’administració i accions sobre els avisos](docs/Imagenes/image-9.png)

## URL i desplegament

- **Repositori:** https://github.com/DLeal-B/NGMo---Proyecto-IA
- **Interfície local:** `http://localhost:3000`
- **Backend Laravel:** `http://localhost:5180`
- **API local:** `http://localhost:5180/api`

Actualment no hi ha una URL pública de producció configurada. L’aplicació requereix executar el frontend, el backend Laravel i una base de dades MySQL.

## Tecnologies utilitzades

### Aplicació

- **Frontend:** HTML5 i CSS3
- **Lògica del client:** TypeScript
- **Mapa:** Leaflet i OpenStreetMap
- **Backend:** Laravel / PHP
- **API:** rutes JSON de Laravel
- **Base de dades:** MySQL
- **Dades anteriors:** importació des de SQLite
- **Entorn i eines:** PHP, Composer, MySQL, Node.js, npm, Git i PowerShell
- **Documentació:** Markdown

### Desenvolupament assistit per intel·ligència artificial

- **GitHub Copilot:** suport per a generació de codi, documentació i resolució de canvis al projecte.
- **Prompts d’intel·ligència artificial:** utilitzats per definir i ampliar requisits, funcionalitats i persistència. Els prompts es conserven i documenten a [`docs/prompts/`](docs/prompts/) i al [registre d’IA](docs/registre-ia.md).

## Autors

- **Raku07** — [e.rlunap@ies-sabadell.cat](mailto:e.rlunap@ies-sabadell.cat)
- **DeylG** — [e.dleal@ies-sabadell.cat](mailto:e.dleal@ies-sabadell.cat)

## Instal·lació ràpida

### Requisits

- Node.js LTS i npm
- PHP 8.3 o superior i Composer
- MySQL 8 o compatible
- Git
- Un navegador web actual

### 1. Clonar el projecte

```powershell
git clone https://github.com/DLeal-B/NGMo---Proyecto-IA.git
cd NGMo---Proyecto-IA
```

### 2. Instalar y compilar

```powershell
npm ci
npm run build
```

### 3. Preparar MySQL i migrar les dades anteriors

Creeu la base de dades i un usuari d’aplicació a MySQL Workbench o amb un compte administrador:

```sql
CREATE DATABASE ngmo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ngmo_app'@'localhost' IDENTIFIED BY 'elige-una-clave-segura';
GRANT ALL PRIVILEGES ON ngmo.* TO 'ngmo_app'@'localhost';
```

Utilitzeu aquesta mateixa contrasenya a `DB_PASSWORD` de `backend/.env`. Des de l’arrel del projecte, copieu la configuració d’exemple i executeu les migracions i la importació:

```powershell
cd backend
Copy-Item .env.example .env
# Editeu .env: DB_PASSWORD ha de coincidir amb la contrasenya de ngmo_app.
composer install
php artisan key:generate
php artisan migrate
php artisan ngmo:import-sqlite
```

La importació llegeix `backend/database/legacy-ngmo.sqlite`, conserva els identificadors i les relacions d’usuaris, avisos i persones, i també migra les sessions. Les contrasenyes antigues es transformen a hashes segurs. L’importador és repetible: manté registres idèntics i atura la transacció si detecta conflictes d’ID en lloc de sobreescriure’ls. No executeu `db:seed` abans d’importar les dades.

### 4. Iniciar frontend i backend junts

Des de l’arrel del projecte, executeu una sola vegada:

```powershell
npm run dev
```

Aquest comandament inicia el frontend a `http://localhost:3000` i Laravel a `http://localhost:5180/api`. Atureu processos `npm run dev` anteriors abans de tornar-lo a iniciar.

## Usuaris de demostració

| Rol | Usuari | Contrasenya |
|---|---|---|
| Administrador | `admin` | `1234` |
| Policia | `policia` | `1234` |

Aquestes credencials són exclusives de demostració. No reutilitzeu contrasenyes personals i canvieu-les abans de qualsevol desplegament real.

## Documentació

- [Proposta](docs/01-propuesta.md)
- [Requisits](docs/02-requisits.md)
- [Disseny i arquitectura](docs/03-disseny.md)
- [Guia d’instal·lació](docs/04-instalacion.md)
- [Manual d’usuari](docs/05-manual-usuari.md)
- [Proves](docs/06-proves.md)
- [Registre d’IA](docs/registre-ia.md)
