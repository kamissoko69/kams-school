# GEMINI.md — KAMSTECH SCHOOL (Kams School Pro)

## Project Overview

**KAMSTECH SCHOOL** is a multi-tenant School Management SaaS (Software as a Service) platform developed by KAMSTECH GROUP for primary, secondary, and higher educational institutions. It delivers a centralized platform management hub alongside isolated, dedicated portals for individual schools.

### Key Architectural Pillars

- **Multi-Tenant Model:**
  - Shared database architecture with tenant data scoped by `school_id`.
  - Route-level school resolution (`/ecole/{school:slug}`).
  - Strict tenant boundary enforcement via `EnsureSchoolMember` and `EnsureSchoolRole` middlewares.
  - Strict role isolation: Platform Administrators (`platform_admin`) manage schools via `/admin` and are forbidden from school tenant portals; school users (`school_user`) are strictly confined to their active school memberships.
- **Core Modules:**
  - **Platform Administration (`/admin`):** School lifecycle management, custom domain bindings, subscription tier tracking, initial school admin onboarding.
  - **Academic Structure:** Academic years, terms/periods, educational levels (`EducationalLevel`), classes, subjects, teacher-subject assignments (`ClassSubject`, `SubjectTeacherAssignment`).
  - **Student Management:** Student profiles, guardian contacts, enrollments, Excel-based bulk roster import (`StudentImportController` via `maatwebsite/excel`).
  - **Staff Management:** Employee registry, teacher and administrator assignment, school role permissions (`SchoolRole`).
  - **Pedagogy & Operations:** Weekly timetables with automated conflict detection (`TimetableConflictChecker`), student and employee attendance tracking, assessments, gradebook, automated report card and average calculations (`ReportCardCalculator`) with printable class bulletins.
  - **School Finances:** Fee structure configuration by educational level (`SchoolFee`), installment schedules (`FeeInstallment`), student fee contracts, automated invoice generation (`Invoice`), payments (`Payment`), printable receipts (`PaymentReceipt`), payment cancellations and refund audits.

### Technology Stack

- **Backend:** PHP 8.4, Laravel 13 (`laravel/framework ^13.17`), Eloquent ORM
- **Database:** MySQL 8.4 (application database `kamstech_school`), SQLite in-memory for testing
- **Web Server:** Nginx 1.28 Alpine reverse proxying PHP-FPM 8.4
- **Frontend:** Blade templates, Tailwind CSS 4, Vite 8, Node 24
- **Containerization:** Docker Compose v2+ (services: `app`, `nginx`, `db`, `node`)

---

## Building and Running

The project is designed to run locally using Docker so that PHP and Composer do not need to be installed on the host machine. However, host PHP 8.3+/Composer/Node can also be used directly if available.

### 1. Initial Setup with Docker

1. **Environment Configuration:**
   ```powershell
   Copy-Item .env.example .env
   ```
   Configure database credentials and admin credentials in `src/.env`:
   ```env
   KAMSTECH_ADMIN_EMAIL=admin@kamstech.local
   KAMSTECH_ADMIN_PASSWORD=YourSecurePasswordHere
   ```

2. **Build and Start Containers:**
   ```powershell
   docker compose build
   docker compose up -d
   ```

3. **Initialize Database and Seeders:**
   ```powershell
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   docker compose exec app php artisan db:seed
   docker compose exec app php artisan optimize:clear
   ```

