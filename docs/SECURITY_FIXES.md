# Security Fixes — Phase 2 (audit follow-up)

Fixes for every item in [AUDIT_PHASE1.md](AUDIT_PHASE1.md), verified by
`tests/smoke.php` against a local MariaDB + PHP 8.3 server (33 checks).

| # | Audit finding | Fix |
|---|---|---|
| 1 | XP farming (un-complete/re-complete, quiz re-pass) | XP is granted exactly once per source via the `xp_events` ledger with `UNIQUE(user_id, source_type, source_id)`. Lesson +25 XP on first completion only; quiz +50 XP on first pass only; badge XP likewise. UI labels/banners say when XP was already earned. |
| 2 | First registered user silently becomes admin | Admin bootstrap is opt-in: the first user becomes `admin` **only** when `ALLOW_FIRST_ADMIN=1` is set in the environment. Default off — the first user is a student. Set it for the first registration, then turn it off. |
| 3 | Session-based login rate limiting (cookie reset) | Server-side `login_attempts` table keyed by IP + email: 5 failures in 5 minutes blocks further attempts; success clears failures; rows pruned after a day. Session limiter remains only as a fallback if the migration has not been applied. Unknown emails verify against a dummy hash to avoid timing-based account enumeration. |
| 4 | `GET /logout` without CSRF | GET route removed. Logout is POST-only with CSRF token (the nav already used a POST form). |
| 5 | Client-supplied `course_id`; unchecked lesson ids | `course_id` is derived server-side from the lesson row; progress/bookmark/note endpoints return 404 for nonexistent or unpublished lessons. |
| 6 | `/api/search` lesson alias bug | Controller now reads `lesson_slug` / `lesson_title`, matching the query aliases. |
| 7 | Config precedence (`.env` over environment, `"0"` ignored) | Real environment variables win over `.env`, which wins over defaults; `"0"`/`""` are respected (null-coalescing only). |
| 8 | Sandbox `postMessage('*')`, unchecked listener | Bridge scripts post to the parent's exact origin; the parent listener accepts messages only from the lesson/playground iframe `contentWindow` (sandboxed srcdoc has an opaque origin, so source identity is the check) and validates the payload shape. |
| 9 | `</script>` breakout in JS preview | Learner JS/CSS is escaped (`<\/script>`, `<\/style>`) before embedding in the preview document. |
| 10 | CSP `'unsafe-inline'` | Added `frame-ancestors 'self'` (with existing `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`). `'unsafe-inline'` is retained deliberately: templates use inline style attributes and the sandbox runs learner code as inline scripts inside a srcdoc iframe that inherits this policy — removing it would break the sandbox. Extract inline styles and move the sandbox to a separate origin before tightening further. |
| — | Raw `explanation_html` (stored XSS if authoring widens) | Allowlist sanitizer (`Security::sanitizeHtml`) applied on render and on admin save: formatting tags kept; scripts/styles/iframes/forms, event handlers, `style` attributes and `javascript:`/`data:`/`vbscript:` URLs stripped; links get `rel="noopener noreferrer"`. No DOM extension required. |
| — | Doc inaccuracies | `PASSWORD_DEFAULT` (not `PASSWORD_BCRYPT`), real table/controller/view names, first-admin env gate — corrected in README, `security_review.md`, `database_schema.md`, `architecture.md`. |

## Gamification added in the same phase

- Levels from cumulative XP thresholds (`GamificationService::LEVEL_THRESHOLDS`),
  level progress bar, daily XP goal (10–100, default 50) and streak
  (current + longest) on the dashboard; streak updates on lesson/quiz completion.
- `/leaderboard`: top 50 by XP, privacy-safe (first name + last initial, no emails).
- Badges via existing `achievements` tables: first lesson, quiz champion,
  7-day streak, 500 XP, polyglot explorer.
- Migration: `database/migrations/001_gamification.sql` for existing installs;
  `database/schema.sql` already includes everything for fresh installs.

## Still open / roadmap

- CSP `'unsafe-inline'` removal (needs inline-style extraction + sandbox origin split).
- Real execution for Python/Java/C#/SQL/Rust (currently simulated output; HTML/CSS/JS run live).
- Content breadth (7 courses / 14 lessons today), Arabic RTL UI, CI.
