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

## PMS-3 — Backlog (Section C)

- **Date:** not recorded
- **Branch:** `PMS-3-backlog`
- **Status:** Committed (`ad87059`) and pushed; teammate review not recorded
- **Goal:** Implement the product backlog: item types (Epic, Story, Task, Bug), item keys, item fields, Epic parent links, and drag-and-drop reordering.
- **Prompt:** not recorded
- **What the agent did:**
  - Added enums `ItemType`, `ItemStatus` and `ItemPriority`.
  - Added the `BacklogItem` model and factory, `BacklogPolicy`, `BacklogItemService`, `BacklogController`, and Form Requests in `app/Http/Requests/BacklogItems/`.
  - Added migrations for the `backlog_items` table and the project's next item number.
  - Added backlog views, routes and project navigation updates.
  - Added tests in `tests/Feature/BacklogItems/` and `tests/Unit/ItemEnumsTest.php`.
  - Added `docs/backlog.md` and `docs/database.md` updates.
- **What I fixed or rejected:**
  - Found later (PMS-4): `BacklogPolicy::update` lets a Product Owner edit items in projects they do not belong to. Not fixed in PMS-3.

---

## PMS-4 — Board (Section D)

- **Date:** not recorded
- **Branch:** `PMS-4-board` (created from `PMS-3-backlog`)
- **Status:** Committed and pushed; teammate review not recorded
- **Goal:** Implement the Kanban board: four columns, WIP limits, drag-and-drop moves with history, `started_at`, `done_at`, `reopened_count`, card age in working days, and blocked cards.
- **Prompt:**
  > Ticket: PMS-4-board (Section D, Board only). Read AGENTS.md and Section D, confirm the git state, show a plan and wait for approval. Enforce permissions and moving rules on the server, add tests, run tests and Pint, and do not commit, push or merge.
  >
  > *(Approved with conditions: Product Owner must be a project member to move or block cards; allow moves between any two different statuses unless Section D requires an order; same-column drop creates no history.)*
- **What the agent did:**
  - Added the board view and controller, `BoardService`, `BoardPolicy`, move and block Form Requests, and the `BoardMoveHistory` model.
  - Added native drag-and-drop with a status dropdown as fallback.
  - Added a WIP limit form (`ProjectWipLimitsController`, `UpdateProjectWipLimitsRequest`).
  - Added board, service and WIP limit tests.
- **What I fixed or rejected:**
  - `unblock()` was missing the Product Owner membership check; move, block and unblock now share `BoardPolicy`.
  - There was no way to set WIP limits; added the form.
  - Removed the Done column limit input; the server ignores a submitted Done limit.
- **Verification:** `php artisan test` → 103 passed, 459 assertions (before the Done input removal; 103 passed after); Pint passed.

## PMS-5 — Sprints (Section E)

- **Date:** 2026-12-28
- **Branch:** `PMS-5-sprints` (not committed; awaiting your go-ahead)
- **Goal:** Harden the in-progress sprint implementation against the Section E requirements: over-capacity note stored, sprint history via `belongsToMany`, item in only one planned/active sprint, reject items from other projects, completed sprints read-only, block Lite project sprint routes, and transactions for one-active-sprint + date-overlap rules.
- **Prompt:** (self-initiated continuation of PMS-5 work already on the branch)
- **What the agent did:**
  - `app/Services/SprintService.php`: `createSprint()` now locks the project row (`lockForUpdate()`) and runs the date-overlap check inside `DB::transaction` before saving/attaching items. `startSprint()` locks the project row and rejects the transition if the project already has an active sprint, all inside one transaction; the over-capacity `capacity_note` is stored with the sprint.
  - `app/Models/Sprint.php`: extracted a pure `overlaps(Sprint $other)` date-range helper; `hasOverlappingDates()` uses it.
  - `tests/Unit/Sprints/SprintServiceTest.php`: fixed pre-existing `test_enclosing_dates_overlap` (changed unsaved `make()` to `create()` so the DB-backed overlap check actually exercises it); added `test_overlaps_detects_partial_overlap` and `test_overlaps_accepts_touching_boundaries` for the pure `overlaps()` helper; added service-level `test_only_one_active_sprint_at_service_level`.
  - `tests/Feature/Sprints/SprintsTest.php`: added `test_only_one_active_sprint_per_project`, `test_complete_keeps_next_sprint_items_in_sprint`, and `test_non_member_pm_cannot_start_or_delete_sprints`; made `createSprint()` fetch by name (reliable under `RefreshDatabase` timestamp ties).
