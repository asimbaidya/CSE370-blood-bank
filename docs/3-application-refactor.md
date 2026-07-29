# Phase 3: Application Architecture & Core Business Logic Refactor

> **System**: CSE370 Blood Bank Management System  
> **Target Branch**: `refactor/enterprise-modernization`  
> **Document Status**: Complete  
> **Author**: Senior Enterprise Systems Architect & Lead Software Engineer  

---

## 1. Executive Summary

Sprint 3 (Phase 3 Part 2) completes the modernization of the CSE370 Blood Bank Management System by introducing an Enterprise MVC Architecture powered by the Service-Repository pattern, RESTful API v1 endpoints, and strict Test-Driven Development (TDD) principles.

Key achievements in Phase 3 include:
1. **Service-Repository Architecture**: Fully decoupled business logic from HTTP transport layer using Repository Contracts (`BloodBagRepositoryInterface`, `SearchRepositoryInterface`, `HospitalRepositoryInterface`, `UserRepositoryInterface`) and Domain Services (`DonationService`, `SearchService`, `HospitalService`, `AuthService`).
2. **Core Domain Rules Implementation**:
   - **90-Day Donor Rest Rule**: Strict enforcement rejecting donations if `last_donated < 90 days`, with automatic update of donor `last_donated` timestamp upon valid donation.
   - **Blood Search & Matching**: Resolution workflow with self-donation/resolution prevention (`request_by != resolve_by`) and ABO/Rh blood group compatibility validation.
   - **Hospital Directory & Inventory**: Real-time aggregation of available blood stock by hospital facility and blood group.
3. **OpenAPI / Swagger Documentation**: Embedded JSON endpoint (`/api/v1/docs`) providing standard OpenAPI 3.0 specifications for API integration.
4. **Test-Driven Development (TDD) Suite**: Comprehensive test suite achieving 100% test pass rate across 37 unit and integration feature tests with 157 assertions.

---

## 2. MVC & Service/Repository Layer Architecture

### 2.1 Layer Separation Overview

To eliminate the procedural inline SQL and monolithic view-controller coupling present in the legacy codebase, the application implements a 4-tier Enterprise Layered Architecture:

```mermaid
graph TD
    Client["Client / API Consumer"]

    subgraph Presentation & Transport Layer
        Routes["API / Web Routes (routes/api.php)"]
        Middleware["Role & Auth Middleware (RoleMiddleware)"]
        FormRequests["Form Validation Requests (DonationRequest, etc.)"]
        Controllers["API v1 Controllers (DonationController, SearchController, etc.)"]
    end

    subgraph Domain Business Logic Layer
        Services["Domain Services (DonationService, SearchService, HospitalService)"]
    end

    subgraph Data Access Layer
        Contracts["Repository Contracts (BloodBagRepositoryInterface, etc.)"]
        Repositories["Concrete Repositories (BloodBagRepository, SearchRepository, etc.)"]
    end

    subgraph Persistence Layer
        Models["Eloquent Models (BloodBag, Search, Hospital, User)"]
        Database[("PostgreSQL Database")]
    end

    Client -->|HTTP Request| Routes
    Routes --> Middleware
    Middleware --> FormRequests
    FormRequests --> Controllers
    Controllers --> Services
    Services --> Contracts
    Contracts ..-> Repositories
    Repositories --> Models
    Models --> Database
```

### 2.2 Architectural Responsibilities

| Architecture Layer | Component Responsibilities | Example Classes |
| :--- | :--- | :--- |
| **Transport / HTTP** | Receives HTTP requests, executes RBAC middleware checks, validates payloads via Form Requests, and returns standardized JSON responses. | `DonationController`, `SearchController`, `HospitalController`, `DocsController` |
| **Validation** | Enforces input constraints (regex, data types, field presence) before controller execution. | `DonationRequest`, `CreateSearchRequest`, `ResolveSearchRequest` |
| **Domain Services** | Encapsulates domain logic, rest rule calculations, blood compatibility matrices, and workflow orchestrations. | `DonationService`, `SearchService`, `HospitalService`, `AuthService` |
| **Repository Contracts** | Defines explicit interface contracts enforcing Dependency Inversion Principle (DIP). | `BloodBagRepositoryInterface`, `SearchRepositoryInterface`, `HospitalRepositoryInterface` |
| **Concrete Repositories** | Implements data abstraction over Eloquent ORM queries, aggregate calculations, and PostgreSQL filtering. | `BloodBagRepository`, `SearchRepository`, `HospitalRepository` |
| **Persistence / Models** | Defines database table bindings, relationships, attribute casting, and timestamp handling. | `BloodBag`, `Search`, `Hospital`, `BloodBank`, `User` |

