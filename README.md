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
- **Aplicació local:** `http://localhost:3000`

Actualment no hi ha una URL pública de producció configurada. Laravel serveix la interfície i processa els formularis amb rutes web i sessions; no hi ha cap API JSON.

## Tecnologies utilitzades

### Aplicació

- **Frontend:** HTML5 i CSS3
- **Lògica del client:** TypeScript
- **Mapa:** Leaflet i OpenStreetMap
- **Backend:** Laravel / PHP, rutes web i sessions
- **Base de dades:** SQLite local (MySQL també es pot configurar)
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
- SQLite habilitat a PHP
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

### 3. Preparar Laravel i la base de dades local

Des de la carpeta arrel:

```powershell
cd backend
Copy-Item .env.example .env
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite }
composer install
php artisan key:generate
php artisan migrate:fresh --seed
```

La base de dades conté les taules `Users`, `Avisos` i `Delincuentes`. Laravel desa les sessions al sistema de fitxers, no en una taula pròpia. `migrate:fresh --seed` esborra les dades existents i crea els tres comptes de demostració; no el torneu a executar si voleu conservar els avisos publicats.

### 4. Iniciar l’aplicació

Des de l’arrel del projecte:

```powershell
npm run dev
```

Laravel serveix el frontend i el backend conjuntament a `http://localhost:3000`. Per compilar els canvis de TypeScript, executeu `npm run build`.

## Usuaris de demostració

| Rol | Usuari | Contrasenya |
|---|---|---|
| Administrador | `admin` | `admin` |
| Policia | `policia` | `policia` |
| Usuari | `user` | `user` |

Aquestes credencials són exclusives de demostració. No reutilitzeu contrasenyes personals i canvieu-les abans de qualsevol desplegament real.

## Documentació

- [Proposta](docs/01-propuesta.md)
- [Requisits](docs/02-requisits.md)
- [Disseny i arquitectura](docs/03-disseny.md)
- [Guia d’instal·lació](docs/04-instalacion.md)
- [Manual d’usuari](docs/05-manual-usuari.md)
- [Proves](docs/06-proves.md)
- [Registre d’IA](docs/registre-ia.md)
