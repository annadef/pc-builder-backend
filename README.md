# StackPC — Backend API

Backend REST per **StackPC**, configurator PC full stack (progetto finale).

L'API gestisce catalogo hardware, configurazioni salvate, compatibilità tra componenti, preventivi con snapshot e area admin.

**Repository frontend:** `pc-builder-frontend`.

---

## Stack tecnologico

| Layer | Tecnologia |
|-------|------------|
| Framework | Laravel (PHP) |
| Database | PostgreSQL |
| Auth API | Laravel Sanctum (Bearer token) |
| ORM | Eloquent |
| Test | PHPUnit |

---

## Funzionalità principali

- Catalogo componenti con attributi JSON per categoria (socket, RAM, wattage…)
- Build per utente con prezzo totale e consumo (W)
- **Compatibilità** rule-driven (CPU↔MB, RAM↔MB, cooling↔CPU, controllo PSU)
- **Completezza** configurabile da DB (obbligatori vs opzionali)
- Preview build senza salvare (`POST /builds/preview`)
- Filtro **solo compatibili** per categoria (`GET /components/compatible`)
- Preventivi + export HTML / CSV
- Confronto tra due build
- CRUD admin su categorie e componenti

**Base URL API:** `http://pc-builder-backend.test/api` (Laravel Herd) oppure `http://127.0.0.1:8000/api` con `php artisan serve`.

---

## Requisiti

- PHP 8.2+
- Composer
- PostgreSQL

---

## Setup

### 1. Database

Crea un database PostgreSQL (es. `pc_builder`).

### 2. Ambiente

```bash
cp .env.example .env
php artisan key:generate
```

Valori tipici in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pc_builder
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

### 3. Migrazioni e seed

```bash
php artisan migrate:fresh --seed
```

Popola: utenti demo, categorie, componenti, regole compatibilità, 4 build di esempio.

### 4. Avvio

Con **Laravel Herd** il dominio `pc-builder-backend.test` è già disponibile.

Altrimenti:

```bash
php artisan serve
```

### 5. Test (opzionale)

```bash
php artisan test
```

---

## Credenziali demo

| Ruolo | Email | Password |
|-------|--------|----------|
| Admin | `admin@example.com` | `password` |
| User | `test@example.com` | `password` |

- **Admin** (`is_admin: true`): CRUD categorie e componenti
- **User**: gestisce solo le **proprie** build, quote ed export

### Build di esempio (`test@example.com`)

| Build | Scopo demo |
|-------|------------|
| ① Gaming Intel — configurazione completa | Compatibilità OK, RAM ×2, preventivo già generato |
| ② AMD AM4 — build economica completa | Seconda piattaforma, build chiusa |
| ③ Upgrade mirato — configurazione parziale | Salvataggio parziale, checklist categorie |
| ④ PC ufficio — completa senza GPU | Obbligatori OK, opzionale GPU mancante |

---

## Autenticazione (Sanctum)

**Rotte pubbliche:** `POST /api/register`, `POST /api/login`, `GET /api/categories`, schemi attributi.

**Rotte protette:** header obbligatori:

```
Accept: application/json
Authorization: Bearer <TOKEN>
```

Il login restituisce `{ user, token }`. Il token va inviato su ogni richiesta autenticata.

---

## Regole di compatibilità

Seedate in `CompatibilityRuleSeeder`, valutate da `CompatibilityService`:

| Coppia | Regola | Operatore |
|--------|--------|-----------|
| CPU ↔ Scheda madre | `socket` = `socket` | `=` |
| RAM ↔ Scheda madre | `type` = `ram_type` | `=` |
| Cooling ↔ CPU | `cooling.socket` contiene `cpu.socket` | `contains` |

**PSU** (logica nel service, non in DB):

- `total_watt` > capacità PSU → **errore** (blocca salvataggio)
- `total_watt` > 80% capacità → **warning**

Solo gli **errori** bloccano `POST`/`PUT` build (422). Warning e completezza no.

---

## Completezza vs compatibilità

| Concetto | Blocca save? | Fonte |
|----------|--------------|-------|
| **Compatibilità** | Sì, se `errors` non vuoto | `CompatibilityService` + regole DB |
| **Completezza** | No | Flag `required_for_complete` / `optional_for_complete` su `categories` |

Una build parziale (es. solo CPU + MB + RAM) è valida se compatibile.

---

## Attributi componenti

Il campo JSON `attributes` è validato per categoria:

