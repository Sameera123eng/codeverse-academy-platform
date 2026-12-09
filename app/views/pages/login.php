<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="auth-section">
    <div class="auth-card">
        <h1><?= $cvAr ? 'مرحبًا بعودتك' : 'Welcome Back' ?></h1>
        <p class="muted"><?= $cvAr ? 'سجّل الدخول لتتبع دروسك وعلاماتك وملاحظاتك ونتائج اختباراتك.' : 'Log in to track your lessons, bookmarks, notes, and quiz scores.' ?></p>
        <form method="POST" action="<?= Security::e(View::url('/login')) ?>" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
            <div class="form-group">
                <label for="loginEmail"><?= $cvAr ? 'البريد الإلكتروني' : 'Email Address' ?></label>
                <input type="email" id="loginEmail" name="email" required autocomplete="email" placeholder="you@example.com" dir="ltr">
            </div>
            <div class="form-group">
                <label for="loginPassword"><?= $cvAr ? 'كلمة المرور' : 'Password' ?></label>
                <input type="password" id="loginPassword" name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block"><?= $cvAr ? 'تسجيل الدخول' : 'Log In' ?></button>
        </form>
        <p class="auth-switch muted"><?= $cvAr ? 'جديد في أكاديمية CodeVerse؟' : 'New to CodeVerse Academy?' ?> <a href="<?= Security::e(View::url('/register')) ?>"><?= $cvAr ? 'أنشئ حسابًا مجانيًا' : 'Create a free account' ?></a></p>
    </div>
</section>
