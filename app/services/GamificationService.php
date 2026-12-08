<?php
declare(strict_types=1);

/**
 * Gamification: XP (granted exactly once per source), levels, daily goal,
 * streaks, badges and the privacy-safe leaderboard.
 *
 * XP-once is enforced by the UNIQUE(user_id, source_type, source_id) key on
 * xp_events: un-completing/re-completing a lesson or re-passing a quiz can
 * never grant XP twice. See database/migrations/001_gamification.sql.
 */
final class GamificationService
{
    /** Cumulative XP required to reach each level (index 0 = level 1). */
    public const LEVEL_THRESHOLDS = [
        0, 100, 250, 450, 700, 1000, 1400, 1900, 2500, 3200,
        4000, 5000, 6500, 8500, 11000, 14000, 18000, 23000, 29000, 36000,
    ];

    public const XP_LESSON = 25;
    public const XP_QUIZ_PASS = 50;

    /**
     * Level derived purely from total XP.
     * @return array{level:int,current_threshold:int,next_threshold:?int,
     *               xp_into_level:int,xp_for_next:?int,progress_percent:int}
     */
    public static function levelInfo(int $xp): array
    {
        $xp = max(0, $xp);
        $thresholds = self::LEVEL_THRESHOLDS;
        $level = 1;
        foreach ($thresholds as $i => $required) {
            if ($xp >= $required) {
                $level = $i + 1;
            }
        }
        $current = $thresholds[$level - 1];
        $next = $thresholds[$level] ?? null;
        if ($next === null) {
            return [
                'level' => $level,
                'current_threshold' => $current,
                'next_threshold' => null,
                'xp_into_level' => $xp - $current,
                'xp_for_next' => null,
                'progress_percent' => 100,
            ];
        }
        $span = max(1, $next - $current);
        return [
            'level' => $level,
            'current_threshold' => $current,
            'next_threshold' => $next,
            'xp_into_level' => $xp - $current,
            'xp_for_next' => $next - $xp,
            'progress_percent' => (int)min(100, floor((($xp - $current) / $span) * 100)),
        ];
    }

    /**
     * Grant XP exactly once for (user, sourceType, sourceId).
     * Returns the amount actually granted (0 when already awarded).
     */
    public static function awardXp(PDO $pdo, int $userId, int $amount, string $sourceType, int $sourceId): int
    {
        if ($amount <= 0) {
            return 0;
        }
        self::ensureProfile($pdo, $userId);
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO xp_events (user_id, source_type, source_id, xp_amount)
             VALUES (:u, :t, :s, :xp)'
        );
        $ins->execute(['u' => $userId, 't' => $sourceType, 's' => $sourceId, 'xp' => $amount]);
        if ($ins->rowCount() === 0) {
            return 0; // already awarded for this source — XP farming blocked
        }
        // xp_today resets when the stored date is not today (server date).
        $pdo->prepare(
            'UPDATE user_profiles
             SET xp_points = xp_points + :xp,
                 xp_today = IF(xp_today_date = CURDATE(), xp_today + :xp2, :xp3),
                 xp_today_date = CURDATE()
             WHERE user_id = :u'
        )->execute(['xp' => $amount, 'xp2' => $amount, 'xp3' => $amount, 'u' => $userId]);

