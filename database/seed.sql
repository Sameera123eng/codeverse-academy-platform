-- CodeVerse Academy seed data (Phase 4 content expansion).
-- Fresh install: import database/schema.sql first, then this file.
-- Existing install: do NOT re-import this file for the new content;
-- run database/migrations/002_content_expansion.sql instead (idempotent).
-- All statements below use INSERT IGNORE / ON DUPLICATE KEY UPDATE with
-- explicit IDs, so an accidental re-run does not duplicate rows.
-- Curriculum: 12 courses, 66 lessons, 12 quizzes (48 questions),
-- 48 glossary terms, 4 learning paths. Original CodeVerse content.
USE `codeverse_db`;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_title', 'CodeVerse Academy — Sameera & Marwa Interactive Learning'),
('site_tagline', 'Unlock the Universe of Code: Interactive Lessons, Live Sandbox & Verified Progress'),
('allow_registration', '1'),
('maintenance_mode', '0');

INSERT IGNORE INTO `categories` (`id`, `slug`, `name`, `description`, `sort_order`) VALUES
(1, 'web-development', 'Web Development', 'Frontend & full-stack web technologies including HTML, CSS, and JavaScript.', 1),
(2, 'general-programming', 'General & Enterprise Languages', 'Versatile languages for AI, backend systems, desktop, and mobile apps.', 2),
(3, 'systems-programming', 'Systems & Performance', 'Low-level memory-safe programming for high-performance engines and OS tools.', 3),
(4, 'databases', 'Databases & Data Querying', 'Relational database design, SQL querying, indexing, and transactions.', 4),
(5, 'developer-tools', 'Developer Tools', 'Version control and the everyday tooling of professional developers.', 5),
(6, 'computer-science', 'Computer Science Foundations', 'Data structures and algorithms: how programs organise data and scale.', 6);

INSERT IGNORE INTO `learning_paths` (`id`, `slug`, `title`, `description`, `difficulty`, `estimated_hours`) VALUES
(1, 'full-stack-web-foundations', 'Full-Stack Web Foundations', 'Start from zero with HTML, CSS, and JavaScript, then add PHP and MySQL to build complete interactive web applications.', 'beginner', 30),
(2, 'backend-and-data-engineer', 'Backend & Database Architect', 'Master MySQL/SQL, Python, Java, and C# to engineer scalable APIs and relational databases.', 'intermediate', 36),
(3, 'modern-systems-developer', 'Modern Systems & Developer Tools', 'Learn memory safety and ownership with Rust, and professional version control with Git and GitHub.', 'advanced', 24),
(4, 'computer-science-foundations', 'Computer Science Foundations', 'Data structures and algorithms in Python: arrays, hash tables, trees, searching, sorting, recursion, and Big-O.', 'intermediate', 28);

-- Courses: 12 tracks (HTML, CSS, JavaScript, PHP, MySQL/SQL, Python, Java, C#, Rust, Git, Data Structures, Algorithms).
-- Course 7 was the combined 'html-css' studio; it is now the HTML course and CSS is course 8.
INSERT IGNORE INTO `courses` (`id`, `category_id`, `path_id`, `slug`, `title`, `subtitle`, `description`, `language_key`, `difficulty`, `accent_color`, `icon_badge`, `sort_order`) VALUES
(1, 2, 2, 'python', 'Master Python', 'The Language of Everything', 'Python is a high-level, interpreted programming language known for its simplicity and versatility. Build web backends, automate workflows, and analyze data with clean, readable syntax.', 'python', 'beginner', '#38bdf8', 'PY', 6),
(2, 1, 1, 'javascript', 'Master JavaScript', 'The Language of the Web', 'JavaScript is the core interactive language of the browser. Manipulate the DOM, handle events, fetch asynchronous APIs, and write modern ES6+ applications.', 'javascript', 'beginner', '#facc15', 'JS', 3),
(3, 2, 2, 'java', 'Master Java', 'The Language of Versatility', 'Follow the Write Once, Run Anywhere principle. Master Object-Oriented Programming, JVM internals, exception handling, and enterprise application design.', 'java', 'intermediate', '#fb923c', 'JAVA', 7),
(4, 2, 2, 'csharp', 'Master C#', 'The Language of Modern Applications', 'Developed by Microsoft, C# powers Windows desktop apps, ASP.NET web services, and Unity games with strong typing and clean OOP hierarchies.', 'csharp', 'intermediate', '#a855f7', 'C#', 8),
(5, 4, 2, 'sql', 'Master MySQL & SQL', 'The Language of Databases', 'Structured Query Language is the universal standard for relational databases such as MySQL. Design normalized tables, write JOIN queries, enforce constraints, and optimize indexes.', 'sql', 'beginner', '#34d399', 'SQL', 5),
(6, 3, 3, 'rust', 'Master Rust', 'Performance & Memory Safety', 'Rust guarantees memory safety and thread concurrency without a garbage collector through ownership, borrowing, and zero-cost abstractions.', 'rust', 'advanced', '#f87171', 'RUST', 9),
(7, 1, 1, 'html', 'Master HTML', 'Structure of the Web', 'Build semantic, accessible web pages with modern HTML5: document structure, text, links, images, tables, and forms.', 'html', 'beginner', '#f97316', 'HTML', 1),
(8, 1, 1, 'css', 'Master CSS', 'Style & Responsive Layout', 'Style pages with selectors, the box model, Flexbox, and CSS Grid, then adapt layouts responsively with media queries, variables, and transitions.', 'css', 'beginner', '#2563eb', 'CSS', 2),
(9, 1, 1, 'php', 'Master PHP', 'Server-Side Web Development', 'Build dynamic websites with PHP and MySQL: syntax, arrays, forms, sessions, and safe PDO database access with prepared statements.', 'php', 'beginner', '#818cf8', 'PHP', 4),
(10, 5, 3, 'git', 'Master Git & GitHub', 'Version Control for Developers', 'Track changes, branch and merge safely, collaborate through remotes, and undo mistakes with confidence.', 'bash', 'beginner', '#f05033', 'GIT', 10),
(11, 6, 4, 'data-structures', 'Data Structures', 'Organising Data Efficiently', 'Arrays, stacks, queues, linked lists, hash tables, trees, and graphs, with the cost of every operation explained in Python.', 'python', 'intermediate', '#14b8a6', 'DS', 11),
(12, 6, 4, 'algorithms', 'Algorithms', 'Solving Problems at Scale', 'Big-O notation, searching, sorting, recursion, and dynamic programming, implemented and analysed in Python.', 'python', 'intermediate', '#eab308', 'ALGO', 12);

-- Lessons: original 14 lessons (IDs 1-14, orders renumbered into the expanded sequences)
-- plus 52 Phase 4 lessons (IDs 15-66) in the next statement = 66 lessons total.
INSERT IGNORE INTO `lessons` (`id`, `course_id`, `slug`, `title`, `summary`, `explanation_html`, `code_language`, `starter_code`, `expected_output`, `challenge_prompt`, `lesson_order`, `duration_minutes`) VALUES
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
3, 10),

(2, 1, 'python-lists-and-comprehensions', 'Lists & List Comprehensions',
'Store collections of data and transform them concisely using Python list comprehensions.',
'<p>Lists are ordered, mutable collections in Python. List comprehensions let you build transformed lists in a single expressive line.</p>',
'python',
'numbers = [1, 2, 3, 4, 5]
squares = [n ** 2 for n in numbers if n % 2 == 1]
print("Odd squares:", squares)',
'Odd squares: [1, 9, 25]',
'Create a list comprehension that doubles every number greater than 2 in `numbers`.',
4, 12),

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
3, 10),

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
4, 14),

(5, 3, 'java-classes-and-main', 'Java Classes & Entry Point',
'Understand Java class structure, strong typing, and the main entry method.',
'<p>Every Java application runs inside a <code>class</code> and starts execution from <code>public static void main(String[] args)</code>. Java compiles to bytecode executed by the <strong>JVM</strong>.</p>',
'java',
'public class Main {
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
3, 15),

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
3, 14),

(9, 5, 'sql-create-and-select', 'Creating Tables & Querying Data',
'Define relational tables with primary keys and retrieve records using SELECT.',
'<p>Notice the exact spelling of <code>CREATE TABLE</code> and balanced parentheses. Always define a <code>PRIMARY KEY</code> to uniquely identify each row.</p>',
'sql',
'CREATE TABLE students (
    id INT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    age INT CHECK (age >= 16)
);

INSERT IGNORE INTO students (id, name, age) VALUES (1, ''Sameera'', 22), (2, ''Marwa'', 21);
SELECT id, name, age FROM students WHERE age >= 21;',
'id | name    | age
1  | Sameera | 22
2  | Marwa   | 21',
'Write an SQL query to count total students using `COUNT(*)`.',
2, 12),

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
4, 15),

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
3, 16),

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
5, 8),

(14, 8, 'css-grid-responsive', 'Responsive CSS Grid Cards',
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
4, 10);

