<section class="section">
    <div class="container narrow-container">
        <div class="section-head">
            <div>
                <h1>🏆 Leaderboard</h1>
                <p class="muted">Top learners by XP. Names are privacy-safe (first name + initial) — emails are never shown.</p>
            </div>
            <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-primary">Earn XP &rarr;</a>
        </div>

        <?php if (empty($leaders)): ?>
            <div class="panel-card">
                <p class="muted">No learners on the board yet. Complete a lesson or pass a quiz to claim the first spot.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Rank</th><th>Learner</th><th>Level</th><th>XP</th><th>Streak</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaders as $row): ?>
                            <tr>
                                <td><strong><?= (int)$row['rank'] === 1 ? '🥇' : ((int)$row['rank'] === 2 ? '🥈' : ((int)$row['rank'] === 3 ? '🥉' : '#' . (int)$row['rank'])) ?></strong></td>
                                <td><?= Security::e($row['display_name']) ?></td>
                                <td><span class="badge-ok">Level <?= (int)$row['level'] ?></span></td>
                                <td><strong class="xp-highlight"><?= (int)$row['xp_points'] ?> XP</strong></td>
                                <td><?= (int)$row['streak_days'] > 0 ? '🔥 ' . (int)$row['streak_days'] . ' day' . ((int)$row['streak_days'] === 1 ? '' : 's') : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
