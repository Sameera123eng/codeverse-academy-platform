<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container narrow-container">
        <span class="pill-badge"><?= $cvAr ? 'قصتنا' : 'Our Story' ?></span>
        <h1><?= $cvAr ? 'حول أكاديمية CodeVerse لسميرة خالد الطشي' : 'About Sameera Khaled Altashi\'s CodeVerse Academy' ?></h1>
        <p class="lead">
            <?= $cvAr ? 'بدأت هذه المنصة كمشروع تعاوني لتعليم البرمجة من إنشاء' : 'This platform began as a collaborative programming education project by' ?> <strong><bdi>Sameera Khaled Altashi</bdi></strong> <?= $cvAr ? 'لتعريف المتعلمين بـ Python وJavaScript وJava وC# وSQL وRust.' : 'introducing learners to Python, JavaScript, Java, C#, SQL, and Rust.' ?>
        </p>
        <div class="panel-card mt-2">
            <h2><?= $cvAr ? 'من صفحات ثابتة إلى منتج تعليمي تفاعلي' : 'From Static Pages to an Interactive Learning Product' ?></h2>
            <p class="muted">
                <?= $cvAr ? 'حافظنا على الرؤية الأصلية: جعل البرمجة متاحة من الصفر، مع إعادة بناء البنية بوحدة تحكم PHP 8.2+ وقاعدة MySQL PDO منظمة وتنفيذ كود معزول واختبارات ذكية وتتبع للتقدم وإدارة بصلاحيات.' : 'We preserved the original vision of making programming accessible from scratch while re-engineering the architecture with a PHP 8.2+ front controller, normalized MySQL PDO database, sandboxed code execution, smart quizzes, progress tracking, and RBAC administration.' ?>
            </p>
            <div class="hero-actions mt-1">
                <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-primary"><?= $cvAr ? 'تصفح الدورات' : 'Browse Courses' ?></a>
                <a href="<?= Security::e(View::url('/playground')) ?>" class="btn btn-outline"><?= $cvAr ? 'جرّب مختبر الكود' : 'Try Code Sandbox' ?></a>
            </div>
        </div>
    </div>
</section>