-- Phase 4 lessons (IDs 15-66): HTML/CSS/JS/PHP/SQL/Python/Java/C#/Rust/Git/Data Structures/Algorithms
INSERT IGNORE INTO `lessons` (`id`, `course_id`, `slug`, `title`, `summary`, `explanation_html`, `code_language`, `starter_code`, `expected_output`, `challenge_prompt`, `lesson_order`, `duration_minutes`) VALUES
(15, 7, 'html-document-structure', 'Anatomy of an HTML Document',
'Build a valid page skeleton with doctype, head metadata, and a body.',
'<p>Every HTML page starts with <code>&lt;!DOCTYPE html&gt;</code>, which tells the browser to use modern standards mode. The <code>&lt;head&gt;</code> holds metadata such as the title and character encoding, while everything visible lives inside <code>&lt;body&gt;</code>.</p><ul><li><code>&lt;meta charset="UTF-8"&gt;</code> makes Arabic and emoji text render correctly.</li><li>The <code>&lt;title&gt;</code> appears in the browser tab and in search results.</li><li>Most elements open and close in pairs, like <code>&lt;p&gt;...&lt;/p&gt;</code>.</li></ul>',
'html',
'<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My First Page</title>
</head>
<body>
  <h1>Hello, CodeVerse!</h1>
  <p>This is my first web page.</p>
</body>
</html>',
'Renders a heading "Hello, CodeVerse!" above a paragraph; the tab title reads "My First Page".',
'Add a second paragraph about yourself and change the title to your name.',
1, 8),
(16, 7, 'html-text-and-links', 'Headings, Paragraphs & Links',
'Structure text with heading levels and connect pages with anchor elements.',
'<p>Headings run from <code>&lt;h1&gt;</code> (most important, use once per page) down to <code>&lt;h6&gt;</code>. A link is an <code>&lt;a&gt;</code> element whose <code>href</code> attribute holds the destination.</p><ul><li>Use <code>&lt;strong&gt;</code> for important text and <code>&lt;em&gt;</code> for emphasis; screen readers announce both.</li><li><code>target="_blank"</code> opens a new tab; pair it with <code>rel="noopener"</code> for safety.</li></ul>',
'html',
'<h1>Learning HTML</h1>
<p>HTML gives a page its <strong>structure</strong>,
while CSS gives it <em>style</em>.</p>
<p>Read more on the
<a href="https://developer.mozilla.org" target="_blank" rel="noopener">MDN Web Docs</a>.</p>',
'Shows a main heading, a paragraph with bold and italic words, and a clickable link.',
'Add an h2 subheading and a mailto: link that opens the visitor email app.',
2, 10),
(17, 7, 'html-images-and-lists', 'Images & Lists',
'Embed accessible images and organise items with ordered and unordered lists.',
'<p>The <code>&lt;img&gt;</code> element is self-closing and needs two attributes: <code>src</code> for the file and <code>alt</code> for a text alternative read aloud when the image cannot load.</p><ul><li><code>&lt;ul&gt;</code> makes a bulleted list; <code>&lt;ol&gt;</code> makes a numbered one.</li><li>Each item is wrapped in <code>&lt;li&gt;</code>; lists can nest inside list items.</li></ul>',
'html',
'<h2>My Study Plan</h2>
<ol>
  <li>HTML basics</li>
  <li>CSS layouts</li>
  <li>JavaScript logic</li>
</ol>
<img src="https://placehold.co/240x120" alt="Placeholder banner for the study plan">',
'Displays a numbered three-step list followed by a 240x120 placeholder image.',
'Convert the list to a ul and nest a sub-list of two topics under "CSS layouts".',
3, 10),
(18, 7, 'html-tables', 'Tables for Tabular Data',
'Present rows and columns with table, thead, tbody, th, and td.',
'<p>Use tables only for data that is naturally rows and columns, never for page layout. Header cells use <code>&lt;th&gt;</code> so assistive technology can announce which column a value belongs to.</p><ul><li><code>&lt;thead&gt;</code> groups the header row; <code>&lt;tbody&gt;</code> groups the data rows.</li><li><code>colspan</code> and <code>rowspan</code> merge cells across columns or rows.</li></ul>',
'html',
'<table border="1" cellpadding="6">
  <thead>
    <tr><th>Course</th><th>Lessons</th></tr>
  </thead>
  <tbody>
    <tr><td>HTML</td><td>6</td></tr>
    <tr><td>CSS</td><td>6</td></tr>
    <tr><td>JavaScript</td><td>6</td></tr>
  </tbody>
</table>',
'Renders a bordered table with a header row and three course rows.',
'Add a fourth row for PHP and a footer row showing the total lesson count.',
4, 12),
(19, 7, 'html-forms-and-inputs', 'Forms & Input Types',
'Collect user data with labelled inputs, selects, and a submit button.',
'<p>A <code>&lt;form&gt;</code> groups fields that are sent together. Every input needs a <code>name</code> (the key sent to the server) and a linked <code>&lt;label&gt;</code> so clicking the label focuses the field.</p><ul><li><code>type="email"</code> and <code>type="number"</code> give free browser validation and better mobile keyboards.</li><li><code>required</code> blocks submission while the field is empty.</li></ul>',
'html',
'<form>
  <label for="name">Name</label>
  <input id="name" name="name" type="text" required>
  <label for="email">Email</label>
  <input id="email" name="email" type="email" required>
  <label for="track">Track</label>
  <select id="track" name="track">
    <option>Web</option>
    <option>Backend</option>
  </select>
  <button type="submit">Join</button>
</form>',
'Shows a form with name and email fields, a track dropdown, and a Join button; empty fields block submission.',
'Add a password field with minlength="8" and a checkbox for accepting the terms.',
6, 14),
(20, 8, 'css-selectors-and-colors', 'Selectors, Colors & the Cascade',
'Target elements by tag, class, and id, and understand which rule wins.',
'<p>A CSS rule pairs a <strong>selector</strong> with declarations. Class selectors (<code>.card</code>) are reusable, id selectors (<code>#header</code>) are unique, and when rules conflict the more specific selector wins; equal specificity falls back to source order.</p><ul><li>Prefer classes for styling so components stay reusable.</li><li>Colors accept names, hex like <code>#38bdf8</code>, and <code>rgb()</code> values.</li></ul>',
'html',
'<style>
  .card { background: #0f172a; color: #e2e8f0; padding: 16px; border-radius: 10px; }
  .card h2 { color: #38bdf8; }
  #special { border: 2px solid #facc15; }
</style>
<div class="card" id="special">
  <h2>Styled Card</h2>
  <p>Classes style many elements; ids style one.</p>
</div>',
'A dark card with a yellow border, sky-blue heading, and light text.',
'Add a second .card without the id and give its heading a different color using a new class.',
1, 10),
(21, 8, 'css-box-model', 'The Box Model: Margin, Border, Padding',
'Control spacing precisely and stop width surprises with box-sizing.',
'<p>Every element is a box: content, then <code>padding</code>, then <code>border</code>, then <code>margin</code>. By default padding and border add to the declared width, which breaks layouts.</p><ul><li><code>box-sizing: border-box</code> makes width include padding and border.</li><li>Vertical margins between siblings collapse to the larger one.</li></ul>',
'html',
'<style>
  * { box-sizing: border-box; }
  .box { width: 220px; padding: 16px; border: 3px solid #38bdf8;
         margin: 12px auto; background: #111827; color: #f8fafc;
         font-family: sans-serif; text-align: center; }
</style>
<div class="box">Exactly 220px wide, padding included.</div>',
'A centred 220px box whose padding and border are inside the declared width.',
'Remove box-sizing and observe the box grow wider; then restore it.',
2, 10),
(22, 8, 'css-flexbox', 'Flexbox: One-Dimensional Layout',
'Align rows of items with justify-content, align-items, and gap.',
'<p>Setting <code>display: flex</code> turns children into flex items laid out along a main axis. <code>justify-content</code> distributes them along that axis and <code>align-items</code> aligns them across it.</p><ul><li><code>gap</code> adds even spacing without margins.</li><li><code>flex-wrap: wrap</code> lets items flow onto new lines on narrow screens.</li></ul>',
'html',
'<style>
  .row { display: flex; justify-content: space-between; align-items: center;
         gap: 12px; flex-wrap: wrap; font-family: sans-serif; }
  .chip { background: #1e293b; color: #e2e8f0; padding: 10px 18px; border-radius: 999px; }
</style>
<div class="row">
  <span class="chip">HTML</span>
  <span class="chip">CSS</span>
  <span class="chip">JavaScript</span>
  <span class="chip">PHP</span>
</div>',
'Four pill chips spread evenly across one row, wrapping on small widths.',
'Change justify-content to center and add a fifth chip for SQL.',
3, 12),
(23, 8, 'css-responsive-and-media-queries', 'Responsive Design & Media Queries',
'Adapt layouts to phone, tablet, and desktop widths with breakpoints.',
'<p>Responsive design serves one page that adapts to any screen. A <strong>media query</strong> applies rules only when a condition such as maximum width is true.</p><ul><li>Design mobile-first: base styles for small screens, then add <code>min-width</code> queries.</li><li>Use relative units like <code>%</code>, <code>rem</code>, and <code>fr</code> instead of fixed pixels where possible.</li></ul>',
'html',
'<style>
  .panel { background: #14532d; color: #f0fdf4; padding: 20px;
           font-family: sans-serif; border-radius: 10px; }
  @media (max-width: 600px) {
    .panel { background: #7c2d12; font-size: 14px; }
  }
</style>
<div class="panel">Resize the preview: green on wide screens, rust on narrow ones.</div>',
'Panel is green normally and switches to a rust colour with smaller text under 600px.',
'Add a second breakpoint at 900px that increases the padding on large screens.',
5, 12),
(24, 8, 'css-transitions-and-variables', 'Variables, Transitions & Hover States',
'Reuse design tokens with custom properties and animate state changes smoothly.',
'<p>CSS variables (custom properties) store reusable values such as brand colours: define them once on <code>:root</code> and read them with <code>var()</code>. A <code>transition</code> animates property changes, for example on <code>:hover</code>.</p><ul><li>Changing one variable re-themes every component that uses it.</li><li>Animate <code>transform</code> and <code>opacity</code> for the smoothest motion.</li></ul>',
'html',
'<style>
  :root { --accent: #a855f7; }
  .btn { background: var(--accent); color: white; border: none;
         padding: 12px 24px; border-radius: 8px; cursor: pointer;
         transition: transform 0.2s ease, opacity 0.2s ease; }
  .btn:hover { transform: translateY(-3px); opacity: 0.9; }
</style>
<button class="btn">Hover me</button>',
'A purple button that lifts slightly and fades when hovered.',
'Change --accent to #0ea5e9 and add a focus style for keyboard users.',
6, 12),
(25, 2, 'js-variables-and-types', 'Variables & Data Types in JavaScript',
'Declare values with let and const and recognise the core types.',
'<p>Use <code>const</code> for values that never rebind and <code>let</code> for values that change; avoid <code>var</code> in modern code. JavaScript types include string, number, boolean, null, undefined, object, and symbol.</p><ul><li><code>typeof</code> reports a value type, but <code>typeof null</code> is famously "object".</li><li>Template literals with backticks embed expressions: <code>`Hi ${name}`</code>.</li></ul>',
'html',
'<pre id="out"></pre>
<script>
  const course = "JavaScript";
  let lessonsDone = 2;
  lessonsDone += 1;
  const lines = [
    `Course: ${course}`,
    `Lessons done: ${lessonsDone}`,
    `Type of lessonsDone: ${typeof lessonsDone}`
  ];
  document.getElementById("out").textContent = lines.join("\\n");
</script>',
'Course: JavaScript / Lessons done: 3 / Type of lessonsDone: number',
'Add a boolean isEnrolled and print its type as well.',
1, 10),
(26, 2, 'js-functions-and-scope', 'Functions, Arrow Syntax & Scope',
'Package reusable logic and understand where variables are visible.',
'<p>Functions group statements behind a name and can return a value. Arrow functions give a shorter syntax and keep the surrounding <code>this</code>. Variables declared with <code>let</code> or <code>const</code> live only inside their block.</p><ul><li>Parameters are local names; arguments are the values passed in.</li><li>Default parameters such as <code>tax = 0.15</code> apply when an argument is omitted.</li></ul>',
'html',
'<pre id="out"></pre>
<script>
  const priceWithTax = (price, tax = 0.15) => price + price * tax;
  const total = priceWithTax(200);
  document.getElementById("out").textContent =
    "Total with tax: " + total.toFixed(2);
</script>',
'Total with tax: 230.00',
'Call priceWithTax with a custom tax rate of 0.05 and print that total too.',
2, 12),
(27, 2, 'js-objects-and-json', 'Objects & JSON',
'Model records with key-value pairs and convert them to JSON text.',
'<p>An object groups related values under named keys. JSON is the text format APIs use to exchange such data; <code>JSON.stringify</code> converts an object to text and <code>JSON.parse</code> converts it back.</p><ul><li>Read properties with dot notation or brackets: <code>user.name</code>, <code>user["name"]</code>.</li><li>Destructuring extracts fields in one line: <code>const { name } = user;</code></li></ul>',
'html',
'<pre id="out"></pre>
<script>
  const student = { name: "Sameera", track: "Web", xp: 450 };
  const { name, xp } = student;
  const json = JSON.stringify(student);
  document.getElementById("out").textContent =
    name + " has " + xp + " XP\\nJSON: " + json;
</script>',
'Sameera has 450 XP, followed by the JSON text of the student object.',
'Parse the JSON back with JSON.parse and print the track property.',
5, 12),
(28, 2, 'js-promises-and-fetch', 'Promises, Async/Await & Fetch',
'Handle asynchronous results cleanly when loading data from an API.',
'<p>A <strong>promise</strong> represents a value that will arrive later. Marking a function <code>async</code> lets you <code>await</code> promises so asynchronous code reads top to bottom, with <code>try/catch</code> for failures.</p><ul><li><code>fetch()</code> returns a promise of a response; <code>response.json()</code> returns another promise.</li><li>Always handle rejection, or errors fail silently.</li></ul>',
'html',
'<pre id="out">Loading...</pre>
<script>
  async function loadLesson() {
    try {
      const res = await fetch("https://jsonplaceholder.typicode.com/todos/1");
      const data = await res.json();
      document.getElementById("out").textContent = "Fetched title: " + data.title;
    } catch (err) {
      document.getElementById("out").textContent = "Network error: " + err.message;
    }
  }
  loadLesson();
</script>',
'Shows "Loading...", then the fetched todo title (needs internet; otherwise a network error message).',
'Fetch todo number 2 instead and also display its completed status.',
6, 15),
(29, 9, 'php-syntax-and-variables', 'PHP Syntax, Variables & Echo',
'Write your first server-side script with variables and string output.',
'<p>PHP code lives between <code>&lt;?php</code> and <code>?&gt;</code> and runs on the server before the page reaches the browser. Variables start with <code>$</code> and need no type declaration.</p><ul><li><code>echo</code> sends text to the page.</li><li>The dot operator <code>.</code> joins strings together.</li><li>Every statement ends with a semicolon.</li></ul>',
'php',
'<?php
$course = "PHP";
$lessons = 6;
echo "Welcome to " . $course . " with " . $lessons . " lessons.";',
'Welcome to PHP with 6 lessons.',
'Store your name in a variable and echo a greeting that includes it.',
1, 10),
(30, 9, 'php-strings-and-arrays', 'Strings & Arrays in PHP',
'Work with indexed and associative arrays and common string helpers.',
'<p>PHP arrays are ordered maps: keys can be numbers (indexed) or strings (associative). The short syntax <code>[ ]</code> creates them, and <code>foreach</code> walks every key and value.</p><ul><li><code>count()</code> returns the number of elements.</li><li>Double-quoted strings interpolate variables: <code>"Hi $name"</code>.</li></ul>',
'php',
'<?php
$student = ["name" => "Marwa", "xp" => 320];
$skills = ["HTML", "CSS", "PHP"];
echo $student["name"] . " knows " . count($skills) . " skills: ";
echo implode(", ", $skills);',
'Marwa knows 3 skills: HTML, CSS, PHP',
'Add "MySQL" to the skills array with $skills[] and print the new count.',
2, 12),
(31, 9, 'php-control-flow-and-functions', 'Conditions, Loops & Functions',
'Branch with if/else, repeat with loops, and reuse logic in functions.',
'<p>PHP control flow mirrors other C-style languages: <code>if</code>/<code>elseif</code>/<code>else</code> for choices and <code>for</code>, <code>while</code>, and <code>foreach</code> for repetition. Functions can declare parameter and return types for safety.</p><ul><li>Use strict comparison <code>===</code> to compare value and type.</li><li>Type declarations like <code>int $score</code> catch mistakes early.</li></ul>',
'php',
'<?php
function grade(int $score): string {
    if ($score >= 90) return "Excellent";
    if ($score >= 70) return "Good";
    return "Keep practising";
}
foreach ([95, 72, 50] as $s) {
    echo $s . ": " . grade($s) . PHP_EOL;
}',
'95: Excellent / 72: Good / 50: Keep practising',
'Add a "Very good" band for scores from 80 to 89.',
3, 12),
(32, 9, 'php-forms-and-superglobals', 'Forms, Superglobals & Safe Output',
'Read submitted form data and escape it before printing.',
'<p>Submitted data arrives in superglobal arrays: <code>$_GET</code> for the URL query string and <code>$_POST</code> for form bodies. Never print user input raw; pass it through <code>htmlspecialchars()</code> to neutralise injected markup.</p><ul><li>Check existence with <code>$_POST["name"] ?? ""</code>.</li><li>Validate on the server even if the browser already validated.</li></ul>',
'php',
'<?php
// Imagine a form posted: name = "<b>Sameera</b>"
$_POST["name"] = "<b>Sameera</b>";
$name = trim($_POST["name"] ?? "");
$safe = htmlspecialchars($name, ENT_QUOTES, "UTF-8");
echo "Hello, " . $safe;',
'Hello, &lt;b&gt;Sameera&lt;/b&gt; (tags shown as text, not executed as markup)',
'Read an email field the same way and reject it if filter_var with FILTER_VALIDATE_EMAIL fails.',
4, 14),
(33, 9, 'php-sessions-and-cookies', 'Sessions & Cookies',
'Remember a logged-in user across requests, safely.',
'<p>HTTP is stateless, so PHP sessions store data on the server and give the browser only an ID cookie. Call <code>session_start()</code> before any output, then read and write <code>$_SESSION</code>.</p><ul><li>Regenerate the session ID after login with <code>session_regenerate_id(true)</code>.</li><li>Set cookies with <code>httponly</code> and <code>samesite</code> flags to reduce theft and CSRF risk.</li></ul>',
'php',
'<?php
session_start();
$_SESSION["user_id"] = 7;
$_SESSION["role"] = "student";
echo "Logged in as user " . $_SESSION["user_id"] . " (" . $_SESSION["role"] . ")";',
'Logged in as user 7 (student), and the values persist on the next request.',
'Add a logout snippet that clears $_SESSION and destroys the session.',
5, 14),
(34, 9, 'php-pdo-and-mysql', 'PDO & MySQL with Prepared Statements',
'Query MySQL from PHP without SQL injection using bound parameters.',
'<p>PDO is PHP database layer for MySQL and others. A <strong>prepared statement</strong> sends the SQL shape and the values separately, so user input can never change the query meaning.</p><ul><li>Use placeholders like <code>:email</code> and pass values to <code>execute()</code>.</li><li>Set <code>PDO::ATTR_ERRMODE</code> to exceptions so failures are loud, not silent.</li></ul>',
'php',
'<?php
$pdo = new PDO(
    "mysql:host=localhost;dbname=codeverse_db;charset=utf8mb4",
    "db_user", "db_password",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$stmt = $pdo->prepare("SELECT id, title FROM courses WHERE slug = :slug");
$stmt->execute(["slug" => "php"]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
echo $course["title"];',
'Prints the title of the php course row (requires a running MySQL with the seeded database).',
'Fetch all published courses ordered by sort_order and print each title on its own line.',
6, 16),
(35, 5, 'sql-select-where-order', 'SELECT, WHERE & ORDER BY',
'Read exactly the rows and columns you need, in the order you want.',
'<p><code>SELECT</code> lists the columns, <code>FROM</code> names the table, <code>WHERE</code> filters rows, and <code>ORDER BY</code> sorts the result. Listing columns explicitly beats <code>SELECT *</code> in real applications.</p><ul><li><code>LIKE ''%php%''</code> matches text containing php.</li><li><code>LIMIT 10</code> caps how many rows return.</li></ul>',
'sql',
'SELECT id, title, difficulty
FROM courses
WHERE is_published = 1 AND difficulty = ''beginner''
ORDER BY sort_order ASC
LIMIT 10;',
'Returns published beginner courses sorted by their display order, at most 10 rows.',
'Change the filter to intermediate courses and sort by title instead.',
1, 10),
(36, 5, 'sql-insert-update-delete', 'INSERT, UPDATE & DELETE Safely',
'Change data with confidence and never update a whole table by accident.',
'<p><code>INSERT</code> adds rows, <code>UPDATE</code> modifies them, and <code>DELETE</code> removes them. The golden rule: an <code>UPDATE</code> or <code>DELETE</code> without <code>WHERE</code> touches every row.</p><ul><li>Run a matching <code>SELECT</code> first to preview affected rows.</li><li>Wrap risky changes in a transaction so you can roll back.</li></ul>',
'sql',
'INSERT INTO categories (slug, name, sort_order)
VALUES (''developer-tools'', ''Developer Tools'', 5);

UPDATE courses SET is_published = 0 WHERE slug = ''draft-course'';

DELETE FROM bookmarks WHERE lesson_id = 999;',
'One category inserted, the draft course unpublished, and stale bookmarks removed.',
'Write an UPDATE that raises sort_order by 1 for every course in category 1.',
3, 12),
(37, 5, 'sql-group-by-and-aggregates', 'Aggregates, GROUP BY & HAVING',
'Summarise data per group with COUNT, AVG, and filtered groups.',
'<p>Aggregate functions collapse many rows into one value: <code>COUNT</code>, <code>SUM</code>, <code>AVG</code>, <code>MIN</code>, <code>MAX</code>. <code>GROUP BY</code> produces one summary row per group, and <code>HAVING</code> filters those groups after aggregation.</p><ul><li><code>WHERE</code> filters rows before grouping; <code>HAVING</code> filters groups after.</li><li>Alias aggregates with <code>AS</code> for readable results.</li></ul>',
'sql',
'SELECT c.title, COUNT(l.id) AS lesson_count
FROM courses c
LEFT JOIN lessons l ON l.course_id = c.id
GROUP BY c.id, c.title
HAVING COUNT(l.id) >= 5
ORDER BY lesson_count DESC;',
'Lists each course with at least five lessons, most lessons first.',
'Show the average lesson duration per course using AVG(duration_minutes).',
5, 14),
(38, 5, 'sql-transactions-and-constraints', 'Constraints & Transactions',
'Keep data valid with keys and checks, and group changes atomically.',
'<p>Constraints enforce rules inside the database itself: <code>PRIMARY KEY</code>, <code>UNIQUE</code>, <code>NOT NULL</code>, <code>CHECK</code>, and <code>FOREIGN KEY</code>. A transaction makes several statements succeed or fail together.</p><ul><li><code>START TRANSACTION</code>, then <code>COMMIT</code> to keep or <code>ROLLBACK</code> to undo.</li><li>Foreign keys stop orphan rows, such as progress for a deleted lesson.</li></ul>',
'sql',
'START TRANSACTION;
INSERT INTO user_progress (user_id, course_id, lesson_id, status)
VALUES (7, 9, 29, ''completed'')
ON DUPLICATE KEY UPDATE status = ''completed'';
INSERT INTO xp_events (user_id, source_type, source_id, xp_amount)
VALUES (7, ''lesson'', 29, 20)
ON DUPLICATE KEY UPDATE xp_amount = xp_amount;
COMMIT;',
'Progress and XP are recorded together, and re-running grants no duplicate XP.',
'Rewrite the block so a failure in the second insert rolls back the first.',
6, 14),
(39, 1, 'python-variables-and-types', 'Variables & Types in Python',
'Store values, check their types, and convert between them.',
'<p>Python variables are names bound to objects; no declaration keyword is needed. Common types are <code>int</code>, <code>float</code>, <code>str</code>, and <code>bool</code>.</p><ul><li><code>type(x)</code> reports the type of a value.</li><li>Convert with <code>int()</code>, <code>float()</code>, and <code>str()</code>; converting bad text raises <code>ValueError</code>.</li></ul>',
'python',
'name = "Sameera"
xp = 450
level = xp // 100
print(name, "is level", level)
print(type(xp), type(name))',
'Sameera is level 4, followed by <class ''int''> <class ''str''>',
'Convert the string "42" to an integer and print it doubled.',
1, 8),
(40, 1, 'python-conditionals-and-loops', 'Conditionals & Loops',
'Decide with if/elif/else and repeat work with for and while.',
'<p>Indentation defines blocks for <code>if</code>, <code>for</code>, and <code>while</code>. A <code>for</code> loop walks any iterable; <code>range()</code> generates number sequences.</p><ul><li><code>break</code> exits a loop early; <code>continue</code> skips to the next item.</li><li>Comparisons chain naturally: <code>0 &lt;= score &lt;= 100</code>.</li></ul>',
'python',
'scores = [88, 45, 92, 67]
for s in scores:
    if s >= 85:
        print(s, "honours")
    elif s >= 50:
        print(s, "pass")
    else:
        print(s, "retry")',
'88 honours / 45 retry / 92 honours / 67 pass',
'Count how many scores pass and print the count after the loop.',
2, 12),
(41, 1, 'python-dictionaries-and-sets', 'Dictionaries & Sets',
'Look values up by key and keep collections of unique items.',
'<p>A dictionary maps keys to values with fast lookup; a set stores unique items and answers membership tests quickly.</p><ul><li><code>dict.get(key, default)</code> avoids <code>KeyError</code> for missing keys.</li><li>Set operations include union <code>|</code> and intersection <code>&amp;</code>.</li></ul>',
'python',
'progress = {"html": 6, "css": 4, "php": 2}
print("CSS lessons done:", progress.get("css", 0))
done = {"html", "css"}
wanted = {"css", "php", "sql"}
print("Overlap:", sorted(done & wanted))',
'CSS lessons done: 4 / Overlap: [''css'']',
'Add a python entry to progress and print every key with its value using items().',
5, 12),
(42, 1, 'python-classes-and-files', 'Classes, Objects & Files',
'Model your own types and read or write files safely with with.',
'<p>A <code>class</code> bundles data and behaviour; <code>__init__</code> initialises each new object and <code>self</code> refers to that object. The <code>with</code> statement closes files automatically, even on error.</p><ul><li>Methods are functions defined inside the class.</li><li>Open text files with an explicit <code>encoding="utf-8"</code>.</li></ul>',
'python',
'class Course:
    def __init__(self, title, lessons):
        self.title = title
        self.lessons = lessons

    def summary(self):
        return f"{self.title}: {self.lessons} lessons"

print(Course("Python", 6).summary())',
'Python: 6 lessons',
'Add a method is_long() that returns True when lessons is at least 10.',
6, 15),
(43, 3, 'java-variables-and-control-flow', 'Variables, Types & Control Flow in Java',
'Declare typed variables and branch or loop with Java syntax.',
'<p>Java is statically typed: every variable declares its type, such as <code>int</code>, <code>double</code>, <code>boolean</code>, or <code>String</code>. The compiler rejects type mistakes before the program runs.</p><ul><li><code>final</code> makes a variable a constant.</li><li>Compare strings with <code>.equals()</code>, never <code>==</code>.</li></ul>',
'java',
'public class Grades {
    public static void main(String[] args) {
        int[] scores = {88, 45, 92};
        for (int s : scores) {
            System.out.println(s >= 50 ? s + " pass" : s + " retry");
        }
    }
}',
'88 pass / 45 retry / 92 pass',
'Print the average score as a double after the loop.',
2, 12),
(44, 3, 'java-inheritance-and-interfaces', 'Inheritance & Interfaces',
'Share behaviour with extends and define contracts with implements.',
'<p>A subclass <code>extends</code> a parent class and inherits its members, overriding methods to specialise behaviour. An <code>interface</code> lists methods a class promises to provide with <code>implements</code>.</p><ul><li>Java allows one parent class but many interfaces.</li><li><code>@Override</code> asks the compiler to verify you really are overriding.</li></ul>',
'java',
'interface Trackable {
    String progress();
}
class Lesson implements Trackable {
    private final String title;
    Lesson(String title) { this.title = title; }
    @Override public String progress() { return title + ": done"; }
}
public class Main {
    public static void main(String[] args) {
        System.out.println(new Lesson("Inheritance").progress());
    }
}',
'Inheritance: done',
'Add a Quiz class that also implements Trackable with its own progress text.',
4, 15),
(45, 3, 'java-collections-and-exceptions', 'Collections & Exception Handling',
'Store objects in ArrayList and HashMap, and recover from failures.',
'<p>The collections framework provides ready-made structures: <code>ArrayList</code> for ordered items and <code>HashMap</code> for key-value lookup. Generics like <code>List&lt;String&gt;</code> keep them type-safe.</p><ul><li>Wrap risky code in <code>try/catch</code> and handle the specific exception type.</li><li>Prefer programming to interfaces: declare <code>List</code>, create <code>ArrayList</code>.</li></ul>',
'java',
'import java.util.ArrayList;
import java.util.List;

public class Main {
    public static void main(String[] args) {
        List<String> tracks = new ArrayList<>();
        tracks.add("Web");
        tracks.add("Backend");
        try {
            System.out.println(tracks.get(5));
        } catch (IndexOutOfBoundsException e) {
            System.out.println("Only " + tracks.size() + " tracks exist");
        }
    }
}',
'Only 2 tracks exist',
'Store track XP in a HashMap<String, Integer> and print one value by key.',
5, 15),
(46, 4, 'csharp-types-and-control-flow', 'Types & Control Flow in C#',
'Use var, strong types, and modern switch expressions.',
'<p>C# is statically typed, but <code>var</code> lets the compiler infer a local type from the assigned value. Switch expressions map inputs to results concisely.</p><ul><li><code>string</code>, <code>int</code>, <code>double</code>, and <code>bool</code> are the everyday types.</li><li>Nullable types like <code>int?</code> can also hold <code>null</code>.</li></ul>',
'csharp',
'using System;

public class Program {
    public static void Main() {
        var score = 88;
        string band = score switch {
            >= 90 => "Excellent",
            >= 70 => "Good",
            _ => "Keep practising"
        };
        Console.WriteLine(band);
    }
}',
'Good',
'Add a band for scores of 50 and above labelled "Pass".',
2, 12),
(47, 4, 'csharp-classes-and-properties', 'Classes & Properties in C#',
'Encapsulate state with auto-properties and constructors.',
'<p>Properties look like fields to callers but run accessor code, so you can validate or compute values. Auto-properties such as <code>public string Title { get; set; }</code> cover the common case.</p><ul><li><code>init</code> setters allow setting only during object creation.</li><li>Object initialisers set properties inline: <code>new Course { Title = "C#" }</code>.</li></ul>',
'csharp',
'using System;

public class Course {
    public string Title { get; init; }
    public int Lessons { get; init; }
}

public class Program {
    public static void Main() {
        var c = new Course { Title = "C#", Lessons = 5 };
        Console.WriteLine($"{c.Title}: {c.Lessons} lessons");
    }
}',
'C#: 5 lessons',
'Add a computed property Summary that returns the same text, and print it.',
4, 14),
(48, 4, 'csharp-async-and-exceptions', 'Async/Await & Exceptions in C#',
'Keep apps responsive while waiting on I/O with Task-based async.',
'<p>Marking a method <code>async</code> and awaiting a <code>Task</code> frees the thread while I/O completes, instead of blocking it. Exceptions still flow through <code>try/catch</code> as usual.</p><ul><li>Name async methods with the <code>Async</code> suffix by convention.</li><li>Avoid <code>async void</code> except for event handlers.</li></ul>',
'csharp',
'using System;
using System.Threading.Tasks;

public class Program {
    static async Task<string> LoadTitleAsync() {
        await Task.Delay(10);
        return "Async in C#";
    }

    public static async Task Main() {
        string title = await LoadTitleAsync();
        Console.WriteLine("Loaded: " + title);
    }
}',
'Loaded: Async in C#',
'Wrap the await in try/catch and print a friendly message on failure.',
5, 15),
(49, 6, 'rust-functions-and-control-flow', 'Functions & Control Flow in Rust',
'Declare typed functions and use if and loop as expressions.',
'<p>Rust functions declare parameter and return types with <code>-&gt;</code>. The last expression without a semicolon is the return value, and <code>if</code> itself is an expression you can assign.</p><ul><li><code>loop</code>, <code>while</code>, and <code>for</code> cover repetition; <code>for</code> over a range is most common.</li><li>Snake case names are the convention: <code>fn total_xp()</code>.</li></ul>',
'rust',
'fn band(score: u32) -> &''static str {
    if score >= 90 { "Excellent" }
    else if score >= 70 { "Good" }
    else { "Keep practising" }
}

fn main() {
    for s in [95, 72, 50] {
        println!("{}: {}", s, band(s));
    }
}',
'95: Excellent / 72: Good / 50: Keep practising',
'Write a function that returns the sum of a range 1..=10 and print it.',
2, 14),
(50, 6, 'rust-structs-and-methods', 'Structs & Methods',
'Group related data in a struct and attach behaviour with impl.',
'<p>A <code>struct</code> defines a custom type with named fields. An <code>impl</code> block adds methods; <code>&amp;self</code> borrows the value instead of taking ownership.</p><ul><li>Associated functions such as <code>Course::new(...)</code> act as constructors.</li><li>Field shorthand lets <code>Course { title, lessons }</code> reuse variable names.</li></ul>',
'rust',
'struct Course {
    title: String,
    lessons: u32,
}

impl Course {
    fn summary(&self) -> String {
        format!("{}: {} lessons", self.title, self.lessons)
    }
}

fn main() {
    let c = Course { title: String::from("Rust"), lessons: 5 };
    println!("{}", c.summary());
}',
'Rust: 5 lessons',
'Add a method is_long(&self) -> bool that checks lessons >= 10.',
4, 15),
(51, 6, 'rust-result-and-error-handling', 'Result & Error Handling',
'Represent failure as a value with Result and the ? operator.',
'<p>Rust has no exceptions. Functions that can fail return <code>Result&lt;T, E&gt;</code>, either <code>Ok(value)</code> or <code>Err(error)</code>, and callers must handle both. The <code>?</code> operator propagates errors concisely.</p><ul><li><code>Option&lt;T&gt;</code> similarly replaces null with <code>Some</code> or <code>None</code>.</li><li><code>unwrap()</code> panics on error; reserve it for prototypes and tests.</li></ul>',
'rust',
'fn parse_xp(text: &str) -> Result<u32, std::num::ParseIntError> {
    text.parse::<u32>()
}

fn main() {
    match parse_xp("450") {
        Ok(xp) => println!("XP: {}", xp),
        Err(e) => println!("Bad number: {}", e),
    }
}',
'XP: 450',
'Call parse_xp with "abc" and observe the error branch message.',
5, 16),
(52, 10, 'git-init-and-status', 'Starting a Repository: init & status',
'Turn a folder into a Git repository and read its state.',
'<p>Git tracks snapshots of your project. <code>git init</code> creates the hidden <code>.git</code> folder, and <code>git status</code> reports which files are modified, staged, or untracked.</p><ul><li>Configure your identity once with <code>git config --global user.name</code> and <code>user.email</code>.</li><li>A <code>.gitignore</code> file lists paths Git should never track, such as secrets and build output.</li></ul>',
'bash',
'git init my-project
cd my-project
echo "# My Project" > README.md
git status',
'Git reports README.md as an untracked file in a fresh repository.',
'Create a .gitignore containing .env and confirm git status hides a test .env file.',
1, 10),
(53, 10, 'git-add-commit-log', 'Stage, Commit & Read History',
'Record snapshots with clear messages and inspect the log.',
'<p><code>git add</code> stages changes for the next snapshot; <code>git commit</code> records it with a message explaining why. Small, focused commits make history readable and bugs easier to bisect.</p><ul><li><code>git diff</code> shows unstaged changes; <code>git diff --staged</code> shows staged ones.</li><li><code>git log --oneline</code> summarises history one commit per line.</li></ul>',
'bash',
'git add README.md
git commit -m "Add project readme"
echo "Lesson notes" >> README.md
git add README.md
git commit -m "Add lesson notes"
git log --oneline',
'Two commits listed, newest first, each with its short hash and message.',
'Use git show on the first commit hash to see exactly what it changed.',
2, 12),
(54, 10, 'git-branches-and-merge', 'Branches & Merging',
'Develop features in parallel and merge them back safely.',
'<p>A branch is a movable pointer to a commit, so creating one is instant. Work on a feature branch, then merge it into <code>main</code> when ready; if both sides changed the same lines, Git asks you to resolve the conflict.</p><ul><li><code>git switch -c feature</code> creates and moves to a new branch.</li><li>Delete merged branches to keep the list tidy.</li></ul>',
'bash',
'git switch -c feature/login
echo "login form" > login.txt
git add login.txt
git commit -m "Add login form"
git switch main
git merge feature/login
git branch -d feature/login',
'The login commit is merged into main and the feature branch is deleted.',
'Create a conflict on purpose by editing the same line on two branches, then resolve it.',
3, 14),
(55, 10, 'git-remotes-push-pull', 'Remotes: Push, Pull & Clone',
'Share work through a hosted repository such as GitHub.',
'<p>A remote is a named link to another copy of the repository, usually <code>origin</code> on GitHub. <code>git push</code> uploads commits, <code>git pull</code> downloads and merges them, and <code>git clone</code> copies a whole repository.</p><ul><li>Pull before you push to avoid rejected updates.</li><li>Never commit passwords or API keys; rotate any secret that leaks.</li></ul>',
'bash',
'git remote add origin https://github.com/you/my-project.git
git branch -M main
git push -u origin main
git pull',
'Local main is published to origin and set to track it; pull reports already up to date.',
'Clone your repository into a second folder and pull a new commit made in the first.',
4, 14),
(56, 10, 'git-undo-and-recover', 'Undoing Mistakes Safely',
'Restore files, unstage changes, and revert bad commits.',
'<p>Git offers a safe undo for every stage. <code>git restore</code> discards file edits, <code>git restore --staged</code> unstages, and <code>git revert</code> creates a new commit that undoes an old one, which is safe on shared history.</p><ul><li>Avoid rewriting shared history with force-push unless the team agrees.</li><li><code>git reflog</code> can recover commits that seem lost.</li></ul>',
'bash',
'echo "oops" >> README.md
git restore README.md
git add README.md
git restore --staged README.md
git log --oneline -3',
'The stray edit is discarded, staging is cleared, and recent history is shown unchanged.',
'Make a throwaway commit, then undo it with git revert and inspect the log.',
5, 14),
(57, 11, 'ds-arrays-and-complexity', 'Arrays & Why Structure Choice Matters',
'Compare fast index access with slow searching and inserting.',
'<p>An array stores items contiguously, so reading by index is instant: <strong>O(1)</strong>. Searching an unsorted array or inserting in the middle can touch every item: <strong>O(n)</strong>. Choosing a structure means choosing which operations stay cheap.</p><ul><li>Appending to a Python list is amortised O(1).</li><li>Inserting at position 0 shifts everything and costs O(n).</li></ul>',
'python',
'scores = [88, 45, 92, 67]
print("First:", scores[0])
print("Best:", max(scores))
scores.append(99)
print("Count:", len(scores))',
'First: 88 / Best: 92 / Count: 5',
'Time searching for a value with a loop versus using the in operator on a large list.',
1, 12),
(58, 11, 'ds-stacks-and-queues', 'Stacks & Queues',
'Last-in-first-out versus first-in-first-out ordering.',
'<p>A <strong>stack</strong> adds and removes at the same end (LIFO), like a pile of plates; it powers undo and function calls. A <strong>queue</strong> removes from the front and adds at the back (FIFO), like a ticket line.</p><ul><li>Python lists make fine stacks with <code>append</code> and <code>pop</code>.</li><li>Use <code>collections.deque</code> for queues; popping list index 0 is O(n).</li></ul>',
'python',
'from collections import deque

stack = []
stack.append("open")
stack.append("edit")
print("Stack pops:", stack.pop())

queue = deque(["first", "second"])
queue.append("third")
print("Queue serves:", queue.popleft())',
'Stack pops: edit / Queue serves: first',
'Use a stack to check that the brackets in "([{}])" are balanced.',
2, 12),
(59, 11, 'ds-linked-lists', 'Linked Lists',
'Chain nodes with references for cheap inserts anywhere.',
'<p>A linked list stores each value in a node that points to the next node. Inserting after a known node is O(1) because nothing shifts, but reaching the nth item means walking from the head: O(n).</p><ul><li>Arrays win on random access; linked lists win on splicing.</li><li>Keep a tail pointer if you append often.</li></ul>',
'python',
'class Node:
    def __init__(self, value, nxt=None):
        self.value = value
        self.next = nxt

head = Node(10, Node(20, Node(30)))
node = head
while node:
    print(node.value)
    node = node.next',
'10 / 20 / 30, each on its own line',
'Insert a node with value 15 between 10 and 20 by rewiring one next pointer.',
3, 14),
(60, 11, 'ds-hash-tables', 'Hash Tables & Dictionaries',
'Turn keys into array positions for near-instant lookup.',
'<p>A hash table hashes each key to a bucket index, giving average O(1) insert, lookup, and delete. When two keys land in one bucket, a collision strategy such as chaining keeps both.</p><ul><li>Python dictionaries and sets are hash tables.</li><li>Good hash functions spread keys evenly; poor ones cluster and slow down.</li></ul>',
'python',
'xp = {"sameera": 450, "marwa": 320}
xp["sara"] = 510
print("Marwa XP:", xp["marwa"])
print("Known users:", sorted(xp))',
'Marwa XP: 320 / Known users: [''marwa'', ''sameera'', ''sara'']',
'Count word frequencies in a sentence using a dictionary and get() with a default.',
4, 14),
(61, 11, 'ds-trees-and-graphs', 'Trees & Graphs',
'Model hierarchies and networks, and traverse them systematically.',
'<p>A <strong>tree</strong> is a hierarchy with one root and no cycles, like folders. A <strong>graph</strong> allows any connections, like friendships or roads. Breadth-first search explores level by level; depth-first search dives deep first.</p><ul><li>Binary search trees keep left values smaller and right values larger.</li><li>Adjacency lists store graphs compactly as a dict of neighbour lists.</li></ul>',
'python',
'graph = {"A": ["B", "C"], "B": ["D"], "C": ["D"], "D": []}

def bfs(start):
    seen, order, queue = {start}, [], [start]
    while queue:
        node = queue.pop(0)
        order.append(node)
        for nxt in graph[node]:
            if nxt not in seen:
                seen.add(nxt)
                queue.append(nxt)
    return order

print(bfs("A"))',
'[''A'', ''B'', ''C'', ''D'']',
'Rewrite the traversal as depth-first search using a stack and compare the order.',
5, 16),
(62, 12, 'algo-big-o-notation', 'Big-O Notation',
'Describe how runtime grows as input size grows.',
'<p>Big-O describes growth, ignoring constants and machine speed. O(1) is constant, O(log n) halves the problem each step, O(n) is linear, and O(n squared) usually means nested loops over the data.</p><ul><li>Judge the worst case unless told otherwise.</li><li>A faster-growing algorithm eventually loses, however quick its constant.</li></ul>',
'python',
'def has_pair_sum(nums, target):
    seen = set()
    for n in nums:
        if target - n in seen:
            return True
        seen.add(n)
    return False

print(has_pair_sum([2, 7, 11, 15], 9))',
'True (2 + 7 = 9), found in a single O(n) pass',
'Explain why the nested-loop version is O(n squared) and when it might still be acceptable.',
1, 12),
(63, 12, 'algo-linear-and-binary-search', 'Linear vs Binary Search',
'Halve a sorted range each step for logarithmic lookup.',
'<p>Linear search checks items one by one: O(n), works on any order. Binary search needs sorted data but discards half the range per comparison: O(log n), so a million items take about twenty checks.</p><ul><li>Track low, high, and mid indexes carefully to avoid infinite loops.</li><li>Python <code>bisect</code> module implements binary search for you.</li></ul>',
'python',
'def binary_search(nums, target):
    lo, hi = 0, len(nums) - 1
    while lo <= hi:
        mid = (lo + hi) // 2
        if nums[mid] == target:
            return mid
        if nums[mid] < target:
            lo = mid + 1
        else:
            hi = mid - 1
    return -1

print(binary_search([10, 20, 30, 40, 50], 40))',
'3 (the index of 40)',
'Return -1 test: search for 35 and confirm the function reports not found.',
2, 14),
(64, 12, 'algo-sorting-basics', 'Sorting: Bubble, Selection & Built-in Sort',
'See how simple sorts work and why libraries use faster ones.',
'<p>Bubble sort swaps neighbouring out-of-order pairs; selection sort repeatedly picks the smallest remaining item. Both are O(n squared). Production sorts such as Timsort run in O(n log n) and are heavily optimised.</p><ul><li>Sorting first can make later searches and duplicate checks trivial.</li><li>Python <code>sorted()</code> accepts a <code>key</code> function for custom order.</li></ul>',
'python',
'def bubble_sort(nums):
    nums = nums[:]
    for end in range(len(nums) - 1, 0, -1):
        for i in range(end):
            if nums[i] > nums[i + 1]:
                nums[i], nums[i + 1] = nums[i + 1], nums[i]
    return nums

print(bubble_sort([5, 2, 9, 1, 7]))',
'[1, 2, 5, 7, 9]',
'Sort a list of (name, xp) pairs by xp descending using sorted() with a key.',
3, 14),
(65, 12, 'algo-recursion', 'Recursion & Base Cases',
'Solve a problem by shrinking it until the answer is trivial.',
'<p>A recursive function calls itself on a smaller input and must have a <strong>base case</strong> that stops the calls. Each call waits on the call stack, so very deep recursion can overflow it.</p><ul><li>Trust the recursive call to solve the smaller problem; combine its result.</li><li>Any recursion can be rewritten with an explicit stack or loop.</li></ul>',
'python',
'def factorial(n):
    if n <= 1:
        return 1
    return n * factorial(n - 1)

print(factorial(5))',
'120',
'Write a recursive sum_to(n) and test it against n * (n + 1) // 2.',
4, 14),
(66, 12, 'algo-dynamic-programming-intro', 'Dynamic Programming: Remember Sub-answers',
'Cache overlapping subproblems to turn exponential into linear.',
'<p>Dynamic programming applies when a problem splits into overlapping subproblems. Storing each answer once, in a table or cache, avoids recomputing it exponentially many times.</p><ul><li>Memoisation caches top-down recursion; tabulation builds bottom-up.</li><li>Identify the state: what uniquely describes a subproblem?</li></ul>',
'python',
'from functools import lru_cache

@lru_cache(maxsize=None)
def fib(n):
    if n < 2:
        return n
    return fib(n - 1) + fib(n - 2)

print(fib(50))',
'12586269025, computed instantly thanks to caching',
'Remove the decorator, try fib(35), and feel the exponential slowdown; then restore it.',
5, 16);

-- Quizzes & Questions (one quiz per course, 4 questions each = 48 questions)
INSERT IGNORE INTO `quizzes` (`id`, `course_id`, `lesson_id`, `title`, `description`, `difficulty`, `pass_percentage`) VALUES
(1, 1, 1, 'Python Fundamentals Assessment', 'Test your knowledge of Python syntax, indentation, and f-strings.', 'beginner', 70),
(2, 2, 3, 'JavaScript & DOM Mastery Quiz', 'Verify your understanding of ES6+, DOM events, and array methods.', 'beginner', 70),
(3, 5, 9, 'SQL & Relational Databases Quiz', 'Check your command of DDL, SELECT queries, JOINs, and indexes.', 'beginner', 70),
(4, 6, 11, 'Rust Ownership & Safety Quiz', 'Challenge yourself on Rust mutability, borrowing, and match expressions.', 'advanced', 70),
(5, 3, 5, 'Java OOP Assessment', 'Check classes, inheritance, collections, and exceptions in Java.', 'intermediate', 70),
(6, 4, 7, 'C# & .NET Fundamentals Quiz', 'Verify C# types, properties, LINQ, and async basics.', 'intermediate', 70),
(7, 7, 15, 'HTML Foundations Quiz', 'Test document structure, semantics, media, and forms.', 'beginner', 70),
(8, 8, 20, 'CSS Layout Quiz', 'Check selectors, the box model, Flexbox, Grid, and responsiveness.', 'beginner', 70),
(9, 9, 29, 'PHP & MySQL Quiz', 'Verify PHP syntax, forms, sessions, and PDO prepared statements.', 'beginner', 70),
(10, 10, 52, 'Git Workflow Quiz', 'Test repositories, commits, branches, remotes, and safe undo.', 'beginner', 70),
(11, 11, 57, 'Data Structures Quiz', 'Check arrays, stacks, queues, hash tables, trees, and graphs.', 'intermediate', 70),
(12, 12, 62, 'Algorithms Quiz', 'Verify Big-O, searching, sorting, recursion, and dynamic programming.', 'intermediate', 70);

INSERT IGNORE INTO `quiz_questions` (`id`, `quiz_id`, `question_type`, `question_text`, `code_snippet`, `explanation`, `sort_order`) VALUES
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
(11, 4, 'true_false', 'True or False: Rust relies on a runtime garbage collector to free heap memory.', NULL, 'False. Rust enforces deterministic memory cleanup at compile time via ownership.', 2),
(12, 1, 'multiple_choice', 'Which Python structure stores key-value pairs?', NULL, 'A dict maps keys to values with fast lookup.', 4),
(13, 2, 'multiple_choice', 'What does JSON.parse() do?', NULL, 'It converts JSON text into a JavaScript value such as an object.', 4),
(14, 3, 'multiple_choice', 'Which clause filters groups after GROUP BY aggregation?', NULL, 'HAVING filters aggregated groups; WHERE filters rows before grouping.', 4),
(15, 4, 'multiple_choice', 'What does a Rust function return when its last line has no semicolon?', NULL, 'The final expression without a semicolon is the return value.', 3),
(16, 4, 'multiple_choice', 'Which type represents a value that may be absent, replacing null?', NULL, 'Option<T> is either Some(value) or None.', 4),
(17, 5, 'multiple_choice', 'How should two Java strings be compared for equal content?', NULL, 'Use .equals() for content; == compares references.', 1),
(18, 5, 'multiple_choice', 'How many classes can a Java class extend directly?', NULL, 'Java has single class inheritance, but a class may implement many interfaces.', 2),
(19, 5, 'code', 'What does this print?', 'List<String> t = new ArrayList<>();
t.add("Web");
System.out.println(t.size());', 'One element was added, so size() returns 1.', 3),
(20, 5, 'true_false', 'True or False: Declaring a variable as List while creating an ArrayList is good practice.', NULL, 'True. Programming to the interface keeps code flexible.', 4),
(21, 6, 'multiple_choice', 'What does the var keyword do in C#?', NULL, 'The compiler infers the local variable type from the assigned value; it stays strongly typed.', 1),
(22, 6, 'multiple_choice', 'Which accessor lets a property be set only during object creation?', NULL, 'init setters run only in initialisers and constructors.', 2),
(23, 6, 'code', 'What band is printed for score 88 with thresholds 90 and 70?', 'string band = score switch { >= 90 => "Excellent", >= 70 => "Good", _ => "Retry" };', '88 is at least 70 but below 90, so the result is Good.', 3),
(24, 6, 'true_false', 'True or False: Awaiting a Task blocks the current thread until I/O finishes.', NULL, 'False. Await frees the thread and resumes when the task completes.', 4),
(25, 7, 'multiple_choice', 'Which element contains the visible page content?', NULL, 'Everything rendered on the page lives inside body.', 1),
(26, 7, 'multiple_choice', 'Why does every img need an alt attribute?', NULL, 'Alt text is read by screen readers and shown if the image fails to load.', 2),
(27, 7, 'multiple_choice', 'Which input type gives free email validation in the browser?', NULL, 'type="email" validates format and shows an email keyboard on mobile.', 3),
(28, 7, 'true_false', 'True or False: Tables should be used to lay out whole web pages.', NULL, 'False. Tables are for tabular data; use CSS layout for pages.', 4),
(29, 8, 'multiple_choice', 'Which selector targets elements with class "card"?', NULL, 'A dot prefix selects by class name.', 1),
(30, 8, 'multiple_choice', 'What does box-sizing: border-box change?', NULL, 'Declared width then includes padding and border.', 2),
(31, 8, 'multiple_choice', 'In Flexbox, which property distributes items along the main axis?', NULL, 'justify-content controls main-axis distribution; align-items controls the cross axis.', 3),
(32, 8, 'true_false', 'True or False: A media query can apply styles only below a maximum width.', NULL, 'True. @media (max-width: 600px) applies its rules on narrow screens.', 4),
(33, 9, 'multiple_choice', 'How do PHP variable names begin?', NULL, 'Every PHP variable starts with a dollar sign, such as $name.', 1),
(34, 9, 'multiple_choice', 'Which function makes user input safe to print in HTML?', NULL, 'htmlspecialchars() escapes markup characters so input renders as text.', 2),
(35, 9, 'code', 'What does this print?', '$skills = ["HTML", "CSS"];
echo count($skills);', 'The array holds two elements, so count returns 2.', 3),
(36, 9, 'true_false', 'True or False: PDO prepared statements separate SQL structure from bound values.', NULL, 'True. That separation is what prevents SQL injection.', 4),
(37, 10, 'multiple_choice', 'Which command stages a file for the next commit?', NULL, 'git add moves changes into the staging area.', 1),
(38, 10, 'multiple_choice', 'What is a Git branch?', NULL, 'A branch is a movable pointer to a commit, making branching cheap.', 2),
(39, 10, 'multiple_choice', 'Which command safely undoes a shared commit with a new commit?', NULL, 'git revert creates a new commit that reverses the old one, preserving shared history.', 3),
(40, 10, 'true_false', 'True or False: Secrets such as .env files should be listed in .gitignore.', NULL, 'True. Ignoring secret files keeps credentials out of history.', 4),
(41, 11, 'multiple_choice', 'Reading an array element by index costs:', NULL, 'Contiguous storage makes index access O(1).', 1),
(42, 11, 'multiple_choice', 'A queue removes items in which order?', NULL, 'Queues are first-in, first-out.', 2),
(43, 11, 'multiple_choice', 'Average lookup time in a hash table is:', NULL, 'Hashing maps keys to buckets for average O(1) lookup.', 3),
(44, 11, 'true_false', 'True or False: Breadth-first search explores a graph level by level.', NULL, 'True. BFS uses a queue to visit nearer nodes first.', 4),
(45, 12, 'multiple_choice', 'Binary search requires the data to be:', NULL, 'Halving only works when items are in sorted order.', 1),
(46, 12, 'multiple_choice', 'Nested loops over the same n items usually cost:', NULL, 'Each outer step runs n inner steps, giving O(n squared).', 2),
(47, 12, 'code', 'What does factorial(4) return with base case n <= 1 returning 1?', 'def factorial(n):
    if n <= 1: return 1
    return n * factorial(n - 1)', '4 * 3 * 2 * 1 = 24.', 3),
(48, 12, 'true_false', 'True or False: Memoisation speeds up recursion by caching subproblem answers.', NULL, 'True. Caching overlapping subproblems is the core of dynamic programming.', 4);

INSERT IGNORE INTO `quiz_options` (`id`, `question_id`, `option_text`, `is_correct`) VALUES
(1, 1, 'By indentation (4 spaces)', 1),
(2, 1, 'With begin and end keywords', 0),
(3, 1, 'Using HTML tags', 0),
(4, 2, '[1, 2, 3]', 1),
(5, 2, '[1.0, 2.0, 3.0]', 0),
(6, 2, 'SyntaxError', 0),
(7, 3, 'False', 1),
(8, 3, 'True', 0),
(9, 4, 'element.addEventListener()', 1),
(10, 4, 'element.onclick =', 0),
(11, 4, 'element.listen()', 0),
(12, 5, '2', 1),
(13, 5, '3', 0),
(14, 5, '1', 0),
(15, 6, 'True', 1),
(16, 6, 'False', 0),
(17, 7, 'CREATE TABLE', 1),
(18, 7, 'CREAT TABLE', 0),
(19, 7, 'MAKE TABLE', 0),
(20, 8, 'INDEX', 1),
(21, 8, 'MARQUEE', 0),
(22, 8, 'ZOOM', 0),
(23, 9, 'True', 1),
(24, 9, 'False', 0),
(25, 10, 'Immutable unless marked with mut', 1),
(26, 10, 'Global and mutable', 0),
(27, 10, 'Dynamically typed', 0),
(28, 11, 'False', 1),
(29, 11, 'True', 0),
(30, 12, 'dict', 1),
(31, 12, 'tuple', 0),
(32, 12, 'set of pairs only', 0),
(33, 13, 'Converts JSON text to a JavaScript value', 1),
(34, 13, 'Sends a network request', 0),
(35, 13, 'Styles a page', 0),
(36, 14, 'HAVING', 1),
(37, 14, 'WHERE', 0),
(38, 14, 'ORDER BY', 0),
(39, 15, 'The value of that final expression', 1),
(40, 15, 'Always unit ()', 0),
(41, 15, 'It fails to compile', 0),
(42, 16, 'Option<T>', 1),
(43, 16, 'Maybe<T>', 0),
(44, 16, 'Nullable<T>', 0),
(45, 17, 'name.equals("Sara")', 1),
(46, 17, 'name == "Sara"', 0),
(47, 17, 'name = "Sara"', 0),
(48, 18, 'One', 1),
(49, 18, 'Two', 0),
(50, 18, 'Unlimited', 0),
(51, 19, '1', 1),
(52, 19, '0', 0),
(53, 19, 'Web', 0),
(54, 20, 'True', 1),
(55, 20, 'False', 0),
(56, 21, 'Infers the type at compile time', 1),
(57, 21, 'Makes the variable dynamic', 0),
(58, 21, 'Makes it global', 0),
(59, 22, 'init', 1),
(60, 22, 'set', 0),
(61, 22, 'get', 0),
(62, 23, 'Good', 1),
(63, 23, 'Excellent', 0),
(64, 23, 'Retry', 0),
(65, 24, 'False', 1),
(66, 24, 'True', 0),
(67, 25, '<body>', 1),
(68, 25, '<head>', 0),
(69, 25, '<title>', 0),
(70, 26, 'It provides a text alternative for accessibility', 1),
(71, 26, 'It speeds up loading', 0),
(72, 26, 'It sets the image size', 0),
(73, 27, 'type="email"', 1),
(74, 27, 'type="text"', 0),
(75, 27, 'type="mail"', 0),
(76, 28, 'False', 1),
(77, 28, 'True', 0),
(78, 29, '.card', 1),
(79, 29, '#card', 0),
(80, 29, 'card:', 0),
(81, 30, 'Width includes padding and border', 1),
(82, 30, 'Margins disappear', 0),
(83, 30, 'Text becomes bold', 0),
(84, 31, 'justify-content', 1),
(85, 31, 'align-items', 0),
(86, 31, 'flex-wrap', 0),
(87, 32, 'True', 1),
(88, 32, 'False', 0),
(89, 33, 'With a $ sign', 1),
(90, 33, 'With var', 0),
(91, 33, 'With @', 0),
(92, 34, 'htmlspecialchars()', 1),
(93, 34, 'echo()', 0),
(94, 34, 'print_r()', 0),
(95, 35, '2', 1),
(96, 35, '1', 0),
(97, 35, 'HTML', 0),
(98, 36, 'True', 1),
(99, 36, 'False', 0),
(100, 37, 'git add', 1),
(101, 37, 'git push', 0),
(102, 37, 'git clone', 0),
(103, 38, 'A movable pointer to a commit', 1),
(104, 38, 'A full copy of the folder', 0),
(105, 38, 'A backup server', 0),
(106, 39, 'git revert', 1),
(107, 39, 'git delete', 0),
(108, 39, 'git push --force', 0),
(109, 40, 'True', 1),
(110, 40, 'False', 0),
(111, 41, 'O(1)', 1),
(112, 41, 'O(n)', 0),
(113, 41, 'O(n squared)', 0),
(114, 42, 'First in, first out', 1),
(115, 42, 'Last in, first out', 0),
(116, 42, 'Largest first', 0),
(117, 43, 'O(1)', 1),
(118, 43, 'O(log n)', 0),
(119, 43, 'O(n)', 0),
(120, 44, 'True', 1),
(121, 44, 'False', 0),
(122, 45, 'Sorted', 1),
(123, 45, 'Reversed', 0),
(124, 45, 'Unique', 0),
(125, 46, 'O(n squared)', 1),
(126, 46, 'O(n)', 0),
(127, 46, 'O(log n)', 0),
(128, 47, '24', 1),
(129, 47, '12', 0),
(130, 47, '10', 0),
(131, 48, 'True', 1),
(132, 48, 'False', 0);

INSERT IGNORE INTO `achievements` (`id`, `code`, `title`, `description`, `xp_reward`) VALUES
(1, 'first_lesson', 'First Step in Code', 'Completed your very first interactive programming lesson.', 50),
(2, 'quiz_master', 'Quiz Champion', 'Passed a programming assessment with 70% or higher.', 100),
(3, 'polyglot_explorer', 'Polyglot Explorer', 'Completed lessons across 3 or more programming languages.', 200),
(4, 'streak_7', 'On Fire — 7-Day Streak', 'Learned on 7 consecutive days.', 150),
(5, 'xp_500', 'XP Collector — 500 XP', 'Earned a total of 500 XP.', 100);

-- Glossary (48 terms). NOTE: schema.sql has no glossary table yet and the
-- glossary page still renders a hardcoded list in HomeController; this table
-- is the data source for wiring that page to the database (follow-up).
CREATE TABLE IF NOT EXISTS `glossary_terms` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `term` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `definition` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  INDEX `idx_glossary_category` (`category`, `sort_order`)
) ENGINE=InnoDB;

INSERT INTO `glossary_terms` (`id`, `slug`, `term`, `category`, `definition`, `sort_order`) VALUES
(1, 'algorithm', 'Algorithm', 'Computer Science', 'A finite sequence of steps that solves a problem or completes a task.', 1),
(2, 'api', 'API', 'Web', 'Application Programming Interface: a defined contract letting programs request data or actions from each other.', 2),
(3, 'array', 'Array', 'Data Structures', 'An ordered collection stored contiguously, giving O(1) access by index.', 3),
(4, 'async-await', 'Async / Await', 'JavaScript', 'Syntax for writing asynchronous code that reads top to bottom while waiting on promises or tasks.', 4),
(5, 'big-o-notation', 'Big-O Notation', 'Algorithms', 'A way to describe how runtime or memory grows as input size increases, ignoring constants.', 5),
(6, 'binary-search', 'Binary Search', 'Algorithms', 'Searching sorted data by repeatedly halving the range, costing O(log n) comparisons.', 6),
(7, 'branch', 'Branch (Git)', 'Git', 'A movable pointer to a commit, letting work proceed in parallel lines of history.', 7),
(8, 'cascade', 'Cascade (CSS)', 'CSS', 'The rules deciding which CSS declaration wins when several match one element.', 8),
(9, 'class', 'Class', 'OOP', 'A blueprint defining the data and behaviour shared by objects created from it.', 9),
(10, 'commit', 'Commit (Git)', 'Git', 'A recorded snapshot of staged changes with a message explaining why.', 10),
(11, 'compiler', 'Compiler', 'Programming', 'A program translating source code into machine code or bytecode before execution.', 11),
(12, 'constructor', 'Constructor', 'OOP', 'A special method that initialises a new object when it is created.', 12),
(13, 'cookie', 'Cookie', 'Web', 'A small name-value pair a server asks the browser to store and send back with requests.', 13),
(14, 'csrf-token', 'CSRF Token', 'Security', 'A random per-session token validated on state-changing requests to block forged cross-site submissions.', 14),
(15, 'dom', 'DOM', 'JavaScript', 'The Document Object Model: the live tree representation of an HTML page that scripts can query and mutate.', 15),
(16, 'encapsulation', 'Encapsulation', 'OOP', 'Bundling data with the methods that use it and hiding internal state behind a controlled interface.', 16),
(17, 'exception', 'Exception', 'Programming', 'A signal that an error occurred, which code can catch and handle instead of crashing.', 17),
(18, 'flexbox', 'Flexbox', 'CSS', 'A one-dimensional layout model distributing items along a row or column axis.', 18),
(19, 'foreign-key', 'Foreign Key', 'SQL', 'A column referencing another table primary key, enforcing that linked rows exist.', 19),
(20, 'function', 'Function', 'Programming', 'A named, reusable block of code that may take inputs and return a value.', 20),
(21, 'git', 'Git', 'Git', 'A distributed version control system tracking snapshots of a project and enabling collaboration.', 21),
(22, 'hash-table', 'Hash Table', 'Data Structures', 'A structure mapping keys to buckets via a hash function for average O(1) lookup.', 22),
(23, 'html', 'HTML', 'Web', 'HyperText Markup Language: the markup describing the structure and content of web pages.', 23),
(24, 'index', 'Index (Database)', 'SQL', 'A lookup structure, often a B-tree, that speeds up searches on indexed columns.', 24),
(25, 'inheritance', 'Inheritance', 'OOP', 'A mechanism where a subclass reuses and specialises the behaviour of a parent class.', 25),
(26, 'interface', 'Interface', 'OOP', 'A contract listing methods a class promises to implement.', 26),
(27, 'join', 'JOIN (SQL)', 'SQL', 'An operation combining rows from two tables based on a related column.', 27),
(28, 'json', 'JSON', 'Web', 'JavaScript Object Notation: a lightweight text format for exchanging structured data.', 28),
(29, 'jvm', 'JVM', 'Java', 'The Java Virtual Machine: the runtime executing compiled Java bytecode on any platform.', 29),
(30, 'linq', 'LINQ', 'C#', 'Language Integrated Query: declarative filtering and projection over C# collections.', 30),
(31, 'list-comprehension', 'List Comprehension', 'Python', 'A concise expression building a list by transforming and filtering an iterable.', 31),
(32, 'oop', 'Object-Oriented Programming', 'OOP', 'A style organising code into objects that combine state and behaviour.', 32),
(33, 'ownership', 'Ownership (Rust)', 'Rust', 'Compile-time rules giving every value one owner, ensuring memory safety without a garbage collector.', 33),
(34, 'pdo', 'PDO', 'PHP', 'PHP Data Objects: a database access layer supporting prepared statements across database engines.', 34),
(35, 'prepared-statement', 'Prepared Statement', 'Security', 'A query template whose values are bound separately, preventing SQL injection.', 35),
(36, 'primary-key', 'Primary Key', 'SQL', 'A column or set of columns uniquely identifying each row in a table.', 36),
(37, 'promise', 'Promise', 'JavaScript', 'An object representing a value that will be available later, fulfilled or rejected.', 37),
(38, 'queue', 'Queue', 'Data Structures', 'A first-in, first-out collection where items leave in arrival order.', 38),
(39, 'recursion', 'Recursion', 'Algorithms', 'Solving a problem by calling the same function on smaller inputs until a base case stops it.', 39),
(40, 'responsive-design', 'Responsive Design', 'CSS', 'Designing one page that adapts its layout to any screen width.', 40),
(41, 'semantic-html', 'Semantic HTML', 'Web', 'Using elements that describe their meaning, such as header, nav, and article, for accessibility and SEO.', 41),
(42, 'session', 'Session', 'Web', 'Server-side storage tied to a browser by an ID cookie, remembering state across requests.', 42),
(43, 'sql-injection', 'SQL Injection', 'Security', 'An attack inserting malicious SQL through input; prevented by prepared statements.', 43),
(44, 'stack', 'Stack', 'Data Structures', 'A last-in, first-out collection where items are added and removed at the same end.', 44),
(45, 'transaction', 'Transaction (SQL)', 'SQL', 'A group of statements that succeed or fail together, keeping data consistent.', 45),
(46, 'variable', 'Variable', 'Programming', 'A named reference to a value stored in memory.', 46),
(47, 'xss', 'XSS', 'Security', 'Cross-Site Scripting: injecting scripts into pages others view; prevented by escaping output.', 47),
(48, 'xp', 'XP (Experience Points)', 'Gamification', 'Points awarded for learning activities, used to show progress and unlock levels.', 48)
ON DUPLICATE KEY UPDATE `term` = VALUES(`term`), `category` = VALUES(`category`), `definition` = VALUES(`definition`), `sort_order` = VALUES(`sort_order`);

-- Phase 5 instantly graded exercises: one per course (12 total), attached
-- to existing lessons. Check types: output = normalized stdout must equal
-- exercise_expected; contains = stdout/rendered text must contain it;
-- code_contains = normalized source must contain it (CSS/Git).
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
