# Database Schema Overview

Normalized InnoDB schema (`utf8mb4_unicode_ci`), 19 tables. Fresh installs:
`database/schema.sql` + `database/seed.sql`. Existing installs: apply
`database/migrations/001_gamification.sql` once.

- `users`: accounts, `PASSWORD_DEFAULT` password hashes, roles (`student`, `instructor`, `admin`), status.
- `user_profiles`: bio, skill level, XP, streak (`streak_days`, `longest_streak`, `last_activity_date`), daily XP goal and XP earned today (`daily_xp_goal`, `xp_today`, `xp_today_date`).
- `categories`, `learning_paths`: catalog grouping and guided paths.
- `courses`, `lessons`: catalog content; lessons carry `explanation_html` (sanitized on save/render), starter code and expected output.
- `quizzes`, `quiz_questions`, `quiz_options`, `quiz_attempts`: assessments and graded attempts.
- `user_progress`, `bookmarks`, `user_notes`: per-user lesson completion, bookmarks and notes.
- `xp_events`: XP ledger; `UNIQUE(user_id, source_type, source_id)` makes XP grant-once.
- `login_attempts`: server-side login rate limiting keyed by IP + email.
- `achievements`, `user_achievements`, `certificates`: badges and verifiable course certificates.
- `settings`: site key/value settings.
