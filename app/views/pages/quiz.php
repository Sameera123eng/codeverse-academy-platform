<section class="section">
    <div class="container narrow-container">
        <a href="<?= Security::e($baseUrl) ?>/course/<?= Security::e($quiz['course_slug']) ?>" class="back-link">
            &larr; Back to <?= Security::e($quiz['course_title']) ?>
        </a>
        <h1><?= Security::e($quiz['title']) ?></h1>
        <p class="muted"><?= Security::e($quiz['description'] ?? '') ?></p>

        <?php if (!empty($result)): ?>
            <div class="quiz-result-banner <?= $result['passed'] ? 'passed' : 'failed' ?>">
                <h2>
                    <?= $result['passed'] ? '🎉 Assessment Passed!' : 'Keep Practicing — Try Again!' ?>
                </h2>
                <p>
                    You scored <strong><?= (int)$result['score'] ?></strong> out of <strong><?= (int)$result['total'] ?></strong>
                    (<strong><?= Security::e($result['percent']) ?>%</strong> · Pass mark: <?= (int)$quiz['pass_percentage'] ?>%)
                </p>
                <?php if (!empty($result['xp_awarded'])): ?>
                    <p><strong class="xp-highlight">+<?= (int)$result['xp_awarded'] ?> XP earned!</strong></p>
                <?php elseif ($result['passed']): ?>
                    <p class="muted">XP for this quiz was already earned on your first pass.</p>
                <?php endif; ?>
                <a href="<?= Security::e($baseUrl) ?>/quiz/<?= (int)$quiz['id'] ?>" class="btn btn-sm btn-outline">Retry Quiz</a>
            </div>

            <div class="breakdown-list">
                <?php foreach ($result['breakdown'] as $i => $item): ?>
                    <div class="breakdown-card <?= $item['is_correct'] ? 'is-right' : 'is-wrong' ?>">
                        <strong>Q<?= $i + 1 ?>: <?= Security::e($item['question']) ?></strong>
                        <p>Your answer was <strong><?= $item['is_correct'] ? 'Correct ✓' : 'Incorrect ✗' ?></strong> · Correct answer: <code><?= Security::e($item['correct_ans']) ?></code></p>
                        <p class="muted"><?= Security::e($item['explanation']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <form method="POST" action="<?= Security::e($baseUrl) ?>/quiz/<?= (int)$quiz['id'] ?>" class="quiz-form">
                <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                <?php foreach ($quiz['questions'] as $idx => $q): ?>
                    <fieldset class="question-card">
                        <legend>Question <?= $idx + 1 ?> (<?= Security::e(str_replace('_', ' ', $q['question_type'])) ?>)</legend>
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
                <button type="submit" class="btn btn-primary btn-lg">Submit Answers</button>
            </form>
        <?php endif; ?>
    </div>
</section>
