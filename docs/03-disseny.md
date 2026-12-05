# Disseny i arquitectura de NGMo

## 1. Visió general

NGMo és una aplicació web servida íntegrament per Laravel. La interfície es renderitza amb Blade i les accions s’envien com a formularis a rutes web protegides per les sessions i la verificació CSRF de Laravel. No hi ha una API JSON separada.

```text
Navegador
  ├─ Interfície Blade
  ├─ Comportament de client: TypeScript compilat a dist/app.js
  └─ Formularis web i recursos estàtics
       ↓
Laravel — http://localhost:3000
  ├─ Controlador i middleware de rol
  └─ Query Builder
       ↓
MySQL: Users, Avisos i Delincuentes
```

- **Interfície:** Laravel serveix `backend/resources/views/ngmo.blade.php`; l’estil es defineix a `styles.css` i la lògica TypeScript és a `src/app.ts`.
- **Mapa:** Leaflet i les capes d’OpenStreetMap es carreguen des d’Internet.
- **Backend:** les operacions es gestionen amb `NgmoController`, rutes web i sessions de Laravel.
- **Base de dades:** MySQL. Laravel hi connecta amb els paràmetres `DB_*` de `backend/.env` i aplica l'esquema mitjançant migracions.
- **Compilació:** `npm run build` genera `dist/app.js`.

Per instal·lar i iniciar l’aplicació, consulteu [la guia d’instal·lació](./04-instalacion.md).

## 2. Diagrama entitat-relació

![Diagrama entitat-relació de NGMo](./Imagenes/diagrama-er-ngmo.svg)

La base de dades de l’aplicació té tres taules:

| Taula | Propòsit |
|---|---|
| **Users** | Comptes amb nom, contrasenya en hash i rol opcional (`admin`, `policia` o `NULL`). |
| **Avisos** | Incidents amb títol, tipus, descripció, ubicació, coordenades, gravetat, data, verificació i claus foranes. |
| **Delincuentes** | Persones associades als avisos. |

- Un usuari pot publicar molts avisos; cada avís té un únic usuari creador.
- Un delincuent pot estar associat a molts avisos; cada avís referencia un únic delincuent.
- Les claus primàries són `IdUser`, `IdAvisos` i `IdDelincuent`; les claus foranes són `Avisos.IdUser` i `Avisos.IdDelincuent`.
- Laravel desa les sessions al sistema de fitxers; no hi ha cap taula de sessions pròpia.

Les dades de `Users`, `Avisos` i `Delincuentes` es desen a MySQL. La llista d’usuaris més actius es calcula a partir dels avisos persistits i exclou els comptes amb rol de policia.

## 3. Rutes web

Les rutes següents accepten formularis HTML protegits amb CSRF:

| Mètode | Ruta | Funció |
|---|---|---|
| `GET` | `/` | Mostra la interfície i les dades desades. |
| `POST` | `/login` | Inicia sessió amb un compte existent. |
| `POST` | `/register` | Crea un compte sense rol i inicia sessió. |
| `POST` | `/logout` | Tanca la sessió actual. |
| `POST` | `/avisos` | Desa un avís per a l’usuari autenticat. |
| `PATCH` | `/avisos/{id}/verify` | Certifica un avís; només per a policia. |
| `PUT` | `/avisos/{id}` | Modifica un avís; només per a administració. |
| `DELETE` | `/avisos/{id}` | Elimina un avís; només per a administració. |

Els mètodes `PATCH`, `PUT` i `DELETE` s’envien mitjançant la sobrescriptura de mètode dels formularis de Laravel.

## 4. Sessions i rols

Laravel gestiona la sessió de cada usuari. Els rols es comproven al servidor amb middleware abans de permetre certificar, modificar o eliminar avisos; amagar els panells a la interfície no és l’únic control d’accés.

Les contrasenyes s’emmagatzemen amb hash. Els comptes de demostració inicials són `admin / admin`, `policia / policia` i `user / user`; el compte `user` no té rol. Canvieu aquestes contrasenyes abans de qualsevol desplegament real.

## 5. Dades inicials

`php artisan migrate:fresh --seed` crea l’esquema i els tres usuaris de demostració. Aquesta ordre elimina les dades existents; no la torneu a executar si voleu conservar els avisos publicats.
