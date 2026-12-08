USE `codeverse_db`;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_title', 'CodeVerse Academy — Sameera & Marwa Interactive Learning'),
('site_tagline', 'Unlock the Universe of Code: Interactive Lessons, Live Sandbox & Verified Progress'),
('allow_registration', '1'),
('maintenance_mode', '0');

INSERT INTO `categories` (`id`, `slug`, `name`, `description`, `sort_order`) VALUES
(1, 'web-development', 'Web Development', 'Frontend & full-stack web technologies including HTML, CSS, and JavaScript.', 1),
(2, 'general-programming', 'General & Enterprise Languages', 'Versatile languages for AI, backend systems, desktop, and mobile apps.', 2),
(3, 'systems-programming', 'Systems & Performance', 'Low-level memory-safe programming for high-performance engines and OS tools.', 3),
(4, 'databases', 'Databases & Data Querying', 'Relational database design, SQL querying, indexing, and transactions.', 4);

INSERT INTO `learning_paths` (`id`, `slug`, `title`, `description`, `difficulty`, `estimated_hours`) VALUES
(1, 'full-stack-web-foundations', 'Full-Stack Web Foundations', 'Start from zero with HTML, CSS, and JavaScript to build interactive browser applications.', 'beginner', 18),
(2, 'backend-and-data-engineer', 'Backend & Database Architect', 'Master Python, Java, C#, and SQL to engineer scalable APIs and relational databases.', 'intermediate', 28),
(3, 'modern-systems-developer', 'Modern Systems & Safety Track', 'Learn memory safety, ownership, and zero-cost abstractions with Rust.', 'advanced', 20);

