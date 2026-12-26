# ThreatScope

**ThreatScope** is a decoupled full-stack **Software Asset Watchlist & Live Vulnerability Intelligence Dashboard**. It lets IT administrators and developers track their software stack (vendors, products and versions) in a database and run real-time CVE scans against the public **CIRCL Vulnerability-Lookup API**, with automatic CVSS score extraction and color-coded severity triage.

This repository is the **IT120 Final Project**: ThreatScope packaged and deployed with **Docker** and **Docker Compose** (frontend, backend and MySQL in three containers), with the **Repository** and **Strategy** software design patterns in the backend.

---

## Quick Start with Docker (recommended)

### Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows: with the WSL 2 engine), or Docker Engine + the Compose plugin on Linux
- Git
- Free host ports **8080**, **8000** and **3307** (stop XAMPP/Laragon MySQL and Apache, or change the ports in `.env`)

Check your tools:

```bash
docker --version
docker compose version
```

### 1. Clone the repository

```bash
git clone https://github.com/Al741R/ThreatScope.git
cd ThreatScope
```

### 2. Create your `.env`

```powershell
# Windows PowerShell
Copy-Item .env.example .env
```

```bash
# Git Bash / macOS / Linux
cp .env.example .env
```

Open `.env` and change `DB_PASSWORD` and `DB_ROOT_PASSWORD`. `.env` is git-ignored, so your passwords never reach GitHub.

### 3. Build and start everything

```bash
docker compose up --build -d
```

The first build takes a few minutes. Then check that all three services are up:

```bash
docker compose ps
```

### 4. Open the app

| What | URL |
| :--- | :--- |
| ThreatScope (Vue app) | http://localhost:8080 |
| REST API | http://localhost:8000/api/assets |
| MySQL (from the host, e.g. HeidiSQL) | `127.0.0.1:3307` (this computer only), user and password from `.env` |

On first start the backend runs the migrations and loads 5 sample assets (set `SEED_DEMO_DATA=false` in `.env` to skip them).

### 5. Stop it

```bash
docker compose down      # stops and removes the containers; data stays in the volume
docker compose down -v   # also deletes the database volume (all data)
```

### Optional: a permanent app key

If `APP_KEY` in `.env` is empty, the backend generates a temporary key on each start, which is fine for local use. To set a permanent one:

```bash
docker compose run --rm --no-deps --entrypoint php backend artisan key:generate --show
```

Paste the printed `base64:...` value into `APP_KEY=` in `.env`, then run `docker compose up -d`.

---

## Docker Architecture

```text
            Browser (your PC)
           /                 \
 localhost:8080         localhost:8000  (API calls from the Vue app)
         |                     |
+--------v---------+  +--------v---------+  +------------------+
| frontend         |  | backend          |  | db               |
| nginx + Vue build|  | Laravel 13 API   |->| MySQL 8.4        |
| port 80          |  | PHP 8.4 + Apache |  | port 3306        |
+------------------+  +------------------+  +--------+---------+
        Compose network: threatscope_default          |
                                             volume: threatscope_db_data
```

| Service | Container | Built from | Ports (host:container) |
| :--- | :--- | :--- | :--- |
| `frontend` | `threatscope-frontend` | `threatscope-frontend/Dockerfile` (Node build stage, nginx serve stage) | `8080:80` |
| `backend` | `threatscope-backend` | `threatscope-backend/Dockerfile` (Composer stage, PHP 8.4 + Apache stage) | `8000:80` |
| `db` | `threatscope-db` | `mysql:8.4` image | `127.0.0.1:3307:3306` |

- **Network:** Compose creates `threatscope_default`. The backend reaches MySQL by its service name, `DB_HOST=db`.
- **Volume:** MySQL data lives in the named volume `threatscope_db_data`, so it survives `docker compose down` and rebuilds.
- **Environment variables:** all settings (database name, user, passwords, ports, app key) come from `.env` through `compose.yaml`. No secrets are committed.
- **Startup:** the backend waits for MySQL's health check, then `docker/entrypoint.sh` runs `php artisan migrate --force`, seeds sample data into an empty table, and starts Apache.

### Docker files

| File | Purpose |
| :--- | :--- |
| `compose.yaml` | Defines the 3 services, ports, environment, health check and volume |
| `.env.example` | Template for your git-ignored `.env` |
| `threatscope-backend/Dockerfile` | Multi-stage build: installs Composer packages, then copies the app into `php:8.4-apache` |
| `threatscope-backend/docker/entrypoint.sh` | Runs migrations and optional seeding, then starts Apache |
| `threatscope-backend/.dockerignore` | Keeps `.env`, `vendor/` and logs out of the image |
| `threatscope-frontend/Dockerfile` | Multi-stage build: `npm ci` + `npm run build` on Node 22, then serves `dist/` with nginx |
| `threatscope-frontend/docker/nginx.conf` | Serves the SPA and falls back to `index.html` for Vue Router paths |
| `threatscope-frontend/.dockerignore` | Keeps `node_modules/` and `dist/` out of the build context |

