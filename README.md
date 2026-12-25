# SprintLab

A project management app for student software teams, built with Laravel and PostgresSQL.

## Requirements

PHP 8.3+ (with `pdo_pgsql` and `pgsql` extensions), Composer, Node.js and Git.
PostgreSQL 15+ (running locally or via Docker)

## Install

```bash
git clone https://github.com/SeakVirak/sprintlab.git
cd sprintlab
composer setup
php artisan migrate:fresh --seed
php artisan serve
```

Then open http://127.0.0.1:8000/login

## Demo logins

Password for all demo users: `password`

| Role | Email |
|---|---|
| Admin | admin@sprintlab.test |
| PM | pm@sprintlab.test |
| Product Owner | po@sprintlab.test |
| Developer | dev@sprintlab.test |
| QA | qa@sprintlab.test |

## Tests

```bash
php artisan test
```
