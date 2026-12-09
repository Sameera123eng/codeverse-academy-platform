<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="auth-section">
    <div class="auth-card">
        <h1><?= $cvAr ? 'إنشاء حساب طالب' : 'Create Student Account' ?></h1>
        <p class="muted"><?= $cvAr ? 'ابدأ التعلم تفاعليًا واكسب نقاط XP وشارات وشهادات دورات.' : 'Start learning interactively and earn XP, badges, and course certificates.' ?></p>
        <form method="POST" action="<?= Security::e(View::url('/register')) ?>" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
            <div class="form-group">
                <label for="regName"><?= $cvAr ? 'الاسم الكامل' : 'Full Name' ?></label>
                <input type="text" id="regName" name="name" required minlength="2" maxlength="100" placeholder="<?= $cvAr ? 'اسمك' : 'Your name' ?>">
            </div>
            <div class="form-group">
                <label for="regEmail"><?= $cvAr ? 'البريد الإلكتروني' : 'Email Address' ?></label>
                <input type="email" id="regEmail" name="email" required autocomplete="email" placeholder="you@example.com" dir="ltr">
            </div>
            <div class="form-group">
                <label for="regPassword"><?= $cvAr ? 'كلمة المرور (8 أحرف على الأقل)' : 'Password (min 8 characters)' ?></label>
                <input type="password" id="regPassword" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
            </div>
            <div class="form-group">
                <label for="regPasswordConfirm"><?= $cvAr ? 'تأكيد كلمة المرور' : 'Confirm Password' ?></label>
                <input type="password" id="regPasswordConfirm" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= $cvAr ? 'إنشاء الحساب' : 'Create Account' ?></button>
        </form>
        <p class="auth-switch muted"><?= $cvAr ? 'لديك حساب بالفعل؟' : 'Already have an account?' ?> <a href="<?= Security::e(View::url('/login')) ?>"><?= $cvAr ? 'تسجيل الدخول' : 'Log in' ?></a></p>
    </div>
</section>
