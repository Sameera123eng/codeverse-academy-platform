(function () {
    'use strict';

    /*
     * CodeVerse sandbox — REAL execution for every offered language.
     * There is no simulated / pattern-matched output anywhere in this
     * file; if an engine cannot run, the learner sees the real error.
     *
     *   HTML / CSS / JavaScript : sandboxed srcdoc iframe (allow-scripts)
     *   Python                  : Pyodide (CPython/WASM) in a Web Worker
     *   SQL                     : sql.js (SQLite/WASM) in a Web Worker,
     *                             seeded demo DB (students/courses/enrollments)
     *   Java / C# / Rust / PHP  : POST /api/execute -> server proxy ->
     *                             Codapi by default (Judge0/Piston opt-in via
     *                             server env; see CodeExecutionService.php)
     *
     * Python/SQL run in blob: workers so a runaway program can be
     * terminated on timeout instead of freezing the page. The CSP that
     * permits the pinned jsDelivr CDN + blob workers is sent by
     * public/index.php on playground/lesson pages only.
     */

    var PYODIDE_VERSION = '0.26.4';
    var PYODIDE_BASE = 'https://cdn.jsdelivr.net/pyodide/v' + PYODIDE_VERSION + '/full/';
    var SQLJS_VERSION = '1.10.3';
    var SQLJS_BASE = 'https://cdn.jsdelivr.net/npm/sql.js@' + SQLJS_VERSION + '/dist/';
    var WORKER_RUN_TIMEOUT_MS = 10000;
    var MAX_OUTPUT_CHARS = 30000;

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // User JS/CSS is embedded in the preview document; escape closing tags
    // so a "</script>" sequence in learner code cannot break out of the block.
    function escapeClosingTag(code, tag) {
        return String(code).replace(new RegExp('<(\\/' + tag + ')', 'gi'), '<\\$1');
    }
    var parentOrigin = window.location.origin;

    function capOutput(text) {
        text = String(text == null ? '' : text);
        if (text.length > MAX_OUTPUT_CHARS) {
            return text.slice(0, MAX_OUTPUT_CHARS) + '\n… [output truncated at ' + MAX_OUTPUT_CHARS + ' characters]';
        }
        return text;
    }

    function normalizeLang(lang) {
        var l = String(lang || '').toLowerCase().trim();
        if (l === 'js') return 'javascript';
        if (l === 'py' || l === 'python3') return 'python';
        if (l === 'c#' || l === 'cs' || l === 'c-sharp') return 'csharp';
        if (l === 'html-css' || l === 'html5') return 'html';
        if (l === 'css3') return 'css';
        return l;
    }

    function engineDescription(lang) {
        switch (lang) {
            case 'python': return 'Python runs for real in your browser via Pyodide (WebAssembly). First run downloads the runtime and can take a few seconds.';
            case 'sql': return 'SQL runs for real in your browser via sql.js (SQLite/WebAssembly) against a seeded demo database (students, courses, enrollments).';
            case 'java': return 'Java is compiled and run for real through this site\'s server proxy (Codapi by default). Note: the public class must be named Main.';
            case 'csharp': return 'C# is compiled and run for real through this site\'s server proxy (Codapi by default).';
            case 'rust': return 'Rust is compiled and run for real through this site\'s server proxy (Codapi by default).';
            case 'php': return 'PHP is run for real through this site\'s server proxy (Codapi by default).';
            default: return '';
        }
    }


    /* ------------------------------------------------------------------ */
    /* Phase 5 code editor: line numbers + syntax highlight overlay        */
    /* Lightweight tokenizer, no external dependency. The textarea keeps  */
    /* the real text (transparent glyphs, visible caret); a <pre> behind  */
    /* it shows the highlighted copy and a gutter shows line numbers.     */
    /* Scroll is synced on every scroll/input event. Editors stay LTR     */
    /* even on RTL (Arabic) pages.                                        */
    /* ------------------------------------------------------------------ */

    var EDITOR_KEYWORDS = {
        javascript: 'const let var function return if else for while do switch case break continue new class extends super this typeof instanceof in of try catch finally throw async await yield import export from default delete void null undefined true false',
        python: 'def return if elif else for while in not and or is None True False class import from as pass break continue lambda try except finally raise with yield global nonlocal assert del print len range str int float list dict set tuple',
        php: 'echo function return if elseif else foreach while for as class public private protected static new try catch finally throw namespace use extends implements interface abstract final const var global isset empty array true false null fn match switch case break continue',
        java: 'public private protected class static void int long double float boolean char byte short if else for while do switch case break continue return new this super extends implements interface abstract final try catch finally throw throws enum package import instanceof var true false null String System',
        csharp: 'using namespace public private protected internal class static void int long double float bool char string var if else foreach for while do switch case break continue return new this base extends interface abstract virtual override sealed try catch finally throw async await true false null Console',
        rust: 'fn let mut const static struct enum impl trait pub use mod match if else for while loop break continue return in ref move self Self true false Option Some None Result Ok Err println vec',
        sql: 'SELECT FROM WHERE ORDER BY GROUP HAVING JOIN INNER LEFT RIGHT FULL OUTER ON INSERT INTO VALUES UPDATE SET DELETE CREATE TABLE PRIMARY KEY NOT NULL AND OR AS DISTINCT LIMIT OFFSET COUNT SUM AVG MIN MAX BETWEEN LIKE IN IS',
        bash: 'git init status add commit log branch checkout switch merge pull push clone remote diff reset restore stash echo cd ls mkdir rm cp mv cat',
        css: 'color background margin padding border display flex grid width height font-family font-size font-weight text-align position top left right bottom content cursor overflow gap align-items justify-content border-radius box-shadow transition transform opacity',
        html: ''
    };

    function highlightCode(code, lang) {
        lang = normalizeLang(lang);
        var keywords = {};
        (EDITOR_KEYWORDS[lang] || EDITOR_KEYWORDS.javascript).split(' ').forEach(function (w) {
            if (w) keywords[lang === 'sql' ? w.toUpperCase() : w] = true;
        });
        var pattern;
        if (lang === 'html') {
            pattern = /(<!--[\s\S]*?-->)|(<\/?[a-zA-Z][^>\s]*|\/?>)|([a-zA-Z-]+)(?==)|("[^"]*"|'[^']*')/g;
        } else if (lang === 'css') {
            pattern = /(\/\*[\s\S]*?\*\/)|("[^"]*"|'[^']*')|(#[0-9a-fA-F]{3,8}\b)|([a-zA-Z-]+)(?=\s*:)|([.#][a-zA-Z][\w-]*)|(\b\d+(?:\.\d+)?(?:px|rem|em|%|vh|vw|s|ms)?\b)/g;
        } else {
            pattern = /(\/\/[^\n]*|#[^\n]*|\/\*[\s\S]*?\*\/|--[^\n]*)|("(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|`(?:\\.|[^`\\])*`)|\b(\d+(?:\.\d+)?)\b|([A-Za-z_$][\w$]*)/g;
            if (lang === 'python' || lang === 'bash') {
                pattern = /(#[^\n]*)|("(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*')|\b(\d+(?:\.\d+)?)\b|([A-Za-z_][\w]*)/g;
            }
            if (lang === 'sql') {
                pattern = /(--[^\n]*)|('(?:''|[^'])*')|\b(\d+(?:\.\d+)?)\b|([A-Za-z_][\w]*)/g;
            }
        }
        var out = '';
        var last = 0;
        var m;
        while ((m = pattern.exec(code)) !== null) {
            out += escapeHtml(code.slice(last, m.index));
            var text = m[0];
            var cls = null;
            if (lang === 'html') {
                cls = m[1] ? 'tok-comment' : (m[2] ? 'tok-tag' : (m[3] ? 'tok-attr' : 'tok-string'));
            } else if (lang === 'css') {
                cls = m[1] ? 'tok-comment' : (m[2] ? 'tok-string' : (m[3] ? 'tok-number' : (m[4] ? 'tok-property' : (m[5] ? 'tok-selector' : 'tok-number'))));
            } else if (m[1]) {
                // In JS-like languages a leading # is not a comment; the
                // alternation only matches it for python/bash/sql patterns
                // and for preprocessor-style lines elsewhere, which is fine.
                cls = 'tok-comment';
            } else if (m[2]) {
                cls = 'tok-string';
            } else if (m[3]) {
                cls = 'tok-number';
            } else if (m[4]) {
                var key = lang === 'sql' ? text.toUpperCase() : text;
                if (keywords[key]) cls = 'tok-keyword';
                else if (/^[A-Z]/.test(text)) cls = 'tok-type';
            }
            out += cls ? '<span class="' + cls + '">' + escapeHtml(text) + '</span>' : escapeHtml(text);
            last = m.index + text.length;
            if (text.length === 0) pattern.lastIndex++;
        }
        out += escapeHtml(code.slice(last));
        // Trailing newline needs a filler so the highlight height matches.
        if (code.endsWith('\n') || code === '') out += ' ';
        return out;
    }

    var editorRegistry = new Map();

    function refreshEditor(textarea) {
        var ed = editorRegistry.get(textarea);
        if (!ed) return;
        var lang = normalizeLang(textarea.dataset.lang || ed.lang);
        ed.lang = lang;
        ed.code.innerHTML = highlightCode(textarea.value, lang);
        var lines = textarea.value.split('\n').length;
        var nums = '';
        for (var i = 1; i <= lines; i++) nums += i + '\n';
        ed.gutter.textContent = nums;
        syncEditorScroll(textarea);
    }

    function syncEditorScroll(textarea) {
        var ed = editorRegistry.get(textarea);
        if (!ed) return;
        ed.highlight.scrollTop = textarea.scrollTop;
        ed.highlight.scrollLeft = textarea.scrollLeft;
        ed.gutter.scrollTop = textarea.scrollTop;
    }

    function setEditorValue(textarea, value) {
        if (!textarea) return;
        textarea.value = value;
        refreshEditor(textarea);
    }

    function enhanceEditor(textarea, lang, runButton) {
        if (!textarea || editorRegistry.has(textarea)) return;
        textarea.dataset.lang = normalizeLang(lang || textarea.dataset.lang || 'javascript');
        var wrap = document.createElement('div');
        wrap.className = 'cv-editor';
        wrap.setAttribute('dir', 'ltr');
        var gutter = document.createElement('div');
        gutter.className = 'cv-editor-gutter';
        gutter.setAttribute('aria-hidden', 'true');
        var main = document.createElement('div');
        main.className = 'cv-editor-main';
        var highlight = document.createElement('pre');
        highlight.className = 'cv-editor-highlight';
        highlight.setAttribute('aria-hidden', 'true');
        var codeEl = document.createElement('code');
        highlight.appendChild(codeEl);

        textarea.parentNode.insertBefore(wrap, textarea);
        wrap.appendChild(gutter);
        wrap.appendChild(main);
        main.appendChild(highlight);
        main.appendChild(textarea);
        textarea.classList.add('cv-editor-input');
        textarea.setAttribute('dir', 'ltr');
        textarea.setAttribute('wrap', 'off');
        textarea.spellcheck = false;

        editorRegistry.set(textarea, {
            lang: textarea.dataset.lang, gutter: gutter,
            highlight: highlight, code: codeEl, runButton: runButton || null
        });

        textarea.addEventListener('input', function () { refreshEditor(textarea); });
        textarea.addEventListener('scroll', function () { syncEditorScroll(textarea); });
        textarea.addEventListener('keydown', function (event) {
            editorKeydown(textarea, event);
        });
        refreshEditor(textarea);
    }

    function insertAtCursor(textarea, text, selectOffset) {
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        textarea.setRangeText(text, start, end, 'end');
        if (typeof selectOffset === 'number') {
            textarea.selectionStart = textarea.selectionEnd = start + selectOffset;
        }
        refreshEditor(textarea);
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function editorKeydown(textarea, event) {
        var ed = editorRegistry.get(textarea);
        // Ctrl/Cmd+Enter runs the code where a run button exists.
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            if (ed && ed.runButton) {
                event.preventDefault();
                ed.runButton.click();
            }
            return;
        }
        if (event.key === 'Tab') {
            event.preventDefault();
            var start = textarea.selectionStart;
            var end = textarea.selectionEnd;
            var value = textarea.value;
            var lineStart = value.lastIndexOf('\n', start - 1) + 1;
            if (start === end && !event.shiftKey) {
                insertAtCursor(textarea, '    ');
                return;
            }
            var block = value.slice(lineStart, end);
            var lines = block.split('\n');
            var changed;
            if (event.shiftKey) {
                changed = lines.map(function (line) {
                    return line.replace(/^( {1,4}|\t)/, '');
                });
            } else {
                changed = lines.map(function (line) { return '    ' + line; });
            }
            var newBlock = changed.join('\n');
            textarea.setRangeText(newBlock, lineStart, end, 'select');
            textarea.selectionStart = lineStart;
            textarea.selectionEnd = lineStart + newBlock.length;
            refreshEditor(textarea);
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
            return;
        }
        // Auto-close brackets and quotes; typing the closing character
        // over an auto-inserted one just moves past it.
        var pairs = { '(': ')', '[': ']', '{': '}', '"': '"', "'": "'", '`': '`' };
        var closers = { ')': true, ']': true, '}': true, '"': true, "'": true, '`': true };
        var startPos = textarea.selectionStart;
        var nextChar = textarea.value.charAt(startPos);
        if (closers[event.key] && startPos === textarea.selectionEnd && nextChar === event.key) {
            event.preventDefault();
            textarea.selectionStart = textarea.selectionEnd = startPos + 1;
            return;
        }
        if (pairs[event.key] && !event.ctrlKey && !event.metaKey && !event.altKey) {
            // Do not auto-close quotes right after a word character
            // (apostrophes in comments/text).
            var prevChar = textarea.value.charAt(startPos - 1);
            if ((event.key === '"' || event.key === "'" || event.key === '`') && /[\w]/.test(prevChar)) return;
            event.preventDefault();
            var selected = textarea.value.slice(textarea.selectionStart, textarea.selectionEnd);
            insertAtCursor(textarea, event.key + selected + pairs[event.key], 1 + selected.length);
            if (selected) {
                textarea.selectionStart = startPos + 1;
                textarea.selectionEnd = startPos + 1 + selected.length;
            }
            return;
        }
        if (event.key === 'Enter') {
            // Keep the current line indentation on the new line; add one
            // level after an opening brace/bracket/colon (Python).
            var value2 = textarea.value;
            var pos = textarea.selectionStart;
            var lineStart2 = value2.lastIndexOf('\n', pos - 1) + 1;
            var indentMatch = value2.slice(lineStart2, pos).match(/^[ \t]*/);
            var indent = indentMatch ? indentMatch[0] : '';
            var before = value2.slice(lineStart2, pos).trimEnd();
            if (/[{[(:]$/.test(before)) indent += '    ';
            if (indent) {
                event.preventDefault();
                insertAtCursor(textarea, '\n' + indent);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Web Worker engines (Python / SQL)                                   */
    /* ------------------------------------------------------------------ */

    // Worker bodies are real functions stringified into a Blob, so this
    // file stays the single source of truth and `node --check` covers
    // the worker code too. They must not reference outer-scope variables;
    // configuration arrives as the CFG global prepended to the Blob.
    function pythonWorkerMain() {
        var pyodide = null;
        var initPromise = null;
        function init() {
            if (!initPromise) {
                initPromise = (async function () {
                    importScripts(CFG.base + 'pyodide.js');
                    pyodide = await loadPyodide({ indexURL: CFG.base });
                })();
            }
            return initPromise;
        }
        self.onmessage = async function (event) {
            var msg = event.data || {};
            if (msg.type === 'init') {
                try {
                    await init();
                    self.postMessage({ type: 'ready' });
                } catch (err) {
                    self.postMessage({ type: 'fatal', error: 'Could not load Pyodide from ' + CFG.base + ': ' + (err && err.message ? err.message : String(err)) });
                }
                return;
            }
            if (msg.type !== 'run') return;
            var outLines = [];
            var errLines = [];
            try {
                await init();
                var queue = msg.stdin ? String(msg.stdin).replace(/\r\n/g, '\n').split('\n') : [];
                if (queue.length && queue[queue.length - 1] === '') queue.pop();
                pyodide.setStdout({ batched: function (line) { outLines.push(line); } });
                pyodide.setStderr({ batched: function (line) { errLines.push(line); } });
                pyodide.setStdin({
                    stdin: function () { return queue.length ? queue.shift() : null; },
                    isatty: false
                });
                // Fresh globals per run so variables from a previous run
                // cannot leak into (and falsify) the next result.
                var namespace = pyodide.globals.get('dict')();
                try {
                    await pyodide.runPythonAsync(String(msg.code), { globals: namespace });
                } finally {
                    namespace.destroy();
                }
                self.postMessage({
                    type: 'result', id: msg.id, ok: true,
                    stdout: outLines.join('\n'), stderr: errLines.join('\n'), error: null
                });
            } catch (err) {
                self.postMessage({
                    type: 'result', id: msg.id, ok: false,
                    stdout: outLines.join('\n'), stderr: errLines.join('\n'),
                    error: err && err.message ? err.message : String(err)
                });
            }
        };
    }

    function sqlWorkerMain() {
        var SQL = null;
        var initPromise = null;
        var SEED_SQL = [
            'CREATE TABLE students (id INTEGER PRIMARY KEY, name TEXT NOT NULL, age INTEGER);',
            'CREATE TABLE courses (id INTEGER PRIMARY KEY, title TEXT NOT NULL);',
            'CREATE TABLE enrollments (student_id INTEGER NOT NULL, course_id INTEGER NOT NULL);',
            "INSERT INTO students (id, name, age) VALUES (1, 'Sameera', 22), (2, 'Marwa', 21), (3, 'Sara', 20);",
            "INSERT INTO courses (id, title) VALUES (1, 'Python'), (2, 'Java'), (3, 'SQL');",
            'INSERT INTO enrollments (student_id, course_id) VALUES (1, 1), (1, 3), (2, 2), (3, 3);'
        ].join('\n');
        var MAX_ROWS = 200;

        function init() {
            if (!initPromise) {
                initPromise = (async function () {
                    importScripts(CFG.base + 'sql-wasm.js');
                    SQL = await initSqlJs({ locateFile: function (file) { return CFG.base + file; } });
                })();
            }
            return initPromise;
        }

        function runOn(db, code) {
            var results = [];
            var completed = 0;
            var iterator = db.iterateStatements(code);
            var step = iterator.next();
            while (!step.done) {
                var stmt = step.value;
                try {
                    var columns = stmt.getColumnNames();
                    var rows = [];
                    var totalRows = 0;
                    while (stmt.step()) {
                        totalRows++;
                        if (rows.length < MAX_ROWS) {
                            rows.push(stmt.get().map(function (value) {
                                if (value instanceof Uint8Array) return '[blob ' + value.length + ' bytes]';
                                return value;
                            }));
                        }
                    }
                    results.push({
                        columns: columns,
                        rows: rows,
                        totalRows: totalRows,
                        rowsModified: columns.length ? null : db.getRowsModified()
                    });
                    completed++;
                } finally {
                    stmt.free();
                }
                step = iterator.next();
            }
            return { results: results, completed: completed };
        }

        function attempt(seeded, code) {
            var db = new SQL.Database();
            try {
                if (seeded) db.run(SEED_SQL);
                var outcome = runOn(db, code);
                return {
                    ok: true,
                    dbLabel: seeded ? 'seeded demo database (students, courses, enrollments)' : 'fresh empty database (your script built its own tables)',
                    results: outcome.results,
                    completed: outcome.completed
                };
            } catch (err) {
                return {
                    ok: false,
                    dbLabel: seeded ? 'seeded demo database' : 'fresh empty database',
                    error: err && err.message ? err.message : String(err),
                    completed: 0
                };
            } finally {
                db.close();
            }
        }

        self.onmessage = async function (event) {
            var msg = event.data || {};
            if (msg.type === 'init') {
                try {
                    await init();
                    self.postMessage({ type: 'ready' });
                } catch (err) {
                    self.postMessage({ type: 'fatal', error: 'Could not load sql.js from ' + CFG.base + ': ' + (err && err.message ? err.message : String(err)) });
                }
                return;
            }
            if (msg.type !== 'run') return;
            try {
                await init();
                // Seeded demo DB first (the documented behaviour). A
                // script that creates its own `students` table (as the
                // SQL lesson starter does) clashes with the demo schema,
                // so retry once on a fresh empty DB and say which ran.
                var first = attempt(true, String(msg.code));
                if (first.ok) {
                    self.postMessage({ type: 'result', id: msg.id, ok: true, dbLabel: first.dbLabel, results: first.results, error: null });
                    return;
                }
                var second = attempt(false, String(msg.code));
                if (second.ok) {
                    self.postMessage({ type: 'result', id: msg.id, ok: true, dbLabel: second.dbLabel, results: second.results, error: null });
                    return;
                }
                self.postMessage({
                    type: 'result', id: msg.id, ok: false, dbLabel: first.dbLabel, results: [],
                    error: 'SQLite error: ' + first.error
                });
            } catch (err) {
                self.postMessage({
                    type: 'result', id: msg.id, ok: false, dbLabel: '', results: [],
                    error: err && err.message ? err.message : String(err)
                });
            }
        };
    }

    function makeWorkerEngine(kind, workerMain, cfg, loadTimeoutMs, loadLabel) {
        var worker = null;
        var readyPromise = null;
        var pending = new Map();
        var nextId = 1;

        function teardown(reason) {
            if (worker) {
                try { worker.terminate(); } catch (_) {}
            }
            worker = null;
            readyPromise = null;
            pending.forEach(function (entry) { entry.reject(new Error(reason)); });
            pending.clear();
        }

        function ensure(onStatus) {
            if (readyPromise) return readyPromise;
            if (onStatus) onStatus(loadLabel);
            readyPromise = new Promise(function (resolve, reject) {
                var blob;
                try {
                    blob = new Blob(
                        ['var CFG = ' + JSON.stringify(cfg) + ';\n(' + workerMain.toString() + ')();'],
                        { type: 'text/javascript' }
                    );
                    worker = new Worker(URL.createObjectURL(blob));
                } catch (err) {
                    readyPromise = null;
                    reject(new Error('Could not start the ' + kind + ' worker: ' + err.message));
                    return;
                }
                var loadTimer = setTimeout(function () {
                    teardown(kind + ' runtime did not load within ' + Math.round(loadTimeoutMs / 1000) + 's (CDN unreachable?). Your code was not run.');
                    reject(new Error(kind + ' runtime did not load in time (CDN unreachable?). Your code was not run.'));
                }, loadTimeoutMs);
                worker.onmessage = function (event) {
                    var msg = event.data || {};
                    if (msg.type === 'ready') {
                        clearTimeout(loadTimer);
                        resolve();
                    } else if (msg.type === 'fatal') {
                        clearTimeout(loadTimer);
                        var message = msg.error || (kind + ' runtime failed to load.');
                        teardown(message);
                        reject(new Error(message));
                    } else if (msg.type === 'result' && pending.has(msg.id)) {
                        var entry = pending.get(msg.id);
                        pending.delete(msg.id);
                        clearTimeout(entry.timer);
                        entry.resolve(msg);
                    }
                };
                worker.onerror = function (event) {
                    clearTimeout(loadTimer);
                    var message = kind + ' worker error: ' + (event.message || 'unknown error');
                    teardown(message);
                    reject(new Error(message));
                };
                worker.postMessage({ type: 'init' });
            });
            return readyPromise;
        }

        return {
            run: async function (code, stdin, onStatus) {
                await ensure(onStatus);
                if (onStatus) onStatus('Running…');
                var id = nextId++;
                var self = this;
                return new Promise(function (resolve, reject) {
                    var timer = setTimeout(function () {
                        pending.delete(id);
                        teardown(kind + ' execution timed out.');
                        reject(new Error(kind + ' execution timed out after ' + Math.round(WORKER_RUN_TIMEOUT_MS / 1000) + 's and was terminated (possible infinite loop). The runtime will reload on the next run.'));
                    }, WORKER_RUN_TIMEOUT_MS);
                    pending.set(id, { resolve: resolve, reject: reject, timer: timer });
                    worker.postMessage({ type: 'run', id: id, code: code, stdin: stdin || '' });
                    void self;
                });
            }
        };
    }

    var pythonEngine = makeWorkerEngine('Python', pythonWorkerMain, { base: PYODIDE_BASE }, 60000,
        'Loading Pyodide (Python/WebAssembly) from CDN — first run only…');
    var sqlEngine = makeWorkerEngine('SQL', sqlWorkerMain, { base: SQLJS_BASE }, 30000,
        'Loading sql.js (SQLite/WebAssembly) from CDN — first run only…');

    function formatSqlResult(msg) {
        var lines = ['[sql.js SQLite — ' + msg.dbLabel + ']'];
        if (!msg.results.length) {
            lines.push('(no statements executed)');
        }
        msg.results.forEach(function (result) {
            if (result.columns.length) {
                lines.push(result.columns.join(' | '));
                result.rows.forEach(function (row) {
                    lines.push(row.map(function (v) { return v === null ? 'NULL' : String(v); }).join(' | '));
                });
                lines.push('(' + result.totalRows + (result.totalRows === 1 ? ' row' : ' rows')
                    + (result.totalRows > result.rows.length ? ', showing first ' + result.rows.length : '') + ')');
            } else {
                lines.push('Statement executed. Rows modified: ' + result.rowsModified);
            }
        });
        return lines.join('\n');
    }

    /* ------------------------------------------------------------------ */
    /* Server-proxy engine (Java / C# / Rust / PHP via Judge0/Piston)      */
    /* ------------------------------------------------------------------ */

    function csrfToken() {
        var lab = document.getElementById('languageLab');
        if (lab && lab.dataset.csrf) return lab.dataset.csrf;
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function executeUrl() {
        var lab = document.getElementById('languageLab');
        if (lab && lab.dataset.executeUrl) return lab.dataset.executeUrl;
        // Lesson pages have no lab element; derive the front-controller
        // URL from the base-url meta the layout always emits
        // ('' -> /index.php/api/execute, '/public' -> /public/index.php/api/execute).
        var meta = document.querySelector('meta[name="base-url"]');
        var base = meta ? (meta.getAttribute('content') || '') : '';
        return base.replace(/\/$/, '') + '/index.php/api/execute';
    }

    async function runViaProxy(lang, code, stdin, onStatus) {
        if (onStatus) onStatus('Compiling and running via execution API…');
        var controller = new AbortController();
        var timer = setTimeout(function () { controller.abort(); }, 40000);
        var response;
        try {
            response = await fetch(executeUrl(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ _csrf: csrfToken(), language: lang, code: code, stdin: stdin || '' }),
                signal: controller.signal
            });
        } catch (err) {
            if (err && err.name === 'AbortError') {
                throw new Error('Execution request timed out after 40s. Your code may not have run.');
            }
            throw new Error('Could not reach the execution endpoint: ' + (err && err.message ? err.message : String(err)));
        } finally {
            clearTimeout(timer);
        }
        var data = null;
        try { data = await response.json(); } catch (_) {}
        if (!data) {
            throw new Error('Execution endpoint returned HTTP ' + response.status + ' with no readable result.');
        }
        if (!data.ok) {
            throw new Error(data.error || ('Execution failed (HTTP ' + response.status + ').'));
        }
        var providerLabel = data.provider === 'piston' ? 'Piston API' : (data.provider === 'judge0' ? 'Judge0 CE' : 'Codapi');
        var lines = ['[' + (data.version ? data.version : lang) + ' via ' + providerLabel + ']'];
        if (data.status_description && data.status_description !== 'Accepted') {
            lines.push('[status: ' + data.status_description + ']');
        }
        if (data.compile && (data.compile.stdout || data.compile.stderr)) {
            lines.push('--- compile output ---');
            if (data.compile.stdout) lines.push(data.compile.stdout.replace(/\n$/, ''));
            if (data.compile.stderr) lines.push(data.compile.stderr.replace(/\n$/, ''));
        }
        var run = data.run || { stdout: '', stderr: '', code: null, signal: null };
        if (run.stdout) lines.push(run.stdout.replace(/\n$/, ''));
        if (run.stderr) {
            lines.push('--- stderr ---');
            lines.push(run.stderr.replace(/\n$/, ''));
        }
        if (!run.stdout && !run.stderr && !(data.compile && (data.compile.stdout || data.compile.stderr))) {
            lines.push('(program produced no output)');
        }
        if (run.signal) {
            lines.push('[terminated by signal ' + run.signal + ']');
        } else if (typeof run.code === 'number' && run.code !== 0) {
            lines.push('[exit code ' + run.code + ']');
        }
        return lines.join('\n');
    }

    /* ------------------------------------------------------------------ */
    /* Unified entry point                                                 */
    /* ------------------------------------------------------------------ */

    async function runLanguage(lang, code, stdin, onStatus) {
        lang = normalizeLang(lang);
        if (lang === 'python') {
            var py = await pythonEngine.run(code, stdin, onStatus);
            var pyText = '';
            if (py.stdout) pyText += py.stdout + '\n';
            if (py.stderr) pyText += py.stderr + '\n';
            if (!py.ok) {
                throw new Error(capOutput((pyText ? pyText + '\n' : '') + (py.error || 'Python error')));
            }
            return capOutput(pyText ? pyText.replace(/\n$/, '') : '(program produced no output)');
        }
        if (lang === 'sql') {
            var sql = await sqlEngine.run(code, stdin, onStatus);
            if (!sql.ok) {
                throw new Error(sql.error || 'SQL error');
            }
            return capOutput(formatSqlResult(sql));
        }
        if (lang === 'java' || lang === 'csharp' || lang === 'rust' || lang === 'php') {
            return capOutput(await runViaProxy(lang, code, stdin, onStatus));
        }
        throw new Error('Real execution is not available for "' + lang + '" in this sandbox.');
    }

    /* ------------------------------------------------------------------ */
    /* Lesson sandbox                                                      */
    /* ------------------------------------------------------------------ */

    var lessonEditor = document.getElementById('lessonCodeEditor');
    var lessonBackup = document.getElementById('lessonStarterBackup');
    var lessonFrame = document.getElementById('lessonSandboxFrame');
    var lessonConsole = document.getElementById('lessonConsoleOut');
    var btnRunLesson = document.getElementById('btnRunLessonCode');
    var btnCopyLesson = document.getElementById('btnCopyLessonCode');
    var btnResetLesson = document.getElementById('btnResetLessonCode');
    var lessonRunning = false;
    var lessonLogStarted = false;

    function lessonLang() {
        return normalizeLang(lessonEditor ? lessonEditor.dataset.lang : 'javascript');
    }

    function renderLessonText(title, text) {
        if (!lessonFrame) return;
        lessonFrame.srcdoc = '<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:14px;background:#0d071d;color:#f5f3ff;">'
            + '<div style="font-size:12px;color:#c084fc;margin-bottom:8px;">' + escapeHtml(title) + '</div>'
            + '<pre style="background:#170d2e;border:1px solid rgba(192,132,252,0.32);border-radius:10px;padding:12px;color:#f3e8ff;white-space:pre-wrap;margin:0;">'
            + escapeHtml(text) + '</pre></body></html>';
    }

    function showLessonPlaceholder() {
        var lang = lessonLang();
        var text = 'Press “Run Code” to execute this ' + lang + ' code for real.\n\n' + engineDescription(lang);
        if (lessonConsole) lessonConsole.textContent = text;
        renderLessonText(lang.toUpperCase() + ' — ready', text);
    }

    function consoleBridge(flag) {
        return '<script>\n'
            + '(function(){\n'
            + '  var send = function(lvl, args) {\n'
            + '    var msg = Array.from(args).map(function(a){ return typeof a === "object" ? JSON.stringify(a) : String(a); }).join(" ");\n'
            + '    parent.postMessage({ ' + flag + ': true, level: lvl, message: msg }, ' + JSON.stringify(parentOrigin) + ');\n'
            + '  };\n'
            + '  var origLog = console.log;\n'
            + '  var origErr = console.error;\n'
            + '  console.log = function(){ send("log", arguments); origLog.apply(console, arguments); };\n'
            + '  console.error = function(){ send("error", arguments); origErr.apply(console, arguments); };\n'
            + '  window.onerror = function(msg, src, line){ send("error", [msg + " (line " + line + ")"]); };\n'
            + '})();\n'
            + '<\/script>';
    }

    async function runLessonCode() {
        if (!lessonEditor || !lessonFrame || lessonRunning) return;
        var code = lessonEditor.value;
        var lang = lessonLang();
        lessonLogStarted = false;

        if (lang === 'html') {
            if (lessonConsole) lessonConsole.textContent = 'Rendering HTML in sandboxed iframe…';
            lessonFrame.srcdoc = consoleBridge('__cv_lesson_log') + code;
            return;
        }
        if (lang === 'css') {
            if (lessonConsole) lessonConsole.textContent = 'Rendering CSS in sandboxed iframe…';
            lessonFrame.srcdoc = '<!doctype html><html><head><style>' + escapeClosingTag(code, 'style')
                + '</style></head><body><div class="card"><h2>CSS Preview</h2><p>Your stylesheet is applied to this sample markup.</p><button>Button</button></div></body></html>';
            return;
        }
        if (lang === 'javascript') {
            if (lessonConsole) lessonConsole.textContent = 'Running JavaScript in sandboxed iframe…';
            lessonFrame.srcdoc = '<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:14px;background:#0d071d;color:#f5f3ff;">'
                + '<div style="font-size:12px;color:#c084fc;margin-bottom:8px;">JavaScript — sandboxed iframe</div>'
                + '<div id="out" style="background:#170d2e;border:1px solid rgba(192,132,252,0.3);border-radius:10px;padding:12px;font-family:monospace;white-space:pre-wrap;"></div>'
                + consoleBridge('__cv_lesson_log')
                + '<script>\n'
                + '(function(){\n'
                + '  var box = document.getElementById("out");\n'
                + '  var origLog = console.log;\n'
                + '  var origErr = console.error;\n'
                + '  console.log = function(){ var d=document.createElement("div"); d.textContent=Array.from(arguments).map(function(a){return typeof a==="object"?JSON.stringify(a):String(a);}).join(" "); box.appendChild(d); origLog.apply(console, arguments); };\n'
                + '  console.error = function(){ var d=document.createElement("div"); d.style.color="#f87171"; d.textContent=Array.from(arguments).map(function(a){return typeof a==="object"?JSON.stringify(a):String(a);}).join(" "); box.appendChild(d); origErr.apply(console, arguments); };\n'
                + '  try { ' + escapeClosingTag(code, 'script') + ' } catch (err) { console.error(err.message); }\n'
                + '})();\n'
                + '<\/script></body></html>';
            return;
        }

        // Python / SQL / Java / C# / Rust / PHP: real execution.
        // Lesson pages have no stdin field, so stdin is empty here;
        // the playground Language Lab provides a stdin box.
        lessonRunning = true;
        if (btnRunLesson) btnRunLesson.disabled = true;
        var setStatus = function (text) {
            if (lessonConsole) lessonConsole.textContent = text;
            renderLessonText(lang.toUpperCase() + ' — running', text);
        };
        setStatus('Running…');
        try {
            var output = await runLanguage(lang, code, '', setStatus);
            if (lessonConsole) lessonConsole.textContent = output;
            renderLessonText(lang.toUpperCase() + ' — real output', output);
        } catch (err) {
            var message = 'Error: ' + (err && err.message ? err.message : String(err));
            if (lessonConsole) lessonConsole.textContent = message;
            renderLessonText(lang.toUpperCase() + ' — error', message);
        } finally {
            lessonRunning = false;
            if (btnRunLesson) btnRunLesson.disabled = false;
        }
    }

    window.addEventListener('message', function (event) {
        var d = event.data;
        if (!d || typeof d !== 'object') return;
        var fromLesson = lessonFrame && event.source === lessonFrame.contentWindow;
        var pgFrameEl = document.getElementById('pgFrame');
        var fromPlayground = pgFrameEl && event.source === pgFrameEl.contentWindow;
        if (!fromLesson && !fromPlayground) return;
        if (typeof d.message !== 'string') return;
        if (fromLesson && d.__cv_lesson_log && lessonConsole) {
            var prefix = d.level === 'error' ? '[ERROR] ' : '[LOG] ';
            if (!lessonLogStarted) {
                lessonConsole.textContent = prefix + d.message;
                lessonLogStarted = true;
            } else {
                lessonConsole.textContent += '\n' + prefix + d.message;
            }
        }
        if (fromPlayground && d.__cv_pg_log) {
            var pgMsg = document.getElementById('pgConsoleMsg');
            if (pgMsg) pgMsg.textContent = (d.level === 'error' ? 'Error: ' : 'Output: ') + d.message;
        }
    });

    if (btnRunLesson) btnRunLesson.addEventListener('click', runLessonCode);
    if (btnResetLesson && lessonEditor) {
        btnResetLesson.addEventListener('click', function () {
            if (lessonBackup) setEditorValue(lessonEditor, lessonBackup.value);
            var lang = lessonLang();
            if (lang === 'html' || lang === 'css' || lang === 'javascript') {
                runLessonCode();
            } else {
                // Do not burn an execution-API/Pyodide run just for resetting.
                showLessonPlaceholder();
            }
        });
    }
    if (btnCopyLesson && lessonEditor) {
        btnCopyLesson.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(lessonEditor.value);
                var orig = btnCopyLesson.textContent;
                btnCopyLesson.textContent = '✓ Copied';
                setTimeout(function () { btnCopyLesson.textContent = orig; }, 1400);
            } catch (_) {}
        });
    }
    if (lessonEditor && lessonFrame) {
        var initialLang = lessonLang();
        if (initialLang === 'html' || initialLang === 'css' || initialLang === 'javascript') {
            runLessonCode();
        } else {
            // Auto-running on page load would download Pyodide or spend
            // execution-API runs for every visitor; wait for Run.
            showLessonPlaceholder();
        }
    }

    /* ------------------------------------------------------------------ */
    /* Lesson progress / bookmark / notes (unchanged behaviour)            */
    /* ------------------------------------------------------------------ */

    var bannerEl = document.getElementById('lessonActionBanner');
    var btnComplete = document.getElementById('btnToggleComplete');
    var btnBookmark = document.getElementById('btnToggleBookmark');
    var btnSaveNote = document.getElementById('btnSaveNote');
    var noteInput = document.getElementById('lessonNoteInput');
    var noteStatus = document.getElementById('noteStatus');

    async function postJson(url, body) {
        var res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body)
        });
        return res.json();
    }

    if (btnComplete) {
        btnComplete.addEventListener('click', async function () {
            try {
                var res = await postJson(btnComplete.dataset.url, {
                    _csrf: btnComplete.dataset.csrf,
                    lesson_id: Number(btnComplete.dataset.lessonId)
                });
                if (res.ok) {
                    var done = Boolean(res.completed);
                    btnComplete.textContent = done
                        ? '✓ Completed'
                        : 'Mark as Complete' + (res.xp_already_awarded ? '' : ' (+25 XP)');
                    btnComplete.classList.toggle('btn-success', done);
                    btnComplete.classList.toggle('btn-primary', !done);
                    if (bannerEl) {
                        bannerEl.textContent = !done
                            ? 'Lesson completion removed.'
                            : (res.xp_awarded > 0
                                ? 'Lesson marked as completed! +' + res.xp_awarded + ' XP earned.'
                                : 'Lesson marked as completed! (XP already earned for this lesson.)');
                    }
                }
            } catch (_) {}
        });
    }

    if (btnBookmark) {
        btnBookmark.addEventListener('click', async function () {
            try {
                var res = await postJson(btnBookmark.dataset.url, {
                    _csrf: btnBookmark.dataset.csrf,
                    lesson_id: Number(btnBookmark.dataset.lessonId)
                });
                if (res.ok) {
                    var saved = Boolean(res.bookmarked);
                    btnBookmark.textContent = saved ? '★ Bookmarked' : '☆ Bookmark';
                    if (bannerEl) bannerEl.textContent = saved ? 'Added to your bookmarks.' : 'Removed from bookmarks.';
                }
            } catch (_) {}
        });
    }

    if (btnSaveNote && noteInput) {
        btnSaveNote.addEventListener('click', async function () {
            try {
                var res = await postJson(btnSaveNote.dataset.url, {
                    _csrf: btnSaveNote.dataset.csrf,
                    lesson_id: Number(btnSaveNote.dataset.lessonId),
                    note_text: noteInput.value
                });
                if (noteStatus) noteStatus.textContent = res.ok ? '✓ Saved to database' : (res.error || 'Error saving note');
            } catch (_) {
                if (noteStatus) noteStatus.textContent = 'Error saving note';
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Playground: HTML/CSS/JS panes (unchanged behaviour)                 */
    /* ------------------------------------------------------------------ */

    var pgHtml = document.getElementById('pgHtml');
    var pgCss = document.getElementById('pgCss');
    var pgJs = document.getElementById('pgJs');
    var pgFrame = document.getElementById('pgFrame');
    var pgRunBtn = document.getElementById('pgRunBtn');
    var pgResetBtn = document.getElementById('pgResetBtn');
    var pgExpandBtn = document.getElementById('pgExpandBtn');
    var pgPreset = document.getElementById('playgroundPreset');
    var pgWorkspace = document.getElementById('pgWorkspace');
    var pgConsoleMsg = document.getElementById('pgConsoleMsg');

    var presets = {
        card: {
            html: '<div class="card">\n  <h2>Sameera Khaled ALTASHI</h2>\n  <p>Violet Nebula Interactive Card — Edit HTML, CSS &amp; JS live.</p>\n  <button id="demoBtn">Trigger Glow</button>\n</div>',
            css: 'body {\n  background: radial-gradient(circle at top, #241047, #090514);\n  color: #f5f3ff;\n  font-family: system-ui, sans-serif;\n  display: grid;\n  place-items: center;\n  min-height: 92vh;\n  margin: 0;\n}\n.card {\n  background: rgba(25, 14, 52, 0.9);\n  border: 1px solid #c084fc;\n  border-radius: 16px;\n  padding: 26px;\n  max-width: 360px;\n  text-align: center;\n  box-shadow: 0 0 32px rgba(168, 85, 247, 0.35);\n}\nbutton {\n  background: linear-gradient(135deg, #9333ea, #c084fc);\n  color: #ffffff;\n  border: none;\n  padding: 10px 20px;\n  border-radius: 10px;\n  font-weight: 700;\n  cursor: pointer;\n}',
            js: 'document.getElementById("demoBtn")?.addEventListener("click", () => {\n  const card = document.querySelector(".card");\n  card.style.boxShadow = "0 0 46px rgba(216, 180, 254, 0.75)";\n  card.querySelector("p").textContent = "Interactive JS state updated!";\n  console.log("Glow triggered!");\n});'
        },
        counter: {
            html: '<div class="box">\n  <h2>Interactive Counter</h2>\n  <p id="countVal">0</p>\n  <button id="incBtn">+ Increment</button>\n</div>',
            css: 'body { background: #090514; color: #f5f3ff; font-family: system-ui, sans-serif; display: grid; place-items: center; min-height: 92vh; margin: 0; }\n.box { text-align: center; background: #180d30; border: 1px solid #a855f7; padding: 28px; border-radius: 16px; }\n#countVal { font-size: 2.5rem; font-weight: 800; color: #d8b4fe; margin: 12px 0; }\nbutton { background: #9333ea; color: #fff; border: 0; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: 700; }',
            js: 'let n = 0;\ndocument.getElementById("incBtn")?.addEventListener("click", () => {\n  n += 1;\n  document.getElementById("countVal").textContent = n;\n  console.log("Counter:", n);\n});'
        },
        grid: {
            html: '<div class="grid">\n  <div class="tile">Python</div>\n  <div class="tile">JavaScript</div>\n  <div class="tile">SQL</div>\n  <div class="tile">Rust</div>\n</div>',
            css: 'body { background: #090514; color: #fff; font-family: system-ui, sans-serif; padding: 24px; margin: 0; }\n.grid { display: grid; grid-template-columns: repeat(2, minmax(120px, 1fr)); gap: 14px; }\n.tile { background: linear-gradient(135deg, rgba(147,51,234,0.35), rgba(88,28,135,0.25)); border: 1px solid rgba(192,132,252,0.45); padding: 22px; border-radius: 12px; text-align: center; font-weight: 700; }',
            js: 'console.log("Grid layout rendered.");'
        }
    };

    var initHtml = pgHtml ? pgHtml.value : '';
    var initCss = pgCss ? pgCss.value : '';
    var initJs = pgJs ? pgJs.value : '';

    function runPlayground() {
        if (!pgHtml || !pgCss || !pgJs || !pgFrame) return;
        pgFrame.srcdoc = '<!doctype html><html><head><style>' + escapeClosingTag(pgCss.value, 'style')
            + '</style></head><body>' + pgHtml.value + consoleBridge('__cv_pg_log')
            + '<script>try{' + escapeClosingTag(pgJs.value, 'script')
            + '}catch(e){console.error(e.message);}<\/script></body></html>';
        if (pgConsoleMsg) pgConsoleMsg.textContent = 'Rendered live';
    }

    if (pgRunBtn) pgRunBtn.addEventListener('click', runPlayground);
    if (pgResetBtn) {
        pgResetBtn.addEventListener('click', function () {
            if (pgHtml) setEditorValue(pgHtml, initHtml);
            if (pgCss) setEditorValue(pgCss, initCss);
            if (pgJs) setEditorValue(pgJs, initJs);
            runPlayground();
        });
    }
    if (pgExpandBtn && pgWorkspace) {
        pgExpandBtn.addEventListener('click', function () {
            pgWorkspace.classList.toggle('is-expanded');
        });
    }
    if (pgPreset) {
        pgPreset.addEventListener('change', function () {
            var p = presets[pgPreset.value];
            if (p) {
                if (pgHtml) setEditorValue(pgHtml, p.html);
                if (pgCss) setEditorValue(pgCss, p.css);
                if (pgJs) setEditorValue(pgJs, p.js);
                runPlayground();
            }
        });
    }

    document.querySelectorAll('.copy-pane').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            var target = document.getElementById(btn.dataset.target);
            if (!target) return;
            try {
                await navigator.clipboard.writeText(target.value);
                var old = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = old; }, 1200);
            } catch (_) {}
        });
    });

    if (pgHtml && pgFrame) runPlayground();

    /* ------------------------------------------------------------------ */
    /* Playground: Language Lab (Python/SQL/Java/C#/Rust/PHP)              */
    /* ------------------------------------------------------------------ */

    var labLanguage = document.getElementById('labLanguage');
    var labCode = document.getElementById('labCode');
    var labStdin = document.getElementById('labStdin');
    var labRunBtn = document.getElementById('labRunBtn');
    var labResetBtn = document.getElementById('labResetBtn');
    var labOutput = document.getElementById('labOutput');
    var labStatus = document.getElementById('labStatus');
    var labCodeLabel = document.getElementById('labCodeLabel');

    var labSamples = {
        python: {
            label: 'Python — Pyodide in your browser',
            code: 'def greet(name):\n    return f"Hello, {name}! Welcome to CodeVerse."\n\nprint(greet("World"))\nprint("Odd squares:", [n ** 2 for n in range(1, 6) if n % 2 == 1])'
        },
        sql: {
            label: 'SQL — sql.js demo database (students, courses, enrollments)',
            code: 'SELECT s.name, c.title\nFROM students s\nINNER JOIN enrollments e ON s.id = e.student_id\nINNER JOIN courses c ON c.id = e.course_id\nORDER BY s.name, c.title;'
        },
        java: {
            label: 'Java — compiled & run via Codapi (public class must be Main)',
            code: 'public class Main {\n    public static void main(String[] args) {\n        String platform = "CodeVerse Java";\n        System.out.println("Hello from " + platform + "!");\n        System.out.println("15 + 27 = " + (15 + 27));\n    }\n}'
        },
        csharp: {
            label: 'C# — compiled & run via Codapi',
            code: 'using System;\n\npublic class Greeter {\n    public string SayHello(string name) => $"Hello, {name}!";\n\n    public static void Main() {\n        var greeter = new Greeter();\n        Console.WriteLine(greeter.SayHello("World"));\n    }\n}'
        },
        rust: {
            label: 'Rust — compiled & run via Codapi',
            code: 'fn main() {\n    let language = "Rust";\n    let mut version = 1;\n    version += 1;\n    println!("Mastering {} v{}", language, version);\n}'
        },
        php: {
            label: 'PHP — run via Codapi',
            code: '<?php\n$name = "World";\necho "Hello, $name! Welcome to CodeVerse.\\n";\n$squares = array_map(fn($n) => $n ** 2, [1, 2, 3, 4]);\necho "Squares: " . implode(", ", $squares) . "\\n";'
        }
    };

    if (labLanguage && labCode && labRunBtn && labOutput) {
        var labBuffers = {}; // lang -> {code, stdin}, so switching never loses edits
        var labCurrent = normalizeLang(labLanguage.value);
        var labRunning = false;

        function labShowSample(lang) {
            var sample = labSamples[lang];
            if (!sample) return;
            labCode.dataset.lang = normalizeLang(lang);
            setEditorValue(labCode, sample.code);
            if (labStdin) labStdin.value = '';
            if (labCodeLabel) labCodeLabel.textContent = sample.label;
        }

        // Keep the server-rendered Python sample in sync with labSamples.
        labShowSample(labCurrent);

        labLanguage.addEventListener('change', function () {
            labBuffers[labCurrent] = {
                code: labCode.value,
                stdin: labStdin ? labStdin.value : ''
            };
            labCurrent = normalizeLang(labLanguage.value);
            var saved = labBuffers[labCurrent];
            if (saved) {
                labCode.dataset.lang = labCurrent;
                setEditorValue(labCode, saved.code);
                if (labStdin) labStdin.value = saved.stdin;
                if (labCodeLabel && labSamples[labCurrent]) labCodeLabel.textContent = labSamples[labCurrent].label;
            } else {
                labShowSample(labCurrent);
            }
            if (labStatus) labStatus.textContent = 'Ready';
        });

        if (labResetBtn) {
            labResetBtn.addEventListener('click', function () {
                delete labBuffers[labCurrent];
                labShowSample(labCurrent);
                if (labStatus) labStatus.textContent = 'Sample restored';
            });
        }

        labRunBtn.addEventListener('click', async function () {
            if (labRunning) return;
            labRunning = true;
            labRunBtn.disabled = true;
            var setStatus = function (text) {
                if (labStatus) labStatus.textContent = text;
            };
            setStatus('Running…');
            try {
                var output = await runLanguage(
                    labCurrent,
                    labCode.value,
                    labStdin ? labStdin.value : '',
                    setStatus
                );
                labOutput.textContent = output;
                setStatus('Finished');
            } catch (err) {
                labOutput.textContent = 'Error: ' + (err && err.message ? err.message : String(err));
                setStatus('Error');
            } finally {
                labRunning = false;
                labRunBtn.disabled = false;
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Phase 5 instantly graded lesson exercises                           */
    /* Check types: output (normalized stdout equals expected),           */
    /* contains (normalized stdout/rendered text contains expected),      */
    /* code_contains (normalized source contains expected; used where     */
    /* execution cannot judge, e.g. CSS and Git commands).                */
    /* ------------------------------------------------------------------ */

    function normalizeOutput(text) {
        return String(text == null ? '' : text)
            .replace(/\r\n/g, '\n')
            .split('\n')
            .map(function (line) { return line.replace(/[ \t]+$/, ''); })
            .join('\n')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    }

    function normalizeCode(text) {
        return String(text == null ? '' : text)
            .toLowerCase()
            .replace(/\s+/g, ' ')
            .trim();
    }

    // runLanguage output carries an engine header line such as
    // "[Codapi php sandbox via Codapi]" or the sql.js banner; grading
    // compares the program output, not the banner.
    function stripEngineHeader(text) {
        var lines = String(text == null ? '' : text).split('\n');
        if (lines.length && /^\[.*\]$/.test(lines[0].trim())) lines.shift();
        if (lines.length && /^\[status:.*\]$/.test(lines[0].trim())) lines.shift();
        return lines.join('\n');
    }

    function runInCaptureFrame(buildDoc) {
        return new Promise(function (resolve, reject) {
            var frame = document.createElement('iframe');
            frame.setAttribute('sandbox', 'allow-scripts');
            frame.style.display = 'none';
            frame.title = 'Exercise check';
            var done = false;
            var timer = setTimeout(function () {
                finish(new Error('Exercise check timed out after 4s.'));
            }, 4000);
            function finish(err, value) {
                if (done) return;
                done = true;
                clearTimeout(timer);
                window.removeEventListener('message', onMessage);
                frame.remove();
                if (err) reject(err); else resolve(value);
            }
            function onMessage(event) {
                if (event.source !== frame.contentWindow) return;
                var d = event.data;
                if (!d || !d.__cv_exercise) return;
                if (d.error) finish(new Error(d.error));
                else finish(null, d.text || '');
            }
            window.addEventListener('message', onMessage);
            document.body.appendChild(frame);
            frame.srcdoc = buildDoc();
        });
    }

    function captureJavaScript(code) {
        return runInCaptureFrame(function () {
            return '<!doctype html><html><body><script>\n'
                + '(function(){\n'
                + '  var lines = [];\n'
                + '  var fmt = function(a){ return typeof a === "object" ? JSON.stringify(a) : String(a); };\n'
                + '  console.log = function(){ lines.push(Array.from(arguments).map(fmt).join(" ")); };\n'
                + '  console.error = function(){ lines.push("[ERROR] " + Array.from(arguments).map(fmt).join(" ")); };\n'
                + '  try {\n' + escapeClosingTag(code, 'script') + '\n'
                + '    parent.postMessage({ __cv_exercise: true, text: lines.join("\\n") }, ' + JSON.stringify(parentOrigin) + ');\n'
                + '  } catch (err) {\n'
                + '    parent.postMessage({ __cv_exercise: true, error: err.message, text: lines.join("\\n") }, ' + JSON.stringify(parentOrigin) + ');\n'
                + '  }\n'
                + '})();\n'
                + '<\/script></body></html>';
        });
    }

    function captureRenderedText(html) {
        return runInCaptureFrame(function () {
            return '<!doctype html><html><body>' + html
                + '<script>\n'
                + 'window.addEventListener("load", function(){\n'
                + '  parent.postMessage({ __cv_exercise: true, text: document.body.innerText || "" }, ' + JSON.stringify(parentOrigin) + ');\n'
                + '});\n'
                + '<\/script></body></html>';
        });
    }

    async function exerciseActualOutput(lang, code) {
        if (lang === 'javascript') return captureJavaScript(code);
        if (lang === 'html') return captureRenderedText(code);
        if (lang === 'css' || lang === 'bash' || lang === 'git') {
            throw new Error('This exercise is checked from your code, not by running it.');
        }
        var output = await runLanguage(lang, code, '', null);
        return stripEngineHeader(output);
    }

    function gradeExercise(checkType, expected, actual) {
        if (checkType === 'code_contains') {
            return normalizeCode(actual).indexOf(normalizeCode(expected)) !== -1;
        }
        if (checkType === 'contains') {
            return normalizeOutput(actual).indexOf(normalizeOutput(expected)) !== -1;
        }
        return normalizeOutput(actual) === normalizeOutput(expected);
    }

    var exerciseBox = document.getElementById('exerciseBox');
    var btnCheckExercise = document.getElementById('btnCheckExercise');
    var exerciseFeedback = document.getElementById('exerciseFeedback');
    var exerciseDataEl = document.getElementById('exerciseData');
    if (exerciseBox && btnCheckExercise && exerciseFeedback && exerciseDataEl && lessonEditor) {
        var exercise = null;
        try { exercise = JSON.parse(exerciseDataEl.textContent); } catch (_) {}
        if (exercise) {
            var checking = false;
            btnCheckExercise.addEventListener('click', async function () {
                if (checking) return;
                checking = true;
                btnCheckExercise.disabled = true;
                exerciseFeedback.className = 'exercise-feedback is-checking';
                exerciseFeedback.textContent = 'Checking…';
                var code = lessonEditor.value;
                var actual = '';
                try {
                    actual = exercise.check_type === 'code_contains'
                        ? code
                        : await exerciseActualOutput(lessonLang(), code);
                    var passed = gradeExercise(exercise.check_type, exercise.expected, actual);
                    if (passed) {
                        exerciseFeedback.className = 'exercise-feedback is-pass';
                        exerciseFeedback.innerHTML = '<strong>✓ Correct!</strong> Your '
                            + (exercise.check_type === 'code_contains' ? 'code' : 'output')
                            + ' matches the exercise. Well done.';
                    } else {
                        exerciseFeedback.className = 'exercise-feedback is-fail';
                        exerciseFeedback.innerHTML = '<strong>✗ Not yet.</strong> Compare expected and actual, then try again.'
                            + '<div class="exercise-compare"><div><span>Expected</span><pre>'
                            + escapeHtml(exercise.expected) + '</pre></div>'
                            + '<div><span>Actual</span><pre>'
                            + escapeHtml(actual === '' ? '(no output)' : actual) + '</pre></div></div>';
                    }
                } catch (err) {
                    exerciseFeedback.className = 'exercise-feedback is-fail';
                    exerciseFeedback.innerHTML = '<strong>✗ Could not check:</strong> '
                        + escapeHtml(err && err.message ? err.message : String(err))
                        + '<div class="exercise-compare"><div><span>Expected</span><pre>'
                        + escapeHtml(exercise.expected) + '</pre></div></div>';
                } finally {
                    checking = false;
                    btnCheckExercise.disabled = false;
                }
            });
        }
    }

    /* ------------------------------------------------------------------ */
    /* Enhance every code textarea with the Phase 5 editor                 */
    /* ------------------------------------------------------------------ */

    enhanceEditor(lessonEditor, lessonEditor ? lessonEditor.dataset.lang : 'javascript', btnRunLesson);
    enhanceEditor(pgHtml, 'html', pgRunBtn);
    enhanceEditor(pgCss, 'css', pgRunBtn);
    enhanceEditor(pgJs, 'javascript', pgRunBtn);
    enhanceEditor(labCode, labCode ? (labCode.dataset.lang || 'python') : 'python', labRunBtn);

})();