-- Courses preserving all 6 original languages (Python, JavaScript, Java, C#, SQL, Rust) + HTML/CSS
INSERT INTO `courses` (`id`, `category_id`, `path_id`, `slug`, `title`, `subtitle`, `description`, `language_key`, `difficulty`, `accent_color`, `icon_badge`, `sort_order`) VALUES
(1, 2, 2, 'python', 'Master Python', 'The Language of Everything', 'Python is a high-level, interpreted programming language known for its simplicity and versatility. Build web backends, automate workflows, and analyze data with clean, readable syntax.', 'python', 'beginner', '#38bdf8', 'PY', 1),
(2, 1, 1, 'javascript', 'Master JavaScript', 'The Language of the Web', 'JavaScript is the core interactive language of the browser. Manipulate the DOM, handle events, fetch asynchronous APIs, and write modern ES6+ applications.', 'javascript', 'beginner', '#facc15', 'JS', 2),
(3, 2, 2, 'java', 'Master Java', 'The Language of Versatility', 'Follow the Write Once, Run Anywhere principle. Master Object-Oriented Programming, JVM internals, exception handling, and enterprise application design.', 'java', 'intermediate', '#fb923c', 'JAVA', 3),
(4, 2, 2, 'csharp', 'Master C#', 'The Language of Modern Applications', 'Developed by Microsoft, C# powers Windows desktop apps, ASP.NET web services, and Unity games with strong typing and clean OOP hierarchies.', 'csharp', 'intermediate', '#a855f7', 'C#', 4),
(5, 4, 2, 'sql', 'Master SQL', 'The Language of Databases', 'Structured Query Language is the universal standard for relational databases. Design normalized tables, write JOIN queries, enforce constraints, and optimize indexes.', 'sql', 'beginner', '#34d399', 'SQL', 5),
(6, 3, 3, 'rust', 'Master Rust', 'Performance & Memory Safety', 'Rust guarantees memory safety and thread concurrency without a garbage collector through ownership, borrowing, and zero-cost abstractions.', 'rust', 'advanced', '#f87171', 'RUST', 6),
(7, 1, 1, 'html-css', 'HTML5 & CSS3 Studio', 'Structure & Responsive Design', 'Craft semantic web pages and responsive dark-mode layouts using modern HTML5 elements, Flexbox, and CSS Grid.', 'html', 'beginner', '#22d3ee', 'WEB', 7);

-- Lessons (2 comprehensive interactive lessons per course = 14 lessons)
INSERT INTO `lessons` (`id`, `course_id`, `slug`, `title`, `summary`, `explanation_html`, `code_language`, `starter_code`, `expected_output`, `challenge_prompt`, `lesson_order`, `duration_minutes`) VALUES
(1, 1, 'python-functions-and-fstrings', 'Functions & Formatted Strings in Python',
'Learn how to define clean Python functions with proper indentation and return formatted strings.',
'<p>Python relies on <strong>indentation</strong> (4 spaces) to define code blocks instead of curly braces. Functions are declared using the <code>def</code> keyword.</p><ul><li>Use <code>def function_name(param):</code> to declare a function.</li><li>Use <code>f"Hello, {name}!"</code> (f-strings) for fast, readable string interpolation.</li></ul>',
'python',
'def greet(name):
    return f"Hello, {name}! Welcome to CodeVerse."

message = greet("World")
print(message)',
'Hello, World! Welcome to CodeVerse.',
'Modify the greet function to accept a second parameter `language` and return "Hello, <name>! Let us code in <language>."',
1, 10),

(2, 1, 'python-lists-and-comprehensions', 'Lists & List Comprehensions',
'Store collections of data and transform them concisely using Python list comprehensions.',
'<p>Lists are ordered, mutable collections in Python. List comprehensions let you build transformed lists in a single expressive line.</p>',
'python',
'numbers = [1, 2, 3, 4, 5]
squares = [n ** 2 for n in numbers if n % 2 == 1]
print("Odd squares:", squares)',
'Odd squares: [1, 9, 25]',
'Create a list comprehension that doubles every number greater than 2 in `numbers`.',
2, 12),

(3, 2, 'js-dom-and-events', 'DOM Manipulation & Interactive Events',
'Select HTML elements and respond to user clicks dynamically in the browser sandbox.',
'<p>JavaScript interacts with web pages through the <strong>Document Object Model (DOM)</strong>. Using <code>document.querySelector()</code> and <code>addEventListener()</code>, you can update content immediately without reloading the page.</p>',
'html',
'<div style="font-family:sans-serif;padding:16px;background:#0f172a;color:#e2e8f0;border-radius:8px;">
  <h3 id="greeting">Hello, JavaScript!</h3>
  <button id="btn" style="padding:8px 16px;background:#38bdf8;border:none;border-radius:6px;cursor:pointer;">Click Me</button>
</div>
<script>
  document.getElementById("btn").addEventListener("click", () => {
    document.getElementById("greeting").textContent = "Interactive DOM Updated!";
  });
</script>',
'Renders a dark card with a button that updates the heading text on click.',
'Add a click counter that shows how many times the button was clicked.',
1, 10),

(4, 2, 'js-es6-arrays-fetch', 'Modern ES6+ Array Methods',
'Filter, map, and reduce data cleanly using arrow functions and ES6+ syntax.',
'<p>Modern JavaScript provides immutable array helpers like <code>.map()</code> and <code>.filter()</code> that make data pipelines predictable and easy to debug.</p>',
'html',
'<pre id="out" style="color:#38bdf8;font-family:monospace;"></pre>
<script>
  const scores = [65, 88, 92, 74, 99];
  const honors = scores.filter(s => s >= 85).map(s => `Score: ${s}%`);
  document.getElementById("out").textContent = honors.join("\n");
</script>',
'Score: 88%
Score: 92%
Score: 99%',
'Calculate the average of all scores using `.reduce()` and display it below the honors list.',
2, 14),

(5, 3, 'java-classes-and-main', 'Java Classes & Entry Point',
'Understand Java class structure, strong typing, and the main entry method.',
'<p>Every Java application runs inside a <code>class</code> and starts execution from <code>public static void main(String[] args)</code>. Java compiles to bytecode executed by the <strong>JVM</strong>.</p>',
'java',
'public class HelloWorld {
    public static void main(String[] args) {
        String platform = "CodeVerse Java";
        System.out.println("Hello from " + platform + "!");
    }
}',
'Hello from CodeVerse Java!',
'Add a helper static method `int add(int a, int b)` and print the sum of 15 and 27.',
1, 12),

