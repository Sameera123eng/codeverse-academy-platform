<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h1>Interactive Code Playground</h1>
                <p class="muted">Write HTML, CSS, and JavaScript side by side with instant sandboxed browser preview — then run real Python, SQL, Java, C#, Rust, and PHP in the Language Lab below. No simulated output: every result is produced by actually executing your code. Editors have line numbers and syntax highlighting; press Ctrl/⌘+Enter to run.</p>
            </div>
            <div class="sandbox-btns">
                <select id="playgroundPreset" aria-label="Load starter example">
                    <option value="card">Preset: Neon Profile Card</option>
                    <option value="counter">Preset: Interactive JS Counter</option>
                    <option value="grid">Preset: Responsive CSS Grid</option>
                </select>
                <button type="button" id="pgRunBtn" class="btn btn-primary">▶ Run Live</button>
                <button type="button" id="pgResetBtn" class="btn btn-ghost">Reset</button>
                <button type="button" id="pgExpandBtn" class="btn btn-outline">Toggle Full Width</button>
            </div>
        </div>

        <div class="pg-workspace" id="pgWorkspace">
            <div class="pg-editors">
                <div class="pg-pane">
                    <div class="pg-pane-head"><span>HTML5</span><button type="button" class="copy-pane" data-target="pgHtml">Copy</button></div>
                    <textarea id="pgHtml" data-lang="html" spellcheck="false" aria-label="HTML Editor"><div class="card">
  <h2>CodeVerse Live Studio</h2>
  <p>Edit HTML, CSS, or JS and see instant updates safely inside a sandboxed iframe.</p>
  <button id="demoBtn">Click to Glow</button>
</div></textarea>
                </div>
                <div class="pg-pane">
                    <div class="pg-pane-head"><span>CSS3</span><button type="button" class="copy-pane" data-target="pgCss">Copy</button></div>
                    <textarea id="pgCss" data-lang="css" spellcheck="false" aria-label="CSS Editor">body {
  background: #090d16;
  color: #e2e8f0;
  font-family: system-ui, sans-serif;
  display: grid;
  place-items: center;
  min-height: 90vh;
  margin: 0;
}
.card {
  background: #111827;
  border: 1px solid #38bdf8;
  border-radius: 14px;
  padding: 24px;
  max-width: 360px;
  text-align: center;
  box-shadow: 0 0 24px rgba(56, 189, 248, 0.25);
}
button {
  background: #38bdf8;
  color: #090d16;
  border: none;
  padding: 10px 18px;
  border-radius: 8px;
  font-weight: 700;
  cursor: pointer;
}</textarea>
                </div>
                <div class="pg-pane">
                    <div class="pg-pane-head"><span>JavaScript (ES6+)</span><button type="button" class="copy-pane" data-target="pgJs">Copy</button></div>
                    <textarea id="pgJs" data-lang="javascript" spellcheck="false" aria-label="JavaScript Editor">document.getElementById("demoBtn").addEventListener("click", () => {
  const card = document.querySelector(".card");
  card.style.borderColor = "#a855f7";
  card.querySelector("h2").textContent = "Sandboxed JS Executed!";
});</textarea>
                </div>
            </div>

            <div class="pg-preview-wrap">
                <div class="pg-pane-head">
                    <span>Live Sandboxed Preview (<code>sandbox="allow-scripts"</code>)</span>
                    <span id="pgConsoleMsg" class="muted">Ready</span>
                </div>
                <iframe id="pgFrame" title="Playground Output Preview" sandbox="allow-scripts" class="pg-iframe"></iframe>
            </div>
        </div>
    </div>
</section>

<section class="section" id="languageLab"
         data-execute-url="<?= Security::e(View::url('/api/execute')) ?>"
         data-csrf="<?= Security::e($csrfToken) ?>">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Language Lab — Real Execution</h2>
                <p class="muted">
                    Python runs in your browser via Pyodide (WebAssembly) and SQL via sql.js
                    (SQLite/WebAssembly) against a seeded demo database
                    (<code>students</code>, <code>courses</code>, <code>enrollments</code>).
                    Java, C#, Rust, and PHP are compiled and run by Codapi
                    (api.codapi.org) through this site's server proxy — your code is sent there
                    to execute, with size, timeout, and rate limits. Codapi does not
                    support standard input for these four languages, so leave stdin empty. First Python/SQL run
                    downloads the runtime from the jsDelivr CDN and can take a few seconds.
                </p>
            </div>
            <div class="sandbox-btns">
                <select id="labLanguage" aria-label="Choose a language to run">
                    <option value="python" selected>Python — Pyodide in browser</option>
                    <option value="sql">SQL — sql.js demo database</option>
                    <option value="java">Java — Codapi</option>
                    <option value="csharp">C# — Codapi</option>
                    <option value="rust">Rust — Codapi</option>
                    <option value="php">PHP — Codapi</option>
                </select>
                <button type="button" id="labRunBtn" class="btn btn-primary">▶ Run Code</button>
                <button type="button" id="labResetBtn" class="btn btn-ghost">Reset Sample</button>
            </div>
        </div>

        <div class="pg-workspace">
            <div class="pg-pane">
                <div class="pg-pane-head">
                    <span id="labCodeLabel">Python</span>
                    <button type="button" class="copy-pane" data-target="labCode">Copy</button>
                </div>
                <textarea id="labCode" data-lang="python" spellcheck="false" aria-label="Language Lab code editor">def greet(name):
    return f"Hello, {name}! Welcome to CodeVerse."

print(greet("World"))
print("Odd squares:", [n ** 2 for n in range(1, 6) if n % 2 == 1])</textarea>
            </div>

            <div class="pg-pane">
                <div class="pg-pane-head"><span>Standard input (stdin) — one value per line, for input() / Scanner / Console.ReadLine() / read_line / fgets(STDIN)</span></div>
                <textarea id="labStdin" spellcheck="false" aria-label="Standard input for your program" placeholder="Optional input your program reads…"></textarea>
            </div>

            <div class="pg-preview-wrap">
                <div class="pg-pane-head">
                    <span>Real Output</span>
                    <span id="labStatus" class="muted" aria-live="polite">Ready</span>
                </div>
                <pre id="labOutput" class="lesson-console-box">Press “Run Code” to execute for real.</pre>
            </div>

            <p class="muted">
                SQL note: queries run against the seeded demo database; if your script creates
                its own tables that clash with the demo schema (for example
                <code>CREATE TABLE students …</code>), it is retried once on a fresh empty
                database and the output says which database was used.
                HTML/CSS/JavaScript run in the sandboxed preview above.
            </p>
        </div>
    </div>
</section>
