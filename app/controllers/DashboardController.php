<?php
declare(strict_types=1);

final class DashboardController
{
    public static function index(): void
    {
        $user = AuthService::requireAuth();
        $data = CourseRepository::getUserDashboardData((int)$user['id']);
        View::render('pages/dashboard', [
            'title' => 'Student Dashboard — CodeVerse Academy',
            'dash'  => $data,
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
            'INSERT INTO user_profiles (user_id, bio, skill_level, preferred_language)
             VALUES (:uid, :bio, :lvl, :pref)
             ON DUPLICATE KEY UPDATE bio = VALUES(bio), skill_level = VALUES(skill_level), preferred_language = VALUES(preferred_language)'
        )->execute([
            'uid'  => $user['id'],
            'bio'  => mb_substr($bio, 0, 500),
            'lvl'  => $level,
            'pref' => mb_substr($pref, 0, 40),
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
        $courseId = (int)($input['course_id'] ?? 0);
        $uid = (int)$user['id'];

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id FROM user_progress WHERE user_id = :u AND lesson_id = :l');
        $stmt->execute(['u' => $uid, 'l' => $lessonId]);

        if ($stmt->fetch()) {
            $pdo->prepare('DELETE FROM user_progress WHERE user_id = :u AND lesson_id = :l')->execute(['u' => $uid, 'l' => $lessonId]);
            $completed = false;
        } else {
            $pdo->prepare('INSERT INTO user_progress (user_id, course_id, lesson_id, status) VALUES (:u, :c, :l, "completed")')
                ->execute(['u' => $uid, 'c' => $courseId, 'l' => $lessonId]);
            $pdo->prepare('UPDATE user_profiles SET xp_points = xp_points + 25 WHERE user_id = :u')->execute(['u' => $uid]);
            $completed = true;
            self::evaluateAchievementsAndCertificates($pdo, $uid, $courseId);
        }

        View::json(['ok' => true, 'completed' => $completed]);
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
                    $pdo->prepare('UPDATE user_profiles SET xp_points = xp_points + 50 WHERE user_id = :u')->execute(['u' => $uid]);
                    self::awardAchievement($pdo, $uid, 'quiz_master');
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
        self::awardAchievement($pdo, $uid, 'first_lesson');

        $distinctCourses = (int)$pdo->query("SELECT COUNT(DISTINCT course_id) FROM user_progress WHERE user_id = {$uid} AND status = 'completed'")->fetchColumn();
        if ($distinctCourses >= 3) {
            self::awardAchievement($pdo, $uid, 'polyglot_explorer');
        }

        $totalInCourse = (int)$pdo->query("SELECT COUNT(*) FROM lessons WHERE course_id = {$courseId} AND is_published = 1")->fetchColumn();
        $doneInCourse = (int)$pdo->query("SELECT COUNT(*) FROM user_progress WHERE user_id = {$uid} AND course_id = {$courseId} AND status = 'completed'")->fetchColumn();
        if ($totalInCourse > 0 && $doneInCourse >= $totalInCourse) {
            $certCode = 'CV-' . strtoupper(bin2hex(random_bytes(5)));
            $stmt = $pdo->prepare('INSERT IGNORE INTO certificates (user_id, course_id, certificate_code) VALUES (:u, :c, :code)');
            $stmt->execute(['u' => $uid, 'c' => $courseId, 'code' => $certCode]);
        }
    }

    private static function awardAchievement(PDO $pdo, int $uid, string $code): void
    {
        $stmt = $pdo->prepare('SELECT id, xp_reward FROM achievements WHERE code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        $ach = $stmt->fetch();
        if ($ach) {
            $ins = $pdo->prepare('INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (:u, :a)');
            $ins->execute(['u' => $uid, 'a' => $ach['id']]);
            if ($ins->rowCount() > 0) {
                $pdo->prepare('UPDATE user_profiles SET xp_points = xp_points + :xp WHERE user_id = :u')
                    ->execute(['xp' => (int)$ach['xp_reward'], 'u' => $uid]);
            }
        }
    }
}
