# Database Schema Overview

Normalized InnoDB schema (`utf8mb4_unicode_ci`) with 12 tables:
- `users`: User accounts, bcrypt password hashes, roles (`student`, `instructor`, `admin`), account status, XP, and skill metadata.
- `categories`: Course categories (`Web & Frontend`, `Backend & Systems`, `Data & Databases`).
- `courses`: Programming courses with unique slugs, difficulty levels, accent colors, and publish status.
- `lessons`: Ordered lessons per course with explanations, starter code, language mode, and expected output.
- `lesson_completions`: Tracks which lessons each user has completed.
- `bookmarks`: Saved lessons per user.
- `lesson_notes`: Per-user, per-lesson personal study notes.
- `quizzes`, `quiz_questions`, `quiz_options`, `quiz_attempts`: Quiz definitions, questions (`multiple_choice`, `code_output`, `true_false`), options, and graded attempt records.
- `achievements`, `user_achievements`, `certificates`: Gamification badges and verifiable course completion certificates.
