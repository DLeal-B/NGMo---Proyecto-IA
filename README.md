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
- **API local:** `http://localhost:5180/api`
- **Swagger/OpenAPI local:** `http://localhost:5180/openapi/v1.json`

Actualment no hi ha una URL pública de producció configurada. El GitHub Pages de la ruta prevista no està actiu i l’aplicació completa requereix executar també el backend .NET i la base de dades SQLite.

## Tecnologies utilitzades

### Aplicació

- **Frontend:** HTML5 i CSS3
- **Lògica del client:** TypeScript
- **Mapa:** Leaflet i OpenStreetMap
- **Backend:** ASP.NET Core 11 / .NET 11
- **API:** REST amb JSON
- **Base de dades:** SQLite
- **Accés a dades:** Entity Framework Core
- **Entorn i eines:** Node.js, npm, Git i PowerShell
- **Documentació:** Markdown i OpenAPI

### Desenvolupament assistit per intel·ligència artificial

- **GitHub Copilot:** suport per a generació de codi, documentació i resolució de canvis al projecte.
- **Prompts d’intel·ligència artificial:** utilitzats per definir i ampliar requisits, funcionalitats i persistència. Els prompts es conserven i documenten a [`docs/prompts/`](docs/prompts/) i al [registre d’IA](docs/registre-ia.md).

## Autors

- **Raku07** — [e.rlunap@ies-sabadell.cat](mailto:e.rlunap@ies-sabadell.cat)
- **DeylG** — [e.dleal@ies-sabadell.cat](mailto:e.dleal@ies-sabadell.cat)

## Instal·lació ràpida

### Requisits

- Node.js LTS i npm
- .NET SDK 11
- Git
- Un navegador web actual

### 1. Clonar el projecte

```powershell
git clone https://github.com/DLeal-B/NGMo---Proyecto-IA.git
cd NGMo---Proyecto-IA
```

### 2. Compilar el frontend

```powershell
npm run build
npm run dev
```

Obriu l’adreça que indiqui `npm run dev`, normalment `http://localhost:3000`.

### 3. Iniciar el backend

En una segona finestra de PowerShell:

```powershell
cd backend
dotnet restore
dotnet run --urls http://localhost:5180
```

L’API estarà disponible a `http://localhost:5180/api`. En iniciar-se, l’aplicació crea o actualitza la base de dades SQLite `backend/ngmo.db`.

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
