# Learning Paths — CodeVerse Curriculum

Phase 4 content expansion (seeded in `database/seed.sql`; existing installs
apply `database/migrations/002_content_expansion.sql`, which is idempotent
and preserves learner progress). Current catalogue:

- **12 courses, 66 lessons** — every lesson has a sanitised explanation,
  a starter-code example, an expected output, and a challenge exercise.
- **12 quizzes, 48 questions** — one 4-question quiz per course
  (multiple choice, true/false, and code questions with explanations).
- **48 glossary terms** in the `glossary_terms` table (created by both
  `seed.sql` and migration 002; the glossary page still renders a
  hardcoded list in `HomeController`, so wiring the page to this table is
  a small follow-up outside the content files).
- **4 learning paths** grouping the courses (below).

Fresh install: import `database/schema.sql`, then `database/seed.sql`.
Existing install: run migration 002 once (re-running it is safe; it uses
`ON DUPLICATE KEY UPDATE` / `INSERT IGNORE` with the same explicit IDs).
Note: course 7 was the combined `html-css` studio; it is now the HTML
course (`html`), CSS is course 8, and the CSS Grid lesson moved with it.

## Learning paths

1. **Full-Stack Web Foundations** (beginner, ~30 h) — HTML → CSS →
   JavaScript → PHP, with MySQL/SQL for data.
2. **Backend & Database Architect** (intermediate, ~36 h) — MySQL/SQL →
   Python → Java → C#.
3. **Modern Systems & Developer Tools** (advanced, ~24 h) — Rust and
   Git & GitHub.
4. **Computer Science Foundations** (intermediate, ~28 h) — Data
   Structures → Algorithms (examples in Python).

## Courses and lesson sequences


### HTML (`html`) — 6 lessons + quiz “HTML Foundations Quiz” (4 questions)

1. Anatomy of an HTML Document
2. Headings, Paragraphs & Links
3. Images & Lists
4. Tables for Tabular Data
5. Semantic HTML5 Structure
6. Forms & Input Types

### CSS (`css`) — 6 lessons + quiz “CSS Layout Quiz” (4 questions)

1. Selectors, Colors & the Cascade
2. The Box Model: Margin, Border, Padding
3. Flexbox: One-Dimensional Layout
4. Responsive CSS Grid Cards
5. Responsive Design & Media Queries
6. Variables, Transitions & Hover States

### JavaScript (`javascript`) — 6 lessons + quiz “JavaScript & DOM Mastery Quiz” (4 questions)

1. Variables & Data Types in JavaScript
2. Functions, Arrow Syntax & Scope
3. DOM Manipulation & Interactive Events
4. Modern ES6+ Array Methods
5. Objects & JSON
6. Promises, Async/Await & Fetch

### PHP (`php`) — 6 lessons + quiz “PHP & MySQL Quiz” (4 questions)

1. PHP Syntax, Variables & Echo
2. Strings & Arrays in PHP
3. Conditions, Loops & Functions
4. Forms, Superglobals & Safe Output
5. Sessions & Cookies
6. PDO & MySQL with Prepared Statements

### MySQL / SQL (`sql`) — 6 lessons + quiz “SQL & Relational Databases Quiz” (4 questions)

1. SELECT, WHERE & ORDER BY
2. Creating Tables & Querying Data
3. INSERT, UPDATE & DELETE Safely
4. INNER JOIN & Query Indexing
5. Aggregates, GROUP BY & HAVING
6. Constraints & Transactions

### Python (`python`) — 6 lessons + quiz “Python Fundamentals Assessment” (4 questions)

1. Variables & Types in Python
2. Conditionals & Loops
3. Functions & Formatted Strings in Python
4. Lists & List Comprehensions
5. Dictionaries & Sets
6. Classes, Objects & Files

### Java (`java`) — 5 lessons + quiz “Java OOP Assessment” (4 questions)

1. Java Classes & Entry Point
2. Variables, Types & Control Flow in Java
3. Encapsulation & Constructors in Java
4. Inheritance & Interfaces
5. Collections & Exception Handling

### C# (`csharp`) — 5 lessons + quiz “C# & .NET Fundamentals Quiz” (4 questions)

1. C# Classes & String Interpolation
2. Types & Control Flow in C#
3. Collections & LINQ Queries in C#
4. Classes & Properties in C#
5. Async/Await & Exceptions in C#

### Rust (`rust`) — 5 lessons + quiz “Rust Ownership & Safety Quiz” (4 questions)

1. Rust Variables, Mutability & Ownership
2. Functions & Control Flow in Rust
3. Enums & Pattern Matching with match
4. Structs & Methods
5. Result & Error Handling

### Git & GitHub (`git`) — 5 lessons + quiz “Git Workflow Quiz” (4 questions)

1. Starting a Repository: init & status
2. Stage, Commit & Read History
3. Branches & Merging
4. Remotes: Push, Pull & Clone
5. Undoing Mistakes Safely

### Data Structures (`data-structures`) — 5 lessons + quiz “Data Structures Quiz” (4 questions)

1. Arrays & Why Structure Choice Matters
2. Stacks & Queues
3. Linked Lists
4. Hash Tables & Dictionaries
5. Trees & Graphs

### Algorithms (`algorithms`) — 5 lessons + quiz “Algorithms Quiz” (4 questions)

1. Big-O Notation
2. Linear vs Binary Search
3. Sorting: Bubble, Selection & Built-in Sort
4. Recursion & Base Cases
5. Dynamic Programming: Remember Sub-answers

## Future expansion outline

The seeded sequences above are the foundation tracks. Planned deepening
(original CodeVerse content, same lesson/quiz schema, no schema change
needed): HTML media/APIs and accessibility audits; CSS animations,
container queries, and design systems; JavaScript modules, testing, and
TypeScript; PHP OOP, routing, and security hardening; SQL window
functions, views, and query optimisation; Python modules, virtual
environments, and testing; Java streams and concurrency; C# ASP.NET and
EF Core; Rust lifetimes, traits, and Cargo projects; Git rebase
workflows and CI; balanced trees, heaps, and graph algorithms
(Dijkstra, topological sort).
