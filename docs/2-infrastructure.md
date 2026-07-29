# Phase 2: Infrastructure & Data Layer Refactor

> **System**: CSE370 Blood Bank Management System  
> **Target Branch**: `refactor/enterprise-modernization`  
> **Document Status**: Complete  
> **Author**: Senior Enterprise Systems Architect & Infrastructure Engineer  

---

## 1. Executive Summary

Sprint 1 (Phase 2) transitions the CSE370 Blood Bank Management System from a procedural, single-host MySQL legacy application into an enterprise-grade containerized architecture powered by PHP 8.3-FPM, Nginx, PostgreSQL 16, and Redis 7. 

Key achievements in Phase 2 include:
1. **Containerized Multi-Stage Micro-Topology**: Built multi-stage Docker builds supporting `development` and `production` environments with automated health check probes.
2. **PostgreSQL Data Layer Modernization**: Designed and implemented PostgreSQL database migrations for all core entities with identity primary keys, domain-specific `CHECK` constraints, timezone-aware audit timestamps (`TIMESTAMPTZ`), and composite database indexes.
3. **Enterprise Environment Configuration**: Established strict environment variable isolation with `.env` / `.env.example` configurations.
4. **Scalability & Resiliency Blueprint**: Formulated high-availability connection pooling strategies (PgBouncer) and read-replica scaling architecture.

---

## 2. Docker Architecture & Service Topology

### 2.1 Microservice Container Architecture

The system infrastructure consists of four isolated containers communicating across a dedicated internal bridge network (`bloodbank_net`):

```mermaid
graph TD
    Client["Client Browser / HTTP Requests"]
    
    subgraph Host Network Layer
        P8080["Host Port 8080"]
        P5432["Host Port 5432 (PostgreSQL)"]
        P6379["Host Port 6379 (Redis)"]
    end

    subgraph Docker Bridge Network: bloodbank_net
        Nginx["Nginx Web Server (bloodbank_nginx)<br/>Port: 80"]
        App["PHP 8.3-FPM Application (bloodbank_app)<br/>Port: 9000"]
        Postgres[("PostgreSQL 16 (bloodbank_postgres)<br/>Port: 5432")]
        Redis[("Redis 7 Cache & Queue (bloodbank_redis)<br/>Port: 6379")]
    end

    Client -->|HTTP / :8080| P8080
    P8080 --> Nginx
    Nginx -->|FastCGI / app:9000| App
    App -->|PDO pgsql / postgres:5432| Postgres
    App -->|PhpRedis / redis:6379| Redis
```

### 2.2 Container Service Definition Breakdown

| Service Name | Container Name | Base Image / Target | Exposed Ports | Health Check Probe Command | Rationale |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `app` | `bloodbank_app` | `Dockerfile` (`development`) | `9000` (internal) | `cgi-fcgi -bind -connect 127.0.0.1:9000` | Executes PHP 8.3-FPM process with non-root security user (`www-app`). |
| `postgres` | `bloodbank_postgres` | `postgres:16-alpine` | `5432:5432` | `pg_isready -U bloodbank_user -d bloodbank` | ACIS-compliant relational store with persistent volume `postgres_data`. |
| `redis` | `bloodbank_redis` | `redis:7-alpine` | `6379:6379` | `redis-cli ping \| grep PONG` | In-memory key-value engine for session storage, query caching, and queues. |
| `nginx` | `bloodbank_nginx` | `nginx:alpine` | `8080:80` | `wget --quiet --spider http://localhost:80/healthcheck` | HTTP reverse proxy routing FastCGI requests to `app:9000` with security headers. |

---

## 3. Environment Configuration & Secrets Management

### 3.1 Key Variable Definitions (`.env` / `.env.example`)

Secrets and configuration parameters are loaded dynamically from environment variables to prevent hardcoded credentials in codebase repository files:

```env
# Application Settings
APP_NAME="CSE370 Blood Bank System"
APP_ENV=local
APP_KEY=base64:c29tZXJhbmRvbXNlY3JldGtleWZvcmxvY2FsZGV2ZWxvcG1lbnQ=
APP_DEBUG=true
APP_URL=http://localhost:8080

# PostgreSQL Database Connection Properties
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=bloodbank
DB_USERNAME=bloodbank_user
DB_PASSWORD=bloodbank_pass

# Redis Session & Cache Configuration
SESSION_DRIVER=redis
SESSION_ENCRYPT=true
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_HOST=redis
REDIS_PORT=6379
```

### 3.2 Security Controls Rationale
- **Secret Isolation**: Production deployments must inject secrets via Kubernetes Secrets or Docker Swarm Secrets rather than committed `.env` files.
- **Session Encryption**: `SESSION_ENCRYPT=true` forces payload encryption on browser session identifiers stored inside Redis.

---

## 4. PostgreSQL Database Schema & Migration Strategy

### 4.1 Schema Modernization & Dialect Mapping