- **What I fixed or rejected:**
  - Rejected a first attempt at `test_only_one_active_sprint_per_project` that relied on `sprints()->latest()->first()` — rapid test requests can share a `created_at` second, so it returned the wrong sprint. Fixed by fetching by name.
  - Confirmed existing coverage: PO/Developer/QA 403 matrix and non-member PM create/view 403 already existed; added missing non-member PM start/delete 403.
- **Verification:** `php artisan test` → 125/125 pass; `vendor/bin/pint --test` → passed.
- **Browser check:** log in as `pm@sprintlab.test` / `password` → TMP project → Sprints → create sprint → start (checklist: points vs capacity, assignees, goal) → start over-capacity without note → validation error → add note → sprint Active → start a second sprint → rejected → LIT project: Sprints tab hidden and `/projects/LIT/sprints` returns 403.
- **Q3 fix (approved):** Board moves and backlog edits *can* change what a completed sprint shows — items load live on the sprint page and `BoardService::moveItem`/`BacklogController::update` had no completed-sprint guard.
  - `app/Models/BacklogItem.php`: added `inCompletedSprint()` — true when the item belongs to a sprint with status `completed`.
  - `app/Services/BoardService.php`: `moveItem()` rejects items in a completed sprint (`ValidationException`).
  - `app/Http/Controllers/BacklogController.php`: `update()` aborts 403 for items in a completed sprint.
  - Tests: `BoardServiceTest::test_move_rejects_items_in_completed_sprint`, `BoardTest::test_move_item_in_completed_sprint_is_rejected`, `BacklogTest::test_update_item_in_completed_sprint_is_rejected`.
- **Verification (final):** `php artisan test` → 128/128 pass; `vendor/bin/pint --test` → passed.

## PMS-6 — Bug reports (Section F)

