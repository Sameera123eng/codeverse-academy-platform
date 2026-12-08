# Phase-1 Audit — CodeVerse Academy

> **Status update (Phase 2):** all 10 issues below are fixed and verified by `tests/smoke.php`; gamification (levels, streaks, daily goal, leaderboard, badges) and screenshots were added. Details: [SECURITY_FIXES.md](SECURITY_FIXES.md). The original audit text is kept below for the record.

Read-only code audit (app not executed in this pass). Findings ordered by severity.

## Claims vs. reality
| Claim | Reality |
|---|---|
| Seeded demo admin/student accounts in README | `database/seed.sql` inserts **no users**. Credentials removed from README. First registered user becomes admin. |
| Execute Python/Java/C#/SQL/Rust in sandbox | `sandbox.js` *simulates* output for non-web languages (pattern-matched print statements). Only HTML/CSS/JS truly run, inside `sandbox="allow-scripts"` iframe. README now says so. |
| `.env.example` referenced | File was missing. Added. |
| DB name in install steps | Schema creates `codeverse_db`; old README said `codeverse_academy`. README corrected. |
| All output escaped (security doc) | Lesson `explanation_html` is output raw. Admin-authored today, but stored-XSS if authoring ever widens. Sanitize on save/render. |
| `PASSWORD_BCRYPT` (security doc) | Code uses `PASSWORD_DEFAULT`. Doc wording fix pending. |

## Security / correctness issues to fix (phase 1b)
1. **XP farming:** un-completing then re-completing a lesson grants +25 XP every cycle; re-passing a quiz grants +50 XP every attempt. Grant XP once (track first completion / first pass).
2. **First-user-admin:** whoever registers first on a fresh deploy owns the site. Documented in README; better: CLI/env-gated admin creation.
3. **Rate limiting is session-based:** clearing cookies resets login attempts. Move counters server-side (DB/cache keyed by IP+email).
4. **GET /logout:** state change without CSRF. Remove GET route; POST only.
5. **Progress integrity:** `course_id` is client-supplied and not checked against the lesson; derive it server-side from the lesson row. Same existence checks for bookmark/note lesson IDs.
6. **Search API bug:** lesson results read `slug`/`title` but the query aliases `lesson_slug`/`lesson_title`, so lesson URLs/titles in `/api/search` are broken.
7. **Config precedence:** `.env` values override real environment variables, and a configured `"0"` falls through to the default. Environment should win; use null-coalescing only.
8. **Sandbox messaging:** `postMessage(..., '*')` and a message listener with no origin/source check. Console spoofing only, but tighten to the iframe's `contentWindow`.
9. **JS interpolation:** user JS is embedded directly into the preview document; a `</script>` sequence breaks out of the script block (still inside the sandboxed iframe). Escape it.
10. **CSP** allows `'unsafe-inline'` scripts/styles — needed by current templates; tighten when inline code is extracted.

## What is genuinely good
PDO prepared statements with emulated prepares off; CSRF on mutations with `hash_equals`; `password_hash`/`password_verify` + rehash; session regeneration on login/register; HttpOnly/SameSite cookies; security headers incl. CSP/HSTS; server-side admin checks; quiz correct answers not rendered to the page; certificate codes from `random_bytes`; fallback catalog when DB is absent.

## Content gap vs. W3Schools
7 courses / 14 lessons / 4 quizzes / 8 glossary terms today. Breadth is the gap, not the engine. See `docs/LEARNING_PATHS.md` and `docs/ROADMAP.md`.

## Not verified in this pass
App boot, page responses, screenshots, `php -l`, DB import — execution was blocked by a security check on the cloned code; needs maintainer approval to run, then phase 1b fixes + screenshots.

*(Resolved in Phase 2 with maintainer approval: app booted on MariaDB + PHP 8.3, pages verified, screenshots captured in `docs/screenshots/`, `php -l` clean, schema/seed/migration imports verified.)*