The database layer transitions from MySQL procedural DDL (`AUTO_INCREMENT`, `varchar` blood groups, float coordinates) to PostgreSQL enterprise DDL standards:

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar email UK
        varchar password
        varchar first_name
        varchar last_name
        varchar sex
        date date_of_birth
        varchar blood_group "CHECK constraint"
        varchar image
        date last_donated
        date last_received
        varchar phone
        decimal latitude
        decimal longitude
        timestamptz created_at
        timestamptz updated_at
    }

    ADMINS {
        bigint id PK
        varchar email UK
        varchar password
        varchar first_name
        varchar last_name
        varchar sex
        date date_of_birth
        varchar role
        varchar phone
        varchar image
        timestamptz created_at
        timestamptz updated_at
    }

    HOSPITALS {
        bigint id PK
        varchar email UK
        varchar password
        varchar name
        varchar address
        varchar phone
        varchar image
        decimal latitude
        decimal longitude
        timestamptz created_at
        timestamptz updated_at
    }

    BLOOD_BANKS {
        bigint id PK
        varchar name UK
        varchar image
        varchar address
        decimal latitude
        decimal longitude
        timestamptz created_at
        timestamptz updated_at
    }

    BLOOD_BAGS {
        bigint id PK
        varchar blood_group "CHECK constraint"
        date date_taken
        date date_collected
        decimal quantity "CHECK > 0"
        boolean available
        bigint donor_id FK
        bigint hospital_id FK
        bigint blood_bank_id FK
        timestamptz created_at
        timestamptz updated_at
    }

    SEARCHES {
        bigint id PK
        text content
        varchar blood_group "CHECK constraint"
        boolean search_status
        timestamptz request_time
        timestamptz resolve_time
        bigint request_by FK
        bigint resolve_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    HOSPITAL_CONTACTS {
        bigint id PK
        bigint hospital_id FK
        varchar address
        varchar medium
        timestamptz created_at
        timestamptz updated_at
    }

    BLOOD_BANK_CONTACTS {
        bigint id PK
        bigint blood_bank_id FK
        varchar address
        varchar medium
        timestamptz created_at
        timestamptz updated_at
    }

    USERS ||--o{ SEARCHES : "request_by"
    USERS ||--o{ SEARCHES : "resolve_by"
    USERS ||--o{ BLOOD_BAGS : "donor_id"
    HOSPITALS ||--o{ BLOOD_BAGS : "hospital_id"
    BLOOD_BANKS ||--o{ BLOOD_BAGS : "blood_bank_id"
    HOSPITALS ||--o{ HOSPITAL_CONTACTS : "hospital_id"
    BLOOD_BANKS ||--o{ BLOOD_BANK_CONTACTS : "blood_bank_id"
```

### 4.2 Constraints & Performance Indexing Strategy

1. **Blood Group Domain Integrity**:
   Implemented explicit PostgreSQL `CHECK` constraints on `users`, `blood_bags`, and `searches` tables:
   ```sql
   CHECK (blood_group IN ('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'))
   ```
2. **Quantity Integrity**:
   Enforced physical volume validation on `blood_bags`:
   ```sql
   CHECK (quantity > 0)
   ```
3. **Composite Database Indexing**:
   - `searches (blood_group, search_status)`: Accelerates real-time queries for active blood requests (`idx_searches_group_status`).
   - `blood_bags (blood_group, available)`: Accelerates stock checks for available inventory (`idx_blood_bags_group_avail`).

---

## 5. Connection Pooling & High Availability Scaling Plan

### 5.1 PgBouncer Topology for Connection Reuse

To manage backend connection spikes and minimize PostgreSQL process overhead, PgBouncer is designated as the transaction-level connection pooler:

```mermaid
graph LR
    AppInstances["Laravel App Containers (FPM Workers)"]
    PgBouncer["PgBouncer Pooler (Transaction Mode)"]
    PrimaryDB[("PostgreSQL Primary (Read/Write)")]
    ReplicaDB[("PostgreSQL Read Replica (Read-Only)")]

    AppInstances -->|Max 100 Connections| PgBouncer
    PgBouncer -->|Pooled Connections| PrimaryDB
    PrimaryDB -->|Streaming Replication| ReplicaDB
```

### 5.2 Read-Replica Partitioning Strategy
- **Write Operations**: All INSERT, UPDATE, DELETE operations on users, blood bags, and search resolution route to `PrimaryDB`.
- **Read Operations**: Heavy search queries (`searches.php`, public directory lookup) route to `ReplicaDB` via Laravel read/write database configuration:
  ```php
  'pgsql' => [
      'read' => ['host' => [env('DB_REPLICA_HOST', 'postgres-replica')]],
      'write' => ['host' => [env('DB_HOST', 'postgres')]],
      'driver' => 'pgsql',
      ...
  ]
  ```

---

## 6. Validation Checklist

- [x] **Multi-Stage Dockerfile**: Configured for `development` and `production` builds.
- [x] **Docker Compose Services**: Defined `app`, `postgres`, `redis`, and `nginx` with custom networks and persistent storage volumes.
- [x] **Health Check Probes**: Automated health checks established for `cgi-fcgi` (app), `pg_isready` (postgres), `redis-cli ping` (redis), and HTTP `/healthcheck` (nginx).
- [x] **PostgreSQL Migrations**: 8 migration files created targeting PostgreSQL explicit data types, FK cascades, and CHECK constraints.
- [x] **Composite Database Indexing**: Created indexes on `(blood_group, search_status)` and `(blood_group, available)`.
- [x] **Documentation**: Complete infrastructure blueprint documented in `docs/2-infrastructure.md`.

---
*End of Phase 2 Document.*
