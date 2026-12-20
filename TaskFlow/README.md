# TaskFlow – Team Task & Project Management System

University web programming project. Native PHP + MySQL + Vanilla JavaScript (no frameworks).

## Required software
XAMPP (Apache + MySQL/MariaDB, PHP 7.4+), phpMyAdmin, a modern browser, VS Code.

## Installation
1. Copy the `TaskFlow` folder to `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin → **Import** → choose `database/taskflow.sql`.
4. Check `config/database.php` (default XAMPP: user `root`, empty password) and `config/app.php` (`BASE_URL` = `/TaskFlow`).
5. Create test accounts: open http://localhost/TaskFlow/database/seed.php, then **delete `database/seed.php`**.
6. Open http://localhost/TaskFlow/

## Roles & test accounts (password for all: `Password123`)
| Role | Email | Can do |
|---|---|---|
| Admin | admin@taskflow.test | Manage users, view all projects (read only), system stats, activity |
| Project Manager | manager@taskflow.test | Create projects, manage members, CRUD + assign tasks, Kanban |
| Team Member | member@taskflow.test | See assigned/project tasks, move own tasks, comment |

New users can register as Member or Manager. Only an Admin can promote to Admin.

## Modules
1. Authentication & Users – `login/register/logout.php`, `actions/auth`, `actions/users`, `includes/auth.php`
2. Projects – `actions/projects`, `pages/projects.php`, `project-form.php`, `project-details.php`
3. Tasks – `actions/tasks`, `pages/tasks.php`, `task-form.php`, `task-details.php`, `filters.js`
4. Kanban & JS – `pages/kanban.php`, `kanban.js`, `validation.js`, `actions/tasks/update_status.php`
5. Comments & Notifications – `actions/comments`, `actions/notifications`, `notifications.js`
6. Database & Backend – `database/`, `config/`, `includes/functions.php`, `csrf.php`, `queries.php`
7. Dashboard & UI – `pages/dashboard.php`, `includes/header|sidebar|footer.php`, `assets/css/*`

## Security summary
PDO prepared statements everywhere · `password_hash/verify` · CSRF token on every POST (and `X-CSRF-Token` for fetch) · `htmlspecialchars` on all output · server-side permission check in every action · session ID regenerated at login · roles read from DB on each request.


## Notification categories upgrade

If you are upgrading an existing TaskFlow installation, import `database/notifications_upgrade.sql` once in phpMyAdmin after selecting the existing `taskflow` database. This adds notification categories without deleting users, projects, tasks, or existing notifications. Do not re-import `taskflow.sql` into an installation that already contains data.

The Notifications page includes filters for All, Comments, Tasks, Projects, Members, and System. Admin accounts receive administrative alerts for new registrations, project creation/updates/deletion, and user role/status changes. Project members are notified when another member joins their project.


## Authentication features

- **Remember Me:** persistent login is supported through the `remember_tokens` table. New installations get this table automatically from `database/taskflow.sql`.
- **Forgot Password (Demo Mode):** the page is retained for demonstration. It does not send email, create reset tokens, or change account passwords; it only displays a generic confirmation.
- For an existing database that was created before Remember Me was added, import `database/2026_auth_features.sql` once after selecting the TaskFlow database. Do not re-import `taskflow.sql` into a database containing project data.

## Deployment notes

The supplied `config/database.php` and `config/app.php` are configured for a default local XAMPP installation (`taskflow`, `root`, empty password, and `BASE_URL` set to `/TaskFlow`). Before deploying to hosting, update the database host/name/user/password and `BASE_URL` to match the hosting provider. Keep PHP error display disabled on a public website.
