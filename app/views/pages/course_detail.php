<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="course-banner">
    <div class="container">
        <a href="<?= Security::e(View::url('/courses')) ?>" class="back-link"><span class="dir-arrow" aria-hidden="true">←</span> <?= $cvAr ? 'العودة إلى كل الدورات' : 'Back to All Courses' ?></a>
        <div class="banner-meta">
            <span class="lang-badge" style="background: <?= Security::e($course['accent_color']) ?>; color: #050814;">
                <?= Security::e($course['icon_badge']) ?>
            </span>
            <span class="diff-tag diff-<?= Security::e($course['difficulty']) ?>"><?= Security::e(ucfirst($course['difficulty'])) ?></span>
            <?php if (!empty($course['category_name'])): ?>
                <span class="pill-badge"><?= Security::e($course['category_name']) ?></span>
            <?php endif; ?>
        </div>
        <h1><?= Security::e($course['title']) ?>: <?= Security::e($course['subtitle']) ?></h1>
        <p class="lead"><?= Security::e($course['description']) ?></p>
        <?php if (!empty($course['lessons'])): ?>
            <a href="<?= Security::e(View::url('/learn/' . $course['slug'] . '/' . $course['lessons'][0]['slug'])) ?>" class="btn btn-primary btn-lg">
                <?= $cvAr ? 'ابدأ الدرس الأول' : 'Start First Lesson' ?> <span class="dir-arrow" aria-hidden="true">→</span>
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container two-col-layout">
        <div>
            <h2><?= $cvAr ? 'الدروس التفاعلية' : 'Interactive Lessons' ?></h2>
            <div class="lesson-list">
                <?php foreach ($course['lessons'] ?? [] as $idx => $lesson): ?>
                    <?php $done = in_array((int)$lesson['id'], array_map('intval', $completedIds), true); ?>
                    <a href="<?= Security::e(View::url('/learn/' . $course['slug'] . '/' . $lesson['slug'])) ?>" class="lesson-row <?= $done ? 'is-done' : '' ?>">
                        <div class="lesson-num"><?= $done ? '✓' : ($idx + 1) ?></div>
                        <div class="lesson-info">
                            <h3><?= Security::e($lesson['title']) ?></h3>
                            <p class="muted"><?= Security::e($lesson['summary']) ?></p>
                        </div>
                        <div class="lesson-meta">
                            <span><?= (int)$lesson['duration_minutes'] ?> <?= $cvAr ? 'دقيقة' : 'min' ?></span>
                            <span class="btn btn-sm btn-outline"><?= $cvAr ? 'فتح' : 'Open' ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="sidebar-panel">
            <h3><?= $cvAr ? 'اختبارات المعرفة' : 'Knowledge Assessments' ?></h3>
            <?php if (empty($course['quizzes'])): ?>
                <p class="muted"><?= $cvAr ? 'أكمل الدروس لتتدرّب في مختبر الكود المباشر.' : 'Complete the lessons on the left to practice in the live sandbox.' ?></p>
            <?php else: ?>
                <?php foreach ($course['quizzes'] as $quiz): ?>
                    <div class="quiz-box">
                        <h4><?= Security::e($quiz['title']) ?></h4>
                        <p class="muted"><?= Security::e($quiz['description']) ?></p>
                        <p><small><?= $cvAr ? 'درجة النجاح:' : 'Pass score:' ?> <?= (int)$quiz['pass_percentage'] ?>%</small></p>
                        <a href="<?= Security::e(View::url('/quiz/' . (int)$quiz['id'])) ?>" class="btn btn-sm btn-accent"><?= $cvAr ? 'ابدأ الاختبار' : 'Take Quiz' ?> <span class="dir-arrow" aria-hidden="true">→</span></a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </div>
</section>
