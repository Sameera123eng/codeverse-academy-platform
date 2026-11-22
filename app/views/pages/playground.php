<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h1>Interactive Web Code Playground</h1>
                <p class="muted">Write HTML, CSS, and JavaScript side by side with instant sandboxed browser preview.</p>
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
                    <textarea id="pgHtml" spellcheck="false" aria-label="HTML Editor"><div class="card">
  <h2>CodeVerse Live Studio</h2>
  <p>Edit HTML, CSS, or JS and see instant updates safely inside a sandboxed iframe.</p>
  <button id="demoBtn">Click to Glow</button>
</div></textarea>
                </div>
                <div class="pg-pane">
                    <div class="pg-pane-head"><span>CSS3</span><button type="button" class="copy-pane" data-target="pgCss">Copy</button></div>
                    <textarea id="pgCss" spellcheck="false" aria-label="CSS Editor">body {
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
                    <textarea id="pgJs" spellcheck="false" aria-label="JavaScript Editor">document.getElementById("demoBtn").addEventListener("click", () => {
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
