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
5. Check the database credentials in `config.php`. Defaults for local XAMPP are root and empty password; update if yours differ.
6. Visit `http://localhost/visitor-log-system/setup.php`.
7. Create the first admin account with a strong password (12+ characters).
8. Sign in and register a visitor.

## Demo guidance
No sample visitors are inserted, so the dashboard starts at zero. Add sample fictional entries if you want screenshots for your portfolio.

## Security and deployment
This is a **local/portfolio starter**, not a production-hardened visitor management platform. It uses password hashing, CSRF tokens, prepared SQL queries, HTML escaping, and session renewal after login. For a real public deployment, additionally configure HTTPS, secure session cookie flags, brute-force/rate limiting, database backups, retention policies, access roles, audit logs, and a privacy notice/consent process appropriate to the Philippines Data Privacy Act. Keep personal visitor data private; never publish live names/phone numbers in your portfolio. Secure the database and keep `setup.php` unavailable to unauthorized users when deploying; it redirects once an administrator exists.

Bootstrap and Google Fonts use CDNs. An internet connection is needed for those styles and fonts to load.

## Portfolio description
**Visitor Log System** — A digital visitor check-in and check-out platform that replaces manual logbooks with searchable visitor records, a real-time dashboard, and downloadable reports. Built with Native PHP, MySQL, Bootstrap, HTML, CSS, and JavaScript.