(6, 3, 'java-oop-encapsulation', 'Encapsulation & Constructors in Java',
'Protect object state with private fields, constructors, and public getters.',
'<p>Encapsulation bundles data and methods together while restricting direct access to internal fields using the <code>private</code> modifier.</p>',
'java',
'class Student {
    private final String name;
    public Student(String name) { this.name = name; }
    public String getName() { return name; }
}
public class Main {
    public static void main(String[] args) {
        Student s = new Student("Sameera");
        System.out.println("Student: " + s.getName());
    }
}',
'Student: Sameera',
'Add a `double gpa` field to `Student` and print both name and GPA.',
2, 15),

(7, 4, 'csharp-greeter-class', 'C# Classes & String Interpolation',
'Build clean object-oriented methods in C# using interpolated strings.',
'<p>C# uses namespaces, PascalCase method naming, and <code>$"..."</code> string interpolation to produce concise, type-safe code.</p>',
'csharp',
'using System;

public class Greeter {
    public string SayHello(string name) => $"Hello, {name}!";

    public static void Main() {
        var greeter = new Greeter();
        Console.WriteLine(greeter.SayHello("World"));
    }
}',
'Hello, World!',
'Add a `SayGoodbye(string name)` expression-bodied method and call it from `Main`.',
1, 10),

(8, 4, 'csharp-linq-collections', 'Collections & LINQ Queries in C#',
'Query in-memory lists expressively with C# LINQ.',
'<p>Language Integrated Query (LINQ) brings SQL-like filtering and projection directly into C# collections.</p>',
'csharp',
'using System;
using System.Linq;
using System.Collections.Generic;

public class Program {
    public static void Main() {
        var langs = new List<string> { "C#", "Python", "Rust", "SQL" };
        var shortNames = langs.Where(l => l.Length <= 4);
        Console.WriteLine(string.Join(", ", shortNames));
    }
}',
'C#, Rust, SQL',
'Order the filtered languages alphabetically using `.OrderBy(l => l)`.',
2, 14),

(9, 5, 'sql-create-and-select', 'Creating Tables & Querying Data',
'Define relational tables with primary keys and retrieve records using SELECT.',
'<p>Notice the exact spelling of <code>CREATE TABLE</code> and balanced parentheses. Always define a <code>PRIMARY KEY</code> to uniquely identify each row.</p>',
'sql',
'CREATE TABLE students (
    id INT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    age INT CHECK (age >= 16)
);

INSERT INTO students (id, name, age) VALUES (1, ''Sameera'', 22), (2, ''Marwa'', 21);
SELECT id, name, age FROM students WHERE age >= 21;',
'id | name    | age
1  | Sameera | 22
2  | Marwa   | 21',
'Write an SQL query to count total students using `COUNT(*)`.',
1, 12),

(10, 5, 'sql-joins-and-indexes', 'INNER JOIN & Query Indexing',
'Combine normalized tables with JOINs and speed up lookups with indexes.',
'<p>Relational databases avoid data duplication by splitting entities across tables and linking them with <code>FOREIGN KEY</code> relationships.</p>',
'sql',
'CREATE INDEX idx_students_name ON students(name);
SELECT s.name, c.title
FROM students s
INNER JOIN enrollments e ON s.id = e.student_id
INNER JOIN courses c ON c.id = e.course_id;',
'Returns joined rows pairing student names with enrolled course titles.',
'Convert the INNER JOIN into a LEFT JOIN to include students with zero enrollments.',
2, 15),

