<?php
declare(strict_types=1);

final class DashboardController
{
    public static function index(): void
    {
        $user = AuthService::requireAuth();
        $data = CourseRepository::getUserDashboardData((int)$user['id']);
        $xp = (int)($user['xp_points'] ?? 0);
        View::render('pages/dashboard', [
            'title' => 'Student Dashboard — CodeVerse Academy',
            'dash'  => $data,
            'level' => GamificationService::levelInfo($xp),
            'dailyGoal' => GamificationService::dailyGoal($user),
        ]);
    }

    public static function leaderboard(): void
    {
        $rows = [];
        try {
            $rows = GamificationService::leaderboard(Database::getInstance(), 50);
        } catch (Throwable) {
            $rows = [];
        }
        View::render('pages/leaderboard', [
            'title' => 'Leaderboard — CodeVerse Academy',
            'leaders' => $rows,
        ]);
    }

    public static function updateProfile(): void
    {
        $user = AuthService::requireAuth();
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::flash('danger', 'Invalid CSRF token.');
            View::redirect('/dashboard');
        }
        $name = trim($_POST['name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $level = $_POST['skill_level'] ?? 'beginner';
        $pref = trim($_POST['preferred_language'] ?? '');
        $dailyGoal = (int)($_POST['daily_xp_goal'] ?? 50);
        if (!in_array($dailyGoal, [10, 20, 30, 50, 100], true)) {
            $dailyGoal = 50;
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            View::flash('danger', 'Display name must be 2 to 100 characters.');
            View::redirect('/dashboard');
        }
        if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
            $level = 'beginner';
        }

        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE users SET name = :n WHERE id = :id')->execute(['n' => $name, 'id' => $user['id']]);
        $pdo->prepare(
            'INSERT INTO user_profiles (user_id, bio, skill_level, preferred_language, daily_xp_goal)
             VALUES (:uid, :bio, :lvl, :pref, :goal)
             ON DUPLICATE KEY UPDATE bio = VALUES(bio), skill_level = VALUES(skill_level),
                 preferred_language = VALUES(preferred_language), daily_xp_goal = VALUES(daily_xp_goal)'
        )->execute([
            'uid'  => $user['id'],
            'bio'  => mb_substr($bio, 0, 500),
            'lvl'  => $level,
            'pref' => mb_substr($pref, 0, 40),
            'goal' => $dailyGoal,
        ]);

        View::flash('success', 'Profile updated successfully.');
        View::redirect('/dashboard');
    }

    public static function toggleProgress(): void
    {
        $user = AuthService::user();
        if (!$user) {
            View::json(['ok' => false, 'error' => 'Authentication required'], 401);
        }
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        if (!Security::verifyCsrf($input['_csrf'] ?? null)) {
            View::json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }

        $lessonId = (int)($input['lesson_id'] ?? 0);
        $uid = (int)$user['id'];
        $pdo = Database::getInstance();

        // course_id is derived server-side from the lesson row; any
        // client-supplied course_id is ignored.
        $courseId = self::publishedLessonCourseId($pdo, $lessonId);
        if ($courseId === null) {
            View::json(['ok' => false, 'error' => 'Lesson not found'], 404);
        }

        $stmt = $pdo->prepare('SELECT id FROM user_progress WHERE user_id = :u AND lesson_id = :l');
        $stmt->execute(['u' => $uid, 'l' => $lessonId]);

        $xpAwarded = 0;
        if ($stmt->fetch()) {
            $pdo->prepare('DELETE FROM user_progress WHERE user_id = :u AND lesson_id = :l')->execute(['u' => $uid, 'l' => $lessonId]);
            $completed = false;
        } else {
            $pdo->prepare('INSERT INTO user_progress (user_id, course_id, lesson_id, status) VALUES (:u, :c, :l, "completed")')
                ->execute(['u' => $uid, 'c' => $courseId, 'l' => $lessonId]);
            $completed = true;
            // XP is granted exactly once per lesson (xp_events unique key),
            // so un-completing and re-completing cannot farm XP.
            $xpAwarded = GamificationService::awardXp($pdo, $uid, GamificationService::XP_LESSON, 'lesson', $lessonId);
            GamificationService::recordActivity($pdo, $uid);
            self::evaluateAchievementsAndCertificates($pdo, $uid, $courseId);
        }

        View::json([
            'ok' => true,
            'completed' => $completed,
            'xp_awarded' => $xpAwarded,
            'xp_already_awarded' => GamificationService::hasAwarded($pdo, $uid, 'lesson', $lessonId),
        ]);
    }

