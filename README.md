# CSE370 Blood Bank Management System (Modernized Enterprise)

> **Enterprise Modernization Branch**: `refactor/enterprise-modernization`  
> **Architecture**: Laravel 11 MVC + PostgreSQL 16 + Redis 7 + Nginx + Docker Multi-Stage  
> **Status**: Production-Ready & Tested (42/42 Tests Passing)  

---

## 1. Enterprise System Architecture

The CSE370 Blood Bank System has been transformed from a legacy procedural PHP/MySQL codebase into a high-performance, containerized 4-tier enterprise system powering emergency blood request matching, donor rest period tracking (90-day rest rule), ABO/Rh compatibility validation, and real-time hospital stock tracking.

```mermaid
graph TD
    Client["Client Browsers / Web Clients"]
    Mobile["Mobile Apps / External API Consumers"]

    subgraph Edge & Transport Layer
        Nginx["Nginx Reverse Proxy (SSL / TLS 1.3)<br/>bloodbank_nginx:8080"]
    end

    subgraph Application Tier
        AppContainer["PHP-FPM Container<br/>bloodbank_app (PHP 8.3)"]
        
        subgraph Laravel Framework Engine
            Routes["Routes (api.php & web.php)"]
            Middleware["Auth & RBAC Middleware (RoleMiddleware)"]
            Controllers["API v1 & Web Controllers"]
            Services["Domain Services (DonationService, SearchService, AuthService)"]
            Repos["Repository Layer (UserRepository, BloodBagRepository, SearchRepository)"]
        end
    end

    subgraph Data & Persistence Tier
        Postgres[("PostgreSQL 16 Database<br/>bloodbank_postgres:5432")]
        Redis[("Redis 7 In-Memory Store<br/>bloodbank_redis:6379<br/>(Cache & Encrypted Sessions)")]
    end

    Client -->|HTTP / HTTPS| Nginx
    Mobile -->|REST API v1| Nginx
    Nginx -->|FastCGI Pass: 9000| AppContainer
    AppContainer --> Routes
    Routes --> Middleware
    Middleware --> Controllers
    Controllers --> Services
    Services --> Repos
    Repos -->|PDO SQL Bindings| Postgres
    Services -->|Session / Cache| Redis
```

---

## 2. Directory Structure & Legacy Cleanup

The legacy procedural PHP monolith files have been completely cleaned up and migrated into an enterprise Laravel 11 structure:

```
├── .github/workflows/deploy.yml   # GitHub Actions CI/CD Pipeline
├── Dockerfile                      # Multi-stage Docker build (development vs production)
├── docker-compose.yml              # Local microservices orchestrator (app, postgres, redis, nginx)
├── app/                            # Domain Core
│   ├── Http/                       # Controllers, Requests, Middleware, Health checks
│   ├── Models/                     # Eloquent PostgreSQL Models (User, Admin, BloodBag, Search, etc.)
│   ├── Repositories/               # Repository Contracts & Eloquent implementations
│   └── Services/                   # Business Domain Logic (DonationService, SearchService, AuthService)
├── config/                         # App, Database, Session, Hashing, Logging configs
├── database/                       # PostgreSQL migrations & factories
├── docker/                         # Nginx server configuration
├── docs/                           # Comprehensive Sprints 1-4 architectural documentation
│   ├── 1-audit.md                  # Project Audit & Security Assessment
│   ├── 2-infrastructure.md         # Docker & PostgreSQL Infrastructure Blueprint
│   ├── 3-application-refactor.md   # Application Layer Architecture & API Specs
│   └── 4-deployment.md             # CI/CD, Hardening & Production Operations
├── public/                         # Web root (index.php entry point & .well-known/security.txt)
├── routes/                         # Centralized routing (web.php & api.php)
└── tests/                          # PHPUnit Feature & Unit Test Suites (42 tests, 178 assertions)
```

> **Cleanup Summary**: Legacy standalone scripts (`index.php`, `login.php`, `register.php`, `donate.php`, `search.php`, `admin.php`, `user.php`, `hospital.php`, `about.php`, `logout.php`, `404.php`), raw procedural handlers (`controller/handle-*.php`), and obsolete MySQL scripts (`db/config.php`, `db/query.sql`, `db/db.sql`) have been deleted.

---

## 3. Container Management & Operating Modes

### 🛠️ Development Environment Setup

In Development mode, source code is mounted directly into the `bloodbank_app` container allowing real-time code reloading, debugging, and containerized CLI operations.

#### Step 1: Clone Repository & Select Modernization Branch
```bash
git clone -b refactor/enterprise-modernization https://github.com/asimbaidya/CSE370-blood-bank.git
cd CSE370-blood-bank
```

#### Step 2: Environment Configuration
Copy `.env.example` to `.env`:
```bash
cp .env.example .env
```

#### Step 3: Launch Development Stack
```bash
docker-compose up -d --build
```
This provisions:
- `bloodbank_app` (PHP 8.3-FPM, development target with Xdebug/composer)
- `bloodbank_postgres` (PostgreSQL 16 on port `5432`)
- `bloodbank_redis` (Redis 7 on port `6379`)
- `bloodbank_nginx` (Nginx reverse proxy on port `8080`)

