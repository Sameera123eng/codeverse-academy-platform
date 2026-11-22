<?php
declare(strict_types=1);

/**
 * Course, Lesson, Quiz & Progress Data Access Layer
 * Includes resilient fallback catalog if database tables are not yet imported.
 */
final class CourseRepository
{
    public static function getAllCourses(?string $categorySlug = null, ?string $difficulty = null, ?string $search = null): array
    {
        try {
            $pdo = Database::getInstance();
            $sql = 'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                           (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lesson_count
                    FROM courses c
                    LEFT JOIN categories cat ON cat.id = c.category_id
                    WHERE c.is_published = 1';
            $params = [];

            if ($categorySlug !== null && $categorySlug !== '') {
                $sql .= ' AND cat.slug = :cat';
                $params['cat'] = $categorySlug;
            }
            if ($difficulty !== null && in_array($difficulty, ['beginner', 'intermediate', 'advanced'], true)) {
                $sql .= ' AND c.difficulty = :diff';
                $params['diff'] = $difficulty;
            }
            if ($search !== null && trim($search) !== '') {
                $sql .= ' AND (c.title LIKE :q1 OR c.subtitle LIKE :q2 OR c.description LIKE :q3)';
                $term = '%' . trim($search) . '%';
                $params['q1'] = $term;
                $params['q2'] = $term;
                $params['q3'] = $term;
            }
            $sql .= ' ORDER BY c.sort_order ASC, c.id ASC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Throwable) {
            return self::fallbackCourses($search, $difficulty);
        }
    }

    public static function getCategories(): array
    {
        try {
            $pdo = Database::getInstance();
            return $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
        } catch (Throwable) {
            return [
                ['id' => 1, 'slug' => 'web-development', 'name' => 'Web Development'],
                ['id' => 2, 'slug' => 'general-programming', 'name' => 'General & Enterprise Languages'],
                ['id' => 3, 'slug' => 'systems-programming', 'name' => 'Systems & Performance'],
                ['id' => 4, 'slug' => 'databases', 'name' => 'Databases & Data Querying'],
            ];
        }
    }

    public static function getLearningPaths(): array
    {
        try {
            $pdo = Database::getInstance();
            $paths = $pdo->query('SELECT * FROM learning_paths WHERE is_published = 1 ORDER BY id ASC')->fetchAll();
            foreach ($paths as &$path) {
                $stmt = $pdo->prepare('SELECT id, slug, title, icon_badge, accent_color, difficulty FROM courses WHERE path_id = :pid AND is_published = 1 ORDER BY sort_order ASC');
                $stmt->execute(['pid' => $path['id']]);
                $path['courses'] = $stmt->fetchAll();
            }
            return $paths;
        } catch (Throwable) {
            return [];
        }
    }