    /** Course id for a published lesson, or null when it does not exist. */
    private static function publishedLessonCourseId(PDO $pdo, int $lessonId): ?int
    {
        if ($lessonId <= 0) {
            return null;
        }
        $stmt = $pdo->prepare('SELECT course_id FROM lessons WHERE id = :id AND is_published = 1 LIMIT 1');
        $stmt->execute(['id' => $lessonId]);
        $courseId = $stmt->fetchColumn();
        return $courseId === false ? null : (int)$courseId;
    }

    public static function toggleBookmark(): void
    {
        $user = AuthService::user();
        if (!$user) {
            View::json(['ok' => false, 'error' => 'Authentication required'], 401);
        }
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        if (!Security::verifyCsrf($input['_csrf'] ?? null)) {
            View::json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }

        $lessonId = (int)($input['lesson_id'] ?? 0);
        $uid = (int)$user['id'];
        $pdo = Database::getInstance();
        if (self::publishedLessonCourseId($pdo, $lessonId) === null) {
            View::json(['ok' => false, 'error' => 'Lesson not found'], 404);
        }

        $stmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = :u AND lesson_id = :l');
        $stmt->execute(['u' => $uid, 'l' => $lessonId]);
        if ($stmt->fetch()) {
            $pdo->prepare('DELETE FROM bookmarks WHERE user_id = :u AND lesson_id = :l')->execute(['u' => $uid, 'l' => $lessonId]);
            $bookmarked = false;
        } else {
            $pdo->prepare('INSERT INTO bookmarks (user_id, lesson_id) VALUES (:u, :l)')->execute(['u' => $uid, 'l' => $lessonId]);
            $bookmarked = true;
        }
        View::json(['ok' => true, 'bookmarked' => $bookmarked]);
    }

    public static function saveNote(): void
    {
        $user = AuthService::user();
        if (!$user) {
            View::json(['ok' => false, 'error' => 'Authentication required'], 401);
        }
        $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        if (!Security::verifyCsrf($input['_csrf'] ?? null)) {
            View::json(['ok' => false, 'error' => 'Invalid CSRF token'], 403);
        }

        $lessonId = (int)($input['lesson_id'] ?? 0);
        $noteText = mb_substr(trim((string)($input['note_text'] ?? '')), 0, 3000);
        $uid = (int)$user['id'];
        $pdo = Database::getInstance();
        if (self::publishedLessonCourseId($pdo, $lessonId) === null) {
            View::json(['ok' => false, 'error' => 'Lesson not found'], 404);
        }

        $pdo->prepare(
            'INSERT INTO user_notes (user_id, lesson_id, note_text)
             VALUES (:u, :l, :t)
             ON DUPLICATE KEY UPDATE note_text = VALUES(note_text)'
        )->execute(['u' => $uid, 'l' => $lessonId, 't' => $noteText]);

        View::json(['ok' => true]);
    }

