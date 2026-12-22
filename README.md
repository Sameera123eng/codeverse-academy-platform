# CodeVerse Academy — Interactive Programming Platform

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-PDO-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?logo=javascript&logoColor=black)
![License](https://img.shields.io/badge/License-MIT-green)

An interactive programming-learning platform by **Sameera Khaled ALTASHI**: structured courses, in-browser code practice, quizzes, XP, bookmarks, notes, achievements, and verifiable certificates — built with PHP 8.2+ (PDO), MySQL/MariaDB, and vanilla ES6+ JavaScript. No Node.js build step; runs on standard LAMP/XAMPP/Laragon hosting.

> **Honest status:** HTML/CSS/JavaScript run live in a sandboxed browser iframe. Python runs for real in the browser via Pyodide (WebAssembly) and SQL via sql.js (SQLite/WebAssembly), both verified headless. Java, C#, Rust, and PHP run through a server-side proxy (`POST /api/execute`) to Codapi by default (Judge0/Piston opt-in) — all four were verified end-to-end on 2026-12-21 with the expected output (C# via Codapi's `dotnet` sandbox). The public Judge0 CE submission endpoint returned Cloudflare 502/timeouts that day, which is why it is no longer the default. Codapi's public API has no stdin field, so stdin for these four languages is rejected explicitly rather than ignored. Content is 12 courses / 66 lessons — a solid foundation, **not** breadth parity with W3Schools. See [docs/ROADMAP.md](docs/ROADMAP.md).

## Table of Contents
- [Features](#features)
- [Screenshots](#screenshots)
- [Gamification](#gamification)
- [Courses & Learning Paths](#courses--learning-paths)
- [Architecture](#architecture)
- [Tech Stack](#tech-stack)
- [Quick Start](#quick-start)
- [Project Structure](#project-structure)
- [Security](#security)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)

## Features

| Area | What exists today |
|---|---|
| 📚 Course catalog | 12 seeded courses (HTML, CSS, JavaScript, PHP, SQL, Python, Java, C#, Rust, Git, Data Structures, Algorithms), 6 categories, category + difficulty filters, keyword search, global lesson search |
| 🧭 Learning paths | 4 seeded paths: Full-Stack Web Foundations, Backend & Database Architect, Modern Systems & Developer Tools, Computer Science Foundations |
| 💻 Lesson workbench | 66 seeded interactive lessons with explanation, starter code, expected output, challenge prompt, prev/next navigation |
| ✏️ Code editor | Line numbers, syntax highlighting (lightweight built-in tokenizer, no CDN), Tab/Shift-Tab indent, auto-close brackets/quotes, Ctrl/⌘+Enter to run — in the lesson editor, playground HTML/CSS/JS panes, and Language Lab; editor stays LTR on Arabic RTL pages |
| ✅ Instant exercises | 12 instantly graded exercises (one per course) with prompt, hint, solution, and immediate pass/fail feedback showing expected vs actual; check types `output` / `contains` / `code_contains` (CSS and Git are checked from source, the rest by real execution) |
| ▶️ Code execution | HTML/CSS/JS live in `sandbox="allow-scripts"` iframe; Python real in-browser (Pyodide/WASM worker, verified headless); SQL real in-browser (sql.js/SQLite, verified); Java/C#/Rust/PHP via server proxy to Codapi by default, Judge0/Piston opt-in (all four verified end-to-end 2026-12-21 — see Honest status) |
| 📝 Quizzes & glossary | 12 seeded quizzes (48 questions), instant grading, explanations, pass threshold, attempt history; 48-term programming glossary (`glossary_terms` table) with FAQ |
| 🏆 Progress & gamification | Lesson completion, XP granted exactly once per lesson/quiz, levels with progress bar, daily XP goal, streaks, badges, privacy-safe leaderboard, bookmarks, notes, certificates with public verification code |
| 🛡️ Admin (RBAC) | Create courses/lessons, publish/unpublish, manage user roles (`student` / `instructor` / `admin`) |
| 🔐 Security | PDO prepared statements, CSRF on all mutations (POST-only logout), `password_hash(PASSWORD_DEFAULT)`, allowlist HTML sanitizer, DB-backed login rate limiting, env-gated first admin, HttpOnly/SameSite cookies, CSP + security headers — verified by `tests/smoke.php` (66 checks) |
| 🌐 Arabic RTL | English/Arabic UI-chrome toggle (`?lang=ar|en`, persisted in session + cookie) with `dir="rtl"` layout; lesson content itself is still English |
| ✅ CI | GitHub Actions workflow (`.github/workflows/ci.yml`): PHP 8.2 + 8.3 lint, MariaDB schema+seed import, smoke tests — added in Phase 4, not yet run on GitHub |

## Screenshots

Captured locally (1440px wide, MariaDB 10.11 + PHP 8.3, fresh schema + seed) with demo data — the demo accounts and XP shown exist only in that local capture database, not in `seed.sql`.

| Home | Courses |
|---|---|
| ![Home page](docs/screenshots/home.png) | ![Course catalog](docs/screenshots/courses.png) |
| *Home — hero, learning paths and course catalog* | *Courses — filterable catalog of 12 seeded courses* |

| Lesson | Playground |
|---|---|
| ![Interactive lesson](docs/screenshots/lesson.png) | ![Code playground](docs/screenshots/playground.png) |
| *Lesson — explanation, starter code and sandboxed live preview* | *Playground — HTML/CSS/JS editors with sandboxed preview, plus the Language Lab (Python/SQL in-browser; Java/C#/Rust/PHP via server proxy)* |

| Quiz | Dashboard |
|---|---|
| ![Quiz](docs/screenshots/quiz.png) | ![Student dashboard](docs/screenshots/dashboard.png) |
| *Quiz — graded assessment with explanations* | *Dashboard — level, daily XP goal, streak and course progress* |

| Leaderboard | Login |
|---|---|
| ![Leaderboard](docs/screenshots/leaderboard.png) | ![Login](docs/screenshots/login.png) |
| *Leaderboard — top learners by XP, privacy-safe names* | *Login — rate-limited server-side by IP + email* |

| Admin | |
|---|---|
| ![Admin panel](docs/screenshots/admin.png) | |
| *Admin — courses, lessons and user-role management (RBAC)* | |

## Gamification

Duolingo-style motivation, enforced server-side:

- **XP once**: +25 XP for a lesson's first completion, +50 XP for a quiz's first pass, badge XP on award — recorded in an `xp_events` ledger with a unique key, so un-completing/re-completing or re-passing can never farm XP.
- **Levels**: cumulative XP thresholds (Level 2 at 100 XP, Level 3 at 250, Level 4 at 450, …) with a progress bar to the next level on the dashboard.
- **Daily goal & streaks**: pick a daily XP goal (10–100, default 50); completing lessons/quizzes updates today's XP, your current streak and your longest streak.
- **Badges**: First Step in Code, Quiz Champion, 7-Day Streak, 500 XP Collector, Polyglot Explorer.
- **Leaderboard** (`/leaderboard`): top 50 by XP with privacy-safe names (first name + last initial; emails never shown).

Existing installs: apply `database/migrations/001_gamification.sql` once. Fresh installs get everything from `database/schema.sql`.

## Courses & Learning Paths

Seed content (`database/seed.sql`, verified by fresh import): 6 categories, 4 learning paths, 12 courses, 66 lessons, 12 quizzes (48 questions), 48 glossary terms, 5 achievements. Existing installs upgrade with `database/migrations/002_content_expansion.sql`, then `database/migrations/003_exercises.sql` for the exercise columns + 12 seeded exercises (both idempotent; re-running does not duplicate rows). The old combined `html-css` course slug is now `html` (CSS is its own course); `/course/html-css` and `/courses/html-css` 301-redirect to `/course/html`. Content breadth is still the main gap versus large tutorial sites — 66 lessons is not W3Schools-scale coverage. See [docs/LEARNING_PATHS.md](docs/LEARNING_PATHS.md) and [docs/ROADMAP.md](docs/ROADMAP.md).

## Architecture

```mermaid
flowchart LR
    Browser -->|HTTP| Front[public/index.php<br/>front controller]
    Front --> Router[Router]
    Router --> Controllers[Home / Auth / Dashboard / Admin]
    Controllers --> Repo[CourseRepository]
    Controllers --> Auth[AuthService]
    Repo --> DB[(MySQL / MariaDB<br/>PDO prepared statements)]
    Auth --> DB
    Controllers --> Views[Views + layout]
    Views --> Sandbox[Sandboxed iframe HTML/CSS/JS<br/>Pyodide Python · sql.js SQL]
    Browser -->|POST /api/execute| Exec[ExecuteController +<br/>CodeExecutionService]
    Exec --> Judge[Codapi default<br/>Judge0/Piston opt-in]
```

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+, custom MVC (front controller, router, controllers, repository, services) |
| Database | MySQL / MariaDB, PDO with emulated prepares disabled, utf8mb4 |
| Frontend | HTML5, CSS3 (dark/light theme), vanilla ES6+ JavaScript |
| Hosting | Apache `.htaccess` clean routing (query-route fallback), XAMPP/Laragon/shared hosting |

## Quick Start

1. Clone the repository into your web root.
2. Create a MySQL/MariaDB database and import `database/schema.sql`, then `database/seed.sql`. (The schema creates/uses `codeverse_db` by default; it already includes the gamification/login-rate-limit tables, and the seed includes the Phase 4 content + glossary. Upgrading an older database instead? Apply `database/migrations/001_gamification.sql`, then `database/migrations/002_content_expansion.sql`.)
3. Copy `.env.example` to `.env` and set your database credentials. Never commit `.env`. Code execution needs no setup for the default Codapi provider (`EXECUTION_PROVIDER=codapi`, `CODAPI_API_URL=https://api.codapi.org/v1`, token empty; free cloud tier is 1,000 runs/month). Set `EXECUTION_PROVIDER=judge0` for a working Judge0 instance, or `EXECUTION_PROVIDER=piston` only with a self-hosted Piston or a legitimately granted whitelist token — the public Piston API is whitelist-only (non-commercial educational projects) and returns 401 unauthenticated. Python/SQL execution loads Pyodide/sql.js from the jsDelivr CDN in the learner's browser.
4. Point the document root at `public/` (or open the project through your local server with the included `.htaccess`).
5. Create your admin account: set `ALLOW_FIRST_ADMIN=1` in `.env` (or the environment), register the first account — it becomes `admin` — then set `ALLOW_FIRST_ADMIN=0` again. With the default (`0`), the first registered user is a normal student, so nobody can claim a fresh deploy by registering first.

> There are **no seeded demo accounts**. Earlier README versions listed demo credentials that do not exist in `seed.sql`; they have been removed.

## Project Structure

```
app/
  config/       configuration loader (environment wins over .env)
  controllers/  Home, Auth, Dashboard (+ leaderboard), Admin, Execute
  core/         Database, Router, Security, View
  models/       CourseRepository
  services/     AuthService, GamificationService, CodeExecutionService
  views/        layouts + pages
database/       schema.sql, seed.sql, migrations/
docs/           architecture, database schema, security, roadmap, screenshots/
public/         front controller + assets (css/js)
tests/          smoke.php (66 checks)
.github/        CI workflow (PHP 8.2/8.3 + MariaDB smoke tests)
```

## Security

See [docs/security_review.md](docs/security_review.md), the phase-1 audit in [docs/AUDIT_PHASE1.md](docs/AUDIT_PHASE1.md) and the verified fixes in [docs/SECURITY_FIXES.md](docs/SECURITY_FIXES.md) (XP-once ledger, env-gated first admin, DB login rate limiting, POST-only logout, HTML sanitizer, CSP). Run `php tests/smoke.php` against a local server + database to re-verify. Report vulnerabilities privately to the maintainer; do not open public issues with exploit details.

## Roadmap

Phase 4 delivered: content expansion (12 courses / 66 lessons / 12 quizzes / 48 glossary terms / 4 paths), real in-browser Python + SQL, Codapi execution proxy for Java/C#/Rust/PHP (all four verified end-to-end 2026-12-21; Judge0/Piston opt-in), Arabic RTL UI toggle, a full link/form audit, and CI. Phase 5 delivered locally: upgraded code editor (line numbers, highlighting, Tab indent, auto-close, Ctrl/⌘+Enter) and 12 instantly graded exercises, one per course. Still ahead: much deeper content breadth (no W3Schools parity yet), exercises on every lesson, reference pages, Arabic lesson content, certificates polish. Full plan: [docs/ROADMAP.md](docs/ROADMAP.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE) © 2026 Sameera Khaled ALTASHI
