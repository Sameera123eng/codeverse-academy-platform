<?php
declare(strict_types=1);

final class HomeController
{
    public static function index(): void
    {
        $courses = CourseRepository::getAllCourses();
        $paths = CourseRepository::getLearningPaths();
        $categories = CourseRepository::getCategories();
        View::render('pages/home', [
            'title'      => 'CodeVerse Academy — Sameera Khaled Altashi Interactive Programming Platform',
            'courses'    => $courses,
            'paths'      => $paths,
            'categories' => $categories,
        ]);
    }

    public static function courses(): void
    {
        $cat = $_GET['category'] ?? null;
        $diff = $_GET['difficulty'] ?? null;
        $q = $_GET['q'] ?? null;
        $courses = CourseRepository::getAllCourses($cat, $diff, $q);
        $categories = CourseRepository::getCategories();
        View::render('pages/courses', [
            'title'          => 'Course Catalog — CodeVerse Academy',
            'courses'        => $courses,
            'categories'     => $categories,
            'activeCategory' => $cat,
            'activeDiff'     => $diff,
            'searchQuery'    => $q,
        ]);
    }

    public static function courseDetail(array $params): void
    {
        $course = CourseRepository::getCourseBySlug($params['slug'] ?? '');
        if (!$course) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Course Not Found']);
            return;
        }
        $completedIds = [];
        $user = AuthService::user();
        if ($user) {
            $dash = CourseRepository::getUserDashboardData((int)$user['id']);
            $completedIds = $dash['completedLessonIds'];
        }
        View::render('pages/course_detail', [
            'title'        => $course['title'] . ' — CodeVerse Academy',
            'course'       => $course,
            'completedIds' => $completedIds,
        ]);
    }

    public static function lesson(array $params): void
    {
        $data = CourseRepository::getLesson($params['course'] ?? '', $params['lesson'] ?? '');
        if (!$data) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Lesson Not Found']);
            return;
        }
        $user = AuthService::user();
        $isCompleted = false;
        $isBookmarked = false;
        $noteText = '';
        $xpAwarded = false;
        if ($user) {
            try {
                $pdo = Database::getInstance();
                $lid = (int)$data['lesson']['id'];
                $uid = (int)$user['id'];

                $s1 = $pdo->prepare('SELECT 1 FROM user_progress WHERE user_id = :u AND lesson_id = :l AND status = "completed"');
                $s1->execute(['u' => $uid, 'l' => $lid]);
                $isCompleted = (bool)$s1->fetchColumn();

                $s2 = $pdo->prepare('SELECT 1 FROM bookmarks WHERE user_id = :u AND lesson_id = :l');
                $s2->execute(['u' => $uid, 'l' => $lid]);
                $isBookmarked = (bool)$s2->fetchColumn();

                $s3 = $pdo->prepare('SELECT note_text FROM user_notes WHERE user_id = :u AND lesson_id = :l');
                $s3->execute(['u' => $uid, 'l' => $lid]);
                $noteText = (string)($s3->fetchColumn() ?: '');
                $xpAwarded = GamificationService::hasAwarded($pdo, $uid, 'lesson', $lid);
            } catch (Throwable) {
            }
        }
        View::render('pages/lesson', [
            'title'        => $data['lesson']['title'] . ' — ' . $data['course']['title'],
            'course'       => $data['course'],
            'lesson'       => $data['lesson'],
            'prevLesson'   => $data['prev'],
            'nextLesson'   => $data['next'],
            'allLessons'   => $data['all'],
            'isCompleted'  => $isCompleted,
            'isBookmarked' => $isBookmarked,
            'noteText'     => $noteText,
            'xpAwarded'    => $xpAwarded,
        ]);
    }

    public static function playground(): void
    {
        View::render('pages/playground', [
            'title' => 'Interactive Code Sandbox — CodeVerse Academy',
        ]);
    }

    public static function glossary(): void
    {
        $terms = [
            ['term' => 'PDO Prepared Statements', 'cat' => 'Security & SQL', 'desc' => 'Database query templates that bind user parameters separately from SQL syntax to eliminate SQL injection.'],
            ['term' => 'Sandboxed Iframe', 'cat' => 'Web Security', 'desc' => 'An isolated browser frame (`sandbox="allow-scripts"`) that executes learner HTML/CSS/JS without access to parent cookies or DOM.'],
            ['term' => 'Ownership & Borrowing', 'cat' => 'Rust', 'desc' => 'Compile-time memory safety rules ensuring every value has a single owner and references cannot outlive data.'],
            ['term' => 'DOM (Document Object Model)', 'cat' => 'JavaScript', 'desc' => 'The live tree representation of an HTML document that JavaScript can query and mutate dynamically.'],
            ['term' => 'CSRF Token', 'cat' => 'Cybersecurity', 'desc' => 'A cryptographically random per-session token validated on state-changing POST requests to prevent forged cross-site submissions.'],
            ['term' => 'JVM (Java Virtual Machine)', 'cat' => 'Java', 'desc' => 'The runtime engine that executes compiled Java bytecode across operating systems.'],
            ['term' => 'List Comprehension', 'cat' => 'Python', 'desc' => 'A concise Python expression `[expr for item in iterable if cond]` for constructing filtered or transformed lists.'],
            ['term' => 'LINQ', 'cat' => 'C#', 'desc' => 'Language Integrated Query in C# allowing declarative filtering and projection over collections.'],
        ];
        // Prefer the seeded glossary_terms table (48 terms, migration 002);
        // fall back to the hardcoded list above if the table is missing
        // (older install) or empty, so the page never breaks.
        try {
            $rows = Database::getInstance()
                ->query('SELECT term, category AS cat, definition AS `desc` FROM glossary_terms ORDER BY sort_order, term')
                ->fetchAll();
            if (is_array($rows) && $rows !== []) {
                $terms = $rows;
            }
        } catch (Throwable) {
            // Table missing / DB unavailable: keep hardcoded fallback.
        }
        View::render('pages/glossary', [
            'title' => 'Programming Glossary & FAQ — CodeVerse Academy',
            'terms' => $terms,
        ]);
    }

    public static function about(): void
    {
        View::render('pages/about', [
            'title' => 'About CodeVerse Academy — Sameera Khaled Altashi',
        ]);
    }

    public static function searchApi(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $lessons = CourseRepository::searchLessons($q);
        $courses = CourseRepository::getAllCourses(null, null, $q);
        $results = [];
        foreach ($courses as $c) {
            $results[] = [
                'title' => $c['title'] ?? '',
                'type'  => 'Course',
                'url'   => View::url('/course/' . ($c['slug'] ?? '')),
            ];
        }
        foreach ($lessons as $l) {
            $cSlug = $l['course_slug'] ?? 'python';
            $lSlug = $l['lesson_slug'] ?? '';
            $results[] = [
                'title' => $l['lesson_title'] ?? '',
                'type'  => 'Lesson',
                'url'   => View::url('/learn/' . $cSlug . '/' . $lSlug),
            ];
        }
        View::json([
            'ok'      => true,
            'results' => $results,
            'courses' => $courses,
            'lessons' => $lessons,
        ]);
    }
}
