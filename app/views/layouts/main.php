<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Security::e($csrfToken) ?>">
    <meta name="base-url" content="<?= Security::e($baseUrl) ?>">
    <title><?= Security::e($title ?? 'CodeVerse Academy — Sameera Khaled Altashi') ?></title>
    <?php
        $assetBase = rtrim($baseUrl, '/');
        if (!str_ends_with($assetBase, '/public')) {
            $assetBase .= '/public';
        }
    ?>
    <link rel="stylesheet" href="<?= Security::e($assetBase) ?>/assets/css/theme.css">
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('cv_theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (_) {}
        })();
    </script>
</head>
<body>
    <div id="scrollProgressBar" class="scroll-progress-bar" aria-hidden="true"></div>
    <canvas id="starfieldCanvas" class="starfield-canvas" aria-hidden="true"></canvas>

    <div id="skylineLayer" class="skyline-layer" aria-hidden="true">
        <svg id="skylineBack" class="skyline-svg skyline-back" viewBox="0 0 1440 260" preserveAspectRatio="none">
            <rect x="30" y="90" width="70" height="170" rx="4"/>
            <rect x="115" y="55" width="85" height="205" rx="4"/>
            <rect x="220" y="110" width="65" height="150" rx="4"/>
            <rect x="305" y="40" width="95" height="220" rx="4"/>
            <rect x="425" y="85" width="75" height="175" rx="4"/>
            <rect x="520" y="25" width="105" height="235" rx="6"/>
            <rect x="645" y="95" width="80" height="165" rx="4"/>
            <rect x="745" y="50" width="90" height="210" rx="4"/>
            <rect x="855" y="100" width="75" height="160" rx="4"/>
            <rect x="950" y="35" width="100" height="225" rx="6"/>
            <rect x="1075" y="75" width="85" height="185" rx="4"/>
            <rect x="1180" y="48" width="95" height="212" rx="4"/>
            <rect x="1295" y="88" width="110" height="172" rx="4"/>
        </svg>
        <svg id="skylineFront" class="skyline-svg skyline-front" viewBox="0 0 1440 220" preserveAspectRatio="none">
            <g class="bldg-group">
                <rect x="50" y="105" width="80" height="115" rx="4"/>
                <rect x="64" y="120" width="10" height="12" class="win-glow"/>
                <rect x="84" y="120" width="10" height="12" class="win-glow"/>
                <rect x="104" y="120" width="10" height="12" class="win-glow"/>
                <rect x="64" y="144" width="10" height="12" class="win-glow"/>
                <rect x="84" y="144" width="10" height="12" class="win-glow"/>
            </g>
            <g class="bldg-group">
                <rect x="240" y="70" width="92" height="150" rx="5"/>
                <rect x="256" y="88" width="12" height="14" class="win-glow"/>
                <rect x="278" y="88" width="12" height="14" class="win-glow"/>
                <rect x="300" y="88" width="12" height="14" class="win-glow"/>
                <rect x="256" y="116" width="12" height="14" class="win-glow"/>
                <rect x="278" y="116" width="12" height="14" class="win-glow"/>
            </g>
            <g class="bldg-group">
                <rect x="545" y="55" width="110" height="165" rx="6"/>
                <rect x="564" y="76" width="14" height="14" class="win-glow"/>
                <rect x="592" y="76" width="14" height="14" class="win-glow"/>
                <rect x="620" y="76" width="14" height="14" class="win-glow"/>
                <rect x="564" y="104" width="14" height="14" class="win-glow"/>
                <rect x="620" y="104" width="14" height="14" class="win-glow"/>
            </g>
            <g class="bldg-group">
                <rect x="975" y="65" width="104" height="155" rx="6"/>
                <rect x="994" y="86" width="12" height="14" class="win-glow"/>
                <rect x="1018" y="86" width="12" height="14" class="win-glow"/>
                <rect x="1042" y="86" width="12" height="14" class="win-glow"/>
                <rect x="1018" y="114" width="12" height="14" class="win-glow"/>
            </g>
            <g class="bldg-group">
                <rect x="1215" y="82" width="96" height="138" rx="5"/>
                <rect x="1232" y="100" width="12" height="12" class="win-glow"/>
                <rect x="1254" y="100" width="12" height="12" class="win-glow"/>
                <rect x="1276" y="100" width="12" height="12" class="win-glow"/>
            </g>
        </svg>
    </div>

    <a href="#main-content" class="skip-link">Skip to main content</a>

    <header class="site-header">
        <div class="container nav-inner">
            <a href="<?= Security::e(View::url('/')) ?>" class="brand" aria-label="CodeVerse Academy Home">
                <span class="brand-orb" aria-hidden="true">&lt;/&gt;</span>
                <span class="brand-text">CodeVerse <strong>Academy</strong></span>
            </a>

            <button class="nav-toggle" id="burgerBtn" aria-expanded="false" aria-controls="navMenu" aria-label="Toggle navigation">
                ☰
            </button>

            <nav class="primary-nav" id="navMenu" aria-label="Main Navigation">
                <a href="<?= Security::e(View::url('/')) ?>">Home</a>
                <a href="<?= Security::e(View::url('/courses')) ?>">Courses</a>
                <a href="<?= Security::e(View::url('/playground')) ?>">Code Sandbox</a>
                <a href="<?= Security::e(View::url('/leaderboard')) ?>">Leaderboard</a>
                <a href="<?= Security::e(View::url('/glossary')) ?>">Glossary</a>
                <a href="<?= Security::e(View::url('/about')) ?>">About</a>

                <div class="nav-search-wrap">
                    <label for="globalSearchInput" class="sr-only">Search lessons and courses</label>
                    <input type="search" id="globalSearchInput" placeholder="Search Python, SQL, Rust..." autocomplete="off">
                    <div id="globalSearchResults" class="search-dropdown" hidden></div>
                </div>

                <button type="button" id="themeToggle" class="btn btn-sm btn-ghost" title="Toggle Dark/Light Theme">◐</button>

                <?php if ($currentUser): ?>
                    <a href="<?= Security::e(View::url('/dashboard')) ?>" class="btn btn-sm btn-outline">
                        Dashboard (<?= (int)($currentUser['xp_points'] ?? 0) ?> XP)
                    </a>
                    <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                        <a href="<?= Security::e(View::url('/admin')) ?>" class="btn btn-sm btn-accent">Admin</a>
                    <?php endif; ?>
                    <form action="<?= Security::e(View::url('/logout')) ?>" method="POST" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                        <button type="submit" class="btn btn-sm btn-ghost">Log Out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= Security::e(View::url('/login')) ?>" class="btn btn-sm btn-ghost">Log In</a>
                    <a href="<?= Security::e(View::url('/register')) ?>" class="btn btn-sm btn-primary">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php if (!empty($flash)): ?>
        <div class="container">
            <div class="alert alert-<?= Security::e($flash['type']) ?>" role="status">
                <?= Security::e($flash['message']) ?>
            </div>
        </div>
    <?php endif; ?>

    <main id="main-content" class="site-main">
        <div id="cinemaStage" class="cinema-stage">
            <?= $content ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <div class="brand footer-brand">
                    <span class="brand-orb">&lt;/&gt;</span>
                    <span class="brand-text">CodeVerse <strong>Academy</strong></span>
                </div>
                <p class="muted">
                    Created by <strong>Sameera Khaled Altashi</strong> — a full-stack interactive programming education platform with live sandbox execution, quizzes, and verified progress.
                </p>
            </div>
            <div>
                <h4>Core Languages</h4>
                <ul class="footer-links">
                    <li><a href="<?= Security::e(View::url('/course/python')) ?>">Python</a></li>
                    <li><a href="<?= Security::e(View::url('/course/javascript')) ?>">JavaScript</a></li>
                    <li><a href="<?= Security::e(View::url('/course/java')) ?>">Java</a></li>
                    <li><a href="<?= Security::e(View::url('/course/csharp')) ?>">C#</a></li>
                    <li><a href="<?= Security::e(View::url('/course/sql')) ?>">SQL</a></li>
                    <li><a href="<?= Security::e(View::url('/course/rust')) ?>">Rust</a></li>
                </ul>
            </div>
            <div>
                <h4>Interactive Tools</h4>
                <ul class="footer-links">
                    <li><a href="<?= Security::e(View::url('/playground')) ?>">Live HTML/CSS/JS Sandbox</a></li>
                    <li><a href="<?= Security::e(View::url('/courses')) ?>">Structured Learning Paths</a></li>
                    <li><a href="<?= Security::e(View::url('/glossary')) ?>">Programming Glossary</a></li>
                    <li><a href="<?= Security::e(View::url('/verify')) ?>">Verify Certificate</a></li>
                    <li><a href="<?= Security::e(View::url('/leaderboard')) ?>">Leaderboard</a></li>
                </ul>
            </div>
            <div>
                <h4>Platform</h4>
                <ul class="footer-links">
                    <li><a href="<?= Security::e(View::url('/about')) ?>">About Sameera Khaled Altashi</a></li>
                    <li><a href="<?= Security::e(View::url('/dashboard')) ?>">Student Dashboard</a></li>
                    <li><a href="<?= Security::e(View::url('/register')) ?>">Create Free Account</a></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; <?= date('Y') ?> CodeVerse Academy — Sameera Khaled Altashi. Built with PHP 8.2+, MySQL PDO &amp; Vanilla ES6+.</span>
        </div>
    </footer>

    <script src="<?= Security::e($assetBase) ?>/assets/js/app.js" defer></script>
    <script src="<?= Security::e($assetBase) ?>/assets/js/sandbox.js" defer></script>
</body>
</html>
