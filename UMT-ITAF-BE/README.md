# UMT-ITAF-BE (v2.0 REST API)

Modular **Laravel 13** REST API using **Domain-Driven Design (DDD)** with a strict **`Repository → Service → Controller`** flow, backed by **PostgreSQL 16+** (built-in database queues and trigger-locked read-only audit logs).

## Tech Stack (per SPMP / SRS / SDD)

- **Framework:** Laravel 13 (`laravel/framework: ^13.0`), PHP `^8.4` (`php:8.4-cli` in Docker)
- **Database & Queue:** PostgreSQL 16+ (`QUEUE_CONNECTION=database`, no Redis)
- **Auth & API Tokens:** Laravel Sanctum (expiring sessions & scoped API tokens, NFR-05)
- **Testing & Static Analysis:** PHPUnit 12, Larastan (level 5), Laravel Pint

## DDD Architecture

Every domain under `app/Domains/` follows the strict **`Repository → Service → Controller`** flow:

```text
app/
├── Domains/
│   ├── AdminSupport/          # UC-01, UC-09 (FR-AD-01–03, FR-SUP-01)
│   ├── MasterDataFacility/    # UC-02 (FR-MD-01–03)
│   ├── CourseOffering/        # UC-03 (FR-CO-01–04)
│   ├── TimetableSolver/       # UC-04 (FR-TT-01–02)
│   ├── RoomBooking/           # UC-05 (FR-RB-01–02)
│   ├── LecturerKpiLetter/     # UC-06 (FR-WK-01–02)
│   ├── DashboardInsight/      # UC-07 (FR-DB-01, FR-AI-01, NFR-08)
│   ├── DemandForecast/        # UC-08 (FR-FC-01–02)
│   └── IntegrationReport/     # UC-09 (FR-RP-01, FR-API-01)
│       ├── Controllers/       # Thin HTTP layer (FormRequest -> Service -> JsonResource)
│       ├── Services/          # Business rules, ACID transactions, queues, audit logs
│       ├── Repositories/
│       │   ├── Contracts/     # Interfaces bound in DomainServiceProvider
│       │   └── Eloquent/      # PostgreSQL/Eloquent implementations
│       ├── Requests/          # Validation (HTTP 422)
│       ├── Resources/         # API JSON Resources
│       ├── Models/            # Domain-owned Eloquent models
│       ├── Jobs/              # Queued background jobs
│       └── routes.php         # Mounted under /api/v1/
├── Providers/
│   └── DomainServiceProvider.php  # Binds repositories & external adapters
└── Shared/
    ├── Adapters/              # Contracts + mock adapters (AI 10s fallback, MyNemo/HR, PDF, Mail)
    ├── Contracts/             # BaseRepositoryInterface
    ├── Enums/                 # Replaces legacy catch-all dropdown_options
    ├── Middleware/            # EnsureActiveUser
    └── Services/              # AuditLogService (append-only writer)
```

### Reference Vertical Slice
See `app/Domains/AdminSupport/` for the wired example:
`ReferenceOptionController` → `ReferenceOptionService` → `ReferenceOptionRepositoryInterface` → `EloquentReferenceOptionRepository` → `ReferenceOption` (with `AuditLogService` inside `DB::transaction()`).

## Database Schema (42 Clean PostgreSQL Tables)

| Migration | SDD Part | Tables |
|---|---|---|
| `0001_01_01_000000` | Part 1A | `users` (+ auth `password_reset_tokens`, `sessions`) |
| `2026_01_01_000001` | Part 2A | `academic_units`, `positions`, `staff_profiles`, `administrative_appointments`, `workload_definitions`, `workload_definition_year_statuses`, `buildings`, `rooms` (`CHECK capacity > 0`) |
| `2026_01_01_000002` | Part 1A | `roles`, `permissions`, `role_permissions`, `user_role_assignments`, `user_extra_permissions` |
| `2026_01_01_000003` | Part 1B | `reference_options`, `pic_contacts`, `audit_logs` (read-only trigger, NFR-07), `support_tickets` |
| `2026_01_01_000004` | Part 2B | `academic_sessions`, `programmes`, `accreditation_profiles`, `courses` (`CHECK credit_hours > 0`), `programme_schemes`, `programme_scheme_courses` |
| `2026_01_01_000005` | Part 3A | `course_offerings`, `course_offering_programmes`, `course_offering_lecturers`, `approval_workflows` |
| `2026_01_01_000006` | Part 3B | `timetable_constraints`, `timetable_entries`, `room_requests` |
| `2026_01_01_000007` | Part 4A | `lecturer_course_potentials`, `staff_kpis`, `staff_kpi_criteria`, `staff_kpi_values`, `appointment_letters` |
| `2026_01_01_000008` | Part 4B | `enrollment_histories`, `programme_forecasts`, `programme_forecast_courses`, `executive_insights`, `api_clients`, `integration_sync_logs` |

## Getting Started (Docker)

```bash
cp .env.example .env
php artisan key:generate
docker compose up --build -d
docker compose exec api php artisan migrate
```

## Verification Commands

```bash
php artisan route:list --path=api
./vendor/bin/phpstan analyse
./vendor/bin/phpunit
./vendor/bin/pint --test
```