4. **Access the Application:**
   - Web App / Central Admin: [http://localhost:8080/admin](http://localhost:8080/admin)
   - School Portal: `http://localhost:8080/ecole/{school-slug}`

### 2. Frontend Assets Compilation

Frontend assets are bundled with Vite and Tailwind CSS.

- **One-off build via Docker:**
  ```powershell
  docker compose run --rm node npm install
  docker compose run --rm node npm run build
  ```
- **Live development server with HMR:**
  ```powershell
  docker compose run --rm --service-ports node npm run dev -- --host 0.0.0.0
  ```
- **Local (if Node 24 is installed on host, from `src/` directory):**
  ```bash
  npm install
  npm run dev
  npm run build
  ```

### 3. Running Tests

The test suite runs against an in-memory SQLite database (`:memory:` defined in `src/phpunit.xml`).

- **Run tests via Docker:**
  ```powershell
  docker compose exec app php artisan test
  ```
- **Run tests locally (from `src/` directory):**
  ```bash
  php artisan test
  ```
- **Run specific test suite or test file:**
  ```powershell
  docker compose exec app php artisan test --filter MultiTenantIsolationTest
  docker compose exec app php artisan test tests/Feature/FinanceTest.php
  ```

### 4. Operational Container Commands

```powershell
# Check service status
docker compose ps

# Follow container logs
docker compose logs -f app
docker compose logs -f nginx
docker compose logs -f db

# Execute Artisan commands inside the PHP container
docker compose exec app php artisan <command>

# Stop containers (preserves MySQL volume)
docker compose down

# Reset local database (WARNING: deletes all local DB data)
docker compose down -v
```

---

## Development Conventions & Guidelines

### 1. Multi-Tenant Security & Isolation (Non-Negotiable)

- **Always Scope by Tenant:** Every school-specific Eloquent query, operation, file upload, or export must be scoped to the authenticated school (`school_id` / `$school->id`).
- **Never Trust Input Parameters:** Never rely on a `school_id` sent via `$_POST`, `$_GET`, or request body. The tenant must always be resolved and verified through the route (`/ecole/{school:slug}`) and validated via `EnsureSchoolMember`.
- **Role Verification:**
  - Route groups must enforce role constraints using `App\Support\SchoolRole` constants (e.g., `SchoolRole::MANAGEMENT`, `SchoolRole::STAFF`, `SchoolRole::GRADE_MANAGERS`, `SchoolRole::ATTENDANCE_TAKERS`).
  - Use `$request->attributes->get('school_role')` or verify the user's pivot record on `$school->users()`.
- **Cross-Tenant Testing:** Any new feature belonging to a school must include automated tests asserting that a user from School A receives a `403 Forbidden` or `404 Not Found` when attempting to access or mutate School B's resources.

### 2. Financial Logic & Precision

- **No Floating-Point Math:** Always use integer cents or precise decimals (`decimal(12, 2)` or `decimal(15, 2)`) for money, invoice amounts, installments, and fee balances. Never use floating-point types (`float` / `double`) for monetary operations.
- **Auditability:** Transactions (payments, refunds, cancellations) must generate receipts and persist audit records (`PaymentAnnulation`, `PaymentRefund`, `PaymentReceipt`). Do not hard-delete financial transactions.

### 3. Coding Style & Conventions

- **PSR-12 Standard:** Follow standard PHP PSR-12 formatting (run `vendor/bin/pint` or `composer run pint` when available).
- **Controller Responsibilities:**
  - Keep controllers lean; delegate complex calculations (e.g. weighted term averages, ranking, timetable overlap checking) to dedicated services in `app/Services/` (e.g. `ReportCardCalculator`, `TimetableConflictChecker`).
  - Use explicit route model binding and type hints.
- **Language & Naming:**
  - **Code & Database:** English for table names, model names, method names, and column names (e.g., `SchoolFee`, `student_id`, `calculateAverage()`).
  - **UI & Routes:** French user-facing text and URLs matching the target educational context (e.g., `/ecole/{school:slug}/bulletins`, `/finances/echeanciers`, `/presences/eleves`).

### 4. Database Migrations

- Always use versioned migrations under `src/database/migrations/`.
- Ensure foreign keys define proper cascade or restrict rules (e.g., `cascadeOnDelete()`, `restrictOnDelete()`).
- Add composite unique constraints where appropriate to guarantee data integrity within a school (e.g., `unique(['school_id', 'code'])`).

### 5. Testing Practices

- All tests extend `Tests\TestCase` and utilize `Illuminate\Foundation\Testing\RefreshDatabase`.
- Maintain test coverage for:
  - Multi-tenant isolation (`MultiTenantIsolationTest.php`)
  - Role-based permissions (`SchoolRoleAccessTest.php`)
  - Academic calendar, attendance, grades, report cards, and financial operations.
