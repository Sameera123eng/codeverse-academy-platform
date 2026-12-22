-- CodeVerse Academy — Migration 003: Phase 5 instantly graded exercises
-- For EXISTING installs (database created from an older schema.sql + seed):
--   mysql -u <user> -p codeverse_db < database/migrations/003_exercises.sql
-- Fresh installs do NOT need this file: schema.sql + seed.sql already
-- contain the exercise columns and the 12 seeded exercises.
-- Idempotent: each column is added only when information_schema says it
-- is missing, and the exercise UPDATEs set the same values on re-run.
-- Compatibility: this information_schema + prepared-statement pattern
-- works on both MariaDB and MySQL 8. (MariaDB also supports
-- ADD COLUMN IF NOT EXISTS, but MySQL does not, so it is not used here.)
SET NAMES utf8mb4;
USE `codeverse_db`;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons' AND COLUMN_NAME = 'exercise_prompt');
SET @ddl = IF(@col_exists = 0,
    'ALTER TABLE `lessons` ADD COLUMN `exercise_prompt` TEXT NULL AFTER `challenge_prompt`',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons' AND COLUMN_NAME = 'exercise_hint');
SET @ddl = IF(@col_exists = 0,
    'ALTER TABLE `lessons` ADD COLUMN `exercise_hint` TEXT NULL AFTER `exercise_prompt`',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons' AND COLUMN_NAME = 'exercise_solution');
SET @ddl = IF(@col_exists = 0,
    'ALTER TABLE `lessons` ADD COLUMN `exercise_solution` MEDIUMTEXT NULL AFTER `exercise_hint`',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons' AND COLUMN_NAME = 'exercise_expected');
SET @ddl = IF(@col_exists = 0,
    'ALTER TABLE `lessons` ADD COLUMN `exercise_expected` TEXT NULL AFTER `exercise_solution`',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lessons' AND COLUMN_NAME = 'exercise_check_type');
SET @ddl = IF(@col_exists = 0,
    'ALTER TABLE `lessons` ADD COLUMN `exercise_check_type` ENUM(''output'',''contains'',''code_contains'') NOT NULL DEFAULT ''output'' AFTER `exercise_expected`',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- One instantly graded exercise per course (12 total).
UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Build a small page fragment with a heading that says Welcome to CodeVerse and a paragraph under it.',
    l.exercise_hint = 'Use an <h1> element for the heading text, then a <p> element.',
    l.exercise_solution = '<h1>Welcome to CodeVerse</h1>
<p>I am learning HTML.</p>',
    l.exercise_expected = 'Welcome to CodeVerse',
    l.exercise_check_type = 'contains'
WHERE c.slug = 'html' AND l.slug = 'html-document-structure';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Style the .card class so its background is the purple colour #7c3aed.',
    l.exercise_hint = 'Write a .card rule with a background declaration.',
    l.exercise_solution = '.card {
  background: #7c3aed;
  color: #ffffff;
  padding: 16px;
}',
    l.exercise_expected = 'background: #7c3aed',
    l.exercise_check_type = 'code_contains'
WHERE c.slug = 'css' AND l.slug = 'css-selectors-and-colors';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Declare two numbers, 20 and 22, add them, and print exactly: Sum: 42',
    l.exercise_hint = 'Use const for both numbers and console.log with a template string.',
    l.exercise_solution = 'const a = 20;
const b = 22;
console.log(`Sum: ${a + b}`);',
    l.exercise_expected = 'Sum: 42',
    l.exercise_check_type = 'output'
WHERE c.slug = 'javascript' AND l.slug = 'js-variables-and-types';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Store the word CodeVerse in a variable and print exactly: Hello, CodeVerse!',
    l.exercise_hint = 'Variables start with $ and echo prints output; join strings with a dot.',
    l.exercise_solution = '<?php
$name = "CodeVerse";
echo "Hello, " . $name . "!";',
    l.exercise_expected = 'Hello, CodeVerse!',
    l.exercise_check_type = 'output'
WHERE c.slug = 'php' AND l.slug = 'php-syntax-and-variables';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Using the demo database, list student name and course title for everyone enrolled in the SQL course. The result must include the row: Sara | SQL',
    l.exercise_hint = 'Join students, enrollments and courses, then filter WHERE c.title = ''SQL''.',
    l.exercise_solution = 'SELECT s.name, c.title
FROM students s
INNER JOIN enrollments e ON s.id = e.student_id
INNER JOIN courses c ON c.id = e.course_id
WHERE c.title = ''SQL''
ORDER BY s.name;',
    l.exercise_expected = 'Sara | SQL',
    l.exercise_check_type = 'contains'
WHERE c.slug = 'sql' AND l.slug = 'sql-select-where-order';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'A rectangle is 5 wide and 4 high. Store both numbers, multiply them, and print exactly: Area: 20',
    l.exercise_hint = 'Use two variables and an f-string in print().',
    l.exercise_solution = 'width = 5
height = 4
print(f"Area: {width * height}")',
    l.exercise_expected = 'Area: 20',
    l.exercise_check_type = 'output'
WHERE c.slug = 'python' AND l.slug = 'python-variables-and-types';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Print exactly: Hello, Java!  (The public class must be named Main.)',
    l.exercise_hint = 'Use System.out.println inside public static void main.',
    l.exercise_solution = 'public class Main {
    public static void main(String[] args) {
        System.out.println("Hello, Java!");
    }
}',
    l.exercise_expected = 'Hello, Java!',
    l.exercise_check_type = 'output'
WHERE c.slug = 'java' AND l.slug = 'java-classes-and-main';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Print exactly: Hello, C#!',
    l.exercise_hint = 'Use Console.WriteLine inside static void Main, and remember using System;',
    l.exercise_solution = 'using System;

public class Program {
    public static void Main() {
        Console.WriteLine("Hello, C#!");
    }
}',
    l.exercise_expected = 'Hello, C#!',
    l.exercise_check_type = 'output'
WHERE c.slug = 'csharp' AND l.slug = 'csharp-greeter-class';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Print exactly: Hello, Rust!',
    l.exercise_hint = 'Use println! inside fn main().',
    l.exercise_solution = 'fn main() {
    println!("Hello, Rust!");
}',
    l.exercise_expected = 'Hello, Rust!',
    l.exercise_check_type = 'output'
WHERE c.slug = 'rust' AND l.slug = 'rust-ownership-basics';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Write the two commands, in order, that start a new Git repository and then show its status.',
    l.exercise_hint = 'First initialise, then ask Git for the state of the working tree.',
    l.exercise_solution = 'git init
git status',
    l.exercise_expected = 'git init git status',
    l.exercise_check_type = 'code_contains'
WHERE c.slug = 'git' AND l.slug = 'git-init-and-status';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Build a stack (Python list) with 10, 20, 30 pushed in that order, pop once, then print the top and the size on two lines: Top: 20 and Size: 2',
    l.exercise_hint = 'append() pushes, pop() removes the last item, stack[-1] is the top.',
    l.exercise_solution = 'stack = []
stack.append(10)
stack.append(20)
stack.append(30)
stack.pop()
print(f"Top: {stack[-1]}")
print(f"Size: {len(stack)}")',
    l.exercise_expected = 'Top: 20
Size: 2',
    l.exercise_check_type = 'output'
WHERE c.slug = 'data-structures' AND l.slug = 'ds-stacks-and-queues';

UPDATE `lessons` l INNER JOIN `courses` c ON c.id = l.course_id
SET l.exercise_prompt = 'Binary-search for 23 in the sorted list [3, 8, 15, 23, 42, 60] and print exactly: Found at index 3',
    l.exercise_hint = 'Track low/high bounds and compare the middle element each step.',
    l.exercise_solution = 'def binary_search(values, target):
    low, high = 0, len(values) - 1
    while low <= high:
        mid = (low + high) // 2
        if values[mid] == target:
            return mid
        if values[mid] < target:
            low = mid + 1
        else:
            high = mid - 1
    return -1

index = binary_search([3, 8, 15, 23, 42, 60], 23)
print(f"Found at index {index}")',
    l.exercise_expected = 'Found at index 3',
    l.exercise_check_type = 'output'
WHERE c.slug = 'algorithms' AND l.slug = 'algo-linear-and-binary-search';