        self::evaluateXpBadges($pdo, $userId);
        return $amount;
    }

    public static function hasAwarded(PDO $pdo, int $userId, string $sourceType, int $sourceId): bool
    {
        try {
            $stmt = $pdo->prepare(
                'SELECT 1 FROM xp_events WHERE user_id = :u AND source_type = :t AND source_id = :s LIMIT 1'
            );
            $stmt->execute(['u' => $userId, 't' => $sourceType, 's' => $sourceId]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Record learning activity for today and update the streak.
     * Same day: no change. Yesterday: streak + 1. Older/never: streak = 1.
     * Returns the current streak in days.
     */
    public static function recordActivity(PDO $pdo, int $userId): int
    {
        self::ensureProfile($pdo, $userId);
        $stmt = $pdo->prepare(
            'SELECT streak_days, longest_streak, last_activity_date FROM user_profiles WHERE user_id = :u'
        );
        $stmt->execute(['u' => $userId]);
        $profile = $stmt->fetch() ?: ['streak_days' => 0, 'longest_streak' => 0, 'last_activity_date' => null];

        $today = new DateTimeImmutable('today');
        $last = !empty($profile['last_activity_date'])
            ? DateTimeImmutable::createFromFormat('!Y-m-d', (string)$profile['last_activity_date'])
            : false;
        $streak = (int)$profile['streak_days'];
        if ($last instanceof DateTimeImmutable) {
            $days = (int)$last->diff($today)->format('%a');
            if ($days === 0) {
                return $streak; // already counted today
            }
            $streak = $days === 1 ? $streak + 1 : 1;
        } else {
            $streak = 1;
        }
        $longest = max((int)$profile['longest_streak'], $streak);
        $pdo->prepare(
            'UPDATE user_profiles
             SET streak_days = :s, longest_streak = :l, last_activity_date = CURDATE()
             WHERE user_id = :u'
        )->execute(['s' => $streak, 'l' => $longest, 'u' => $userId]);

        if ($streak >= 7) {
            self::awardBadge($pdo, $userId, 'streak_7');
        }
        return $streak;
    }

    /** Award a badge by code (once); its XP reward also goes through awardXp. */
    public static function awardBadge(PDO $pdo, int $userId, string $code): bool
    {
        $stmt = $pdo->prepare('SELECT id, xp_reward FROM achievements WHERE code = :c LIMIT 1');
        $stmt->execute(['c' => $code]);
        $ach = $stmt->fetch();
        if (!$ach) {
            return false;
        }
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (:u, :a)'
        );
        $ins->execute(['u' => $userId, 'a' => (int)$ach['id']]);
        if ($ins->rowCount() === 0) {
            return false;
        }
        self::awardXp($pdo, $userId, (int)$ach['xp_reward'], 'achievement', (int)$ach['id']);
        return true;
    }

    private static function evaluateXpBadges(PDO $pdo, int $userId): void
    {
        $stmt = $pdo->prepare('SELECT xp_points FROM user_profiles WHERE user_id = :u');
        $stmt->execute(['u' => $userId]);
        if ((int)$stmt->fetchColumn() >= 500) {
            self::awardBadge($pdo, $userId, 'xp_500');
        }
    }

    private static function ensureProfile(PDO $pdo, int $userId): void
    {
        $pdo->prepare('INSERT IGNORE INTO user_profiles (user_id) VALUES (:u)')
            ->execute(['u' => $userId]);
    }

    /** Privacy-safe display name: first name + last initial, never the email. */
    public static function displayName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $parts = array_values(array_filter($parts, static fn($p) => $p !== ''));
        if ($parts === []) {
            return 'Learner';
        }
        if (count($parts) === 1) {
            return $parts[0];
        }
        return $parts[0] . ' ' . mb_strtoupper(mb_substr((string)end($parts), 0, 1)) . '.';
    }

    /**
     * Top learners by XP. Only privacy-safe fields leave this method:
     * display name (first name + initial), XP, level and streak. No emails.
     */
    public static function leaderboard(PDO $pdo, int $limit = 50): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $pdo->prepare(
            'SELECT u.name, p.xp_points, p.streak_days
             FROM users u
             INNER JOIN user_profiles p ON p.user_id = u.id
             WHERE u.status = "active"
             ORDER BY p.xp_points DESC, p.streak_days DESC, u.name ASC
             LIMIT ' . $limit
        );
        $stmt->execute();
        $rows = [];
        foreach ($stmt->fetchAll() as $i => $row) {
            $xp = (int)$row['xp_points'];
            $rows[] = [
                'rank' => $i + 1,
                'display_name' => self::displayName((string)$row['name']),
                'xp_points' => $xp,
                'level' => self::levelInfo($xp)['level'],
                'streak_days' => (int)$row['streak_days'],
            ];
        }
        return $rows;
    }

    /** Daily-goal snapshot for the dashboard (xp_today counts only if dated today). */
    public static function dailyGoal(array $profile): array
    {
        $goal = max(1, (int)($profile['daily_xp_goal'] ?? 50));
        $today = date('Y-m-d');
        $earned = (($profile['xp_today_date'] ?? null) === $today)
            ? (int)($profile['xp_today'] ?? 0)
            : 0;
        return [
            'goal' => $goal,
            'earned_today' => $earned,
            'percent' => (int)min(100, floor(($earned / $goal) * 100)),
            'reached' => $earned >= $goal,
        ];
    }
}
