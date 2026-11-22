<section class="course-banner">
    <div class="container">
        <a href="<?= Security::e(View::url('/courses')) ?>" class="back-link">&larr; Back to All Courses</a>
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
            <a href="<?= Security::e(View::url('/learn/')) ?><?= Security::e($course['slug']) ?>/<?= Security::e($course['lessons'][0]['slug']) ?>" class="btn btn-primary btn-lg">
                Start First Lesson &rarr;
            </a>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container two-col-layout">
        <div>
            <h2>Interactive Lessons</h2>
            <div class="lesson-list">
                <?php foreach ($course['lessons'] ?? [] as $idx => $lesson): ?>
                    <?php $done = in_array((int)$lesson['id'], array_map('intval', $completedIds), true); ?>
                    <a href="<?= Security::e(View::url('/learn/')) ?><?= Security::e($course['slug']) ?>/<?= Security::e($lesson['slug']) ?>" class="lesson-row <?= $done ? 'is-done' : '' ?>">
                        <div class="lesson-num"><?= $done ? '✓' : ($idx + 1) ?></div>
                        <div class="lesson-info">
                            <h3><?= Security::e($lesson['title']) ?></h3>
                            <p class="muted"><?= Security::e($lesson['summary']) ?></p>
                        </div>
                        <div class="lesson-meta">
                            <span><?= (int)$lesson['duration_minutes'] ?> min</span>
                            <span class="btn btn-sm btn-outline">Open</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="sidebar-panel">
            <h3>Knowledge Assessments</h3>
            <?php if (empty($course['quizzes'])): ?>
                <p class="muted">Complete the lessons on the left to practice in the live sandbox.</p>
            <?php else: ?>
                <?php foreach ($course['quizzes'] as $quiz): ?>
                    <div class="quiz-box">
                        <h4><?= Security::e($quiz['title']) ?></h4>
                        <p class="muted"><?= Security::e($quiz['description']) ?></p>
                        <p><small>Pass score: <?= (int)$quiz['pass_percentage'] ?>%</small></p>
                        <a href="<?= Security::e(View::url('/quiz/')) ?><?= (int)$quiz['id'] ?>" class="btn btn-sm btn-accent">Take Quiz &rarr;</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </aside>
    </div>
</section>
