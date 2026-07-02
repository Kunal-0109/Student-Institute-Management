# 🎓 EduManage SMS

**A complete, self-hosted Student Management System** — built with plain PHP 8+, MySQL, and vanilla JavaScript. No framework lock-in, no build pipeline, no monthly SaaS fee. Clone it, point it at a database, and your school is running.

> 📘 Looking for installation steps, architecture details, or the security write-up? See [`SETUP.md`](./SETUP.md). This page is the feature tour.

---

## Why this exists

Most schools, coaching centers, and training institutes either:
1. Pay for an expensive SaaS SMS product with per-student pricing, or
2. Run everything across WhatsApp groups, Excel sheets, and paper attendance registers.

EduManage SMS is the middle ground: a real, working system you **own and host yourself**, with no recurring license fee, no vendor lock-in, and a codebase small enough that a single developer can read, understand, and extend it in a weekend.

---

## ✨ Features at a glance

### 🔐 Authentication & Access Control
- Secure login with bcrypt password hashing and account lockout after repeated failed attempts
- Forgot-password / reset-password flow with time-limited tokens
- Three distinct roles — **Admin**, **Teacher**, **Student** — each with its own dashboard and permission boundaries enforced on the server, not just hidden in the UI
- Global quick-search in the top bar, scoped to what each role is actually allowed to see

### 🛠️ Admin Panel
- **Student & Teacher management** — full CRUD, profile photos, guardian details, employment records
- **Course & Class management** — assign subjects to classes, assign teachers to subjects
- **Attendance** — mark or review attendance for any class, any date, with daily summaries
- **Marks/Exam management** — record scores per exam per course, auto-validated against max marks
- **Fee management** — define fee structures per class, log payments, track collection rate
- **Notices & Events** — broadcast announcements to everyone or a specific role; manage a school events calendar
- **Timetable builder** — weekly schedule per class with automatic clash detection (won't let you double-book a room, teacher, or class slot)
- **Reports** — on-screen academic/attendance/fee summaries plus one-click CSV export for Excel/Sheets
- **Settings** — institution name, academic year, timezone, upload limits, maintenance mode
- **Activity log** — who did what, when (audit trail for accountability)

### 👨‍🏫 Teacher Panel
- Dashboard showing only *their* classes, *their* students, and today's schedule
- Mark attendance — restricted server-side to classes they're actually assigned to
- Enter marks — restricted server-side to courses they're actually assigned to teach
- View their own weekly timetable, class rosters, and relevant notices

### 🎓 Student Panel
- Personal dashboard: attendance %, latest exam average, fee balance, today's classes
- Attendance history with present/absent/late/excused breakdown
- Marks by exam, with grade and percentage per subject
- Fee structure + full payment history
- Personal timetable, notices, and the school events calendar

### 🎨 Interface
- Clean, modern dashboard UI — sidebar nav, top bar, stat cards, charts (pure canvas, no chart library dependency)
- Fully responsive — works on a phone in the staff room or a desktop in the office
- Modal forms, toast notifications, live search filters, and paginated tables throughout
- Every list/table is AJAX-driven — no full-page reloads for create/edit/delete actions

---

## 🌍 Real-life use cases

**K-12 schools** — Run daily attendance, store report-card data, send notices to parents-of-students-only vs. staff-only, and generate term-end performance reports without a spreadsheet graveyard.

**Coaching institutes / tuition centers** — Track which student is enrolled in which batch (`class`), assign instructors to specific subjects, and reconcile monthly fee collection against what's actually due.

**Colleges with departmental structure** — The `departments` → `courses` → `class_courses` relationship maps cleanly onto departments offering subjects taught by specific faculty across multiple sections.

**Vocational training centers** — Use the timetable module to schedule instructor-led sessions across rooms/batches, with built-in conflict detection so two batches never get double-booked into the same instructor at the same time.

**A teaching team that wants ownership of their data** — No third party has your students' contact details, grades, or payment history. It lives in a MySQL database you control, on a server you choose.

**Developers learning secure PHP** — If you're past tutorials and want to see what *production-minded* PHP looks like — prepared statements everywhere, CSRF tokens, RBAC enforced at the query level (not just hidden buttons), transaction-wrapped multi-table writes — this codebase is small enough to read end-to-end in an afternoon.

---

## 🧱 What it's built with

| Layer | Technology |
|---|---|
| Backend | PHP 8.1+, PDO (prepared statements only) |
| Database | MySQL 5.7+ / MariaDB 10.3+ (InnoDB, full FK constraints) |
| Frontend | HTML5, CSS3 (custom design system, no Bootstrap/Tailwind dependency), vanilla JavaScript |
| Auth | Session-based, bcrypt hashing, CSRF tokens on every mutating request |

No Composer dependencies, no `npm install`, no build step. Deploy it the way PHP was meant to be deployed: upload the files, point Apache/Nginx at the folder, done.

---

## 🚀 Quick start

```bash
# 1. Load the database
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql

# 2. (Optional) Load 130+ rows of realistic dummy data — 10 teachers, 120 students
mysql -u root -p < database/dummy_data.sql

# 3. Configure
#    Edit config/database.php with your DB credentials
#    Edit config/app.php and set BASE_URL to match your install path

# 4. Run
php -S localhost:8000 -t .
# then visit http://localhost:8000/modules/auth/login.php
```

Demo login (all roles use the same password): `Password@123`

| Role | Email |
|---|---|
| Admin | `admin@sms.test` |
| Teacher | `ramesh.kumar@sms.test` |
| Student | `aarav.mehta@sms.test` |

Full setup, deployment, and production-hardening checklist: [`SETUP.md`](./SETUP.md).

---

## 🔒 Security posture (short version)

- Every database query uses PDO prepared statements — no string-concatenated SQL, anywhere
- Every POST/PUT/PATCH/DELETE request is verified against a CSRF token
- Passwords are hashed with bcrypt and automatically re-hashed if the cost factor changes
- File uploads are validated by actual file content (not the filename or client-supplied MIME type) and stored with randomized names in a directory where script execution is disabled
- Role checks happen **in the data layer**, not just the UI — e.g. a teacher's "mark attendance" request is rejected server-side if they aren't actually assigned to that class, even if they forge the request directly

See [`SETUP.md`](./SETUP.md) for the full breakdown.

---

## 📂 Project structure

```
sms/
├── config/        # DB + app configuration
├── core/           # Auth, CSRF, session, validation, file upload (the "framework" layer)
├── includes/       # Shared layout partials (sidebar, topbar, head)
├── modules/
│   ├── auth/        # login, logout, password reset
│   ├── admin/        # one page + one AJAX action file per feature
│   ├── teacher/
│   ├── student/
│   └── shared/        # profile, change password, global search
├── assets/          # css/js/uploads
└── database/         # schema.sql, seed.sql, dummy_data.sql
```

---

## 🗺️ Roadmap ideas

These aren't built yet — contributions welcome:
- Email delivery for password resets (currently logs the reset link server-side as a placeholder)
- Parent/guardian login role with read-only access to their child's records
- SMS/WhatsApp notice delivery integration
- Bulk student import via CSV
- Exportable PDF report cards

---

## 📄 License

Choose and add a license file appropriate for your use (MIT is a common default for projects like this). No license is currently bundled — add one before accepting external contributions.

---

## 🙌 Contributing

Issues and PRs are welcome. Since this is a learning-friendly, framework-free codebase, please keep additions consistent with the existing patterns: PDO prepared statements only, CSRF verification on every mutating endpoint, and `Auth::requireRole()` guards on every new page.
