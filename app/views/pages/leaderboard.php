<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container narrow-container">
        <div class="section-head">
            <div>
                <h1>🏆 <?= $cvAr ? 'لوحة المتصدرين' : 'Leaderboard' ?></h1>
                <p class="muted"><?= $cvAr ? 'أفضل المتعلمين حسب نقاط XP. الأسماء آمنة للخصوصية (الاسم الأول + حرف) — لا تظهر الإيميلات أبدًا.' : 'Top learners by XP. Names are privacy-safe (first name + initial) — emails are never shown.' ?></p>
            </div>
            <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-primary"><?= $cvAr ? 'اكسب نقاط XP' : 'Earn XP' ?> <span class="dir-arrow" aria-hidden="true">→</span></a>
        </div>

        <?php if (empty($leaders)): ?>
            <div class="panel-card">
                <p class="muted"><?= $cvAr ? 'لا يوجد متعلمون في اللوحة بعد. أكمل درسًا أو اجتز اختبارًا لتحصل على المركز الأول.' : 'No learners on the board yet. Complete a lesson or pass a quiz to claim the first spot.' ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th><?= $cvAr ? 'الترتيب' : 'Rank' ?></th><th><?= $cvAr ? 'المتعلم' : 'Learner' ?></th><th><?= $cvAr ? 'المستوى' : 'Level' ?></th><th>XP</th><th><?= $cvAr ? 'سلسلة الأيام' : 'Streak' ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaders as $row): ?>
                            <tr>
                                <td><strong><?= (int)$row['rank'] === 1 ? '🥇' : ((int)$row['rank'] === 2 ? '🥈' : ((int)$row['rank'] === 3 ? '🥉' : '#' . (int)$row['rank'])) ?></strong></td>
                                <td><?= Security::e($row['display_name']) ?></td>
                                <td><span class="badge-ok"><?= $cvAr ? 'المستوى' : 'Level' ?> <?= (int)$row['level'] ?></span></td>
                                <td><strong class="xp-highlight"><?= (int)$row['xp_points'] ?> XP</strong></td>
                                <td><?= (int)$row['streak_days'] > 0 ? '🔥 ' . (int)$row['streak_days'] . ($cvAr ? ' يوم' : ' day' . ((int)$row['streak_days'] === 1 ? '' : 's')) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