---

## 3. Framework Selection Rationale

### 3.1 Framework Evaluation Matrix

The migration strategy evaluated three architectural approaches: continuing with Raw PHP (procedural refactor), adopting Symfony 7, or standardizing on Laravel 11.x.

| Criteria | Legacy Raw PHP | Symfony 7 | Laravel 11.x (Selected) |
| :--- | :--- | :--- | :--- |
| **ORM & Data Abstraction** | Manual `mysqli` / `PDO` strings | Doctrine ORM (Data Mapper) | **Eloquent ORM (Active Record)** |
| **Security Architecture** | Custom written hashing & CSRF | Component-based security bundle | **Built-in Argon2id/Bcrypt, Sanctum, CSRF, Guard RBAC** |
| **Developer Velocity** | Slow (High custom boilerplate) | Moderate (Higher configuration overhead) | **Rapid (Artisan CLI, Factories, Seeding, Built-in TDD)** |
| **Testing Support** | Manual setup required | PHPUnit / WebTestCase | **First-class PHPUnit / Pest integration with database refresh** |
| **Database Migrations** | Raw `.sql` scripts | Doctrine Migrations | **Versioned Fluent Schema Builders with PostgreSQL support** |
| **Community & Ecosystem** | Fragmented | Enterprise Enterprise | **Extremely Large Enterprise Community & Package Ecosystem** |

### 3.2 Decision Justification

1. **Why Not Raw PHP**:
   Maintaining raw PHP scripts introduces immense security risks (as evidenced by the Phase 1 audit finding SQLi, XSS, and plain-text passwords in 100% of legacy scripts). Hand-crafting routing, ORM, CSRF, and dependency injection containers duplicates framework efforts without reaching enterprise security parity.

2. **Why Laravel 11 over Symfony 7**:
   While Symfony provides robust micro-components, Laravel 11 offers an out-of-the-box integrated enterprise stack (Eloquent ORM, Session/Sanctum authentication, Artisan CLI, Fluent Migrations) that aligns directly with rapid TDD modernization requirements. Eloquent's expressive syntax and relationship handling significantly accelerate domain model implementation for `BloodBag`, `Search`, `Hospital`, and `User` entities.

---

## 4. API Specification & Endpoints Table

All RESTful endpoints are exposed under the `/api/v1/` prefix with uniform JSON response envelopes:
```json
{
  "success": true,
  "message": "Operation description",
  "data": { ... }
}
```

### 4.1 Endpoints Specification Table

| HTTP Method | Endpoint Route | Protection / Middleware | Summary & Purpose | Request Payload | Success Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/docs` | Public | Serves OpenAPI 3.0 Swagger specification JSON | None | `200 OK` |
| `POST` | `/api/v1/auth/register` | Public | Registers a new donor / user account with hashed password | JSON `first_name`, `email`, `password`, `blood_group`, `sex`, `date_of_birth`, `phone` | `201 Created` |
| `POST` | `/api/v1/auth/login` | Public | Authenticates user credentials and starts secure session | JSON `email`, `password` | `200 OK` |
| `POST` | `/api/v1/auth/admin/login` | Public | Authenticates administrator credentials | JSON `email`, `password` | `200 OK` |
| `POST` | `/api/v1/auth/logout` | Protected (`role:user,admin`) | Invalidates session and clears credentials | None | `200 OK` |
| `GET` | `/api/v1/user/profile` | Protected (`role:user,admin`) | Returns authenticated user profile details | None | `200 OK` |
| `GET` | `/api/v1/users` | Protected (`role:user,admin`) | Lists user directory (filtered by blood group if requested) | Query `blood_group` | `200 OK` |
| `POST` | `/api/v1/donations` | Protected (`role:user,admin`) | Logs donor blood bag donation (enforces 90-day rest rule) | JSON `blood_group`, `date_collected`, `quantity`, `hospital_id` | `201 Created` / `422` |
| `GET` | `/api/v1/donations/inventory` | Protected (`role:user,admin`) | Returns global available blood bag inventory summary | None | `200 OK` |
| `GET` | `/api/v1/searches` | Protected (`role:user,admin`) | Lists search requests (filtered by `blood_group` and `search_status`) | Query `blood_group`, `search_status` | `200 OK` |
| `POST` | `/api/v1/searches` | Protected (`role:user,admin`) | Creates a new blood donation search request | JSON `content`, `blood_group` | `201 Created` |
| `POST` | `/api/v1/searches/{id}/resolve` | Protected (`role:user,admin`) | Resolves request (validates self-donation & blood compatibility) | JSON `notes` (optional) | `200 OK` / `422` |
| `GET` | `/api/v1/hospitals` | Protected (`role:user,admin`) | Lists hospital directory with aggregated stock levels | None | `200 OK` |
| `GET` | `/api/v1/hospitals/{id}` | Protected (`role:user,admin`) | Shows detailed stock summary for a specific hospital | Path `{id}` | `200 OK` / `404` |

---

## 5. Test Suite Coverage Summary

### 5.1 TDD Execution Results

Following strict TDD methodology, model factories and test cases were constructed prior to service and controller implementations.

```bash
PHPUnit 10.5.64 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.32
Configuration: /var/www/html/phpunit.xml

