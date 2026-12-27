# SprintLab — Database Schema

## ER Diagram

```mermaid
erDiagram
    users ||--o{ projects : "creates"
    users }o--|| project_user : "membership"
    projects ||--|{ project_user : "membership"
    users ||--o{ sessions : "has"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        string role "default: developer"
        timestamp created_at
        timestamp updated_at
    }

    projects {
        bigint id PK
        string key UK
        string name
        text objective
        unsignedSmallInteger team_size
        unsignedSmallInteger duration_weeks
        boolean has_external_customer
        boolean has_contract
        string criticality "low/medium/high"
        string suggested_profile "lite/standard/formal"
        string profile "lite/standard/formal"
        string status "draft/active"
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    project_user {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        timestamp created_at
        timestamp updated_at
    }

    sessions {
        string id PK
        bigint user_id FK
        string ip_address
        string user_agent
        longtext payload
        int last_activity
    }

    password_reset_tokens {
        string email PK
        string token
        timestamp created_at
    }
```

## Tables

### users

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| name | string | |
| email | string | unique |
| email_verified_at | timestamp | nullable |
| password | string | hashed |
| remember_token | string | nullable |
| role | string | default `developer`, cast to `UserRole` enum |
| created_at, updated_at | timestamp | |

### projects

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| key | string(10) | unique, e.g. `TMP` |
| name | string | |
| objective | text | |
| team_size | unsignedSmallInteger | |
| duration_weeks | unsignedSmallInteger | |
| has_external_customer | boolean | default false |
| has_contract | boolean | default false |
| criticality | string(20) | `low` / `medium` / `high` |
| suggested_profile | string(20) | `lite` / `standard` / `formal` |
| profile | string(20) | `lite` / `standard` / `formal` |
| status | string(20) | `draft` / `active`, default `draft` |
| created_by | bigint | FK → `users.id`, restrict on delete |

### project_user (pivot)

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| project_id | bigint | FK → `projects.id`, cascade on delete |
| user_id | bigint | FK → `users.id`, cascade on delete |

### sessions

| Column | Type | Notes |
|--------|------|-------|
| id | string | PK |
| user_id | bigint | nullable FK → `users.id` |
| ip_address | string(45) | nullable |
| user_agent | text | nullable |
| payload | longtext | |
| last_activity | integer | indexed |

### password_reset_tokens

| Column | Type | Notes |
|--------|------|-------|
| email | string | PK |
| token | string | |
| created_at | timestamp | nullable |

## Relationships

- **users → projects**: A user can create many projects (via `created_by`).
- **projects → users (creator)**: A project belongs to the user who created it.
- **users ↔ projects (members)**: Many-to-many through `project_user`. A project can have many members; a user can belong to many projects.
- **users → sessions**: A user can have many sessions.

## Migrations

| File | Creates |
|------|---------|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `2026_12_22_103133_add_role_to_users_table.php` | adds `role` column to `users` |
| `2026_12_22_120000_create_projects_table.php` | `projects` |
| `2026_12_22_120100_create_project_user_table.php` | `project_user` |

## Indexes

- `users.email` — unique
- `projects.key` — unique
- `projects.status` — index
- `projects.profile` — index
- `project_user` — composite unique on (`project_id`, `user_id`)
- `sessions.last_activity` — index