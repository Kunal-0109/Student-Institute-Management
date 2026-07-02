# EduManage SMS — Student Management System

> 🏠 Looking for the feature overview and real-world use cases? See [`README.md`](./README.md). This page covers installation, architecture, and security.

A production-ready, full-stack Student Management System built with **PHP 8+, MySQL (PDO), HTML5, CSS3, and vanilla JavaScript**. No frameworks, no build step — clone it, point it at a database, and run.

---

## ✨ Features

| Module | Admin | Teacher | Student |
|---|---|---|---|
| Authentication (login/logout/forgot/reset password) | ✅ | ✅ | ✅ |
| Dashboard Analytics | ✅ Full institution stats | ✅ Own classes | ✅ Own academics |
| Student Management (CRUD) | ✅ | view roster only | view own profile |
| Teacher Management (CRUD) | ✅ | — | — |
| Course Management (CRUD) | ✅ | view assigned | — |
| Class Management (CRUD) | ✅ | view assigned | view own |
| Attendance Management | ✅ any class | ✅ own classes only | view own |
| Marks Management | ✅ any class | ✅ own courses only | view own |
| Fee Management | ✅ structures + payments | — | view own |
| Notice Management | ✅ post/delete | view | view |
| Event Management | ✅ CRUD | view | view |
| Timetable Management | ✅ CRUD + conflict detection | view own | view own |
| Report Generation | ✅ CSV exports + summaries | — | — |
| Profile Management | ✅ | ✅ | ✅ |
| Settings | ✅ | — | — |

---

## 🏗️ Architecture

The app follows an **MVC-inspired structure** without a heavy framework:

```
sms/
├── config/                 # App constants & DB connection settings
│   ├── app.php
│   └── database.php
├── core/                    # "Model"-adjacent framework classes (singletons/services)
│   ├── bootstrap.php        # Single include point: autoload + session + security headers
│   ├── Auth.php             # Login, RBAC guards, session-backed identity
│   ├── Csrf.php              # CSRF token generation & verification
│   ├── Database.php (in config/database.php) # PDO singleton
│   ├── Validator.php         # Input validation + sanitization
│   ├── FileUploader.php      # Secure upload handling
│   ├── Paginator.php         # Reusable pagination
│   ├── Flash.php              # One-time flash messages
│   ├── ActivityLog.php       # Audit trail
│   └── SessionManager.php    # Hardened session wrapper
├── includes/                # Shared "View" partials
│   ├── head.php / topbar.php / sidebar.php
│   ├── layout_start.php / layout_end.php
│   └── 403.php
├── modules/                  # "Controller + View" pairs, grouped by role
│   ├── auth/                 # login, logout, password reset
│   ├── admin/                 # one *.php (view) + one *_action.php (AJAX controller) per feature
│   ├── teacher/
│   ├── student/
│   └── shared/                # profile, change password (any role)
├── assets/
│   ├── css/style.css          # Single design-system stylesheet (CSS variables)
│   ├── js/app.js               # Toast/Modal/AJAX/Sidebar utilities (vanilla JS)
│   └── uploads/                 # profiles/ fees/ documents/ (PHP execution disabled via .htaccess)
└── database/
    ├── schema.sql              # Full schema with FKs, indexes, constraints
    └── seed.sql                 # Demo data (admin/teacher/student accounts)
```

**Pattern per feature:** each admin feature has a `feature.php` (renders the page, runs read-only queries, includes the shared layout) and a `feature_action.php` (an AJAX-only JSON endpoint that handles create/update/delete, guarded by `Auth::requireRole()` and `Csrf::verifyRequest()`). This keeps page rendering and state mutation cleanly separated.

---

## 🔐 Security Measures Implemented

- **PDO prepared statements everywhere** — zero string-concatenated SQL. `PDO::ATTR_EMULATE_PREPARES` is explicitly disabled so prepares are real, server-side prepares.
- **CSRF protection** — every state-changing request (POST/PUT/PATCH/DELETE) is verified against a per-session token (`Csrf::verifyRequest()`), checked with `hash_equals()` for timing-safety.
- **Password security** — `password_hash()`/`password_verify()` (bcrypt, cost 12), automatic rehashing on login if the cost factor changes, account lockout after 5 failed attempts (15 min), and password reset tokens are stored only as SHA-256 hashes with a 1-hour expiry.
- **Session hardening** — `httponly`, `samesite=Lax`, secure flag when HTTPS is detected, periodic session ID regeneration, mandatory regeneration on login (fixation prevention), and idle timeout enforcement.
- **RBAC (Role-Based Access Control)** — `Auth::requireRole()` guards every page and AJAX endpoint. Ownership is enforced at the data layer too: a teacher can mark attendance/marks **only** for classes/courses they are actually assigned to (verified server-side, not just hidden in the UI) — see `attendance_action.php` and `marks_action.php`.
- **File upload security** — real MIME-type sniffing via `finfo` (never trusts the client-supplied type), random filenames (prevents path traversal/overwrite), strict size limits, and the entire `assets/uploads/` directory has PHP/script execution disabled via `.htaccess`.
- **XSS mitigation** — all dynamic output is escaped with `Validator::escape()` (a thin `htmlspecialchars` wrapper); JS toasts use `textContent`, never `innerHTML`, for user-supplied strings.
- **Security headers** — `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and a `Content-Security-Policy` are sent on every response from `bootstrap.php`.
- **SQL safety on table writes** — every multi-table write (e.g. creating a student touches both `users` and `students`) is wrapped in a PDO transaction with rollback on failure.
- **CSV export safety** — uses `fputcsv()` (never hand-rolled string concatenation) to prevent CSV injection / malformed output.

---

## 🚀 Setup Instructions

### Requirements
- PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo` extensions
- MySQL 5.7+ / MariaDB 10.3+ (needs `InnoDB` for foreign keys)
- Apache (with `mod_rewrite`, `mod_headers`) or Nginx