| Categoria | Chiavi obbligatorie |
|-----------|---------------------|
| `cpu` | `socket` |
| `motherboard` | `socket`, `ram_type`, `form_factor` |
| `ram` | `type`, `speed` |
| `psu` | `wattage` |
| `storage` | `type`, `capacity` |
| `case` | `format` |
| `cooling` | `socket`, `type` |
| `gpu` | nessuna (opzionali: `memory`, `type`) |

Schema per admin UI: `GET /api/categories/attribute-schemas`.

---

## Preventivi

- **Build** = configurazione live, modificabile
- **Quote** = preventivo con snapshot JSON (build + items al momento della creazione)
- Modificare la build **non** aggiorna quote esistenti
- Nuovo preventivo: `POST /builds/{id}/quote` → export con `GET .../quote/export`

Export disponibile in **HTML** (default) o **CSV** (`?format=csv`).

---

## Endpoints

### Auth

| Metodo | Path |
|--------|------|
| POST | `/api/register` |
| POST | `/api/login` |
| GET | `/api/user` |
| POST | `/api/logout` |

### Componenti

| Metodo | Path | Note |
|--------|------|------|
| GET | `/api/components` | Paginato, filtri: `category_slug`, `brand`, `q`, `min_price`, `max_price` |
| GET | `/api/components/{id}` | Dettaglio |
| GET | `/api/components/compatible` | Query: `build_id`, `category_slug` |
| POST/PUT/DELETE | `/api/components` | Solo admin |

### Build

| Metodo | Path | Note |
|--------|------|------|
| GET | `/api/builds` | Lista utente |
| GET | `/api/builds/{id}` | Include `compatibility` e `completeness` |
| POST | `/api/builds` | Crea |
| PUT | `/api/builds/{id}` | Aggiorna |
| DELETE | `/api/builds/{id}` | Elimina |
| POST | `/api/builds/preview` | Anteprima senza salvare |
| POST | `/api/builds/compare` | Body: `{ "build_ids": [1, 2] }` |

Esempio body build:

```json
{
  "name": "La mia build",
  "items": [
    { "component_id": 1, "quantity": 1 },
    { "component_id": 3, "quantity": 2 }
  ]
}
```

Solo **RAM** ammette `quantity` > 1 (max 4). Altre categorie: `quantity: 1`.

### Quote

| Metodo | Path |
|--------|------|
| POST | `/api/builds/{id}/quote` |
| GET | `/api/builds/{id}/quotes` |
| GET | `/api/builds/{id}/quote` |
| GET | `/api/builds/{id}/quote/export` |
| GET | `/api/builds/{id}/quote/export?format=csv` |

### Categorie

| Metodo | Path | Note |
|--------|------|------|
| GET | `/api/categories` | Pubblico, include `max_quantity`, completezza |
| GET | `/api/categories/attribute-schemas` | Pubblico |
| POST/PUT/DELETE | `/api/categories` | Solo admin |

---

## Struttura progetto

```
app/
├── Http/Controllers/     # API REST (Auth, Build, Component, Category, Quote)
├── Http/Middleware/      # EnsureAdmin
├── Services/             # CompatibilityService (logica dominio)
├── Support/              # BuildItemQuantity, ComponentAttributeSchema
├── Models/               # Eloquent
└── Enums/                # BuildStatus

database/
├── migrations/           # Schema PostgreSQL
└── seeders/              # Dati demo

resources/views/quotes/   # Template export HTML preventivo
routes/api.php            # Definizione rotte API
tests/Feature/            # Test PHPUnit
```

---

## Test con Postman

**Environment:**

- `BASE_URL` = `http://pc-builder-backend.test/api`
- `TOKEN_USER` / `TOKEN_ADMIN`

**Flusso user:**

1. `POST /login` con `test@example.com` / `password`
2. `GET /components`
3. `POST /builds/preview` — prova combinazioni
4. `POST /builds` — salva
5. `GET /components/compatible?build_id=1&category_slug=cpu`
6. `POST /builds/1/quote`
7. `GET /builds/1/quote/export`

**Test snapshot immutabile:**

1. Genera quote → annota prezzo
2. Modifica build con `PUT`
3. Export → prezzo **vecchio**
4. Nuovo `POST /quote` → export aggiornato

---

## Collegamento frontend

Il frontend React legge `VITE_BACKEND_URL` e chiama `{URL}/api`.

Esempio con Herd:

```env
# pc-builder-frontend/.env
VITE_BACKEND_URL=http://pc-builder-backend.test
```

Con `php artisan serve`:

```env
VITE_BACKEND_URL=http://127.0.0.1:8000
```
