<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container narrow-container" style="text-align:center;">
        <h1><?= $cvAr ? '404 — الصفحة غير موجودة' : '404 — Page Not Found' ?></h1>
        <p class="muted"><?= $cvAr ? 'لم يتم العثور على الصفحة أو الدرس المطلوب.' : 'The requested page or lesson could not be found.' ?></p>
        <a href="<?= Security::e(View::url('/')) ?>" class="btn btn-primary mt-1"><?= $cvAr ? 'العودة إلى الرئيسية' : 'Return Home' ?></a>
    </div>
</section>