---

## Docker Command Reference

| Purpose | Command |
| :--- | :--- |
| Build the backend image on its own | `docker build -t threatscope-backend ./threatscope-backend` |
| List images | `docker images` |
| Build and start all services | `docker compose up --build -d` |
| Show Compose services | `docker compose ps` |
| Show running / all containers | `docker ps` / `docker ps -a` |
| View logs | `docker logs threatscope-backend` / `docker compose logs` |
| Inspect a container | `docker inspect threatscope-backend` |
| Stop / start a container | `docker stop threatscope-backend` / `docker start threatscope-backend` |
| Remove a stopped container | `docker rm <container_name>` |
| List / inspect volumes | `docker volume ls` / `docker volume inspect threatscope_db_data` |
| Query the database | `docker exec -it threatscope-db mysql -u threatscope -p threatscope_db -e "SELECT * FROM assets;"` |
| Run the backend tests | `docker exec threatscope-backend php artisan test` |
| Stop and remove all services | `docker compose down` |

Running the tests inside the container is safe: `phpunit.xml` forces an in-memory SQLite database, so your MySQL data is never touched.

---

## Software Design Patterns

### Repository Pattern (main pattern)

Controllers never query the database directly. They depend on an interface, and Laravel's service container injects the Eloquent (MySQL) implementation.

| File | Role |
| :--- | :--- |
| `app/Repositories/Contracts/AssetRepositoryInterface.php` | The contract: `all`, `findOrFail`, `create`, `update`, `delete` |
| `app/Repositories/EloquentAssetRepository.php` | The only class that runs Eloquent queries for assets |
| `app/Providers/AppServiceProvider.php` | Binds the interface to the Eloquent class |
| `app/Http/Controllers/Api/AssetController.php`, `ScannerController.php` | Receive the interface through constructor injection |

### Strategy Pattern (CVSS parsing)

CIRCL returns CVEs in three formats. Each format has its own strategy class, and a context class tries them in order.

| File | Role |
| :--- | :--- |
| `app/Services/Cvss/CvssExtractionStrategy.php` | The strategy interface |
| `app/Services/Cvss/Cve5CvssStrategy.php`, `Nvd2CvssStrategy.php`, `LegacyCvssStrategy.php` | One strategy per feed format |
| `app/Services/Cvss/CvssScoreExtractor.php` | The context: returns the first score a strategy finds |

Tests: `tests/Feature/AssetApiTest.php`, `tests/Feature/ScannerApiTest.php`, `tests/Unit/CvssScoreExtractorTest.php`.

---

## Key Features

