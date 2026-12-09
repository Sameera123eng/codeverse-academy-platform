<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container narrow-container">
        <a href="<?= Security::e(View::url('/course/' . $quiz['course_slug'])) ?>" class="back-link">
            <span class="dir-arrow" aria-hidden="true">←</span> <?= $cvAr ? 'العودة إلى' : 'Back to' ?> <?= Security::e($quiz['course_title']) ?>
        </a>
        <h1><?= Security::e($quiz['title']) ?></h1>
        <p class="muted"><?= Security::e($quiz['description'] ?? '') ?></p>

        <?php if (!empty($result)): ?>
            <div class="quiz-result-banner <?= $result['passed'] ? 'passed' : 'failed' ?>">
                <h2>
                    <?= $result['passed'] ? ($cvAr ? '🎉 نجحت في الاختبار!' : '🎉 Assessment Passed!') : ($cvAr ? 'واصل التدرّب — حاول مجددًا!' : 'Keep Practicing — Try Again!') ?>
                </h2>
                <p>
                    <?= $cvAr ? 'حصلت على' : 'You scored' ?> <strong><?= (int)$result['score'] ?></strong> <?= $cvAr ? 'من' : 'out of' ?> <strong><?= (int)$result['total'] ?></strong>
                    (<strong><?= Security::e($result['percent']) ?>%</strong> · <?= $cvAr ? 'درجة النجاح:' : 'Pass mark:' ?> <?= (int)$quiz['pass_percentage'] ?>%)
                </p>
                <?php if (!empty($result['xp_awarded'])): ?>
                    <p><strong class="xp-highlight">+<?= (int)$result['xp_awarded'] ?> <?= $cvAr ? 'نقطة XP مكتسبة!' : 'XP earned!' ?></strong></p>
                <?php elseif ($result['passed']): ?>
                    <p class="muted"><?= $cvAr ? 'نقاط XP لهذا الاختبار اكتُسبت بالفعل عند أول نجاح.' : 'XP for this quiz was already earned on your first pass.' ?></p>
                <?php endif; ?>
                <a href="<?= Security::e(View::url('/quiz/' . (int)$quiz['id'])) ?>" class="btn btn-sm btn-outline"><?= $cvAr ? 'إعادة الاختبار' : 'Retry Quiz' ?></a>
            </div>

            <div class="breakdown-list">
                <?php foreach ($result['breakdown'] as $i => $item): ?>
                    <div class="breakdown-card <?= $item['is_correct'] ? 'is-right' : 'is-wrong' ?>">
                        <strong>Q<?= $i + 1 ?>: <?= Security::e($item['question']) ?></strong>
                        <p><?= $cvAr ? 'إجابتك كانت' : 'Your answer was' ?> <strong><?= $item['is_correct'] ? ($cvAr ? 'صحيحة ✓' : 'Correct ✓') : ($cvAr ? 'خاطئة ✗' : 'Incorrect ✗') ?></strong> · <?= $cvAr ? 'الإجابة الصحيحة:' : 'Correct answer:' ?> <code><?= Security::e($item['correct_ans']) ?></code></p>
                        <p class="muted"><?= Security::e($item['explanation']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <form method="POST" action="<?= Security::e(View::url('/quiz/' . (int)$quiz['id'])) ?>" class="quiz-form">
                <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                <?php foreach ($quiz['questions'] as $idx => $q): ?>
                    <fieldset class="question-card">
                        <legend><?= $cvAr ? 'السؤال' : 'Question' ?> <?= $idx + 1 ?> (<?= Security::e(str_replace('_', ' ', $q['question_type'])) ?>)</legend>
                        <p class="q-text"><?= Security::e($q['question_text']) ?></p>
                        <?php if (!empty($q['code_snippet'])): ?>
                            <pre class="q-code"><code><?= Security::e($q['code_snippet']) ?></code></pre>
                        <?php endif; ?>
                        <div class="options-stack">
                            <?php foreach ($q['options'] as $opt): ?>
                                <label class="option-label">
                                    <input type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= (int)$opt['id'] ?>" required>
                                    <span><?= Security::e($opt['option_text']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
                <button type="submit" class="btn btn-primary btn-lg"><?= $cvAr ? 'إرسال الإجابات' : 'Submit Answers' ?></button>
            </form>
        <?php endif; ?>
    </div>
</section>
