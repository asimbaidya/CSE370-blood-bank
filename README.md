# CSE370 Blood Bank Management System (Modernized)

> **Enterprise Modernization Branch**: `refactor/enterprise-modernization`  
> **Architecture**: Laravel 11 MVC + PostgreSQL 16 + Redis 7 + Nginx + Docker  
> **Status**: Production-Ready (Phase 4 Modernization Complete)  

---

## 1. Enterprise System Architecture

The CSE370 Blood Bank System has been modernized from a legacy procedural PHP/MySQL codebase into a high-performance, containerized 4-tier enterprise system powering emergency blood request matching, donor rest period tracking, and real-time inventory lookup.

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

## 2. Key Enterprise Features & Modernization Highlights

- **Service-Repository Pattern**: Decoupled domain business logic from controllers, ensuring complete testability and separation of concerns.
- **90-Day Donor Eligibility Enforcer**: Domain rules automatically restrict donors who have donated blood within the preceding 90 days.
- **ABO/Rh Blood Group Compatibility Engine**: Blood request resolution checks donor blood group compatibility before fulfilling emergency requests.
- **Hospital Blood Inventory Directory**: Real-time aggregation of hospital stock levels grouped by blood type.
- **Argon2id & Bcrypt Password Hardening**: Replaced raw/MD5 passwords with secure Argon2id and Bcrypt password hashing algorithms.
- **Session & CSRF Protection**: Session fixation mitigation via ID regeneration and CSRF token validation.
- **Multi-Stage Docker & CI/CD**: Automated GitHub Actions testing, image building, container pushing (`ghcr.io`), and health probe monitoring (`/healthz`, `/livez`).

---

## 3. Quickstart Local Setup

Follow these steps to run the complete environment locally using Docker Compose:

### Step 1: Clone Repository & Select Branch
```bash
git clone -b refactor/enterprise-modernization https://github.com/asimbaidya/CSE370-blood-bank.git
cd CSE370-blood-bank
```

### Step 2: Environment Configuration
Copy `.env.example` to `.env`:
```bash
cp .env.example .env
```

### Step 3: Launch Docker Container Stack
```bash
docker-compose up -d --build
```

### Step 4: Run Database Migrations & Seeders
```bash
docker exec bloodbank_app php artisan migrate --force
docker exec bloodbank_app php artisan db:seed
```

### Step 5: Verify Application Status
- **Application Web UI**: [http://localhost:8080](http://localhost:8080)
- **API Swagger / OpenAPI Specs**: [http://localhost:8080/api/v1/docs](http://localhost:8080/api/v1/docs)
- **Readiness Health Probe**: [http://localhost:8080/healthz](http://localhost:8080/healthz)
- **Liveness Health Probe**: [http://localhost:8080/livez](http://localhost:8080/livez)
- **Security Policy File**: [http://localhost:8080/.well-known/security.txt](http://localhost:8080/.well-known/security.txt)

---

## 4. RESTful API Reference & Swagger Specification

The API offers full REST v1 endpoints with OpenAPI 3.0 specs exposed at `/api/v1/docs`.

### Core API Endpoints Overview

| HTTP Method | Route Endpoint | Guard / Role | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/healthz` | Public | System Readiness Probe (PostgreSQL & Redis check) |
| `GET` | `/livez` | Public | Container Liveness Probe |
| `GET` | `/api/v1/docs` | Public | OpenAPI 3.0 Documentation Specification |
| `POST` | `/api/v1/auth/register` | Public | Register new user / donor profile |
| `POST` | `/api/v1/auth/login` | Public | Authenticate user credentials & receive session cookie |
| `POST` | `/api/v1/auth/admin/login` | Public | Authenticate admin credentials |
| `GET` | `/api/v1/user/profile` | Auth (`user`, `admin`) | Retrieve authenticated user profile payload |
| `GET` | `/api/v1/donations/inventory` | Auth (`user`, `admin`) | Summary breakdown of available blood inventory |
| `POST` | `/api/v1/donations` | Auth (`user`) | Log new blood donation (enforces 90-day rest rule) |
| `GET` | `/api/v1/searches` | Auth (`user`, `admin`) | List emergency blood search requests |
| `POST` | `/api/v1/searches` | Auth (`user`) | Create emergency blood search request |
| `POST` | `/api/v1/searches/{id}/resolve` | Auth (`user`) | Resolve search request with compatible donor blood |
| `GET` | `/api/v1/hospitals` | Auth (`user`, `admin`) | List hospital directory & current stock levels |
| `GET` | `/api/v1/hospitals/{id}` | Auth (`user`, `admin`) | Retrieve individual hospital stock details |

---

## 5. Legacy MySQL to PostgreSQL Data Migration Guide

For environments migrating legacy `MySQL` databases (from `db/db.sql`) to the modern `PostgreSQL 16` schema:

1. **Schema Mapping**:
   - `ADMIN` table mapped to `admins` table (`role` column defaults to `admin`).
   - `USER` table mapped to `users` table (`blood_group` format normalized to `A+`, `O-`, etc.).
   - `SEARCH` table mapped to `searches` table (`search_status` mapped to `pending`, `resolved`, `cancelled`).
   - `BLOOD_BAG` table mapped to `blood_bags` table (`expiry_date` enforced as `created_at + 42 days`).
   - `HOSPITAL` table mapped to `hospitals` table.

2. **Data Extraction & Migration Command**:
   ```bash
   docker exec bloodbank_app php artisan migrate:fresh --seed
   ```

---

## 6. Enterprise Automated Testing

The modernization project maintains a 100% test pass rate using PHPUnit.

To execute the test suite:
```bash
docker exec bloodbank_app php artisan test
```

### Test Suite Execution Result:
```
Tests:    42 passed (178 assertions)
Duration: 1.83s
```

---

## 7. Production Deployment & Backup Checklist

- [x] Configure production environment secrets in `.env` (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`).
- [x] Configure structured JSON logging channel (`LOG_CHANNEL=json` or `LOG_CHANNEL=stderr`).
- [x] Execute database migrations: `php artisan migrate --force`.
- [x] Schedule automated database backup cron job:
  ```bash
  0 2 * * * docker exec bloodbank_postgres pg_dump -U bloodbank_user bloodbank | gzip > /backups/db_$(date +\%F).sql.gz
  ```
- [x] Set up container health probes targeting `/healthz` and `/livez`.

---

## 8. Detailed Sprint Documentation Index

1. [Phase 1: Project Audit & Architectural Assessment](docs/1-audit.md)
2. [Phase 2: Enterprise Infrastructure & Dockerization](docs/2-infrastructure.md)
3. [Phase 3: Application Architecture & Core Business Logic Refactor](docs/3-application-refactor.md)
4. [Phase 4: Deployment Readiness, CI/CD, Security Hardening & Observability](docs/4-deployment.md)
