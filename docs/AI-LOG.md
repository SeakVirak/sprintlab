# AI Session Log

Record each AI session here (goal, prompt, what the agent did, and what you fixed or rejected). Never include passwords, keys, personal data, or `.env` contents.

---

## PMS-1 — Login, logout, roles, factory, seeder, and tests

- **Date:** 2026-12-22
- **Branch:** `PMS-1-auth-roles`
- **Goal:** Implement authentication (login/logout), the `UserRole` enum (`Admin`, `PM`, `Product Owner`, `Developer`, `QA`), a role migration, updated factory and demo seeder (one user per role), and automated tests while leaving project policies for PMS-2+.
- **Prompt:**
  > Ticket PMS-1. Read @AGENTS.md and section 2A of @docs/assignment.md. Build login, logout and a role enum (Admin, PM, Product Owner, Developer, QA). Add a factory and a seeder with one demo user per role, and tests for login and logout. Leave project policies for the next ticket. Show me the plan first.
  >
  > *(Approved with conditions: Form Request with rate limiting and session regeneration on login; POST-only logout invalidating the session; never take `role` from user input; no new packages; tests covering login success, wrong password, and logout; run `php artisan test` and Pint; do not commit yet.)*
- **What the agent did:**
  - Presented a plan first and waited for approval before editing code.
  - Created `app/Enums/UserRole.php` (`admin`, `pm`, `product_owner`, `developer`, `qa`) with `label()` and `values()`.
  - Created `database/migrations/2026_12_22_103133_add_role_to_users_table.php` adding `role` (default `developer`).
  - Updated `app/Models/User.php` to cast `role` to `UserRole`, add `hasRole()`, and keep `role` excluded from `#[Fillable]` to prevent mass-assignment from user input.
  - Updated `database/factories/UserFactory.php` with default `Developer` role and per-role state methods (`admin`, `pm`, `productOwner`, `developer`, `qa`).
  - Created `database/seeders/UserSeeder.php` (called from `DatabaseSeeder.php`) to idempotently seed one demo user per role.
  - Created `app/Http/Requests/Auth/LoginRequest.php` validating only `email`, `password`, and optional `remember` with 5-attempt rate limiting and `Lockout` event firing.
  - Created `app/Http/Controllers/Auth/LoginController.php` (thin controller) with session regeneration on login and session invalidation + CSRF token regeneration on logout.
  - Updated `routes/web.php` (`GET /` redirect, `guest` login routes, `auth` dashboard and POST-only logout route).
  - Created `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`, and `resources/views/dashboard.blade.php` (no new packages; `@vite` guard with inline CSS fallback since assets are not yet built).
  - Added `tests/Feature/Auth/AuthenticationTest.php`, `tests/Unit/UserRoleTest.php`, and updated `tests/Feature/ExampleTest.php`.
  - Ran `php artisan migrate:fresh --seed`, `vendor/bin/pint` (passed), and `php artisan test` (18 tests, 86 assertions passed).
- **What I fixed or rejected:**
