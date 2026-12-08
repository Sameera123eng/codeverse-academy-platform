# Security Review & Hardening Summary

Verified by `tests/smoke.php` (33 checks) against MariaDB + PHP 8.3.
Fix history: [SECURITY_FIXES.md](SECURITY_FIXES.md).

1. **SQL Injection Prevention**: Database access uses parameterized PDO prepared statements (`prepare()` + `execute()`), with `ATTR_EMULATE_PREPARES = false`.
2. **Cross-Site Scripting (XSS) Prevention**: Dynamic template output passes through `Security::e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`). Lesson `explanation_html` is rendered through the allowlist sanitizer `Security::sanitizeHtml()` (also applied on admin save). Learner HTML/CSS/JS runs only inside sandboxed iframes (`sandbox="allow-scripts"`), with `postMessage` restricted to the parent origin and source-checked on receipt.
3. **Cross-Site Request Forgery (CSRF) Protection**: Every state-changing form and AJAX action — including logout, which is POST-only — requires a per-session CSRF token validated via `hash_equals()`.
4. **Authentication & Session Hygiene**: Passwords use `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`, with rehash-on-login when needed. Session cookies enforce HttpOnly + SameSite=Lax, and the session ID is regenerated on login/register. Login attempts are rate-limited server-side (`login_attempts`, keyed by IP + email; 5 failures / 5 minutes).
5. **Authorization (RBAC)**: Administrative routes enforce server-side role checks. The first user becomes admin only when the operator sets `ALLOW_FIRST_ADMIN=1`; by default the first user is a student.
6. **Progress Integrity**: XP is granted exactly once per lesson/quiz/badge (`xp_events` unique key); `course_id` is derived server-side from the lesson; unknown lesson ids are rejected.
7. **Headers**: CSP (`object-src 'none'`, `base-uri 'self'`, `frame-ancestors 'self'`, `form-action 'self'`; `'unsafe-inline'` retained for inline styles and the srcdoc sandbox — see SECURITY_FIXES.md), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS.
8. **Config**: Real environment variables take precedence over `.env`; a configured `"0"` is respected.
