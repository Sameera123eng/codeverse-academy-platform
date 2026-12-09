<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h1><?= $cvAr ? 'دورات ومسارات البرمجة' : 'Programming Courses &amp; Tracks' ?></h1>
                <p class="muted"><?= $cvAr ? 'صفِّ حسب التصنيف أو مستوى الصعوبة أو كلمة مفتاحية.' : 'Filter by category, difficulty level, or keyword.' ?></p>
            </div>
        </div>

        <form method="GET" action="<?= Security::e(View::url('/courses')) ?>" class="filter-bar">
            <input type="search" name="q" value="<?= Security::e($searchQuery ?? '') ?>" placeholder="<?= $cvAr ? 'ابحث في الدورات (مثال: Python أو SQL أو Rust)...' : 'Search courses (e.g., Python, SQL, Rust)...' ?>">
            <select name="category" aria-label="<?= $cvAr ? 'التصفية حسب التصنيف' : 'Filter by category' ?>">
                <option value=""><?= $cvAr ? 'كل التصنيفات' : 'All Categories' ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= Security::e($cat['slug']) ?>" <?= ($activeCategory === $cat['slug']) ? 'selected' : '' ?>>
                        <?= Security::e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="difficulty" aria-label="<?= $cvAr ? 'التصفية حسب الصعوبة' : 'Filter by difficulty' ?>">
                <option value=""><?= $cvAr ? 'كل المستويات' : 'All Levels' ?></option>
                <option value="beginner" <?= ($activeDiff === 'beginner') ? 'selected' : '' ?>><?= $cvAr ? 'مبتدئ' : 'Beginner' ?></option>
                <option value="intermediate" <?= ($activeDiff === 'intermediate') ? 'selected' : '' ?>><?= $cvAr ? 'متوسط' : 'Intermediate' ?></option>
                <option value="advanced" <?= ($activeDiff === 'advanced') ? 'selected' : '' ?>><?= $cvAr ? 'متقدم' : 'Advanced' ?></option>
            </select>
            <button type="submit" class="btn btn-primary"><?= $cvAr ? 'تصفية' : 'Filter' ?></button>
            <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-ghost"><?= $cvAr ? 'إعادة تعيين' : 'Reset' ?></a>
        </form>

        <?php if (empty($courses)): ?>
            <div class="empty-state">
                <h3><?= $cvAr ? 'لا توجد دورات مطابقة' : 'No matching courses found' ?></h3>
                <p class="muted"><?= $cvAr ? 'جرّب مسح عوامل التصفية أو البحث بكلمة أخرى.' : 'Try clearing your filters or searching another keyword.' ?></p>
            </div>
        <?php else: ?>
            <div class="cards-grid">
                <?php foreach ($courses as $course): ?>
                    <article class="course-card" style="--accent: <?= Security::e($course['accent_color'] ?? '#38bdf8') ?>">
                        <div class="card-top">
                            <span class="lang-badge"><?= Security::e($course['icon_badge'] ?? 'CODE') ?></span>
                            <span class="diff-tag diff-<?= Security::e($course['difficulty']) ?>"><?= Security::e(ucfirst($course['difficulty'])) ?></span>
                        </div>
                        <h3><?= Security::e($course['title']) ?></h3>
                        <p class="card-sub"><?= Security::e($course['subtitle']) ?></p>
                        <p class="muted"><?= Security::e($course['description']) ?></p>
                        <div class="card-footer">
                            <span class="lesson-count"><?= (int)($course['lesson_count'] ?? 0) ?> <?= $cvAr ? 'درس' : 'Lessons' ?></span>
                            <a href="<?= Security::e(View::url('/course/' . $course['slug'])) ?>" class="btn btn-sm btn-primary"><?= $cvAr ? 'ابدأ المسار' : 'Start Track' ?> <span class="dir-arrow" aria-hidden="true">→</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