    public static function getCourseBySlug(string $slug): ?array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT c.*, cat.name AS category_name
                 FROM courses c
                 LEFT JOIN categories cat ON cat.id = c.category_id
                 WHERE c.slug = :slug AND c.is_published = 1 LIMIT 1'
            );
            $stmt->execute(['slug' => $slug]);
            $course = $stmt->fetch();
            if (!$course) {
                return null;
            }

            $lStmt = $pdo->prepare('SELECT * FROM lessons WHERE course_id = :cid AND is_published = 1 ORDER BY lesson_order ASC');
            $lStmt->execute(['cid' => $course['id']]);
            $course['lessons'] = $lStmt->fetchAll();

            $qStmt = $pdo->prepare('SELECT * FROM quizzes WHERE course_id = :cid AND is_published = 1 ORDER BY id ASC');
            $qStmt->execute(['cid' => $course['id']]);
            $course['quizzes'] = $qStmt->fetchAll();

            return $course;
        } catch (Throwable) {
            foreach (self::fallbackCourses() as $fc) {
                if ($fc['slug'] === $slug) {
                    $fc['lessons'] = self::fallbackLessons($slug);
                    $fc['quizzes'] = [];
                    return $fc;
                }
            }
            return null;
        }
    }

    public static function getLesson(string $courseSlug, string $lessonSlug): ?array
    {
        $course = self::getCourseBySlug($courseSlug);
        if (!$course) {
            return null;
        }
        $lessons = $course['lessons'] ?? [];
        foreach ($lessons as $idx => $lesson) {
            if ($lesson['slug'] === $lessonSlug) {
                return [
                    'course'   => $course,
                    'lesson'   => $lesson,
                    'prev'     => $lessons[$idx - 1] ?? null,
                    'next'     => $lessons[$idx + 1] ?? null,
                    'all'      => $lessons,
                ];
            }
        }
        return null;
    }

    public static function searchLessons(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return [];
        }
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT l.slug AS lesson_slug, l.title AS lesson_title, l.summary, l.duration_minutes,
                        c.slug AS course_slug, c.title AS course_title, c.icon_badge, c.accent_color
                 FROM lessons l
                 INNER JOIN courses c ON c.id = l.course_id
                 WHERE l.is_published = 1 AND c.is_published = 1
                   AND (l.title LIKE :q1 OR l.summary LIKE :q2 OR l.explanation_html LIKE :q3)
                 ORDER BY c.sort_order ASC, l.lesson_order ASC
                 LIMIT 25'
            );
            $like = '%' . $q . '%';
            $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);
            return $stmt->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public static function getQuizWithQuestions(int $quizId): ?array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT q.*, c.title AS course_title, c.slug AS course_slug
                 FROM quizzes q
                 INNER JOIN courses c ON c.id = q.course_id
                 WHERE q.id = :id AND q.is_published = 1 LIMIT 1'
            );
            $stmt->execute(['id' => $quizId]);
            $quiz = $stmt->fetch();
            if (!$quiz) {
                return null;
            }

            $qStmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id = :qid ORDER BY sort_order ASC');
            $qStmt->execute(['qid' => $quizId]);
            $questions = $qStmt->fetchAll();

            $optStmt = $pdo->prepare('SELECT id, question_id, option_text, is_correct FROM quiz_options WHERE question_id = :qsid ORDER BY id ASC');
            foreach ($questions as &$question) {
                $optStmt->execute(['qsid' => $question['id']]);
                $question['options'] = $optStmt->fetchAll();
            }
            $quiz['questions'] = $questions;
            return $quiz;
        } catch (Throwable) {
            return null;
        }
    }

    public static function getUserDashboardData(int $userId): array
    {
        try {
            $pdo = Database::getInstance();

            $completedStmt = $pdo->prepare('SELECT lesson_id, course_id FROM user_progress WHERE user_id = :uid AND status = "completed"');
            $completedStmt->execute(['uid' => $userId]);
            $completedRows = $completedStmt->fetchAll();
            $completedLessonIds = array_column($completedRows, 'lesson_id');

            $courses = self::getAllCourses();
            foreach ($courses as &$c) {
                $total = (int)($c['lesson_count'] ?? 0);
                $done = count(array_filter($completedRows, fn($r) => (int)$r['course_id'] === (int)$c['id']));
                $c['completed_count'] = $done;
                $c['percent'] = $total > 0 ? (int)round(($done / $total) * 100) : 0;
            }

            $bmStmt = $pdo->prepare(
                'SELECT b.created_at, l.slug AS lesson_slug, l.title AS lesson_title, c.slug AS course_slug, c.title AS course_title
                 FROM bookmarks b
                 INNER JOIN lessons l ON l.id = b.lesson_id
                 INNER JOIN courses c ON c.id = l.course_id
                 WHERE b.user_id = :uid ORDER BY b.created_at DESC'
            );
            $bmStmt->execute(['uid' => $userId]);

            $attStmt = $pdo->prepare(
                'SELECT a.*, q.title AS quiz_title, c.title AS course_title
                 FROM quiz_attempts a
                 INNER JOIN quizzes q ON q.id = a.quiz_id
                 INNER JOIN courses c ON c.id = q.course_id
                 WHERE a.user_id = :uid ORDER BY a.completed_at DESC LIMIT 10'
            );
            $attStmt->execute(['uid' => $userId]);

            $achStmt = $pdo->prepare(
                'SELECT a.*, ua.awarded_at
                 FROM user_achievements ua
                 INNER JOIN achievements a ON a.id = ua.achievement_id
                 WHERE ua.user_id = :uid ORDER BY ua.awarded_at DESC'
            );
            $achStmt->execute(['uid' => $userId]);

            $certStmt = $pdo->prepare(
                'SELECT cert.*, c.title AS course_title
                 FROM certificates cert
                 INNER JOIN courses c ON c.id = cert.course_id
                 WHERE cert.user_id = :uid ORDER BY cert.issued_at DESC'
            );
            $certStmt->execute(['uid' => $userId]);

            return [
                'completedLessonIds' => $completedLessonIds,
                'courses'            => $courses,
                'bookmarks'          => $bmStmt->fetchAll(),
                'attempts'           => $attStmt->fetchAll(),
                'achievements'       => $achStmt->fetchAll(),
                'certificates'       => $certStmt->fetchAll(),
            ];
        } catch (Throwable) {
            return [
                'completedLessonIds' => [],
                'courses'            => self::fallbackCourses(),
                'bookmarks'          => [],
                'attempts'           => [],
                'achievements'       => [],
                'certificates'       => [],
            ];
        }
    }

    private static function fallbackCourses(?string $search = null, ?string $difficulty = null): array
    {
        $all = [
            ['id' => 1, 'slug' => 'python', 'title' => 'Master Python', 'subtitle' => 'The Language of Everything', 'description' => 'Build web backends, automate workflows, and analyze data with clean syntax.', 'language_key' => 'python', 'difficulty' => 'beginner', 'accent_color' => '#38bdf8', 'icon_badge' => 'PY', 'lesson_count' => 2, 'category_name' => 'General & Enterprise Languages'],
            ['id' => 2, 'slug' => 'javascript', 'title' => 'Master JavaScript', 'subtitle' => 'The Language of the Web', 'description' => 'Manipulate the DOM, handle events, and write modern ES6+ applications.', 'language_key' => 'javascript', 'difficulty' => 'beginner', 'accent_color' => '#facc15', 'icon_badge' => 'JS', 'lesson_count' => 2, 'category_name' => 'Web Development'],
            ['id' => 3, 'slug' => 'java', 'title' => 'Master Java', 'subtitle' => 'The Language of Versatility', 'description' => 'Master Object-Oriented Programming, JVM internals, and enterprise architecture.', 'language_key' => 'java', 'difficulty' => 'intermediate', 'accent_color' => '#fb923c', 'icon_badge' => 'JAVA', 'lesson_count' => 2, 'category_name' => 'General & Enterprise Languages'],
            ['id' => 4, 'slug' => 'csharp', 'title' => 'Master C#', 'subtitle' => 'The Language of Modern Applications', 'description' => 'Power Windows apps, ASP.NET web services, and Unity games with strong typing.', 'language_key' => 'csharp', 'difficulty' => 'intermediate', 'accent_color' => '#a855f7', 'icon_badge' => 'C#', 'lesson_count' => 2, 'category_name' => 'General & Enterprise Languages'],
            ['id' => 5, 'slug' => 'sql', 'title' => 'Master SQL', 'subtitle' => 'The Language of Databases', 'description' => 'Design normalized tables, write JOIN queries, and optimize database indexes.', 'language_key' => 'sql', 'difficulty' => 'beginner', 'accent_color' => '#34d399', 'icon_badge' => 'SQL', 'lesson_count' => 2, 'category_name' => 'Databases & Data Querying'],
            ['id' => 6, 'slug' => 'rust', 'title' => 'Master Rust', 'subtitle' => 'Performance & Memory Safety', 'description' => 'Write memory-safe systems software without a garbage collector.', 'language_key' => 'rust', 'difficulty' => 'advanced', 'accent_color' => '#f87171', 'icon_badge' => 'RUST', 'lesson_count' => 2, 'category_name' => 'Systems & Performance'],
            ['id' => 7, 'slug' => 'html-css', 'title' => 'HTML5 & CSS3 Studio', 'subtitle' => 'Structure & Responsive Design', 'description' => 'Craft semantic web pages and responsive dark-mode layouts.', 'language_key' => 'html', 'difficulty' => 'beginner', 'accent_color' => '#22d3ee', 'icon_badge' => 'WEB', 'lesson_count' => 2, 'category_name' => 'Web Development'],
        ];
        return array_values(array_filter($all, function ($c) use ($search, $difficulty) {
            if ($difficulty && $c['difficulty'] !== $difficulty) {
                return false;
            }
            if ($search && stripos($c['title'] . ' ' . $c['description'], $search) === false) {
                return false;
            }
            return true;
        }));
    }

    private static function fallbackLessons(string $courseSlug): array
    {
        return [
            [
                'id' => 101,
                'slug' => 'getting-started',
                'title' => 'Core Syntax & Interactive Example',
                'summary' => 'Hands-on introduction with live code execution.',
                'explanation_html' => '<p>Experiment with the starter code directly in the interactive playground below.</p>',
                'code_language' => $courseSlug === 'javascript' ? 'html' : $courseSlug,
                'starter_code' => "<h1>Hello from {$courseSlug}</h1>
<p>Edit and run this code in the sandbox!</p>",
                'expected_output' => 'Renders interactive output in the preview panel.',
                'challenge_prompt' => 'Customize the greeting message.',
                'lesson_order' => 1,
                'duration_minutes' => 10,
            ]
        ];
    }
}
