<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h1>Programming Courses &amp; Tracks</h1>
                <p class="muted">Filter by category, difficulty level, or keyword.</p>
            </div>
        </div>

        <form method="GET" action="<?= Security::e(View::url('/courses')) ?>" class="filter-bar">
            <input type="search" name="q" value="<?= Security::e($searchQuery ?? '') ?>" placeholder="Search courses (e.g., Python, SQL, Rust)...">
            <select name="category" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= Security::e($cat['slug']) ?>" <?= ($activeCategory === $cat['slug']) ? 'selected' : '' ?>>
                        <?= Security::e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="difficulty" aria-label="Filter by difficulty">
                <option value="">All Levels</option>
                <option value="beginner" <?= ($activeDiff === 'beginner') ? 'selected' : '' ?>>Beginner</option>
                <option value="intermediate" <?= ($activeDiff === 'intermediate') ? 'selected' : '' ?>>Intermediate</option>
                <option value="advanced" <?= ($activeDiff === 'advanced') ? 'selected' : '' ?>>Advanced</option>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-ghost">Reset</a>
        </form>

        <?php if (empty($courses)): ?>
            <div class="empty-state">
                <h3>No matching courses found</h3>
                <p class="muted">Try clearing your filters or searching another keyword.</p>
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
                            <span class="lesson-count"><?= (int)($course['lesson_count'] ?? 0) ?> Lessons</span>
                            <a href="<?= Security::e(View::url('/course/')) ?><?= Security::e($course['slug']) ?>" class="btn btn-sm btn-primary">Start Track &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
