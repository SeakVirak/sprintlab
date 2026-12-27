# AI Session Log

Record each AI session here (goal, prompt, what the agent did, and what you fixed or rejected). Never include passwords, keys, personal data, or `.env` contents.

---

## PMS-1 — Login, logout, roles, factory, seeder, and tests

- **Date:** 2026-12-22
- **Branch:** `PMS-1-auth-roles`
- **Status:** In review (awaiting teammate review and merge)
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

---

## PMS-2 — Projects, profile suggestion, membership, policies, and Week 1 documentation

- **Date:** 2026-12-22 (implementation); 2026-12-26 (documentation)
- **Branch:** `PMS-2-projects` (fast-forwarded onto `PMS-1-auth-roles`)
- **Status:** In review (awaiting teammate review and merge)
- **Goal:** Implement project creation/editing, server-side profile suggestion (`Lite`, `Standard`, `Formal`), Draft→Active lifecycle, hiding Sprints for Lite projects, `project_user` membership, `ProjectPolicy`, demo seed data, automated tests, and Week 1 documentation (`docs/database.md` and `docs/backlog.md`).
- **Prompt:**
  > `/plan` → Selected PMS-2 (Projects & profile suggestion) based on `PMS-1-auth-roles`, approved `pms-2-projects-plan.md` with default visibility, immutable project keys, and suggestion recalculation on edit.
- **What the agent did:**
  - Fast-forwarded `PMS-2-projects` onto `PMS-1-auth-roles` (`d424216`).
  - Added enums `ProjectCriticality`, `ProjectProfile` (with `usesSprints()`), and `ProjectStatus`.
  - Added `app/Services/ProjectProfileSuggester.php` with `suggest()` and `reason()`.
  - Created migrations for `projects` and `project_user`, `app/Models/Project.php` (with `scopeVisibleTo()` and guarded fillable fields), `User` relationships, `ProjectFactory`, and idempotent `ProjectSeeder` (`TMP` Formal/Active and `LIT` Lite/Draft).
  - Created `ProjectPolicy`, 4 Form Requests (`StoreProjectRequest`, `UpdateProjectRequest`, `UpdateProjectProfileRequest`, `AddProjectMemberRequest`), `ProjectController`, `ProjectMemberController`, and project routes in `routes/web.php`.
  - Updated `layouts/app.blade.php` and `dashboard.blade.php`, and created `projects/` views (`_nav`, `index`, `create`, `edit`, `show`, `sprints`) with live profile preview JS and hidden Sprints tab for Lite projects.
  - Added `ProjectEnumsTest`, `ProjectProfileSuggesterTest`, and `ProjectTest` (including N+1 query count check).
  - **2026-12-26 documentation session:** Created `docs/database.md` (Mermaid ER diagram matching real migrations, table definitions, indexes, relationships, migration list) and `docs/backlog.md` (Week 1 tickets PMS-1 through PMS-7 with acceptance criteria and statuses; PMS-1/PMS-2 marked In review, PMS-3 through PMS-7 marked To do). Ran `php artisan test` (46 passed) and `vendor/bin/pint --test` (passed).
- **What I fixed or rejected:**
  - Changed PMS-1 and PMS-2 from Done to In review, moved the docs work under PMS-2, and added the missing tickets PMS-3 to PMS-7.