<section class="section">
    <div class="container">
        <div class="dash-header">
            <div>
                <h1>Student Dashboard — <?= Security::e($currentUser['name'] ?? 'Learner') ?></h1>
                <p class="muted">
                    Role: <strong><?= Security::e(ucfirst($currentUser['role'] ?? 'student')) ?></strong> ·
                    Level: <strong><?= Security::e(ucfirst($currentUser['skill_level'] ?? 'beginner')) ?></strong> ·
                    XP: <strong class="xp-highlight"><?= (int)($currentUser['xp_points'] ?? 0) ?> XP</strong>
                </p>
            </div>
            <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-primary">Continue Learning &rarr;</a>
        </div>


        <div class="panel-card mt-1" aria-label="Level, daily goal and streak">
            <div class="progress-top">
                <strong>⭐ Level <?= (int)$level['level'] ?></strong>
                <span><?= (int)($currentUser['xp_points'] ?? 0) ?> XP total
                    <?php if ($level['xp_for_next'] !== null): ?>
                        · <?= (int)$level['xp_for_next'] ?> XP to Level <?= (int)$level['level'] + 1 ?>
                    <?php else: ?>
                        · Max level reached
                    <?php endif; ?>
                </span>
            </div>
            <div class="progress-track" role="progressbar" aria-label="Progress to next level"
                 aria-valuenow="<?= (int)$level['progress_percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-fill" style="width: <?= (int)$level['progress_percent'] ?>%; background: var(--accent-secondary, #818cf8);"></div>
            </div>
            <div class="progress-top mt-1">
                <strong>🎯 Daily goal: <?= (int)$dailyGoal['earned_today'] ?> / <?= (int)$dailyGoal['goal'] ?> XP</strong>
                <span><?= $dailyGoal['reached'] ? 'Goal reached — great work!' : (int)$dailyGoal['percent'] . '% of today\'s goal' ?></span>
            </div>
            <div class="progress-track" role="progressbar" aria-label="Daily XP goal progress"
                 aria-valuenow="<?= (int)$dailyGoal['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-fill" style="width: <?= (int)$dailyGoal['percent'] ?>%; background: #34d399;"></div>
            </div>
            <p class="muted mt-1">
                🔥 Current streak: <strong><?= (int)($currentUser['streak_days'] ?? 0) ?> day<?= (int)($currentUser['streak_days'] ?? 0) === 1 ? '' : 's' ?></strong>
                · Longest streak: <strong><?= (int)($currentUser['longest_streak'] ?? 0) ?> days</strong>
                · <a href="<?= Security::e(View::url('/leaderboard')) ?>">View leaderboard</a>
            </p>
        </div>

        <div class="dash-stats-grid">
            <div class="stat-card">
                <span class="stat-num"><?= count($dash['completedLessonIds'] ?? []) ?></span>
                <span class="muted">Lessons Completed</span>
            </div>
            <div class="stat-card">
                <span class="stat-num"><?= count($dash['bookmarks'] ?? []) ?></span>
                <span class="muted">Bookmarked Lessons</span>
            </div>
            <div class="stat-card">
                <span class="stat-num"><?= count($dash['achievements'] ?? []) ?></span>
                <span class="muted">Achievements Earned</span>
            </div>
            <div class="stat-card">
                <span class="stat-num"><?= count($dash['certificates'] ?? []) ?></span>
                <span class="muted">Certificates Issued</span>
            </div>
        </div>

        <div class="dash-main-grid">
            <div>
                <h2>Course Completion Progress</h2>
                <div class="progress-list">
                    <?php foreach ($dash['courses'] ?? [] as $c): ?>
                        <?php $pct = (int)($c['percent'] ?? 0); ?>
                        <div class="progress-item">
                            <div class="progress-top">
                                <a href="<?= Security::e($baseUrl) ?>/course/<?= Security::e($c['slug']) ?>">
                                    <strong><?= Security::e($c['title']) ?></strong>
                                </a>
                                <span><?= (int)($c['completed_count'] ?? 0) ?> / <?= (int)($c['lesson_count'] ?? 0) ?> (<?= $pct ?>%)</span>
                            </div>
                            <div class="progress-track" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-fill" style="width: <?= $pct ?>%; background: <?= Security::e($c['accent_color'] ?? '#38bdf8') ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h2 class="mt-2">Recent Quiz Attempts</h2>
                <?php if (empty($dash['attempts'])): ?>
                    <p class="muted">No quiz attempts yet. Try a quiz from any course page.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr><th>Quiz</th><th>Course</th><th>Score</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dash['attempts'] as $att): ?>
                                    <tr>
                                        <td><?= Security::e($att['quiz_title']) ?></td>
                                        <td><?= Security::e($att['course_title']) ?></td>
                                        <td><?= (int)$att['score'] ?>/<?= (int)$att['total_questions'] ?> (<?= Security::e($att['percentage']) ?>%)</td>
                                        <td><?= ((int)$att['passed'] === 1) ? '<span class="badge-ok">Passed</span>' : '<span class="badge-warn">Retry</span>' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="dash-side">
                <div class="panel-card">
                    <h3>Edit Profile</h3>
                    <form method="POST" action="<?= Security::e($baseUrl) ?>/dashboard/profile" class="stack-form">
                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                        <div class="form-group">
                            <label for="profName">Display Name</label>
                            <input type="text" id="profName" name="name" value="<?= Security::e($currentUser['name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="profLevel">Experience Level</label>
                            <select id="profLevel" name="skill_level">
                                <?php foreach (['beginner', 'intermediate', 'advanced'] as $lvl): ?>
                                    <option value="<?= $lvl ?>" <?= (($currentUser['skill_level'] ?? '') === $lvl) ? 'selected' : '' ?>>
                                        <?= ucfirst($lvl) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="profLang">Favorite Language</label>
                            <input type="text" id="profLang" name="preferred_language" value="<?= Security::e($currentUser['preferred_language'] ?? '') ?>" placeholder="Python, Rust, SQL...">
                        </div>
                        <div class="form-group">
                            <label for="profGoal">Daily XP Goal</label>
                            <select id="profGoal" name="daily_xp_goal">
                                <?php foreach ([10, 20, 30, 50, 100] as $goal): ?>
                                    <option value="<?= $goal ?>" <?= ((int)($currentUser['daily_xp_goal'] ?? 50) === $goal) ? 'selected' : '' ?>>
                                        <?= $goal ?> XP / day
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="profBio">Bio</label>
                            <textarea id="profBio" name="bio" rows="2"><?= Security::e($currentUser['bio'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Save Profile</button>
                    </form>
                </div>

                <div class="panel-card mt-1">
                    <h3>Saved Bookmarks</h3>
                    <?php if (empty($dash['bookmarks'])): ?>
                        <p class="muted">Bookmark any lesson to save it here.</p>
                    <?php else: ?>
                        <ul class="clean-list">
                            <?php foreach ($dash['bookmarks'] as $bm): ?>
                                <li>
                                    <a href="<?= Security::e($baseUrl) ?>/learn/<?= Security::e($bm['course_slug']) ?>/<?= Security::e($bm['lesson_slug']) ?>">
                                        <?= Security::e($bm['lesson_title']) ?>
                                    </a>
                                    <small class="muted"> — <?= Security::e($bm['course_title']) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="panel-card mt-1">
                    <h3>Certificates &amp; Badges</h3>
                    <?php if (!empty($dash['certificates'])): ?>
                        <ul class="clean-list">
                            <?php foreach ($dash['certificates'] as $cert): ?>
                                <li>
                                    <strong><?= Security::e($cert['course_title']) ?></strong><br>
                                    <a href="<?= Security::e($baseUrl) ?>/verify?code=<?= urlencode($cert['certificate_code']) ?>">
                                        Code: <code><?= Security::e($cert['certificate_code']) ?></code>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="muted">Complete all lessons in a course to generate a verifiable certificate code.</p>
                    <?php endif; ?>

                    <?php if (!empty($dash['achievements'])): ?>
                        <div class="badge-row mt-1">
                            <?php foreach ($dash['achievements'] as $ach): ?>
                                <span class="ach-pill" title="<?= Security::e($ach['description']) ?>">
                                    ★ <?= Security::e($ach['title']) ?> (+<?= (int)$ach['xp_reward'] ?> XP)
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>
