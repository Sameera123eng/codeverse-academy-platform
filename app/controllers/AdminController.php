<?php
declare(strict_types=1);

final class AdminController
{
    public static function index(): void
    {
        AuthService::requireAdmin();
        $pdo = Database::getInstance();

        $stats = [
            'users'       => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'courses'     => (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn(),
            'lessons'     => (int)$pdo->query('SELECT COUNT(*) FROM lessons')->fetchColumn(),
            'completions' => (int)$pdo->query('SELECT COUNT(*) FROM user_progress WHERE status = "completed"')->fetchColumn(),
            'quizzes'     => (int)$pdo->query('SELECT COUNT(*) FROM quiz_attempts')->fetchColumn(),
        ];

        $users = $pdo->query('SELECT id, name, email, role, status, created_at, last_login_at FROM users ORDER BY id DESC LIMIT 50')->fetchAll();
        $courses = $pdo->query(
            'SELECT c.*, cat.name AS category_name,
                    (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
             FROM courses c LEFT JOIN categories cat ON cat.id = c.category_id ORDER BY c.sort_order ASC'
        )->fetchAll();
        $lessons = $pdo->query(
            'SELECT l.id, l.title, l.slug, l.code_language, l.lesson_order, l.is_published, c.title AS course_title, c.slug AS course_slug
             FROM lessons l INNER JOIN courses c ON c.id = l.course_id ORDER BY c.sort_order ASC, l.lesson_order ASC'
        )->fetchAll();
        $categories = CourseRepository::getCategories();

        View::render('pages/admin', [
            'title'      => 'Admin Control Center — CodeVerse Academy',
            'stats'      => $stats,
            'users'      => $users,
            'courses'    => $courses,
            'lessons'    => $lessons,
            'categories' => $categories,
        ]);
    }

    public static function createCourse(): void
    {
        AuthService::requireAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::flash('danger', 'Invalid CSRF token.');
            View::redirect('/admin');
        }

        $title = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $lang = trim($_POST['language_key'] ?? 'python');
        $diff = $_POST['difficulty'] ?? 'beginner';
        $catId = (int)($_POST['category_id'] ?? 1);
        $accent = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['accent_color'] ?? '') ? $_POST['accent_color'] : '#38bdf8';
        $badge = strtoupper(mb_substr(trim($_POST['icon_badge'] ?? 'CODE'), 0, 8));
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));

        if ($title === '' || $slug === '') {
            View::flash('danger', 'Course title is required.');
            View::redirect('/admin');
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO courses (category_id, slug, title, subtitle, description, language_key, difficulty, accent_color, icon_badge, is_published)
             VALUES (:cat, :slug, :title, :sub, :desc, :lang, :diff, :acc, :badge, 1)'
        );
        $stmt->execute([
            'cat'   => $catId,
            'slug'  => $slug . '-' . random_int(10, 99),
            'title' => $title,
            'sub'   => $subtitle ?: 'Interactive Programming Course',
            'desc'  => $desc ?: 'Learn core concepts with hands-on exercises.',
            'lang'  => $lang,
            'diff'  => in_array($diff, ['beginner', 'intermediate', 'advanced'], true) ? $diff : 'beginner',
            'acc'   => $accent,
            'badge' => $badge,
        ]);

        View::flash('success', 'New course created and published.');
        View::redirect('/admin');
    }

    public static function toggleCoursePublish(): void
    {
        AuthService::requireAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::redirect('/admin');
        }
        $cid = (int)($_POST['course_id'] ?? 0);
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE courses SET is_published = 1 - is_published WHERE id = :id')->execute(['id' => $cid]);
        View::flash('success', 'Course visibility updated.');
        View::redirect('/admin');
    }

    public static function createLesson(): void
    {
        AuthService::requireAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::redirect('/admin');
        }
        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $explanation = Security::sanitizeHtml(trim($_POST['explanation_html'] ?? ''));
        $codeLang = trim($_POST['code_language'] ?? 'html');
        $starter = $_POST['starter_code'] ?? '';
        $expected = trim($_POST['expected_output'] ?? '');
        $exercisePrompt = trim($_POST['exercise_prompt'] ?? '');
        $exerciseHint = trim($_POST['exercise_hint'] ?? '');
        $exerciseSolution = $_POST['exercise_solution'] ?? '';
        $exerciseExpected = trim($_POST['exercise_expected'] ?? '');
        $exerciseCheckType = $_POST['exercise_check_type'] ?? 'output';
        if (!in_array($exerciseCheckType, ['output', 'contains', 'code_contains'], true)) {
            $exerciseCheckType = 'output';
        }
        $order = max(1, (int)($_POST['lesson_order'] ?? 1));

        if ($courseId <= 0 || $title === '') {
            View::flash('danger', 'Course and Lesson Title are required.');
            View::redirect('/admin');
        }
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-')) . '-' . random_int(10, 99);

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO lessons (course_id, slug, title, summary, explanation_html, code_language, starter_code, expected_output, exercise_prompt, exercise_hint, exercise_solution, exercise_expected, exercise_check_type, lesson_order, is_published)
             VALUES (:cid, :slug, :title, :sum, :exp, :lang, :code, :out, :exprompt, :exhint, :exsolution, :exexpected, :excheck, :ord, 1)'
        );
        $stmt->execute([
            'cid'   => $courseId,
            'slug'  => $slug,
            'title' => $title,
            'sum'   => $summary ?: $title,
            'exp'   => $explanation ?: '<p>Interactive lesson content.</p>',
            'lang'  => $codeLang,
            'code'  => $starter,
            'out'   => $expected ?: 'Check live preview output.',
            'exprompt' => $exercisePrompt !== '' ? $exercisePrompt : null,
            'exhint' => $exerciseHint !== '' ? $exerciseHint : null,
            'exsolution' => trim($exerciseSolution) !== '' ? $exerciseSolution : null,
            'exexpected' => $exerciseExpected !== '' ? $exerciseExpected : null,
            'excheck' => $exerciseCheckType,
            'ord'   => $order,
        ]);

        View::flash('success', 'Interactive lesson added successfully.');
        View::redirect('/admin');
    }

    public static function updateUserRole(): void
    {
        $admin = AuthService::requireAdmin();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::redirect('/admin');
        }
        $targetId = (int)($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? 'student';
        $status = $_POST['status'] ?? 'active';

        if ($targetId === (int)$admin['id']) {
            View::flash('warning', 'You cannot demote or suspend your own active admin account.');
            View::redirect('/admin');
        }
        if (!in_array($role, ['student', 'instructor', 'admin'], true)) {
            $role = 'student';
        }
        if (!in_array($status, ['active', 'suspended'], true)) {
            $status = 'active';
        }

        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE users SET role = :r, status = :s WHERE id = :id')
            ->execute(['r' => $role, 's' => $status, 'id' => $targetId]);

        View::flash('success', 'User permissions updated.');
        View::redirect('/admin');
    }
}