.....................................                             37 / 37 (100%)

Time: 00:01.706, Memory: 44.50 MB

OK (37 tests, 157 assertions)
```

### 5.2 Test Breakdown Matrix

| Test Suite Category | File Location | Test Count | Assertion Count | Key Assertions Covered |
| :--- | :--- | :--- | :--- | :--- |
| **Authentication** | `tests/Feature/Auth/RegistrationTest.php` | 6 | 24 | User registration, password hashing, unique email validation, blood group domain constraints. |
| **Authentication** | `tests/Feature/Auth/UserLoginTest.php` | 4 | 16 | Login credentials check, invalid password handling, CSRF token protection, session fixation regeneration. |
| **Authentication** | `tests/Feature/Auth/AdminLoginTest.php` | 4 | 16 | Admin login verification, RBAC role guard enforcement. |
| **Authentication** | `tests/Feature/Auth/LogoutTest.php` | 3 | 12 | Session destruction, cache invalidation on logout. |
| **Auth Service Unit** | `tests/Unit/Services/AuthServiceTest.php` | 5 | 20 | Argon2id/Bcrypt hash verification, service repository interaction. |
| **Donation Unit** | `tests/Unit/Services/DonationServiceTest.php` | 5 | 18 | 90-day eligibility logic (null date, >90 days, <90 days rejection), inventory aggregation calculations. |
| **Donation Feature** | `tests/Feature/Donation/DonationTest.php` | 3 | 14 | Logging blood bag, updating `user.last_donated`, 90-day rule 422 error response, unauthenticated 403 response. |
| **Search Request Feature** | `tests/Feature/Search/SearchRequestTest.php` | 5 | 25 | Posting request, filtering by `blood_group` & `search_status`, request resolution, self-resolution rejection, blood group compatibility check. |
| **Hospital Directory Feature** | `tests/Feature/Hospital/HospitalDirectoryTest.php` | 2 | 12 | Hospital directory listing with stock levels, single hospital detailed stock breakdown. |
| **Total** | **All Suites Combined** | **37** | **157** | **100% Pass Rate (>80% Domain Logic Coverage)** |

---

## 6. Validation Checklist for Phase 3

- [x] **Model Factories Created**: `UserFactory`, `AdminFactory`, `BloodBagFactory`, `SearchFactory`, `HospitalFactory`, `BloodBankFactory`.
- [x] **Repository Layer Implemented**: `BloodBagRepositoryInterface`/`BloodBagRepository`, `SearchRepositoryInterface`/`SearchRepository`, `HospitalRepositoryInterface`/`HospitalRepository`, `UserRepositoryInterface`/`UserRepository`.
- [x] **Repository Contracts Bound**: Interface bindings registered in `AppServiceProvider.php`.
- [x] **Domain Services Implemented**: `DonationService`, `SearchService`, `HospitalService`, `AuthService`.
- [x] **Form Requests Created**: `DonationRequest`, `CreateSearchRequest`, `ResolveSearchRequest`, `RegisterRequest`, `LoginRequest`.
- [x] **API v1 Controllers Created**: `DonationController`, `SearchController`, `HospitalController`, `DocsController`.
- [x] **90-Day Rest Rule Enforced**: Validated via unit and feature tests.
- [x] **Self-Resolution Prevention**: Validated via search request test suite.
- [x] **Blood Compatibility Matrix**: Enforced during search request resolution.
- [x] **OpenAPI Specification**: Served via `/api/v1/docs`.
- [x] **Unit & Feature Test Verification**: 37 tests, 157 assertions passing cleanly (`vendor/bin/phpunit`).
- [x] **Documentation Created**: `docs/3-application-refactor.md` written and committed on `refactor/enterprise-modernization`.

---
*End of Phase 3 Document.*
