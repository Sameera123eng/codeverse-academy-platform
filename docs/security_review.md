# Security Review & Hardening Summary

1. **SQL Injection Prevention**: Every database read and write uses parameterized PDO prepared statements (`prepare()` + `execute()`), with `ATTR_EMULATE_PREPARES = false`.
2. **Cross-Site Scripting (XSS) Prevention**: All dynamic template output passes through `Security::e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`). Dynamic HTML is only rendered inside sandboxed iframes (`sandbox="allow-scripts"`).
3. **Cross-Site Request Forgery (CSRF) Protection**: Every state-changing form and AJAX action requires a per-session CSRF token validated via `hash_equals()`.
4. **Authentication & Session Hygiene**: Passwords use `password_hash(..., PASSWORD_BCRYPT)` and `password_verify()`. Session cookies enforce `cookie_httponly = 1`, `cookie_samesite = Lax`, and session ID regeneration on login.
5. **Authorization (RBAC)**: Administrative routes and actions enforce explicit role checks (`$user['role'] === 'admin'`) on the server before querying or mutating data.
6. **File & Path Safety**: Route parameters and slugs are strictly validated against expected character patterns before database lookup.
