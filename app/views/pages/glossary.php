<section class="section">
    <div class="container">
        <h1>Programming Glossary &amp; FAQ</h1>
        <p class="muted">Essential technical terms and answers about learning on CodeVerse Academy.</p>

        <div class="glossary-grid mt-2">
            <?php foreach ($terms as $t): ?>
                <article class="gloss-card">
                    <span class="pill-badge"><?= Security::e($t['cat']) ?></span>
                    <h3><?= Security::e($t['term']) ?></h3>
                    <p class="muted"><?= Security::e($t['desc']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="faq-box mt-2">
            <h2>Frequently Asked Questions</h2>
            <details open>
                <summary>Is learner code executed on the PHP server?</summary>
                <p class="muted">No. Browser HTML/CSS/JS runs client-side inside a restricted sandboxed iframe (<code>sandbox="allow-scripts"</code>), isolating learner code from server files, credentials, and parent session cookies.</p>
            </details>
            <details>
                <summary>Does the platform work on standard shared PHP hosting without Node.js?</summary>
                <p class="muted">Yes. The backend uses clean PHP 8.2+ and MySQL/MariaDB via PDO, and the frontend uses lightweight Vanilla ES6+ JavaScript without requiring Node.js or background daemons.</p>
            </details>
        </div>
    </div>
</section>