- **Software Asset Watchlist (Full CRUD):** Create, view, update, retire, and delete tracked software assets stored locally in MySQL.
- **Automatic Input Normalization:** Trims whitespace and lowercases `vendor` and `product` inputs server-side via Laravel Form Requests to maintain format compatibility with external API lookups.
- **Live CIRCL API Proxy & Normalization:** Queries `https://vulnerability.circl.lu/api/search/{vendor}/{product}`, deduplicates overlapping CVEs across feeds (CVE 5.x, NVD 2.0, and legacy formats), extracts CVSS base scores, and returns a clean, uniform JSON response.
- **Ad-Hoc Quick Lookup:** Scan any `vendor` and `product` pair on the fly without adding it to the local database first.
- **Dynamic CVSS Severity Triage:** Automatically classifies and color-codes vulnerabilities (`Critical`, `High`, `Medium`, `Low`, `Unknown`), with interactive severity filter pills and client-side scan caching.
- **Clean Monorepo Architecture:** Houses both the Laravel REST API backend and the Vue 3 Single Page Application (SPA) frontend in a single repository.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | Laravel 13 (PHP 8.4), Eloquent ORM, Laravel HTTP Client |
| **Database** | MySQL 8.4 (`threatscope_db`) |
| **Frontend** | Vue 3 (Composition API, plain JavaScript), Vite |
| **State & Routing** | Pinia, Vue Router, Axios |
| **Styling** | Vanilla CSS |
| **Containers** | Docker, Docker Compose, nginx, Apache |
| **External Data Source** | [CIRCL Vulnerability-Lookup API](https://vulnerability.circl.lu/) |

---

## Database Schema

### Table: `assets`

| Column | Type | Constraints / Default | Description |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary Key, Auto-Increment | Unique asset identifier |
| `vendor` | `VARCHAR(255)` | Required, lowercased | Software vendor (e.g., `microsoft`, `apache`, `php`) |
| `product` | `VARCHAR(255)` | Required, lowercased | Software product (e.g., `windows_10`, `http_server`) |
| `version` | `VARCHAR(255)` | Required | Installed software version (e.g., `2.4.59`) |
| `status` | `ENUM` | `'Active'`, `'Retired'` (Default: `'Active'`) | Lifecycle status of the asset |
| `created_at` | `TIMESTAMP` | Nullable | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Nullable | Last modification timestamp |

> **Tip for CIRCL Compatibility:** Use lowercase names and underscores for multi-word products (e.g., `windows_10`, `http_server`, `sql_server`) to match CPE/CIRCL naming conventions.

---

## REST API Reference

Base URL: `http://localhost:8000/api` (Docker) or `http://127.0.0.1:8000/api` (local dev server)  
Include the header `Accept: application/json` on all requests.

### Asset Watchlist (CRUD)

| Method | Endpoint | Description | Success Status |
| :--- | :--- | :--- | :--- |
| `GET` | `/assets` | Retrieve all tracked assets (latest first) | `200 OK` |
| `POST` | `/assets` | Add a new software asset | `201 Created` |
| `GET` | `/assets/{id}` | Retrieve a single asset by ID | `200 OK` |
| `PUT` / `PATCH` | `/assets/{id}` | Update an existing asset (supports partial updates) | `200 OK` |
| `DELETE` | `/assets/{id}` | Remove an asset from the watchlist | `200 OK` |

**Example `POST /api/assets` Body:**

```json
{
  "vendor": "apache",
  "product": "http_server",
  "version": "2.4.59",
  "status": "Active"
}
```

### Live Vulnerability Scanner (CIRCL API)

| Method | Endpoint | Description | Success Status |
| :--- | :--- | :--- | :--- |
| `GET` | `/assets/{id}/scan` | Scan a saved asset against the CIRCL API | `200 OK` |
| `GET` | `/scan?vendor={v}&product={p}` | Ad-hoc vulnerability lookup without saving | `200 OK` |

**Example Scanner Response (`200 OK`):**

```json
{
  "asset": {
    "id": 3,
    "vendor": "php",
    "product": "php",
    "version": "8.3.6",
    "status": "Active"
  },
  "query": {
    "vendor": "php",
    "product": "php",
    "endpoint": "https://vulnerability.circl.lu/api/search/php/php"
  },
  "summary": {
    "total": 25,
    "critical": 4,
    "high": 10,
    "medium": 9,
    "low": 2,
    "unknown": 0
  },
  "vulnerabilities": [
    {
      "cve_id": "CVE-2024-4577",
      "cvss_score": 9.8,
      "severity": "Critical",
      "summary": "Argument injection vulnerability in PHP CGI...",
      "published": "2024-06-06",
      "source": "cvelistv5",
      "url": "https://vulnerability.circl.lu/vuln/CVE-2024-4577"
    }
  ]
}
```

---

## CVSS Severity Classification

Vulnerabilities returned by Laravel are automatically sorted by highest CVSS score first and mapped to visual severity levels in Vue:

| Severity | CVSS Score Range | Visual Indicator |
| :--- | :--- | :--- |
| **Critical** | `9.0 – 10.0` | Deep red card with alert highlight |
| **High** | `7.0 – 8.9` | Deep orange accent |
| **Medium** | `4.0 – 6.9` | Amber / yellow accent |
| **Low** | `0.1 – 3.9` | Cool blue accent |
| **Unknown** | `null` (No score published) | Neutral slate |

---

## Local Development without Docker (optional)

Requires PHP 8.4+, Composer, MySQL (e.g. Laragon), Node.js 22+ and npm.

**Backend** (`threatscope-backend/`):

```bash
composer install
cp .env.example .env          # set DB_DATABASE, DB_USERNAME, DB_PASSWORD for your local MySQL
php artisan key:generate
php artisan migrate --seed
php artisan serve             # http://127.0.0.1:8000
```

**Frontend** (`threatscope-frontend/`, in a second terminal):

```bash
npm install
npm run dev                   # http://localhost:5173
```

CORS allows `http://localhost:5173` by default. Set `CORS_ALLOWED_ORIGINS` (comma-separated) in the backend `.env` to change it.

---

## Troubleshooting

| Symptom | Fix |
| :--- | :--- |
| `port is already allocated` | Another program uses 8080, 8000 or 3307. Stop it, or change `FRONTEND_PORT`, `BACKEND_PORT` or `DB_HOST_PORT` in `.env`, then `docker compose up --build -d`. |
| `exec entrypoint.sh: no such file or directory` | `threatscope-backend/docker/entrypoint.sh` has Windows (CRLF) line endings. Save it with LF and rebuild. Running `git config --global core.autocrlf input` before cloning prevents this. |
| Backend restarts; logs show `Access denied for user` | You changed the DB password after MySQL first started. Run `docker compose down -v` (deletes data), then `docker compose up -d`. |
| Assets don't load; the browser console shows a CORS error | Use the default ports, or rebuild after changing `FRONTEND_PORT` so CORS and the API URL match. |
| Scans fail with "Failed to reach CIRCL" | The backend container has no internet (VPN or firewall). Test with `docker exec threatscope-backend curl -I https://vulnerability.circl.lu`. |
| Local dev: `cURL error 60: SSL certificate problem` on Laragon | Point `curl.cainfo` and `openssl.cafile` in `php.ini` to `C:\laragon\etc\ssl\cacert.pem`, then restart `php artisan serve`. |
