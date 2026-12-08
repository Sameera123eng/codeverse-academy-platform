# CodeVerse Academy — Interactive Programming Platform

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-PDO-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?logo=javascript&logoColor=black)
![License](https://img.shields.io/badge/License-MIT-green)

An interactive programming-learning platform by **Sameera Khaled Altashi**: structured courses, in-browser code practice, quizzes, XP, bookmarks, notes, achievements, and verifiable certificates — built with PHP 8.2+ (PDO), MySQL/MariaDB, and vanilla ES6+ JavaScript. No Node.js build step; runs on standard LAMP/XAMPP/Laragon hosting.

> **Honest status:** HTML/CSS/JavaScript run live in a sandboxed browser iframe. Python, Java, C#, SQL, and Rust lessons currently show *simulated* educational output in the browser — real execution for those languages is on the [roadmap](docs/ROADMAP.md), not claimed as done.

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
| 📚 Course catalog | 7 seeded courses (Python, JavaScript, Java, C#, SQL, Rust, HTML/CSS), category + difficulty filters, keyword search, global lesson search |
| 🧭 Learning paths | 3 seeded paths: Full-Stack Web Foundations, Backend & Database Architect, Modern Systems & Safety |
| 💻 Lesson workbench | 14 seeded interactive lessons (2 per course) with explanation, starter code, expected output, challenge prompt, prev/next navigation |
| ▶️ Code sandbox | Live HTML/CSS/JS in `sandbox="allow-scripts"` iframe with console capture; HTML/CSS/JS playground with presets; simulated output for other languages |
| 📝 Quizzes | 4 seeded quizzes, instant grading, explanations, pass threshold, attempt history |
| 🏆 Progress & gamification | Lesson completion, XP granted exactly once per lesson/quiz, levels with progress bar, daily XP goal, streaks, badges, privacy-safe leaderboard, bookmarks, notes, certificates with public verification code |
| 🛡️ Admin (RBAC) | Create courses/lessons, publish/unpublish, manage user roles (`student` / `instructor` / `admin`) |
| 🔐 Security | PDO prepared statements, CSRF on all mutations (POST-only logout), `password_hash(PASSWORD_DEFAULT)`, allowlist HTML sanitizer, DB-backed login rate limiting, env-gated first admin, HttpOnly/SameSite cookies, CSP + security headers — verified by `tests/smoke.php` (33 checks) |

## Screenshots

Captured locally (1440px, MariaDB + PHP 8.3) with demo data.

| Home | Courses |
|---|---|
| ![Home page](docs/screenshots/home.png) | ![Course catalog](docs/screenshots/courses.png) |
| *Home — hero, learning paths and course catalog* | *Courses — filterable catalog of 7 seeded courses* |

| Lesson | Playground |
|---|---|
| ![Interactive lesson](docs/screenshots/lesson.png) | ![Code playground](docs/screenshots/playground.png) |
| *Lesson — explanation, starter code and sandboxed live preview* | *Playground — HTML/CSS/JS editors with sandboxed preview* |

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

Seed content (`database/seed.sql`): 4 categories, 3 learning paths, 7 courses, 14 lessons, 4 quizzes (11 questions), 5 achievements. Content breadth is the main gap versus large tutorial sites — see [docs/LEARNING_PATHS.md](docs/LEARNING_PATHS.md) for the planned HTML/CSS/JS/PHP/SQL track outlines and [docs/ROADMAP.md](docs/ROADMAP.md) for sequencing.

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
    Views --> Sandbox[Sandboxed iframe<br/>HTML/CSS/JS live]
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
2. Create a MySQL/MariaDB database and import `database/schema.sql`, then `database/seed.sql`. (The schema creates/uses `codeverse_db` by default; it already includes the gamification/login-rate-limit tables. Upgrading an older database instead? Apply `database/migrations/001_gamification.sql` once.)
3. Copy `.env.example` to `.env` and set your database credentials. Never commit `.env`.
4. Point the document root at `public/` (or open the project through your local server with the included `.htaccess`).
5. Create your admin account: set `ALLOW_FIRST_ADMIN=1` in `.env` (or the environment), register the first account — it becomes `admin` — then set `ALLOW_FIRST_ADMIN=0` again. With the default (`0`), the first registered user is a normal student, so nobody can claim a fresh deploy by registering first.

> There are **no seeded demo accounts**. Earlier README versions listed demo credentials that do not exist in `seed.sql`; they have been removed.

## Project Structure

```
app/
  config/       configuration loader (environment wins over .env)
  controllers/  Home, Auth, Dashboard (+ leaderboard), Admin
  core/         Database, Router, Security, View
  models/       CourseRepository
  services/     AuthService, GamificationService
  views/        layouts + pages
database/       schema.sql, seed.sql, migrations/
docs/           architecture, database schema, security, roadmap, screenshots/
public/         front controller + assets (css/js)
tests/          smoke.php (33 checks)
```

## Security

See [docs/security_review.md](docs/security_review.md), the phase-1 audit in [docs/AUDIT_PHASE1.md](docs/AUDIT_PHASE1.md) and the verified fixes in [docs/SECURITY_FIXES.md](docs/SECURITY_FIXES.md) (XP-once ledger, env-gated first admin, DB login rate limiting, POST-only logout, HTML sanitizer, CSP). Run `php tests/smoke.php` against a local server + database to re-verify. Report vulnerabilities privately to the maintainer; do not open public issues with exploit details.

## Roadmap

Toward a W3Schools-class experience, in order: content breadth (full HTML/CSS/JS/PHP/SQL tracks), Try-it editor upgrades, exercises with auto-checking, references/glossary expansion, real multi-language execution via a sandboxed runner, certificates polish. Full plan: [docs/ROADMAP.md](docs/ROADMAP.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE) © 2026 Sameera Khaled Altashi
