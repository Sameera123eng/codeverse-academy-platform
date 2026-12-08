# Contributing to CodeVerse Academy

Thanks for helping improve CodeVerse Academy.

## Ground rules
- Keep the stack: PHP 8.2+ / PDO / MySQL / vanilla JS. No framework rewrite without maintainer approval.
- Never commit secrets, `.env`, real passwords, or seeded demo credentials.
- Every database query uses PDO prepared statements. Every dynamic output is escaped unless it is explicitly trusted, sanitized HTML.
- State-changing requests require CSRF validation. Admin actions require server-side role checks.
- Be honest in docs: simulated output is labelled simulated; planned features go in `docs/ROADMAP.md`, not the feature list.

## Workflow
1. Fork and branch from `main`.
2. Make a focused change; update docs/README when behaviour changes.
3. Test locally with PHP + MySQL/MariaDB: import `database/schema.sql` + `database/seed.sql`, run through home, courses, a lesson, playground, quiz, dashboard, and admin.
4. Open a pull request describing what changed, how you tested it, and screenshots for UI changes.

## Content contributions
New lessons follow the existing seed shape: summary, explanation, starter code, expected output, challenge prompt. Prefer original wording; do not copy tutorial text from other sites.
