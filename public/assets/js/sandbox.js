(function () {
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
    const parentOrigin = window.location.origin;

    function simulateLanguageOutput(code, lang) {
        const lines = code.split(/\r?\n/);
        const outputs = [];
        const vars = {};

        function evalExpr(expr) {
            let e = expr.trim();
            if ((e.startsWith('"') && e.endsWith('"')) || (e.startsWith("'") && e.endsWith("'")) || (e.startsWith('`') && e.endsWith('`'))) {
                return e.slice(1, -1);
            }
            for (const [k, v] of Object.entries(vars)) {
                const re = new RegExp('\\b' + k + '\\b', 'g');
                e = e.replace(re, typeof v === 'string' ? `"${v}"` : String(v));
            }
            if (/^[0-9+\-*/().\s]+$/.test(e)) {
                try {
                    const val = Function('"use strict"; return (' + e + ');')();
                    if (val !== undefined && !Number.isNaN(val)) return String(val);
                } catch (_) {}
            }
            return e.replace(/^["']|["']$/g, '');
        }

        for (const rawLine of lines) {
            const line = rawLine.trim();
            if (!line || line.startsWith('//') || line.startsWith('#') || line.startsWith('--')) continue;

            const assignMatch = line.match(/^(?:let|const|var|int|float|double|String|str)?\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*=\s*(.+?);?$/);
            if (assignMatch && !line.includes('==')) {
                const varName = assignMatch[1];
                const rhs = assignMatch[2].trim();
                if ((rhs.startsWith('"') && rhs.endsWith('"')) || (rhs.startsWith("'") && rhs.endsWith("'"))) {
                    vars[varName] = rhs.slice(1, -1);
                } else if (!Number.isNaN(Number(rhs)) && rhs !== '') {
                    vars[varName] = Number(rhs);
                }
            }

            const pyPrint = line.match(/^print\((.*)\)$/);
            if (pyPrint) { outputs.push(evalExpr(pyPrint[1])); continue; }

            const jsLog = line.match(/^console\.log\((.*)\);?$/);
            if (jsLog) { outputs.push(evalExpr(jsLog[1])); continue; }

            const javaPrint = line.match(/^System\.out\.println\((.*)\);?$/);
            if (javaPrint) { outputs.push(evalExpr(javaPrint[1])); continue; }

            const csPrint = line.match(/^Console\.WriteLine\((.*)\);?$/);
            if (csPrint) { outputs.push(evalExpr(csPrint[1])); continue; }

            const rustPrint = line.match(/^println!\((.*)\);?$/);
            if (rustPrint) { outputs.push(evalExpr(rustPrint[1])); continue; }

            if (/^SELECT\b/i.test(line)) {
                outputs.push('[SQL Query Executed] ' + line.replace(/;$/, ''));
            }
        }

        if (!outputs.length) {
            outputs.push(`[${lang.toUpperCase()} Sandbox] Executed cleanly (${lines.filter(l => l.trim()).length} lines).`);
        }
        return outputs;
    }

    const lessonEditor = document.getElementById('lessonCodeEditor');
    const lessonBackup = document.getElementById('lessonStarterBackup');
    const lessonFrame = document.getElementById('lessonSandboxFrame');
    const lessonConsole = document.getElementById('lessonConsoleOut');
    const btnRunLesson = document.getElementById('btnRunLessonCode');
    const btnCopyLesson = document.getElementById('btnCopyLessonCode');
    const btnResetLesson = document.getElementById('btnResetLessonCode');

    function runLessonCode() {
        if (!lessonEditor || !lessonFrame) return;
        const code = lessonEditor.value;
        const lang = (lessonEditor.dataset.lang || 'javascript').toLowerCase();
        if (lessonConsole) lessonConsole.textContent = '';

        if (lang === 'html') {
            const bridge = `<script>
(function(){
  const send = (lvl, args) => {
    const msg = Array.from(args).map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' ');
    parent.postMessage({ __cv_lesson_log: true, level: lvl, message: msg }, '${parentOrigin}');
  };
  const origLog = console.log;
  const origErr = console.error;
  console.log = function(){ send('log', arguments); origLog.apply(console, arguments); };
  console.error = function(){ send('error', arguments); origErr.apply(console, arguments); };
  window.onerror = function(msg, src, line){ send('error', [msg + ' (line ' + line + ')']); };
})();
<\/script>`;
            lessonFrame.srcdoc = bridge + code;
        } else if (lang === 'javascript' || lang === 'js') {
            const simOut = simulateLanguageOutput(code, 'javascript');
            if (lessonConsole) lessonConsole.textContent = simOut.map(x => '> ' + x).join('\n');
            lessonFrame.srcdoc = `<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:14px;background:#0d071d;color:#f5f3ff;">
<div style="font-size:12px;color:#c084fc;margin-bottom:8px;">JavaScript Live Preview</div>
<div id="out" style="background:#170d2e;border:1px solid rgba(192,132,252,0.3);border-radius:10px;padding:12px;font-family:monospace;white-space:pre-wrap;">${escapeHtml(simOut.join('\n'))}</div>
<script>
(function(){
  const box = document.getElementById('out');
  const send = (lvl, args) => {
    const msg = Array.from(args).map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' ');
    parent.postMessage({ __cv_lesson_log: true, level: lvl, message: msg }, '${parentOrigin}');
    const lineEl = document.createElement('div');
    lineEl.style.color = lvl === 'error' ? '#f87171' : '#e9d5ff';
    lineEl.textContent = (lvl === 'error' ? '[ERR] ' : '> ') + msg;
    box.appendChild(lineEl);
  };
  console.log = function(){ send('log', arguments); };
  console.error = function(){ send('error', arguments); };
  try { ${escapeClosingTag(code, 'script')} } catch (err) { send('error', [err.message]); }
})();
<\/script></body></html>`;
        } else {
            const simOut = simulateLanguageOutput(code, lang);
            if (lessonConsole) lessonConsole.textContent = simOut.map(x => `[${lang.toUpperCase()}] ` + x).join('\n');
            lessonFrame.srcdoc = `<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:14px;background:#0d071d;color:#f5f3ff;">
<div style="font-size:12px;color:#c084fc;margin-bottom:8px;">${escapeHtml(lang.toUpperCase())} Interactive Output</div>
<pre style="background:#170d2e;border:1px solid rgba(192,132,252,0.32);border-radius:10px;padding:12px;color:#f3e8ff;white-space:pre-wrap;margin:0;">${escapeHtml(simOut.join('\n'))}</pre>
</body></html>`;
        }
    }

    window.addEventListener('message', function (event) {
        const d = event.data;
        if (!d || typeof d !== 'object') return;
        const fromLesson = lessonFrame && event.source === lessonFrame.contentWindow;
        const pgFrameEl = document.getElementById('pgFrame');
        const fromPlayground = pgFrameEl && event.source === pgFrameEl.contentWindow;
        if (!fromLesson && !fromPlayground) return;
        if (typeof d.message !== 'string') return;
        if (fromLesson && d.__cv_lesson_log && lessonConsole) {
            const prefix = d.level === 'error' ? '[ERROR] ' : '[LOG] ';
            lessonConsole.textContent = (lessonConsole.textContent === 'Ready to run code...' ? '' : lessonConsole.textContent + '\n') + prefix + d.message;
        }
        if (fromPlayground && d.__cv_pg_log) {
            const pgMsg = document.getElementById('pgConsoleMsg');
            if (pgMsg) pgMsg.textContent = (d.level === 'error' ? 'Error: ' : 'Output: ') + d.message;
        }
    });

    if (btnRunLesson) btnRunLesson.addEventListener('click', runLessonCode);
    if (btnResetLesson && lessonEditor) {
        btnResetLesson.addEventListener('click', function () {
            if (lessonBackup) lessonEditor.value = lessonBackup.value;
            runLessonCode();
        });
    }
    if (btnCopyLesson && lessonEditor) {
        btnCopyLesson.addEventListener('click', async function () {
            try {
                await navigator.clipboard.writeText(lessonEditor.value);
                const orig = btnCopyLesson.textContent;
                btnCopyLesson.textContent = '✓ Copied';
                setTimeout(() => { btnCopyLesson.textContent = orig; }, 1400);
            } catch (_) {}
        });
    }
    if (lessonEditor && lessonFrame) runLessonCode();

    const bannerEl = document.getElementById('lessonActionBanner');
    const btnComplete = document.getElementById('btnToggleComplete');
    const btnBookmark = document.getElementById('btnToggleBookmark');
    const btnSaveNote = document.getElementById('btnSaveNote');
    const noteInput = document.getElementById('lessonNoteInput');
    const noteStatus = document.getElementById('noteStatus');

    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body)
        });
        return res.json();
    }

    if (btnComplete) {
        btnComplete.addEventListener('click', async function () {
            try {
                const res = await postJson(btnComplete.dataset.url, {
                    _csrf: btnComplete.dataset.csrf,
                    lesson_id: Number(btnComplete.dataset.lessonId)
                });
                if (res.ok) {
                    const done = Boolean(res.completed);
                    btnComplete.textContent = done
                        ? '✓ Completed'
                        : (res.xp_already_awarded ? 'Mark as Complete' : 'Mark as Complete (+25 XP)');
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
                const res = await postJson(btnBookmark.dataset.url, {
                    _csrf: btnBookmark.dataset.csrf,
                    lesson_id: Number(btnBookmark.dataset.lessonId)
                });
                if (res.ok) {
                    const saved = Boolean(res.bookmarked);
                    btnBookmark.textContent = saved ? '★ Bookmarked' : '☆ Bookmark';
                    if (bannerEl) bannerEl.textContent = saved ? 'Added to your bookmarks.' : 'Removed from bookmarks.';
                }
            } catch (_) {}
        });
    }

    if (btnSaveNote && noteInput) {
        btnSaveNote.addEventListener('click', async function () {
            try {
                const res = await postJson(btnSaveNote.dataset.url, {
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

    const pgHtml = document.getElementById('pgHtml');
    const pgCss = document.getElementById('pgCss');
    const pgJs = document.getElementById('pgJs');
    const pgFrame = document.getElementById('pgFrame');
    const pgRunBtn = document.getElementById('pgRunBtn');
    const pgResetBtn = document.getElementById('pgResetBtn');
    const pgExpandBtn = document.getElementById('pgExpandBtn');
    const pgPreset = document.getElementById('playgroundPreset');
    const pgWorkspace = document.getElementById('pgWorkspace');
    const pgConsoleMsg = document.getElementById('pgConsoleMsg');

    const presets = {
        card: {
            html: `<div class="card">\n  <h2>Sameera Khaled Altashi</h2>\n  <p>Violet Nebula Interactive Card — Edit HTML, CSS &amp; JS live.</p>\n  <button id="demoBtn">Trigger Glow</button>\n</div>`,
            css: `body {\n  background: radial-gradient(circle at top, #241047, #090514);\n  color: #f5f3ff;\n  font-family: system-ui, sans-serif;\n  display: grid;\n  place-items: center;\n  min-height: 92vh;\n  margin: 0;\n}\n.card {\n  background: rgba(25, 14, 52, 0.9);\n  border: 1px solid #c084fc;\n  border-radius: 16px;\n  padding: 26px;\n  max-width: 360px;\n  text-align: center;\n  box-shadow: 0 0 32px rgba(168, 85, 247, 0.35);\n}\nbutton {\n  background: linear-gradient(135deg, #9333ea, #c084fc);\n  color: #ffffff;\n  border: none;\n  padding: 10px 20px;\n  border-radius: 10px;\n  font-weight: 700;\n  cursor: pointer;\n}`,
            js: `document.getElementById("demoBtn")?.addEventListener("click", () => {\n  const card = document.querySelector(".card");\n  card.style.boxShadow = "0 0 46px rgba(216, 180, 254, 0.75)";\n  card.querySelector("p").textContent = "Interactive JS state updated!";\n  console.log("Glow triggered!");\n});`
        },
        counter: {
            html: `<div class="box">\n  <h2>Interactive Counter</h2>\n  <p id="countVal">0</p>\n  <button id="incBtn">+ Increment</button>\n</div>`,
            css: `body { background: #090514; color: #f5f3ff; font-family: system-ui, sans-serif; display: grid; place-items: center; min-height: 92vh; margin: 0; }\n.box { text-align: center; background: #180d30; border: 1px solid #a855f7; padding: 28px; border-radius: 16px; }\n#countVal { font-size: 2.5rem; font-weight: 800; color: #d8b4fe; margin: 12px 0; }\nbutton { background: #9333ea; color: #fff; border: 0; padding: 10px 18px; border-radius: 8px; cursor: pointer; font-weight: 700; }`,
            js: `let n = 0;\ndocument.getElementById("incBtn")?.addEventListener("click", () => {\n  n += 1;\n  document.getElementById("countVal").textContent = n;\n  console.log("Counter:", n);\n});`
        },
        grid: {
            html: `<div class="grid">\n  <div class="tile">Python</div>\n  <div class="tile">JavaScript</div>\n  <div class="tile">SQL</div>\n  <div class="tile">Rust</div>\n</div>`,
            css: `body { background: #090514; color: #fff; font-family: system-ui, sans-serif; padding: 24px; margin: 0; }\n.grid { display: grid; grid-template-columns: repeat(2, minmax(120px, 1fr)); gap: 14px; }\n.tile { background: linear-gradient(135deg, rgba(147,51,234,0.35), rgba(88,28,135,0.25)); border: 1px solid rgba(192,132,252,0.45); padding: 22px; border-radius: 12px; text-align: center; font-weight: 700; }`,
            js: `console.log("Grid layout rendered.");`
        }
    };

    const initHtml = pgHtml ? pgHtml.value : '';
    const initCss = pgCss ? pgCss.value : '';
    const initJs = pgJs ? pgJs.value : '';

    function runPlayground() {
        if (!pgHtml || !pgCss || !pgJs || !pgFrame) return;
        const bridge = `<script>
(function(){
  const send = (lvl, args) => {
    const msg = Array.from(args).map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' ');
    parent.postMessage({ __cv_pg_log: true, level: lvl, message: msg }, '${parentOrigin}');
  };
  const origLog = console.log;
  const origErr = console.error;
  console.log = function(){ send('log', arguments); origLog.apply(console, arguments); };
  console.error = function(){ send('error', arguments); origErr.apply(console, arguments); };
  window.onerror = function(msg, src, line){ send('error', [msg + ' (line ' + line + ')']); };
})();
<\/script>`;
        pgFrame.srcdoc = `<!doctype html><html><head><style>${escapeClosingTag(pgCss.value, 'style')}</style></head><body>${pgHtml.value}${bridge}<script>try{${escapeClosingTag(pgJs.value, 'script')}}catch(e){console.error(e.message);}<\/script></body></html>`;
        if (pgConsoleMsg) pgConsoleMsg.textContent = 'Rendered live';
    }

    if (pgRunBtn) pgRunBtn.addEventListener('click', runPlayground);
    if (pgResetBtn) {
        pgResetBtn.addEventListener('click', function () {
            if (pgHtml) pgHtml.value = initHtml;
            if (pgCss) pgCss.value = initCss;
            if (pgJs) pgJs.value = initJs;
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
            const p = presets[pgPreset.value];
            if (p) {
                if (pgHtml) pgHtml.value = p.html;
                if (pgCss) pgCss.value = p.css;
                if (pgJs) pgJs.value = p.js;
                runPlayground();
            }
        });
    }

    document.querySelectorAll('.copy-pane').forEach((btn) => {
        btn.addEventListener('click', async function () {
            const target = document.getElementById(btn.dataset.target);
            if (!target) return;
            try {
                await navigator.clipboard.writeText(target.value);
                const old = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(() => { btn.textContent = old; }, 1200);
            } catch (_) {}
        });
    });

    if (pgHtml && pgFrame) runPlayground();
})();
