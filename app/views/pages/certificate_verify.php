<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container narrow-container">
        <h1><?= $cvAr ? 'التحقق من الشهادة' : 'Certificate Verification' ?></h1>
        <p class="muted"><?= $cvAr ? 'تحقق من صحة شهادة إتمام دورة في أكاديمية CodeVerse.' : 'Verify the authenticity of a CodeVerse Academy course completion certificate.' ?></p>

        <form method="GET" action="<?= Security::e(View::url('/verify')) ?>" class="filter-bar mt-1">
            <input type="text" name="code" value="<?= Security::e($code ?? '') ?>" placeholder="<?= $cvAr ? 'أدخل رمز الشهادة (مثال: CV-A1B2C3D4E5)' : 'Enter Certificate Code (e.g., CV-A1B2C3D4E5)' ?>" dir="ltr" required>
            <button type="submit" class="btn btn-primary"><?= $cvAr ? 'تحقق' : 'Verify' ?></button>
        </form>

        <?php if (!empty($code)): ?>
            <?php if (!empty($cert)): ?>
                <div class="cert-verified-card mt-2">
                    <span class="badge-ok">✓ <?= $cvAr ? 'شهادة موثّقة' : 'Verified Certificate' ?></span>
                    <h2><?= Security::e($cert['course_title']) ?></h2>
                    <p><?= $cvAr ? 'ممنوحة إلى:' : 'Awarded to:' ?> <strong><?= Security::e($cert['student_name']) ?></strong></p>
                    <p class="muted"><?= $cvAr ? 'رقم الشهادة:' : 'Certificate ID:' ?> <code><?= Security::e($cert['certificate_code']) ?></code> · <?= $cvAr ? 'تاريخ الإصدار:' : 'Issued:' ?> <?= Security::e($cert['issued_at']) ?></p>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mt-2"><?= $cvAr ? 'لا توجد شهادة مطابقة للرمز' : 'No certificate found matching code' ?> <code><?= Security::e($code) ?></code>.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
