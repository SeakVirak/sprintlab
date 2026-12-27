# SprintLab — Week 1 Backlog

Week 1 scope: setup, AGENTS.md, backlog, database design, Users (A) and Projects (B).
Checkpoint: login works, and project creation with profile suggestion works.

## Tickets

| Ticket | Title | Acceptance Criteria | Status |
|--------|-------|---------------------|--------|
| PMS-1 | Login, logout, roles | • `UserRole` enum with Admin, PM, Product Owner, Developer, QA<br>• `role` column on `users` (default `developer`), cast to enum<br>• Login form with rate limiting (5 attempts) and session regeneration<br>• POST-only logout invalidating session + CSRF token<br>• One demo user per role via seeder (idempotent)<br>• Tests: login success, wrong password, rate limit, logout, role on dashboard | In review |
| PMS-2 | Projects, profile suggestion, membership, policies | • `Project`, `ProjectCriticality`, `ProjectProfile`, `ProjectStatus` enums<br>• `projects` and `project_user` migrations<br>• `ProjectProfileSuggester` service: external customer / contract / high criticality → Formal; team ≤ 3 and duration ≤ 6 weeks → Lite; else Standard<br>• Project create/edit: server-side suggestion, Draft status, immutable key, profile override allowed<br>• Draft → Activate lifecycle (PM/Admin only)<br>• `ProjectPolicy`: viewAny/view/create/update/activate/changeProfile/manageMembers/viewSprints<br>• Developers/QA see only projects they belong to; Lite hides Sprints tab<br>• Demo seed: Formal (TMP), Standard (STD), Lite (LIT) projects with members<br>• N+1 check on projects.index<br>• Tests covering all project rules<br>• **Database documentation:** `docs/database.md` with Mermaid ER diagram matching real migrations<br>• **Backlog documentation:** `docs/backlog.md` with tickets, acceptance criteria, true status | In review |
| PMS-3 | Backlog | • Item types: Epic, Story, Task, Bug<br>• Items can belong to an Epic<br>• Fields: key (`TMP-1`, `TMP-2`…), title, description, acceptance criteria, story points, priority, assignee, status<br>• Drag-and-drop to reorder; order is saved | To do |
| PMS-4 | Board | • Columns: To do → In progress → Review → Done<br>• Each column can have a WIP limit; highlight when over limit<br>• Drag a card to change status; save every move in a history table<br>• First move to In progress sets `started_at`<br>• Move to Done sets `done_at`<br>• Moving out of Done clears `done_at` and adds 1 to `reopened_count`<br>• Show age on each card: working days (Mon–Fri) in current status<br>• A card can be blocked (reason + owner) and shows days blocked | To do |
| PMS-5 | Sprints | • States: planned → active → completed<br>• Only one active sprint per project; sprint dates must not overlap<br>• Create a sprint (name, goal, start, end), add items, start it, complete it<br>• On start: checklist (points vs capacity, items without assignee, goal set). Capacity typed by PM. If points over capacity, a note is required.<br>• On complete: for each unfinished item choose next sprint or backlog. Completed sprint is read-only.<br>• Deleting a planned sprint sends its items back to the top of the backlog | To do |
| PMS-6 | Bug reports | • Form: title, severity (S1–S4), where found (staging / user testing / production), steps, expected result, actual result, related item<br>• S1 → add to active sprint, notify PM, PO and item's developer<br>• S2 → flag for PM and PO: "plan within 1 working day"<br>• S3 / S4 → top of backlog, label *Needs triage*<br>• Form tells user who will be notified before saving. Use Laravel notifications | To do |
| PMS-7 | Attention feed | • List of warnings: blocked > 3 working days, WIP exceeded, open S1 bug | To do |

## Checkpoint

- Login works: `php artisan test` passes (AuthenticationTest).
- Project creation with profile suggestion works: `php artisan test` passes (ProjectTest).
- `php artisan migrate:fresh --seed` produces one user per role + three demo projects.