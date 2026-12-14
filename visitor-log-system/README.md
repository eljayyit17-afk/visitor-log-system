# VisitFlow — Visitor Log System

A portfolio-ready visitor management system built using **Native PHP, MySQL, Bootstrap 5, HTML, CSS, and JavaScript**. No Laravel or Composer required.

## Features
- First-run admin setup and secure password hashing
- Admin login and logout
- Dashboard: total, today, currently inside, completed visits
- Register visitors / check in
- Check out visitors
- Search by name, company, purpose, or person to visit
- Status filter (inside vs. checked out)
- Visitor activity report (last 7 days)
- Download all visitor records as a CSV file
- Responsive admin dashboard

## Run locally (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP.
2. Copy this folder to `C:\xampp\htdocs\visitor-log-system`.
3. Open phpMyAdmin: `http://localhost/phpmyadmin`.
4. Select the **Import** tab, choose `database.sql`, and click **Import**. The SQL file creates the database and tables.
5. Optional: set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in your local PHP/Apache environment if your XAMPP credentials differ. If they are not set, the local defaults are root on port 3306 with an empty password. `.env.example` documents the variable names; PHP does not load `.env` files by itself.
6. Visit `http://localhost/visitor-log-system/setup.php`.
7. Create the first admin account with a strong password (12+ characters).
8. Sign in and register a visitor.

## Demo guidance
`demo-data.sql` contains fictional records only. Import it after `database.sql` if you want populated portfolio screenshots.

## Security and deployment
This is a **portfolio demo**, not a production visitor-management platform. It uses password hashing, CSRF tokens, prepared SQL queries, HTML escaping, session renewal after login, and secure hosted session cookies. The hosted default disables `setup.php`; create the one demo administrator directly in the hosted database and never enable `ALLOW_ADMIN_SETUP` on a public deployment. Use fictional visitor data only. Keep the database private and do not publish real names or phone numbers.

Bootstrap and Google Fonts use CDNs. An internet connection is needed for those styles and fonts to load.

## Vercel portfolio demo setup

This project uses the lightweight community `vercel-php` runtime. It does not add Laravel, Composer, npm, or an application dependency.

1. Create a separate free-tier MySQL-compatible database for the demo (for example, a TiDB Cloud Serverless or PlanetScale database). Do not reuse a local or production database.
2. Import `database.sql` into that database, then optionally import `demo-data.sql`. The schema includes `app_sessions`, which is required for persistent Vercel sessions. These files contain schema and fictional visitor rows only; they contain no credentials.
3. Generate a password hash locally without putting the password in Git:
   `php -r "echo password_hash('REPLACE_WITH_A_LONG_DEMO_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"`
4. Insert one demo administrator using the generated hash. Example SQL:
   `INSERT INTO admins (name, email, password_hash) VALUES ('Demo Administrator', 'demo@example.com', 'PASTE_GENERATED_HASH');`
5. In the Vercel project, add these **Production** environment variables (and Preview too only if you intentionally want a preview database):
   - `DB_HOST=gateway01.ap-northeast-1.prod.aws.tidbcloud.com`
   - `DB_PORT=4000`
   - `DB_NAME=visitor_log`
   - `DB_USER` — hosted database user
   - `DB_PASS` — hosted database password
   - `ALLOW_ADMIN_SETUP=false`
   The TiDB CA is loaded from the bundled `__DIR__/certs/tidb-ca.pem`; it is not a Vercel environment variable.
6. Import the repository into Vercel with **Root Directory** set to `visitor-log-system` (the folder containing `vercel.json`). Vercel will use the `api/` PHP entry-point wrappers, bundle `certs/tidb-ca.pem`, and use the pinned `vercel-php` community runtime. No build command, install command, or output directory is needed.
7. After deployment, verify `/`, `/index.php`, `/login.php`, login, check-in, check-out, search, and `/index.php?page=reports&export=csv`. Confirm `/setup.php`, `/config.php`, `/database.sql`, and `/certs/tidb-ca.pem` return 404. CSS should remain available at `/assets/style.css`.

Do not commit `.env`, `.vercel/`, database exports containing credentials, or any file containing a real password. The tracked `.env.example` contains placeholders only. Vercel environment variables are configured in the dashboard, not in the repository.

## Portfolio description
**Visitor Log System** — A digital visitor check-in and check-out platform that replaces manual logbooks with searchable visitor records, a real-time dashboard, and downloadable reports. Built with Native PHP, MySQL, Bootstrap, HTML, CSS, and JavaScript.