- **Date:** 2026-12-28
- **Branch:** `PMS-6-bug-reports` (not committed; awaiting your go-ahead)
- **Goal:** Implement bug report intake per Section F: form with title, severity (S1–S4), where found (staging/user testing/production), steps, expected/actual result, and related item; severity-based routing (S1 → active sprint + notify PM/PO/related item's developer; S2 → flag PM+PO "plan within 1 working day"; S3/S4 → top of backlog labeled "Needs triage"); form preview of who will be notified before saving; database + mail notifications.
- **Prompt:** (self-initiated continuation of PMS-6 work already on the branch)
- **What the agent did:**
  - `app/Enums/BugSeverity.php` (S1–S4 with `label()`, `goesToActiveSprint()`, `requiresPmPoFlag()`, `goesToBacklogTop()`), `app/Enums/BugWhereFound.php` (staging/user_testing/production).
  - `database/migrations/2026_12_28_030000_create_bug_reports_table.php` and `040000_create_notifications_table.php`, `database/factories/BugReportFactory.php`.
  - `app/Models/BugReport.php` (project/relatedItem/reporter `BelongsTo`; enum casts).
  - `app/Policies/BugReportPolicy.php` (`viewAny`/`view`/`create`: members can view/create; Admin/PM can create on any project).
  - `app/Services/BugReportService.php`: `report()` in a `DB::transaction`; `routeBySeverity()` — S1 attaches a High-priority backlog item to the active sprint (rejected with a validation error when no active sprint exists) and notifies PM/PO plus the related item's developer; S2 notifies PM/PO only with no backlog item; S3/S4 create a Low-priority "[Needs triage]" item at the backlog top (`order` below the current minimum), no notifications.
  - `app/Http/Requests/BugReports/StoreBugReportRequest.php` (validates title/severity/where_found/steps/expected/actual; `related_item_id` must exist on the current project).
  - `app/Http/Controllers/BugReportController.php` (`create`/`store`/`show` with Gate authorization; `show` 404s for bugs of other projects).
  - `app/Models/Project.php`: added `backlogItems()` `HasMany` (`ordered()`).
  - `app/Notifications/BugS1Notification.php`, `app/Notifications/BugS2Notification.php` (database + mail channels).
  - `resources/views/bug_reports/create.blade.php`, `show.blade.php` (who-will-be-notified preview per severity).
  - `resources/views/projects/show.blade.php`: "Report bug" button gated on the create policy.
  - `routes/web.php`: bug report routes nested under `projects.{project}`.
  - `tests/Feature/BugReports/BugReportTest.php` and `tests/Unit/BugReportServiceTest.php` (15 tests).
- **What I fixed or rejected:**
  - Fixed `routeS3OrS4()` to pass the reporter so `created_by` is not null; added `related_item_id` project-membership validation (request level) so a related item from another project is rejected before routing; test fixtures now advance `next_item_number` before pre-creating `{key}-1` items to avoid key collisions with `suggestKey()`; corrected backlog-top order assertions (new top item gets `order` below the existing minimum).
- **Verification:** `php artisan test` → 143/143 pass; `vendor/bin/pint --test` → passed.
- **Browser check:** log in as `pm@sprintlab.test` / `password` → open a project → "Report bug" button on the project show page → the create form shows the "Who will be notified" preview per severity → file an S1 with an active sprint and related item → redirects to the bug report show page; PM, PO, and the related item's developer receive database notifications; an S2 notifies only PM/PO with no backlog item; S3/S4 land at the top of the backlog labeled "[Needs triage]" with no notifications; a non-member gets 403 on create/store; an S1 without an active sprint returns a `severity` validation error.

## PMS-7 — Attention feed (Section G, option 2)

- **Date:** 2026-12-28
- **Branch:** `PMS-6-bug-reports` (not committed; awaiting your go-ahead)
- **Goal:** Implement the attention feed extension per Section G: a list of warnings — cards blocked over 3 working days, board columns over their WIP limit, and open S1 bugs.
- **Prompt:** (self-initiated continuation of PMS-7 work already on the branch)
- **What the agent did:**
  - `app/Models/BacklogItem.php`: added `daysBlockedInWorkingDays()` (Mon–Fri count from `blocked_at` to now) and cast `blocked_at` as `datetime` so it is retrieved as a Carbon instance.
  - `app/Services/AttentionFeedService.php`: `feedForProject(Project $project)` returns a collection of warnings — blocked cards with `daysBlockedInWorkingDays() > 3`, columns over WIP limit (delegating to `BoardService::isColumnOverLimit`), and open S1 bugs (`BugReport` severity `S1`); each warning carries type, title, message, URL, and severity.
  - `app/Http/Controllers/AttentionFeedController.php`: `index()` authorized via `Gate::authorize('backlog.viewAny', $project)` (members, Admin, PM).
  - `routes/web.php`: `GET /projects/{project}/attention-feed` named `projects.attention_feed`.
  - `resources/views/attention_feed/index.blade.php`: warning list with per-type badges and links to the board / bug report, plus an empty "No warnings" state.
  - `resources/views/projects/show.blade.php`: "Attention feed" link next to "Board" in the project actions.
  - `tests/Feature/AttentionFeed/AttentionFeedTest.php` and `tests/Unit/AttentionFeedServiceTest.php` (15 tests) covering permissions, blocked > 3 / <= 3 working days, WIP exceeded / within limit, open S1 vs non-S1 bugs, and combined feed.
- **What I fixed or rejected:**
  - The WIP-limit board test (`WipLimitsTest::test_board_highlights_column_over_wip_limit`) flaked on a random factory key colliding with the seeder's fixed `LIT` key; it passes on re-run and is unrelated to this change.
- **Verification:** `php artisan test` → 158/158 pass; `vendor/bin/pint --test` → passed.
- **Browser check:** log in as `pm@sprintlab.test` / `password` → open a project → "Attention feed" link next to "Board" → view warnings (blocked cards over 3 days, WIP-exceeded columns highlighted amber, open S1 bugs); block a card for 10 days and confirm it appears; block a card today and confirm it does not; set a WIP limit of 1 on "To do" with 2 todo items and confirm the WIP warning; file an S1 bug and confirm it appears while S2/S3/S4 do not; non-member gets 403.