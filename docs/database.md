# SprintLab — Database Schema

## ER Diagram

```mermaid
erDiagram
    users ||--o{ projects : "creates"
    users }o--|| project_user : "membership"
    projects ||--|{ project_user : "membership"
    projects ||--|{ backlog_items : "contains"
    backlog_items ||--o{ backlog_items : "parent/children (epic)"
    backlog_items }o--|| users : "creator"
    backlog_items }o--|| users : "assignee"
    backlog_items }o--|| users : "blocked by"
    backlog_items ||--|{ board_move_histories : "move history"
    users ||--|{ board_move_histories : "performed"
    projects ||--|{ sprints : "has"
    sprints }o--|| backlog_items : "contains via sprint_item pivot"
    projects ||--|{ bug_reports : "reported in"
    bug_reports }o--|| backlog_items : "related item"
    bug_reports }o--|| users : "reporter"
    users ||--|{ notifications : "receives"
    users ||--|{ sessions : "has"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        string role "admin/pm/product_owner/developer/qa"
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
        unsignedInteger next_item_number
        json wip_limits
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

    backlog_items {
        bigint id PK
        bigint project_id FK
        string key "unique per project"
        string type "epic/story/task/bug"
        string title
        text description
        text acceptance_criteria
        unsignedSmallInteger story_points
        string priority "critical/high/medium/low"
        string status "todo/in_progress/review/done"
        bigint assignee_id FK
        bigint parent_id FK (self)
        unsignedInteger order
        bigint created_by FK
        timestamp started_at
        timestamp done_at
        unsignedInteger reopened_count
        text blocked_reason
        bigint blocked_by FK
        timestamp blocked_at
        timestamp created_at
        timestamp updated_at
    }

    sprints {
        bigint id PK
        bigint project_id FK
        string name
        text goal
        date start_date
        date end_date
        string status "planned/active/completed"
        unsignedSmallInteger capacity_points
        text capacity_note
        timestamp created_at
        timestamp updated_at
    }

    sprint_item {
        bigint id PK
        bigint sprint_id FK
        bigint backlog_item_id FK
        unsignedInteger order
        timestamp created_at
        timestamp updated_at
    }

    bug_reports {
        bigint id PK
        bigint project_id FK
        string title
        string severity "s1/s2/s3/s4"
        string where_found "staging/user_testing/production"
        text steps
        text expected_result
        text actual_result
        bigint related_item_id FK (nullable)
        bigint reporter_id FK (nullable)
        timestamp created_at
        timestamp updated_at
    }

    board_move_histories {
        bigint id PK
        bigint backlog_item_id FK
        bigint user_id FK
        string from_status
        string to_status
        timestamp started_at
        timestamp done_at
        unsignedInteger reopened_count
        timestamp created_at
        timestamp updated_at
    }

    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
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
| next_item_number | unsignedInteger | default 1 |
| wip_limits | json | nullable |
| created_by | bigint | FK → `users.id`, restrict on delete |
| created_at, updated_at | timestamp | |

### project_user (pivot)

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| project_id | bigint | FK → `projects.id`, cascade on delete |
| user_id | bigint | FK → `users.id`, cascade on delete |
| created_at, updated_at | timestamp | |

### backlog_items

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| project_id | bigint | FK → `projects.id`, cascade on delete |
| key | string(20) | unique per project, e.g. `TMP-1` |
| type | string(20) | `epic` / `story` / `task` / `bug` |
| title | string(200) | |
| description | text | |
| acceptance_criteria | text | nullable |
| story_points | unsignedSmallInteger | nullable |
| priority | string(20) | `critical` / `high` / `medium` / `low` |
| status | string(20) | `todo` / `in_progress` / `review` / `done` |
| assignee_id | bigint | FK → `users.id`, null on delete |
| parent_id | bigint | FK → `backlog_items.id` (self), null on delete |
| order | unsignedInteger | default 0 |
| created_by | bigint | FK → `users.id`, restrict on delete |
| started_at | timestamp | nullable |
| done_at | timestamp | nullable |
| reopened_count | unsignedInteger | default 0 |
| blocked_reason | text | nullable |
| blocked_by | bigint | FK → `users.id`, null on delete |
| blocked_at | timestamp | nullable |
| created_at, updated_at | timestamp | |

### sprints

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| project_id | bigint | FK → `projects.id`, cascade on delete |
| name | string | |
| goal | text | nullable |
| start_date | date | |
| end_date | date | |
| status | string(20) | `planned` / `active` / `completed` |
| capacity_points | unsignedSmallInteger | nullable |
| capacity_note | text | nullable |
| created_at, updated_at | timestamp | |

### sprint_item (pivot)

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| sprint_id | bigint | FK → `sprints.id`, cascade on delete |
| backlog_item_id | bigint | FK → `backlog_items.id`, cascade on delete |
| order | unsignedInteger | default 0 |
| created_at, updated_at | timestamp | |

### bug_reports

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| project_id | bigint | FK → `projects.id`, cascade on delete |
| title | string | |
| severity | string | `s1` / `s2` / `s3` / `s4` |
| where_found | string | `staging` / `user_testing` / `production` |
| steps | text | |
| expected_result | text | |
| actual_result | text | |
| related_item_id | bigint | FK → `backlog_items.id`, null on delete |
| reporter_id | bigint | FK → `users.id`, null on delete |
| created_at, updated_at | timestamp | |

### board_move_histories

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| backlog_item_id | bigint | FK → `backlog_items.id`, cascade on delete |
| user_id | bigint | FK → `users.id`, cascade on delete |
| from_status | string | nullable |
| to_status | string | |
| started_at | timestamp | nullable |
| done_at | timestamp | nullable |
| reopened_count | unsignedInteger | default 0 |
| created_at, updated_at | timestamp | |

### notifications

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| type | string | notification class |
| notifiable_type | string | polymorphic morph |
| notifiable_id | bigint | polymorphic morph |
| data | text | notification payload |
| read_at | timestamp | nullable |
| created_at, updated_at | timestamp | |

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
- **projects → backlog_items**: A project has many backlog items.
- **backlog_items ↔ backlog_items**: An item can belong to an epic (parent) and have many children (self-referential).
- **backlog_items → users**: creator, assignee, and blocked-by relationships.
- **backlog_items → board_move_histories**: every status move is recorded.
- **users → board_move_histories**: the user who performed each move.
- **projects → sprints**: one-to-many; only one active sprint at a time (enforced in `SprintService`).
- **sprints ↔ backlog_items**: many-to-many through `sprint_item` pivot (ordered).
- **projects → bug_reports**: one-to-many.
- **bug_reports → backlog_items**: optional related item.
- **bug_reports → users**: reporter.
- **users → notifications**: polymorphic notifiable (Laravel notifications).
- **users → sessions / password_reset_tokens**: Laravel auth scaffolding.

## Migrations

| File | Creates |
|------|---------|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `2026_12_22_103133_add_role_to_users_table.php` | adds `role` column to `users` |
| `2026_12_22_120000_create_projects_table.php` | `projects` |
| `2026_12_22_120100_create_project_user_table.php` | `project_user` |
| `2026_12_26_100000_create_backlog_items_table.php` | `backlog_items` |
| `2026_12_27_000000_add_next_item_number_to_projects_table.php` | adds `next_item_number` to `projects` |
| `2026_12_27_010000_create_board_move_history_table.php` | `board_move_histories` |
| `2026_12_27_020000_add_wip_limits_to_projects_table.php` | adds `wip_limits` to `projects` |
| `2026_12_27_030000_add_board_fields_to_backlog_items_table.php` | adds board/block fields to `backlog_items` |
| `2026_12_28_010000_create_sprints_table.php` | `sprints` |
| `2026_12_28_020000_create_sprint_item_table.php` | `sprint_item` |
| `2026_12_28_030000_create_bug_reports_table.php` | `bug_reports` |
| `2026_12_28_040000_create_notifications_table.php` | `notifications` |

## Indexes

- `users.email` — unique
- `projects.key` — unique
- `projects.status`, `projects.profile` — indexes
- `project_user` — composite unique on (`project_id`, `user_id`)
- `backlog_items` — unique on (`project_id`, `key`); indexes on `project_id`, `status`, `parent_id`, `assignee_id`, `order`, `blocked_by`
- `sprints` — indexes on (`project_id`, `status`), `start_date`, `end_date`
- `sprint_item` — unique on (`sprint_id`, `backlog_item_id`); index on `backlog_item_id`
- `bug_reports` — indexes on (`project_id`, `severity`), `related_item_id`, `reporter_id`
- `board_move_histories` — indexes on `backlog_item_id`, `user_id`
- `notifications` — indexes on `notifiable_type`, `notifiable_id`
- `sessions.last_activity` — index
