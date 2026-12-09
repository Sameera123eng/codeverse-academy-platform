<?php
/**
 * UI language / RTL (Phase 4).
 * Resolution order: ?lang=ar|en (explicit choice, persisted) > session >
 * cookie > English default. Invalid values are ignored. The page view is
 * buffered by View::render() before this layout runs, so each owned page
 * view repeats the same 3-line resolution to translate its own chrome;
 * persistence (session + cookie) happens here, before any output.
 */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
if (in_array($_GET['lang'] ?? '', ['ar', 'en'], true)) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['cv_lang'] = $cvLang;
    }
    if (!headers_sent()) {
        setcookie('cv_lang', $cvLang, [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
$cvT = [
    'en' => [
        'skip' => 'Skip to main content', 'brand_home' => 'CodeVerse Academy Home',
        'toggle_nav' => 'Toggle navigation', 'main_nav' => 'Main Navigation',
        'home' => 'Home', 'courses' => 'Courses', 'sandbox' => 'Code Sandbox',
        'leaderboard' => 'Leaderboard', 'glossary' => 'Glossary', 'about' => 'About',
        'search_label' => 'Search lessons and courses',
        'search_ph' => 'Search Python, SQL, Rust...',
        'theme_title' => 'Toggle Dark/Light Theme',
        'dashboard' => 'Dashboard', 'admin' => 'Admin', 'logout' => 'Log Out',
        'login' => 'Log In', 'signup' => 'Sign Up', 'lang_toggle' => 'العربية',
        'lang_toggle_label' => 'Switch language to Arabic',
        'footer_about' => 'a full-stack interactive programming education platform with live sandbox execution, quizzes, and verified progress.',
        'created_by' => 'Created by', 'core_languages' => 'Core Languages',
        'interactive_tools' => 'Interactive Tools',
        'sandbox_link' => 'Live HTML/CSS/JS Sandbox',
        'paths_link' => 'Structured Learning Paths',
        'glossary_link' => 'Programming Glossary',
        'verify_link' => 'Verify Certificate', 'platform' => 'Platform',
        'about_link' => 'About Sameera Khaled Altashi',
        'dashboard_link' => 'Student Dashboard',
        'create_account' => 'Create Free Account',
        'built_with' => 'Built with PHP 8.2+, MySQL PDO & Vanilla ES6+.',
    ],
    'ar' => [
        'skip' => 'تخطَّ إلى المحتوى الرئيسي', 'brand_home' => 'الصفحة الرئيسية لأكاديمية CodeVerse',
        'toggle_nav' => 'فتح أو إغلاق القائمة', 'main_nav' => 'التنقل الرئيسي',
        'home' => 'الرئيسية', 'courses' => 'الدورات', 'sandbox' => 'مختبر الكود',
        'leaderboard' => 'لوحة المتصدرين', 'glossary' => 'المسرد', 'about' => 'حول المنصة',
        'search_label' => 'ابحث في الدروس والدورات',
        'search_ph' => 'ابحث عن Python أو SQL أو Rust...',
        'theme_title' => 'تبديل المظهر الداكن/الفاتح',
        'dashboard' => 'لوحة الطالب', 'admin' => 'الإدارة', 'logout' => 'تسجيل الخروج',
        'login' => 'تسجيل الدخول', 'signup' => 'إنشاء حساب', 'lang_toggle' => 'English',
        'lang_toggle_label' => 'Switch language to English',
        'footer_about' => 'منصة تعليم برمجة تفاعلية متكاملة، فيها مختبر كود مباشر واختبارات وتقدّم موثّق.',
        'created_by' => 'من إنشاء', 'core_languages' => 'اللغات الأساسية',
        'interactive_tools' => 'أدوات تفاعلية',
        'sandbox_link' => 'مختبر HTML/CSS/JS المباشر',
        'paths_link' => 'مسارات تعلم منظمة',
        'glossary_link' => 'مسرد البرمجة',
        'verify_link' => 'التحقق من شهادة', 'platform' => 'المنصة',
        'about_link' => 'حول سميرة خالد الطشي',
        'dashboard_link' => 'لوحة الطالب',
        'create_account' => 'إنشاء حساب مجاني',
        'built_with' => 'مبنية بـ PHP 8.2+ وMySQL PDO وVanilla ES6+.',
    ],
];
$t = $cvT[$cvLang];
// Language toggle keeps the current path + query, only flipping lang.
$cvQuery = $_GET;
$cvQuery['lang'] = $cvAr ? 'en' : 'ar';
$cvToggleUrl = (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/')
    . '?' . http_build_query($cvQuery);
?>
<!DOCTYPE html>
<html lang="<?= Security::e($cvLang) ?>" dir="<?= $cvAr ? 'rtl' : 'ltr' ?>" data-theme="dark">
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

    <a href="#main-content" class="skip-link"><?= Security::e($t['skip']) ?></a>

    <header class="site-header">
        <div class="container nav-inner">
            <a href="<?= Security::e(View::url('/')) ?>" class="brand" aria-label="<?= Security::e($t['brand_home']) ?>">
                <span class="brand-orb" aria-hidden="true">&lt;/&gt;</span>
                <span class="brand-text">CodeVerse <strong>Academy</strong></span>
            </a>

            <button type="button" class="nav-toggle" id="burgerBtn" aria-expanded="false" aria-controls="navMenu" aria-label="<?= Security::e($t['toggle_nav']) ?>">
                ☰
            </button>

            <nav class="primary-nav" id="navMenu" aria-label="<?= Security::e($t['main_nav']) ?>">
                <a href="<?= Security::e(View::url('/')) ?>"><?= Security::e($t['home']) ?></a>
                <a href="<?= Security::e(View::url('/courses')) ?>"><?= Security::e($t['courses']) ?></a>
                <a href="<?= Security::e(View::url('/playground')) ?>"><?= Security::e($t['sandbox']) ?></a>
                <a href="<?= Security::e(View::url('/leaderboard')) ?>"><?= Security::e($t['leaderboard']) ?></a>
                <a href="<?= Security::e(View::url('/glossary')) ?>"><?= Security::e($t['glossary']) ?></a>
                <a href="<?= Security::e(View::url('/about')) ?>"><?= Security::e($t['about']) ?></a>

                <form method="GET" action="<?= Security::e(View::url('/courses')) ?>" class="nav-search-wrap" role="search">
                    <label for="globalSearchInput" class="sr-only"><?= Security::e($t['search_label']) ?></label>
                    <input type="search" id="globalSearchInput" name="q" placeholder="<?= Security::e($t['search_ph']) ?>" autocomplete="off">
                    <div id="globalSearchResults" class="search-dropdown" hidden></div>
                </form>

                <a href="<?= Security::e($cvToggleUrl) ?>" class="btn btn-sm btn-ghost lang-toggle" hreflang="<?= $cvAr ? 'en' : 'ar' ?>" aria-label="<?= Security::e($t['lang_toggle_label']) ?>"><?= Security::e($t['lang_toggle']) ?></a>
                <button type="button" id="themeToggle" class="btn btn-sm btn-ghost" title="<?= Security::e($t['theme_title']) ?>" aria-label="<?= Security::e($t['theme_title']) ?>">◐</button>

                <?php if ($currentUser): ?>
                    <a href="<?= Security::e(View::url('/dashboard')) ?>" class="btn btn-sm btn-outline">
                        <?= Security::e($t['dashboard']) ?> (<?= (int)($currentUser['xp_points'] ?? 0) ?> XP)
                    </a>
                    <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                        <a href="<?= Security::e(View::url('/admin')) ?>" class="btn btn-sm btn-accent"><?= Security::e($t['admin']) ?></a>
                    <?php endif; ?>
                    <form action="<?= Security::e(View::url('/logout')) ?>" method="POST" class="inline-form">
                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                        <button type="submit" class="btn btn-sm btn-ghost"><?= Security::e($t['logout']) ?></button>
                    </form>
                <?php else: ?>
                    <a href="<?= Security::e(View::url('/login')) ?>" class="btn btn-sm btn-ghost"><?= Security::e($t['login']) ?></a>
                    <a href="<?= Security::e(View::url('/register')) ?>" class="btn btn-sm btn-primary"><?= Security::e($t['signup']) ?></a>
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
                    <?= Security::e($t['created_by']) ?> <strong><bdi>Sameera Khaled Altashi</bdi></strong> — <?= Security::e($t['footer_about']) ?>
                </p>
            </div>
            <div>
                <h4><?= Security::e($t['core_languages']) ?></h4>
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
                <h4><?= Security::e($t['interactive_tools']) ?></h4>
                <ul class="footer-links">
                    <li><a href="<?= Security::e(View::url('/playground')) ?>"><?= Security::e($t['sandbox_link']) ?></a></li>
                    <li><a href="<?= Security::e(View::url('/courses')) ?>"><?= Security::e($t['paths_link']) ?></a></li>
                    <li><a href="<?= Security::e(View::url('/glossary')) ?>"><?= Security::e($t['glossary_link']) ?></a></li>
                    <li><a href="<?= Security::e(View::url('/verify')) ?>"><?= Security::e($t['verify_link']) ?></a></li>
                    <li><a href="<?= Security::e(View::url('/leaderboard')) ?>"><?= Security::e($t['leaderboard']) ?></a></li>
                </ul>
            </div>
            <div>
                <h4><?= Security::e($t['platform']) ?></h4>
                <ul class="footer-links">
                    <li><a href="<?= Security::e(View::url('/about')) ?>"><?= Security::e($t['about_link']) ?></a></li>
                    <li><a href="<?= Security::e(View::url('/dashboard')) ?>"><?= Security::e($t['dashboard_link']) ?></a></li>
                    <li><a href="<?= Security::e(View::url('/register')) ?>"><?= Security::e($t['create_account']) ?></a></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; <?= date('Y') ?> CodeVerse Academy — Sameera Khaled Altashi. <?= Security::e($t['built_with']) ?></span>
        </div>
    </footer>

    <script src="<?= Security::e($assetBase) ?>/assets/js/app.js" defer></script>
    <script src="<?= Security::e($assetBase) ?>/assets/js/sandbox.js" defer></script>
</body>
</html>
