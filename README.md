# CodeVerse Academy — Interactive Programming Platform

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-PDO-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?logo=javascript&logoColor=black)
![License](https://img.shields.io/badge/License-MIT-green)

An interactive programming-learning platform by **Sameera Khaled Altashi**: structured courses, in-browser code practice, quizzes, XP, bookmarks, notes, achievements, and verifiable certificates — built with PHP 8.2+ (PDO), MySQL/MariaDB, and vanilla ES6+ JavaScript. No Node.js build step; runs on standard LAMP/XAMPP/Laragon hosting.

> **Honest status:** HTML/CSS/JavaScript run live in a sandboxed browser iframe. Python, Java, C#, SQL, and Rust lessons currently show *simulated* educational output in the browser — real execution for those languages is on the [roadmap](docs/ROADMAP.md), not claimed as done.

## Table of Contents
- [Features](#features)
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
| 🏆 Progress | Lesson completion + XP, bookmarks, personal notes, achievements, course certificates with public verification code |
| 🛡️ Admin (RBAC) | Create courses/lessons, publish/unpublish, manage user roles (`student` / `instructor` / `admin`) |
| 🔐 Security | PDO prepared statements, CSRF tokens, `password_hash`/`password_verify`, output escaping, HttpOnly/SameSite session cookies, security headers |

## Courses & Learning Paths

Seed content (`database/seed.sql`): 4 categories, 3 learning paths, 7 courses, 14 lessons, 4 quizzes (11 questions), 3 achievements. Content breadth is the main gap versus large tutorial sites — see [docs/LEARNING_PATHS.md](docs/LEARNING_PATHS.md) for the planned HTML/CSS/JS/PHP/SQL track outlines and [docs/ROADMAP.md](docs/ROADMAP.md) for sequencing.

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
2. Create a MySQL/MariaDB database and import `database/schema.sql`, then `database/seed.sql`. (The schema creates/uses `codeverse_db` by default.)
3. Copy `.env.example` to `.env` and set your database credentials. Never commit `.env`.
4. Point the document root at `public/` (or open the project through your local server with the included `.htaccess`).
5. Register the first account — on a fresh install with an empty `users` table, the first registered user becomes `admin`. Register immediately after deployment so nobody else claims it, and use a strong password.

> There are **no seeded demo accounts**. Earlier README versions listed demo credentials that do not exist in `seed.sql`; they have been removed.

## Project Structure

```
app/
  config/       configuration loader (.env)
  controllers/  Home, Auth, Dashboard, Admin
  core/         Database, Router, Security, View
  models/       CourseRepository
  services/     AuthService
  views/        layouts + pages
database/       schema.sql, seed.sql
docs/           architecture, database schema, security review, roadmap
public/         front controller + assets (css/js)
```

## Security

See [docs/security_review.md](docs/security_review.md) and the phase-1 audit in [docs/AUDIT_PHASE1.md](docs/AUDIT_PHASE1.md) for known issues and planned fixes (XP farming, first-user-admin, session-based rate limiting, raw lesson HTML). Report vulnerabilities privately to the maintainer; do not open public issues with exploit details.

## Roadmap

Toward a W3Schools-class experience, in order: real screenshots + demo, content breadth (full HTML/CSS/JS/PHP/SQL tracks), Try-it editor upgrades, exercises with auto-checking, references/glossary expansion, real multi-language execution via a sandboxed runner, certificates polish. Full plan: [docs/ROADMAP.md](docs/ROADMAP.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE) © 2026 Sameera Khaled Altashi
