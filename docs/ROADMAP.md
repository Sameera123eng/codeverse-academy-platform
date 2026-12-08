# CodeVerse Academy — Roadmap

Goal: a W3Schools-class learning experience — broad tutorials, Try-it editor, exercises, quizzes, references, certificates — built honestly, phase by phase. Status labels: ✅ done · 🔄 in progress · ⏳ planned.

## Phase 1 — Professional presentation & honesty (this package)
- ✅ Professional README (badges, TOC, verified-features table, architecture diagram)
- ✅ `.env.example`, MIT `LICENSE`, `CONTRIBUTING.md`, this roadmap
- ✅ Removed non-existent demo credentials from README; documented first-user-admin
- ✅ Phase-1 audit (`docs/AUDIT_PHASE1.md`)
- ⏳ Real screenshots (home, courses, lesson, playground, quiz, dashboard, admin) + README screenshots section — requires running the app
- ⏳ Fix audit issues: XP farming, search API field names, GET logout, config precedence

## Phase 2 — Content breadth (the W3Schools gap)
- ⏳ Full tracks per `docs/LEARNING_PATHS.md`: HTML, CSS, JavaScript, PHP, SQL first; then Python, Java, C#, Rust depth
- ⏳ Each lesson: explanation, Try-it example, exercise with auto-check, quiz questions
- ⏳ Reference pages (tags, properties, functions) + expanded glossary
- ⏳ Arabic UI/content option (RTL) — differentiator for Arabic learners

## Phase 3 — Editor & execution
- ⏳ Code editor upgrade (syntax highlighting, line numbers, tabs) for the playground
- ⏳ Real Python/SQL execution in browser (e.g. Pyodide / sql.js) before any server-side runner
- ⏳ Server-side multi-language runner only with strict sandboxing (containers, no network, CPU/time/memory limits) — never `eval`/`exec` user code on the web server

## Phase 4 — Learning system
- ⏳ Exercises with instant checking, hints, solutions
- ⏳ Spaced repetition / daily challenge, streaks that actually update
- ⏳ Certificates: PDF download, richer verification page
- ⏳ Instructor role permissions (currently admin-only authoring)

## Phase 5 — Platform quality
- ⏳ Automated tests + CI (php -l, smoke tests)
- ⏳ Accessibility pass (keyboard, contrast, labels), SEO/meta, sitemap
- ⏳ Performance: caching, asset minification, image optimization
- ⏳ Deployment guide (shared hosting + VPS), backups, error monitoring