### 1. Database setup
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

Or manually: create a database, then run `schema.sql` followed by `seed.sql` against it.

**Create a least-privilege app user** (recommended instead of using root):
```sql
CREATE USER 'sms_app'@'localhost' IDENTIFIED BY 'your_strong_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON student_management_system.* TO 'sms_app'@'localhost';
FLUSH PRIVILEGES;
```

### 2. Configure the app
Edit `config/database.php` and update the constants (or, better, set the equivalent environment variables — the code reads `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` first and falls back to the hardcoded constants):

```php
private const DB_HOST = 'localhost';
private const DB_NAME = 'student_management_system';
private const DB_USER = 'sms_app';
private const DB_PASS = 'your_strong_password';
```

Edit `config/app.php` to set `BASE_URL` to match your deployment path (e.g. `/sms` if installed in a subfolder, or `''` if at the domain root), and set `APP_DEBUG = false` for production.

### 3. Point your web server at the project root
The document root should be the `sms/` folder itself (where `index.php` lives). Example Apache vhost:

```apache
<VirtualHost *:80>
    ServerName sms.local
    DocumentRoot /var/www/sms
    <Directory /var/www/sms>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Or, for quick local testing, PHP's built-in server works fine:
```bash
php -S localhost:8000 -t /path/to/sms
```

### 4. File permissions
Make sure the web server user can write to the uploads folder:
```bash
chmod -R 755 assets/uploads
chown -R www-data:www-data assets/uploads   # or your web server's user
```

### 5. Log in
Visit `/modules/auth/login.php`. Demo accounts (all use password `Password@123`):

| Role | Email |
|---|---|
| Admin | `admin@sms.test` |
| Teacher | `ramesh.kumar@sms.test` |
| Student | `aarav.mehta@sms.test` |

**⚠️ Change or remove these demo accounts before deploying to production.**

---

## 🧩 Database Schema Highlights

- `users` is the single auth table for all three roles (`role_id` FK to `roles`); `teachers` and `students` extend it 1:1 via `user_id`.
- Deleting a `users` row **cascades** to its `teachers`/`students` row and all dependent records (attendance, marks, fee payments) — see `ON DELETE CASCADE` throughout `schema.sql`.
- `class_courses` is the many-to-many bridge between classes, courses, and the teacher assigned to teach that course in that class — this is what powers the "a teacher can only touch their own classes/courses" security checks.
- Unique constraints prevent duplicate enrollment records: `(student_id, course_id, attendance_date)` on `attendance`, `(student_id, exam_id, course_id)` on `marks`, `(name, section, academic_year)` on `classes`.

---

## 🎨 Frontend Notes

- No CSS/JS framework — `assets/css/style.css` is a self-contained design system using CSS custom properties (`--primary`, `--radius-md`, etc.) for easy re-theming.
- `assets/js/app.js` provides four small reusable utilities used across every page: `Toast` (notifications), `Modal` (open/close via `data-modal-open`/`data-modal-close` attributes), `Http` (a `fetch` wrapper that auto-attaches the CSRF token), and `debounce` (for live search inputs).
- All tables/forms/modals are hand-rolled HTML+CSS, fully responsive via the breakpoints at the bottom of `style.css` (sidebar collapses to an off-canvas drawer under 900px).

---

## 📤 Production Checklist

- [ ] Set `APP_DEBUG = false` in `config/app.php`
- [ ] Move DB credentials to environment variables instead of hardcoded constants
- [ ] Replace demo seed accounts / change their passwords
- [ ] Serve exclusively over HTTPS and uncomment the `Strict-Transport-Security` header in `core/bootstrap.php`
- [ ] Wire up a real transactional email service in `modules/auth/forgot_password_action.php` (currently logs the reset link via `error_log` as a placeholder)
- [ ] Review and tighten the `Content-Security-Policy` header for your actual asset hosting setup
- [ ] Set up regular MySQL backups
