-- CodeVerse Academy — Migration 001: gamification + login rate limiting
-- Apply once to an existing database created from an older schema.sql:
--   mysql -u <user> -p codeverse_db < database/migrations/001_gamification.sql
-- Fresh installs do NOT need this file: database/schema.sql already
-- contains everything below. (MySQL/MariaDB have no ADD COLUMN IF NOT
-- EXISTS in all versions, so run this migration exactly once.)
SET NAMES utf8mb4;

-- Daily goal / streak / XP-today tracking on the learner profile.
ALTER TABLE `user_profiles`
  ADD COLUMN `daily_xp_goal` INT NOT NULL DEFAULT 50,
  ADD COLUMN `last_activity_date` DATE NULL,
  ADD COLUMN `longest_streak` INT NOT NULL DEFAULT 0,
  ADD COLUMN `xp_today` INT NOT NULL DEFAULT 0,
  ADD COLUMN `xp_today_date` DATE NULL;

-- XP ledger: the UNIQUE key is what makes XP grant-once. Un-completing and
-- re-completing a lesson, or re-passing a quiz, inserts nothing the second
-- time, so no XP is granted twice for the same source.
CREATE TABLE IF NOT EXISTS `xp_events` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `source_type` VARCHAR(40) NOT NULL,
  `source_id` INT UNSIGNED NOT NULL,
  `xp_amount` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_xp_once` (`user_id`, `source_type`, `source_id`),
  INDEX `idx_xp_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_xp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Server-side login rate limiting, keyed by IP + email. Clearing cookies
-- no longer resets the counter.
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_login_ip_email_time` (`ip_address`, `email`, `attempted_at`),
  INDEX `idx_login_attempted_at` (`attempted_at`)
) ENGINE=InnoDB;

-- Gamification badges (existing codes keep their seeded rows).
INSERT IGNORE INTO `achievements` (`code`, `title`, `description`, `xp_reward`) VALUES
('first_lesson', 'First Step in Code', 'Completed your very first interactive programming lesson.', 50),
('quiz_master', 'Quiz Champion', 'Passed a programming assessment with 70% or higher.', 100),
('streak_7', 'On Fire — 7-Day Streak', 'Learned on 7 consecutive days.', 150),
('xp_500', 'XP Collector — 500 XP', 'Earned a total of 500 XP.', 100);