(11, 6, 'rust-ownership-basics', 'Rust Variables, Mutability & Ownership',
'Understand immutable-by-default bindings and Rust ownership rules.',
'<p>In Rust, variables are <strong>immutable by default</strong>. Use <code>let mut</code> when mutation is intentional, preventing accidental data races at compile time.</p>',
'rust',
'fn main() {
    let language = "Rust";
    let mut version = 1;
    version += 1;
    println!("Mastering {} v{}", language, version);
}',
'Mastering Rust v2',
'Create a helper function `fn greet(target: &str)` that borrows a string slice and prints it.',
1, 14),

(12, 6, 'rust-pattern-matching', 'Enums & Pattern Matching with match',
'Handle every possible state exhaustively using Rust match expressions.',
'<p>Rust <code>match</code> expressions force you to handle all possible variants of an <code>enum</code> or <code>Option&lt;T&gt;</code>, eliminating null pointer bugs.</p>',
'rust',
'enum Status { Ready, Running, Complete }

fn describe(s: Status) -> &''static str {
    match s {
        Status::Ready => "Waiting to start",
        Status::Running => "Executing safely",
        Status::Complete => "Finished with zero leaks",
    }
}

fn main() {
    println!("{}", describe(Status::Complete));
}',
'Finished with zero leaks',
'Add a `Failed` variant to `Status` and handle it inside `describe`.',
2, 16),

(13, 7, 'html5-semantic-layout', 'Semantic HTML5 Structure',
'Replace deprecated tags like <center> and <marquee> with accessible semantic HTML5.',
'<p>Modern HTML5 uses meaningful tags such as <code>&lt;header&gt;</code>, <code>&lt;nav&gt;</code>, <code>&lt;main&gt;</code>, <code>&lt;section&gt;</code>, and <code>&lt;footer&gt;</code> so browsers and screen readers understand your page hierarchy.</p>',
'html',
'<article style="background:#111827;color:#f8fafc;padding:20px;border-radius:12px;font-family:sans-serif;">
  <header>
    <h2>Semantic Card Component</h2>
  </header>
  <p>Clean, accessible HTML5 improves SEO and maintainability.</p>
</article>',
'Renders a styled semantic article card inside the live preview.',
'Add a `<footer>` inside the `<article>` with a publish date.',
1, 8),

(14, 7, 'css-grid-responsive', 'Responsive CSS Grid Cards',
'Build adaptive multi-column grids using auto-fit and minmax().',
'<p>CSS Grid lets you create responsive layouts without media-query clutter using <code>grid-template-columns: repeat(auto-fit, minmax(180px, 1fr))</code>.</p>',
'html',
'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;font-family:sans-serif;">
  <div style="background:#1e293b;color:#38bdf8;padding:16px;border-radius:8px;text-align:center;">Python</div>
  <div style="background:#1e293b;color:#facc15;padding:16px;border-radius:8px;text-align:center;">JavaScript</div>
  <div style="background:#1e293b;color:#34d399;padding:16px;border-radius:8px;text-align:center;">SQL</div>
</div>',
'Displays a responsive 3-card grid that wraps automatically on small viewports.',
'Add a fourth card for Rust with a `#f87171` accent color.',
2, 10);

-- Quizzes & Questions
INSERT INTO `quizzes` (`id`, `course_id`, `lesson_id`, `title`, `description`, `difficulty`, `pass_percentage`) VALUES
(1, 1, 1, 'Python Fundamentals Assessment', 'Test your knowledge of Python syntax, indentation, and f-strings.', 'beginner', 70),
(2, 2, 3, 'JavaScript & DOM Mastery Quiz', 'Verify your understanding of ES6+, DOM events, and array methods.', 'beginner', 70),
(3, 5, 9, 'SQL & Relational Databases Quiz', 'Check your command of DDL, SELECT queries, JOINs, and indexes.', 'beginner', 70),
(4, 6, 11, 'Rust Ownership & Safety Quiz', 'Challenge yourself on Rust mutability, borrowing, and match expressions.', 'advanced', 70);

INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question_type`, `question_text`, `code_snippet`, `explanation`, `sort_order`) VALUES
(1, 1, 'multiple_choice', 'How does Python define code blocks inside functions and loops?', NULL, 'Python uses consistent indentation (typically 4 spaces) rather than curly braces.', 1),
(2, 1, 'code', 'What will the following Python snippet output?', 'nums = [2, 4, 6]
print([x // 2 for x in nums])', 'Integer division // divides each element by 2, producing [1, 2, 3].', 2),
(3, 1, 'true_false', 'True or False: Python f-strings require calling .format() at the end of the string.', NULL, 'False. Prefixing a string with f allows direct expression embedding inside { }.', 3),

(4, 2, 'multiple_choice', 'Which method attaches an event handler without overwriting existing listeners?', NULL, 'addEventListener() allows multiple handlers to coexist on the same element.', 1),
(5, 2, 'code', 'What does [10, 25, 40].filter(n => n > 20).length return?', NULL, '25 and 40 are greater than 20, so the filtered array has length 2.', 2),
(6, 2, 'true_false', 'True or False: User HTML/JS in a browser sandbox should run inside a restricted iframe.', NULL, 'True. Sandboxed iframes isolate untrusted scripts from the parent application DOM and cookies.', 3),

(7, 3, 'multiple_choice', 'Which SQL keyword is spelled correctly to define a new database table?', NULL, 'CREATE TABLE is the standard DDL statement (not CREAT TABLE).', 1),
(8, 3, 'multiple_choice', 'Which database feature speeds up SELECT lookups on frequently searched columns?', NULL, 'Indexes create fast lookup structures (such as B-Trees) on indexed columns.', 2),
(9, 3, 'true_false', 'True or False: Prepared statements with PDO protect against SQL injection attacks.', NULL, 'True. Prepared statements separate SQL structure from bound parameter values.', 3),

(10, 4, 'multiple_choice', 'How are variables declared in Rust by default?', NULL, 'Variables in Rust are immutable by default unless declared with `let mut`.', 1),
(11, 4, 'true_false', 'True or False: Rust relies on a runtime garbage collector to free heap memory.', NULL, 'False. Rust enforces deterministic memory cleanup at compile time via ownership.', 2);

INSERT INTO `quiz_options` (`question_id`, `option_text`, `is_correct`) VALUES
(1, 'By indentation (4 spaces)', 1),
(1, 'With begin and end keywords', 0),
(1, 'Using HTML tags', 0),
(2, '[1, 2, 3]', 1),
(2, '[1.0, 2.0, 3.0]', 0),
(2, 'SyntaxError', 0),
(3, 'False', 1),
(3, 'True', 0),

(4, 'element.addEventListener()', 1),
(4, 'element.onclick =', 0),
(4, 'element.listen()', 0),
(5, '2', 1),
(5, '3', 0),
(5, '1', 0),
(6, 'True', 1),
(6, 'False', 0),

(7, 'CREATE TABLE', 1),
(7, 'CREAT TABLE', 0),
(7, 'MAKE TABLE', 0),
(8, 'INDEX', 1),
(8, 'MARQUEE', 0),
(8, 'ZOOM', 0),
(9, 'True', 1),
(9, 'False', 0),

(10, 'Immutable unless marked with mut', 1),
(10, 'Global and mutable', 0),
(10, 'Dynamically typed', 0),
(11, 'False', 1),
(11, 'True', 0);

INSERT INTO `achievements` (`id`, `code`, `title`, `description`, `xp_reward`) VALUES
(1, 'first_lesson', 'First Step in Code', 'Completed your very first interactive programming lesson.', 50),
(2, 'quiz_master', 'Quiz Champion', 'Passed a programming assessment with 70% or higher.', 100),
(3, 'polyglot_explorer', 'Polyglot Explorer', 'Completed lessons across 3 or more programming languages.', 200),
(4, 'streak_7', 'On Fire — 7-Day Streak', 'Learned on 7 consecutive days.', 150),
(5, 'xp_500', 'XP Collector — 500 XP', 'Earned a total of 500 XP.', 100);