    public static function showQuiz(array $params): void
    {
        $quizId = (int)($params['id'] ?? 0);
        $quiz = CourseRepository::getQuizWithQuestions($quizId);
        if (!$quiz) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Quiz Not Found']);
            return;
        }
        View::render('pages/quiz', [
            'title'  => $quiz['title'] . ' — CodeVerse Academy',
            'quiz'   => $quiz,
            'result' => null,
        ]);
    }

    public static function submitQuiz(array $params): void
    {
        $quizId = (int)($params['id'] ?? 0);
        $quiz = CourseRepository::getQuizWithQuestions($quizId);
        if (!$quiz) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Quiz Not Found']);
            return;
        }
        if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            View::flash('danger', 'Security token expired. Please submit the quiz again.');
            View::redirect('/quiz/' . $quizId);
        }

        $answers = $_POST['answers'] ?? [];
        $score = 0;
        $total = count($quiz['questions']);
        $breakdown = [];

        foreach ($quiz['questions'] as $q) {
            $qid = (int)$q['id'];
            $chosenOptId = (int)($answers[$qid] ?? 0);
            $correctOpt = null;
            foreach ($q['options'] as $opt) {
                if ((int)$opt['is_correct'] === 1) {
                    $correctOpt = $opt;
                    break;
                }
            }
            $isCorrect = $correctOpt && $chosenOptId === (int)$correctOpt['id'];
            if ($isCorrect) {
                $score++;
            }
            $breakdown[] = [
                'question'    => $q['question_text'],
                'is_correct'  => $isCorrect,
                'correct_ans' => $correctOpt['option_text'] ?? '',
                'explanation' => $q['explanation'],
            ];
        }

        $pct = $total > 0 ? round(($score / $total) * 100, 2) : 0;
        $passed = $pct >= (int)$quiz['pass_percentage'];

        $user = AuthService::user();
        $xpAwarded = 0;
        if ($user) {
            try {
                $pdo = Database::getInstance();
                $uid = (int)$user['id'];
                $pdo->prepare(
                    'INSERT INTO quiz_attempts (user_id, quiz_id, score, total_questions, percentage, passed)
                     VALUES (:u, :q, :s, :t, :p, :pass)'
                )->execute([
                    'u'    => $uid,
                    'q'    => $quizId,
                    's'    => $score,
                    't'    => $total,
                    'p'    => $pct,
                    'pass' => $passed ? 1 : 0,
                ]);
                if ($passed) {
                    // XP only on the first pass; re-passing grants nothing.
                    $xpAwarded = GamificationService::awardXp($pdo, $uid, GamificationService::XP_QUIZ_PASS, 'quiz', $quizId);
                    GamificationService::recordActivity($pdo, $uid);
                    GamificationService::awardBadge($pdo, $uid, 'quiz_master');
                }
            } catch (Throwable) {
            }
        }

        View::render('pages/quiz', [
            'title'  => 'Results: ' . $quiz['title'],
            'quiz'   => $quiz,
            'result' => [
                'score'     => $score,
                'total'     => $total,
                'percent'   => $pct,
                'passed'    => $passed,
                'xp_awarded' => $xpAwarded,
                'breakdown' => $breakdown,
            ],
        ]);
    }

    public static function verifyCertificate(): void
    {
        $code = trim($_GET['code'] ?? '');
        $cert = null;
        if ($code !== '') {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->prepare(
                    'SELECT cert.*, u.name AS student_name, c.title AS course_title
                     FROM certificates cert
                     INNER JOIN users u ON u.id = cert.user_id
                     INNER JOIN courses c ON c.id = cert.course_id
                     WHERE cert.certificate_code = :code LIMIT 1'
                );
                $stmt->execute(['code' => $code]);
                $cert = $stmt->fetch() ?: null;
            } catch (Throwable) {
            }
        }
        View::render('pages/certificate_verify', [
            'title' => 'Verify Certificate — CodeVerse Academy',
            'code'  => $code,
            'cert'  => $cert,
        ]);
    }

    private static function evaluateAchievementsAndCertificates(PDO $pdo, int $uid, int $courseId): void
    {
        GamificationService::awardBadge($pdo, $uid, 'first_lesson');

        $stmt = $pdo->prepare('SELECT COUNT(DISTINCT course_id) FROM user_progress WHERE user_id = :u AND status = "completed"');
        $stmt->execute(['u' => $uid]);
        $distinctCourses = (int)$stmt->fetchColumn();
        if ($distinctCourses >= 3) {
            GamificationService::awardBadge($pdo, $uid, 'polyglot_explorer');
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = :c AND is_published = 1');
        $stmt->execute(['c' => $courseId]);
        $totalInCourse = (int)$stmt->fetchColumn();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM user_progress WHERE user_id = :u AND course_id = :c AND status = "completed"');
        $stmt->execute(['u' => $uid, 'c' => $courseId]);
        $doneInCourse = (int)$stmt->fetchColumn();
        if ($totalInCourse > 0 && $doneInCourse >= $totalInCourse) {
            $certCode = 'CV-' . strtoupper(bin2hex(random_bytes(5)));
            $stmt = $pdo->prepare('INSERT IGNORE INTO certificates (user_id, course_id, certificate_code) VALUES (:u, :c, :code)');
            $stmt->execute(['u' => $uid, 'c' => $courseId, 'code' => $certCode]);
        }
    }

}
