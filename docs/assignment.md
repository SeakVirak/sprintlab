# Group Assignment: Build a Project Management System with Laravel + Antigravity CLI

**Group size:** 4–5 students  **Time:** 4 weeks  **Tool you must use:** Google Antigravity CLI (`agy`)

## 1. Goal

Build a small **project management web app** as a team. Choose your own project name. Use Laravel. Write most of the code together with the AI agent in your terminal (`agy`), but check every line yourself.

## 2. What to build

### A. Users and roles
- Roles: Admin, Project Manager (PM), Product Owner, Developer, QA.
- Login and logout.
- Developers and QA see only projects they belong to. Only PM/Admin can create projects and sprints. Use **Policies**.

### B. Projects
- PM creates a project: key (e.g. `TMP`), name, objective, team size, duration in weeks, external customer? (yes/no), contract? (yes/no), criticality (low / medium / high).
- The system **suggests a profile**:
  - external customer **or** contract **or** criticality high → **Formal**
  - else team ≤ 3 **and** duration ≤ 6 weeks → **Lite**
  - else → **Standard**
- PM can accept or change the profile. A new project starts as **Draft**; PM can make it **Active**.
- **Lite projects hide the Sprints page.**

### C. Backlog
- Item types: Epic, Story, Task, Bug. Items can belong to an Epic.
- Fields: key (`TMP-1`, `TMP-2`…), title, description, acceptance criteria, story points, priority, assignee, status.
- Drag-and-drop to reorder. The order is saved.

### D. Board
- Columns: To do → In progress → Review → Done.
- Each column can have a **WIP limit**. Highlight the column when it is over the limit.
- Drag a card to change status. Save every move in a history table.
  - First move to *In progress* sets `started_at`.
  - Move to *Done* sets `done_at`.
  - Moving out of *Done* clears `done_at` and adds 1 to `reopened_count`.
- Show **age** on each card: working days (Mon–Fri) in the current status.
- A card can be **blocked** (reason + owner) and shows days blocked.

### E. Sprints
- States: **planned → active → completed**.
- Only **one active sprint** per project. Sprint dates must not overlap.
- Create a sprint (name, goal, start, end), add items, **start** it, **complete** it.
- On **start**: show a checklist (points vs capacity, items without assignee, goal set). Capacity is typed by the PM. If points are over capacity, a note is required.
- On **complete**: for each unfinished item choose *next sprint* or *backlog*. A completed sprint is read-only.
- Deleting a planned sprint sends its items back to the top of the backlog.

### F. Bug reports
- Form: title, severity (S1–S4), where found (staging / user testing / production), steps, expected result, actual result, related item.
- Rules:
  - **S1** → add to the active sprint, notify PM, PO and the item's developer.
  - **S2** → flag for PM and PO: "plan within 1 working day".
  - **S3 / S4** → top of the backlog, label *Needs triage*.
- The form tells the user who will be notified before saving. Use Laravel notifications.

### G. Extension (choose 1; groups of 5 choose 2)
1. Risk log with probability × impact (1–6 low, 7–14 medium, 15–25 high) and a 5×5 heat map.
2. Attention feed: list of warnings (blocked > 3 working days, WIP exceeded, open S1 bug).
3. Sprint burndown and velocity charts.
4. Log time on items and show logged vs estimated.

## 3. Technical rules

- Laravel (version from class), MySQL or SQLite, migrations only.
- Eloquent relationships, Enums, Form Requests, Policies.
- Thin controllers. Put business rules (profile suggestion, sprint rules, bug routing) in their own classes.
- No N+1 queries on the board and backlog (use `with()`).
- Factories and seeders: `php artisan migrate:fresh --seed` must give a ready demo with one user per role.
- **At least 25 automated tests.** Test every rule above. `php artisan test` must pass.
- Run Pint before each pull request. No secrets in Git; provide `.env.example`.

## 4. Using Antigravity CLI

**Install:** macOS/Linux `curl -fsSL https://antigravity.google/cli/install.sh | bash` · Windows PowerShell `irm https://antigravity.google/cli/install.ps1 | iex`
**Start:** open the terminal in your project folder, run `agy`, sign in with Google. Check quota with `/usage`.

**Rules**
1. Everyone uses `agy` for real work.
2. Run `agy` only in your project folder. Never use `--dangerously-skip-permissions`. Read each command before you approve it.
3. **Plan first.** Start big tasks with `/planning`. Read and fix the plan, then let the agent code.
4. Keep an `AGENTS.md` file in the project root: stack, commands, coding rules.
5. One ticket per session. Use short, exact prompts and mention files with `@file`.
6. Read every change with `/diff`. Run the tests yourself.
7. Commit after each working step so you can roll back.
8. Never put passwords, keys or `.env` content in a prompt.
9. Write every AI session in `docs/AI-LOG.md`: goal, prompt, what the agent did, what you fixed or rejected. At least 3 entries per person per week.
10. You must be able to explain every line you submit.

**Work loop for each ticket:** branch → `agy` + `/planning` → review plan → code → run tests → `/diff` → commit → AI-LOG → pull request → teammate reviews.

## 5. Teamwork

- Use a board (GitHub Projects or Trello) with tickets and acceptance criteria.
- Nobody pushes to `main`. Every pull request needs one review from a teammate.
- Commit messages start with the ticket ID.
- Team roles (rotate weekly): Scrum Master, Tech Lead, Backend, Frontend, QA.
- Short retro each week: what went well, what to improve, one action.

## 6. Schedule

| Week | Do | Show at checkpoint |
|---|---|---|
| 1 | Setup, `AGENTS.md`, backlog, database design, A (users) and B (projects) | Login works, project + profile suggestion works |
| 2 | C (backlog) and D (board) | Backlog reorder and working board |
| 3 | E (sprints) and F (bugs), start extension | Full sprint from start to complete, bug routing |
| 4 | Extension, tests, bug fixes, README, demo practice | **Final demo** |

## 7. Hand in

- Git repository, tagged `v1.0-submission`.
- `README.md`: how to install (5 commands or fewer) and demo logins.
- `AGENTS.md`, `docs/AI-LOG.md`, database diagram.
- Final demo: 10 minutes + 5 minutes questions. Any member can be asked to explain any file.
- Private peer evaluation from each student.

**Honesty:** AI use is expected, but you must record it. Do not copy other groups. Do not put real or personal data in prompts.
