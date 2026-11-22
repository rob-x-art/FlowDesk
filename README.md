# FlowDesk

**A modern workspace and project-management platform built with PHP and MySQL.**

FlowDesk brings projects, tasks, teams, deadlines, and workspace settings into one clean dashboard. It is a server-rendered MVP designed for learning, collaboration, and further development—without a JavaScript build pipeline or paid services.

> **Project status:** MVP / portfolio project. The application has not yet undergone a production security audit or complete end-to-end testing against a live MySQL database. Review the [deployment checklist](#before-public-deployment) before exposing it to the internet.

## Features

- **Authentication:** registration, sign-in, sign-out, protected sessions, and password hashing.
- **Personal workspaces:** each registered user receives a workspace and can create more.
- **Projects:** create, edit, and archive projects; every project has exactly one owner.
- **Team permissions:** workspace roles (**Owner**, **Admin**, **Member**) and project roles (**Owner**, **Admin**, **Member**, **Viewer**).
- **Task management:** Kanban board, task status, priority, assignees, due dates, and comments.
- **Planning:** dashboard, task list, calendar, search, and basic analytics.
- **Settings:** profile and workspace preferences.
- **System administration:** user management, account suspension/reactivation, workspace overview, and audit logs.
- **Responsive interface:** light, minimal UI with emerald accents.

The system administrator role is separate from workspace and project ownership. Registering an account does **not** grant system administrator access.

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.2+ |
| Database | MySQL 8.0+ or MariaDB 10.5+ |
| Database access | PDO + prepared statements |
| Frontend | HTML, CSS, vanilla JavaScript |
| Local development | MAMP, XAMPP, or a PHP development server |
| Dependencies | No Composer or Node.js installation required |

## Project structure

```text
flowdesk/
├── app/
│   ├── actions.php              # Form handlers
│   ├── bootstrap.php            # Session and database bootstrap
│   ├── functions.php            # Helpers and access checks
│   └── views/                  # Server-rendered pages
├── bin/
│   ├── promote-admin.php        # Grant system admin via CLI
│   └── revoke-admin.php         # Revoke system admin via CLI
├── config/
│   └── local.example.php        # Database configuration template
├── database/
│   └── schema.sql               # Database schema
├── design-reference/           # Original Settings design reference
├── public/
│   ├── assets/
│   │   ├── css/app.css
│   │   └── js/app.js
│   └── index.php                # Application entry point
├── .gitignore
├── LICENSE
└── README.md
```

## Getting started — MAMP on Windows

### 1. Requirements

Install MAMP with **PHP 8.2 or newer** and start both **Apache** and **MySQL**. Make sure the PHP environment used by the website has the `pdo_mysql` extension enabled.

Place the project in your MAMP web directory, for example:

```text
C:\MAMP\htdocs\web\fd
```

### 2. Create the database

Open **phpMyAdmin** from MAMP and import `database/schema.sql`.

**Important:** the supplied SQL creates and selects a database named **`flowdesk`**. Your `db_name` setting must match. If you want to use a different name (such as `fd_db`), change the `CREATE DATABASE` and `USE` statements in the SQL file *before importing* and set the same name in the PHP configuration.

### 3. Configure the connection

Copy `config/local.example.php` to `config/local.php`, then edit it:

```php
<?php
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306', // Replace with the MySQL port shown in MAMP
    'db_name' => 'flowdesk',
    'db_user' => 'root',
    'db_pass' => 'root', // Example only: use your actual MAMP password
    'app_name' => 'FlowDesk',
];
```

Check **MAMP → Preferences → Ports** for the actual MySQL port (often `3306` or `8889`). The database password also depends on your MAMP installation.

**Never commit `config/local.php` or database credentials to GitHub.** The repository's `.gitignore` excludes this file.

### 4. Open FlowDesk

If MAMP's document root is `C:\MAMP\htdocs` and Apache uses port `8888`, visit:

```text
http://localhost:8888/web/fd/public/index.php?page=register
```

If Apache uses port `80`, omit `:8888`. Register an account, sign in, and create your first project.

> The `/web/fd/public/` URL is suitable for **local testing only**. For a public deployment, configure the web server's document root to point directly to `public/`.

### 5. Grant a system administrator role (optional)

First, register your account through the website. Then run the CLI script **locally**, from the project directory:

```powershell
cd C:\MAMP\htdocs\web\fd
& "C:\MAMP\bin\php\php8.3.1\php.exe" .\bin\promote-admin.php "your-email@example.com"
```

Replace the PHP version/path and email with your actual values. Sign out and sign back in to see the **System Admin** section.

If PHP reports `Loaded Configuration File: (none)` or the `pdo_mysql` driver is missing, you can enable it temporarily for this command:

```powershell
$php = "C:\MAMP\bin\php\php8.3.1\php.exe"
$ext = "C:\MAMP\bin\php\php8.3.1\ext"
& $php -d "extension_dir=$ext" -d "extension=pdo_mysql" .\bin\promote-admin.php "your-email@example.com"
```

For a permanent fix, configure the correct `php.ini` and enable `pdo_mysql` for the PHP version used by MAMP and the CLI.

To revoke the role:

```powershell
& $php -d "extension_dir=$ext" -d "extension=pdo_mysql" .\bin\revoke-admin.php "your-email@example.com"
```

**Never place the `bin/` scripts inside the public web directory.**

## Running with PHP's built-in server

For local development, from the project root:

```bash
php -S 127.0.0.1:8000 -t public
```

Then open `http://127.0.0.1:8000/index.php?page=register`.

This requires a PHP CLI installation with `pdo_mysql` configured. The built-in server is **not** intended for production hosting.

## Permissions

| Role | Main capabilities |
| --- | --- |
| Workspace Owner | Manage the workspace and its members |
| Workspace Admin | Manage workspace membership |
| Workspace Member | Participate in the workspace and create projects |
| Project Owner | Sole project owner; edit project details and manage project roles |
| Project Admin | Create, update, and delete tasks |
| Project Member | Create and update tasks |
| Project Viewer | View project tasks and add comments |
| System Admin | View platform statistics, manage account suspension, and inspect workspaces |

Workspace membership **does not automatically provide access to every project**. Project access is checked separately.

## Main routes

| Page | Route |
| --- | --- |
| Register | `index.php?page=register` |
| Login | `index.php?page=login` |
| Dashboard | `index.php?page=dashboard` |
| Projects | `index.php?page=projects` |
| Project details | `index.php?page=project&id=1` |
| Kanban board | `index.php?page=board&id=1` |
| Tasks | `index.php?page=tasks` |
| Team | `index.php?page=team` |
| Calendar | `index.php?page=calendar` |
| Analytics | `index.php?page=analytics` |
| Settings | `index.php?page=settings` |
| System Admin | `index.php?page=admin` |

## Security measures included

- Password hashing with `password_hash()` and verification with `password_verify()`.
- PDO prepared statements and server-side validation.
- CSRF protection for form submissions.
- Session ID regeneration on login and an idle session timeout.
- HTTP-only session cookies, with the `Secure` flag when HTTPS is detected.
- Role-based authorization checks and escaped HTML output.
- Basic per-email login throttling and system admin audit logs.

These measures are a foundation, **not a guarantee that the application is secure for public production use**.

## Before public deployment

- [ ] Set the **document root to `public/`**; do not expose `app/`, `bin/`, `config/`, or `database/` over HTTP.
- [ ] Enable **HTTPS** and configure secure session cookies and production server settings.
- [ ] Use a dedicated, least-privilege database user and strong credentials; keep secrets outside version control.
- [ ] Verify registration, login, roles, tasks, and admin operations against your actual MySQL server.
- [ ] Add email verification, password recovery, and stronger account/IP-based rate limiting.
- [ ] Review authorization, error handling, session management, and security headers.
- [ ] Set up database backups, monitoring, and a tested recovery procedure.
- [ ] Keep PHP, MySQL, and dependencies updated; perform a security review before accepting real users.

## Current limitations

This is an MVP. It does **not** currently include email invitations, email-based password reset, file attachments, payments, real-time collaboration, or project ownership transfer. Users can be added to teams by email only after registering. Some preferences are stored without yet powering automated notifications or alternative board modes.

The PHP syntax and unauthenticated page rendering were checked during development, but full database workflows still require testing in a configured MySQL environment.

## License

Released under the **MIT License**. See [LICENSE](LICENSE).
