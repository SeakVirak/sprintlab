# SprintLab — Agent Guidelines

SprintLab is a project management web application for student software teams. The full specification lives in [docs/assignment.md](docs/assignment.md).

## Stack

- **PHP:** `8.6` installed (`composer.json` requires `^8.3`)
- **Framework:** Laravel `13` (`laravel/framework: ^13.17`)
- **Database:** SQLite (`database/database.sqlite`; `pdo_sqlite` and `sqlite3` extensions required) — schema managed via migrations only
- **Frontend:** Blade, Tailwind CSS `v4`, Vite `8`
- **Testing:** PHPUnit `12` (`php artisan test`)
- **Code style:** Laravel Pint (`vendor/bin/pint`)

## Common Commands

Run all commands from the project root (`C:\Spring lab`):

```powershell
# Setup & assets
composer setup                     # Install PHP/JS deps, create .env, generate key, migrate, build assets
npm run dev                        # Start Vite dev server
npm run build                      # Build production frontend assets

# Local server
php artisan serve                  # Start Laravel dev server at http://127.0.0.1:8000
composer run dev                   # Run Laravel's combined dev workflow

# Database
php artisan migrate                # Run pending migrations
php artisan migrate:fresh --seed   # Reset DB and seed demo data (must create one user per role)

# Tests & code style
php artisan test                   # Run the automated test suite (PHPUnit)
vendor\bin\pint                    # Format code with Laravel Pint (run before every PR)
vendor\bin\pint --test             # Check formatting without modifying files

# Inspection
php artisan route:list             # List registered routes
```

> **Windows note:** If SQLite migrations fail with `could not find driver`, verify `extension=pdo_sqlite` and `extension=sqlite3` are enabled in `php.ini` (`php -m | findstr /i sqlite`).

## Folder Structure

### Existing directories
```text
app/
├── Http/Controllers/   # Thin HTTP controllers
├── Models/             # Eloquent models and relationships
└── Providers/          # Service providers
bootstrap/              # Application bootstrap and cache
config/                 # Laravel configuration files
database/
├── factories/          # Model factories
├── migrations/         # All schema changes (migrations only)
└── seeders/            # Database seeders (demo users per role, etc.)
docs/
└── assignment.md       # SprintLab assignment specification
public/                 # Public web root
resources/
├── css/                # Tailwind CSS stylesheets
├── js/                 # Frontend JS entrypoints
└── views/              # Blade templates
routes/                 # web.php and console.php route definitions
storage/                # Logs, cache, sessions, compiled views
tests/
├── Feature/            # End-to-end / HTTP / DB feature tests
└── Unit/               # Unit tests for isolated business rules
```

### Conventions for new code
```text
app/
├── Enums/              # Backed PHP enums (roles, profiles, statuses, item types, severities, etc.)
├── Http/Requests/      # Form Request validation and authorization classes
├── Notifications/      # Laravel notifications (e.g., S1/S2 bug routing)
├── Policies/           # Authorization policies (registered/auto-discovered per model)
└── Services/           # Dedicated business-rule classes (profile suggestion, sprint rules, bug routing)
```

## Coding Rules (Assignment Section 3)

1. **Framework, database, and schema**
   - Use Laravel and SQLite (or MySQL) with **migrations only** for all database schema changes.
2. **Laravel primitives**
   - Use **Eloquent relationships**, **Enums**, **Form Requests**, and **Policies**.
3. **Thin controllers & dedicated business rules**
   - Keep controllers thin (validate via Form Request, authorize via Policy, delegate, return response).
   - Put business rules — including **profile suggestion**, **sprint rules**, and **bug routing** — in their own classes under `app/Services/` (or equivalent dedicated classes).
4. **Prevent N+1 queries**
   - Use eager loading (`with()`) on the **board** and **backlog** queries (and any related list views).
5. **Factories and seeders**
   - `php artisan migrate:fresh --seed` must produce a ready-to-use demo database with **one user per role** (`Admin`, `PM`, `Product Owner`, `Developer`, `QA`).
6. **Automated tests**
   - Maintain **at least 25 automated tests** covering every functional rule in section 2 of [docs/assignment.md](docs/assignment.md).
   - `php artisan test` must pass before committing or opening a PR.
7. **Formatting**
   - Run **Laravel Pint** (`vendor\bin\pint`) before each pull request.
8. **Secrets and environment**
   - Never commit secrets, passwords, API keys, or `.env` files to Git.
   - Keep `.env.example` updated whenever new environment variables are introduced.

## Workflow Reminders (Assignment Sections 4–5)

- Work on **one ticket per session** on a dedicated branch; never push directly to `main`.
- **Plan first** for non-trivial tickets, review the plan before coding, and review diffs after coding.
- Commit messages must start with the ticket ID (e.g., `PMS-1 Add login, logout, and roles`).
- Record AI sessions in `docs/AI-LOG.md` (goal, prompt, what the agent did, what you fixed or rejected).
- Never include real passwords, keys, personal data, or `.env` contents in prompts.
- Every pull request requires a teammate review, passing tests, and Pint formatting.