#### Step 4: Run Migrations & Seeder Data
```bash
docker exec bloodbank_app php artisan migrate --force
docker exec bloodbank_app php artisan db:seed
```

#### Step 5: Useful Development Commands
- **Run Full Automated Test Suite**:
  ```bash
  docker exec bloodbank_app php artisan test
  ```
- **Stream Container Logs**:
  ```bash
  docker-compose logs -f app
  ```
- **Access Interactive Shell**:
  ```bash
  docker exec -it bloodbank_app bash
  ```
- **Stop Containers**:
  ```bash
  docker-compose down
  ```

---

### 🚀 Production Deployment Mode

In Production mode, a minimal, security-hardened Docker image (`target: production`) is compiled. Vendor dependencies are pre-installed without dev tools, OPcache is enabled, and non-root system users run the process.

#### Step 1: Build Production Image
```bash
docker build --target production -t ghcr.io/asimbaidya/cse370-blood-bank:latest .
```

#### Step 2: Production Environment Configuration
Ensure `.env` contains production settings:
```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:YOUR_GENERATED_32_BYTE_KEY
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=bloodbank
DB_USERNAME=bloodbank_user
DB_PASSWORD=CRITICAL_SECURE_PASSWORD
SESSION_DRIVER=redis
SESSION_ENCRYPT=true
LOG_CHANNEL=stderr
```

#### Step 3: Launch Stack in Production
```bash
docker-compose -f docker-compose.yml up -d --no-build
```

#### Step 4: Production Optimization & Migration
```bash
docker exec bloodbank_app php artisan migrate --force
docker exec bloodbank_app php artisan config:cache
docker exec bloodbank_app php artisan route:cache
docker exec bloodbank_app php artisan view:cache
```

---

## 4. Endpoints & Access Points

| Resource / Interface | URL Endpoint | Auth Requirement |
| :--- | :--- | :--- |
| **Application Web UI** | [http://localhost:8080](http://localhost:8080) | Public |
| **OpenAPI / Swagger Specs** | [http://localhost:8080/api/v1/docs](http://localhost:8080/api/v1/docs) | Public |
| **System Readiness Probe** | [http://localhost:8080/healthz](http://localhost:8080/healthz) | Public |
| **Container Liveness Probe** | [http://localhost:8080/livez](http://localhost:8080/livez) | Public |
| **RFC 9116 Security Policy** | [http://localhost:8080/.well-known/security.txt](http://localhost:8080/.well-known/security.txt) | Public |

---

## 5. RESTful API Reference

The API offers full REST v1 endpoints with OpenAPI 3.0 specs exposed at `/api/v1/docs`.

### Core API Endpoints Summary

| HTTP Method | Route Endpoint | Guard / Role | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/register` | Public | Register new donor / user account |
| `POST` | `/api/v1/auth/login` | Public | Authenticate user credentials |
| `POST` | `/api/v1/auth/admin/login` | Public | Authenticate administrator credentials |
| `POST` | `/api/v1/auth/logout` | Auth | Destroy active session & token |
| `GET` | `/api/v1/user/profile` | Auth (`user`, `admin`) | Retrieve authenticated profile |
| `GET` | `/api/v1/donations/inventory` | Auth (`user`, `admin`) | Summary of available blood inventory |
| `POST` | `/api/v1/donations` | Auth (`user`) | Log donor blood bag (enforces 90-day rule) |
| `GET` | `/api/v1/searches` | Auth (`user`, `admin`) | List active emergency blood requests |
| `POST` | `/api/v1/searches` | Auth (`user`) | Create new emergency blood request |
| `POST` | `/api/v1/searches/{id}/resolve` | Auth (`user`) | Resolve blood request with donor blood |
| `GET` | `/api/v1/hospitals` | Auth (`user`, `admin`) | List hospital directory & stock volume |
| `GET` | `/api/v1/hospitals/{id}` | Auth (`user`, `admin`) | Retrieve individual hospital stock |

---

## 6. Automated Testing Suite

The modernization project maintains a **100% test pass rate** using PHPUnit.

To execute the test suite inside the container:
```bash
docker exec bloodbank_app php artisan test
```

### Test Suite Execution Output:
```
Tests:    42 passed (178 assertions)
Duration: 1.90s
```

---

## 7. Production Operations & Backup Checklist

- [x] Set production environment variables (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`).
- [x] Run database migrations: `docker exec bloodbank_app php artisan migrate --force`.
- [x] Enable config & route caching: `php artisan config:cache && php artisan route:cache`.
- [x] Schedule automated database backup cron job:
  ```bash
  0 2 * * * docker exec bloodbank_postgres pg_dump -U bloodbank_user bloodbank | gzip > /backups/db_$(date +\%F).sql.gz
  ```
- [x] Configure health probe monitoring pointing to `/healthz` and `/livez`.

---

## 8. Detailed Sprint Documentation Index

1. [Phase 1: Project Audit & Security Assessment](docs/1-audit.md)
2. [Phase 2: Enterprise Infrastructure & Dockerization Blueprint](docs/2-infrastructure.md)
3. [Phase 3: Application Architecture & Business Logic Refactor](docs/3-application-refactor.md)
4. [Phase 4: Deployment Readiness, CI/CD, Security Hardening & Observability](docs/4-deployment.md)
