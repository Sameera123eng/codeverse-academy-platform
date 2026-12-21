# CodeVerse Academy — Roadmap

Goal: a W3Schools-class learning experience — broad tutorials, Try-it editor, exercises, quizzes, references, certificates — built honestly, phase by phase. Status labels: ✅ done · 🔄 in progress · ⏳ planned.

## Phase 1 — Professional presentation & honesty (this package)
- ✅ Professional README (badges, TOC, verified-features table, architecture diagram)
- ✅ `.env.example`, MIT `LICENSE`, `CONTRIBUTING.md`, this roadmap
- ✅ Removed non-existent demo credentials from README; documented first-user-admin
- ✅ Phase-1 audit (`docs/AUDIT_PHASE1.md`)
- ✅ Real screenshots (home, courses, lesson, playground, quiz, dashboard, leaderboard, login, admin) in `docs/screenshots/` + README screenshots section
- ✅ Fix audit issues: XP farming, first-admin gate, DB login rate limiting, GET logout, progress integrity, search API field names, config precedence, sandbox messaging, CSP, HTML sanitization (see `docs/SECURITY_FIXES.md`)

## Phase 2 — Content breadth (the W3Schools gap)
- 🔄 Tracks expanded in Phase 4 to 12 courses / 66 lessons / 12 quizzes (48 questions) / 48 glossary terms / 4 paths — real breadth progress, but **not** W3Schools parity: large tutorial sites have hundreds of lessons per language
- ⏳ Deeper tracks per `docs/LEARNING_PATHS.md` (more lessons per course, especially HTML/CSS/JS/PHP/SQL)
- ⏳ Each lesson: explanation, Try-it example, exercise with auto-check, quiz questions (explanation + Try-it + challenge prompt exist; auto-checked exercises do not)
- ⏳ Reference pages (tags, properties, functions); ✅ glossary expanded to 48 DB-backed terms
- 🔄 Arabic UI chrome + RTL toggle done (Phase 4); Arabic lesson content still ⏳

## Phase 3 — Editor & execution
- ⏳ Code editor upgrade (syntax highlighting, line numbers, tabs) for the playground
- ✅ Real Python (Pyodide/WASM worker) and SQL (sql.js/SQLite worker) execution in the browser, verified headless
- ✅ Java/C#/Rust/PHP via server proxy (`POST /api/execute`, CSRF + allowlist + size/timeout/rate limits) to Codapi by default, verified end-to-end 2026-12-21 (Java, C# via `dotnet` sandbox, Rust, PHP all returned the expected output); Judge0/Piston opt-in via env (public Judge0 submissions returned 502/timeouts that day; public Piston is whitelist-only). Codapi has no stdin field, so stdin is rejected explicitly for these languages — learner code is never `eval`/`exec`'d on the web server

## Phase 4 — Learning system
- ⏳ Exercises with instant checking, hints, solutions
- ✅ Levels, daily XP goal, streaks that actually update, leaderboard, badges
- ⏳ Spaced repetition / daily challenge
- ⏳ Certificates: PDF download, richer verification page
- ⏳ Instructor role permissions (currently admin-only authoring)

## Phase 4 — Content, execution, RTL, audit (delivered locally, not yet uploaded)
- ✅ 12 courses / 66 lessons / 12 quizzes (48 questions) / 48 glossary terms / 4 learning paths; migration `002_content_expansion.sql` idempotent for existing installs
- ✅ Legacy `/course/html-css` (and `/courses/html-css`) 301-redirects to `/course/html`
- ✅ Link/form/button audit: 59 hrefs / 12 forms / 26 buttons checked, broken `baseUrl` links and nav search fixed, live-search dropdown fixed and XSS-escaped
- ✅ Arabic/English RTL UI toggle; screenshots refreshed (1440px, demo data)
- ✅ Verify execute end-to-end for Java/C#/Rust/PHP (Codapi, 2026-12-21); ⏳ run CI on GitHub; Apache + real-phone checks

## Phase 5 — Platform quality
- ✅ Smoke tests (`tests/smoke.php`, 66 checks, passing locally on MariaDB 10.11 + PHP 8.3)
- 🔄 CI workflow added (`.github/workflows/ci.yml`, PHP 8.2/8.3 + MariaDB) — not yet run on GitHub
- ⏳ Accessibility pass (keyboard, contrast, labels), SEO/meta, sitemap
- ⏳ Performance: caching, asset minification, image optimization
- ⏳ Deployment guide (shared hosting + VPS), backups, error monitoring
