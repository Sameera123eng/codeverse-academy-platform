<section class="lesson-workspace">
    <div class="container">
        <div class="lesson-topbar">
            <div>
                <a href="<?= Security::e(View::url('/course/' . $course['slug'])) ?>" class="back-link">
                    &larr; <?= Security::e($course['title']) ?>
                </a>
                <h1><?= Security::e($lesson['title']) ?></h1>
            </div>
            <div class="lesson-actions">
                <?php if ($currentUser): ?>
                    <button type="button"
                            id="btnToggleComplete"
                            data-url="<?= Security::e(View::url('/api/progress/toggle')) ?>"
                            data-csrf="<?= Security::e($csrfToken) ?>"
                            data-lesson-id="<?= (int)$lesson['id'] ?>"
                            class="btn btn-sm <?= $isCompleted ? 'btn-success' : 'btn-primary' ?>">
                        <?= $isCompleted ? '✓ Completed' : (!empty($xpAwarded) ? 'Mark as Complete' : 'Mark as Complete (+25 XP)') ?>
                    </button>
                    <button type="button"
                            id="btnToggleBookmark"
                            data-url="<?= Security::e(View::url('/api/bookmark/toggle')) ?>"
                            data-csrf="<?= Security::e($csrfToken) ?>"
                            data-lesson-id="<?= (int)$lesson['id'] ?>"
                            class="btn btn-sm btn-outline">
                        <?= $isBookmarked ? '★ Bookmarked' : '☆ Bookmark' ?>
                    </button>
                <?php else: ?>
                    <a href="<?= Security::e(View::url('/login')) ?>" class="btn btn-sm btn-outline">Log in to save progress</a>
                <?php endif; ?>
            </div>
        </div>

        <div id="lessonActionBanner" class="inline-status-msg" aria-live="polite"></div>

        <div class="lesson-grid">
            <article class="lesson-content-card">
                <div class="lesson-tabs">
                    <?php foreach ($allLessons as $idx => $item): ?>
                        <a href="<?= Security::e(View::url('/learn/' . $course['slug'] . '/' . $item['slug'])) ?>"
                           class="tab-pill <?= $item['slug'] === $lesson['slug'] ? 'active' : '' ?>">
                            Lesson <?= $idx + 1 ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <h2>Concept &amp; Explanation</h2>
                <div class="prose">
                    <?= Security::sanitizeHtml((string)$lesson['explanation_html']) ?>
                </div>

                <div class="expected-box">
                    <strong>Expected Output:</strong>
                    <pre><?= Security::e($lesson['expected_output']) ?></pre>
                </div>

                <?php if (!empty($lesson['challenge_prompt'])): ?>
                    <div class="challenge-box">
                        <strong>Hands-On Challenge:</strong>
                        <p><?= Security::e($lesson['challenge_prompt']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($lesson['exercise_prompt'])): ?>
                    <div class="exercise-box" id="exerciseBox">
                        <h3>✏️ Exercise — Instant Check</h3>
                        <p><?= Security::e($lesson['exercise_prompt']) ?></p>
                        <p class="muted">Write your code in the editor, then press Check. You get pass/fail feedback immediately.</p>
                        <div class="exercise-actions">
                            <button type="button" id="btnCheckExercise" class="btn btn-sm btn-accent">✓ Check My Answer</button>
                        </div>
                        <div id="exerciseFeedback" class="exercise-feedback" aria-live="polite"></div>
                        <?php if (!empty($lesson['exercise_hint'])): ?>
                            <details>
                                <summary>💡 Show hint</summary>
                                <p><?= Security::e($lesson['exercise_hint']) ?></p>
                            </details>
                        <?php endif; ?>
                        <?php if (!empty($lesson['exercise_solution'])): ?>
                            <details>
                                <summary>🔑 Show solution</summary>
                                <pre><?= Security::e($lesson['exercise_solution']) ?></pre>
                            </details>
                        <?php endif; ?>
                        <script type="application/json" id="exerciseData"><?= json_encode([
                            'check_type' => in_array($lesson['exercise_check_type'] ?? 'output', ['output', 'contains', 'code_contains'], true)
                                ? $lesson['exercise_check_type'] : 'output',
                            'expected' => (string)($lesson['exercise_expected'] ?? ''),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
                    </div>
                <?php endif; ?>

                <?php if ($currentUser): ?>
                    <div class="notes-box">
                        <label for="lessonNoteInput"><strong>Personal Study Notes</strong></label>
                        <textarea id="lessonNoteInput" rows="3" placeholder="Write your key takeaways for this lesson..."><?= Security::e($noteText) ?></textarea>
                        <div class="notes-footer">
                            <button type="button"
                                    id="btnSaveNote"
                                    data-url="<?= Security::e(View::url('/api/notes/save')) ?>"
                                    data-csrf="<?= Security::e($csrfToken) ?>"
                                    data-lesson-id="<?= (int)$lesson['id'] ?>"
                                    class="btn btn-sm btn-outline">Save Note</button>
                            <span id="noteStatus" class="muted" aria-live="polite"></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="lesson-nav-footer">
                    <?php if ($prevLesson): ?>
                        <a href="<?= Security::e(View::url('/learn/' . $course['slug'] . '/' . $prevLesson['slug'])) ?>" class="btn btn-ghost">
                            &larr; Previous: <?= Security::e($prevLesson['title']) ?>
                        </a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>

                    <?php if ($nextLesson): ?>
                        <a href="<?= Security::e(View::url('/learn/' . $course['slug'] . '/' . $nextLesson['slug'])) ?>" class="btn btn-primary">
                            Next: <?= Security::e($nextLesson['title']) ?> &rarr;
                        </a>
                    <?php elseif (!empty($course['quizzes'])): ?>
                        <a href="<?= Security::e(View::url('/quiz/' . (int)$course['quizzes'][0]['id'])) ?>" class="btn btn-accent">
                            Take Course Quiz &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </article>

            <section class="sandbox-card" aria-label="Interactive Lesson Code Editor">
                <div class="sandbox-toolbar">
                    <span class="sandbox-lang">Language: <strong><?= Security::e(strtoupper($lesson['code_language'])) ?></strong> <small class="muted">(Ctrl/⌘+Enter to run)</small></span>
                    <div class="sandbox-btns">
                        <button type="button" id="btnRunLessonCode" class="btn btn-sm btn-primary">▶ Run Code</button>
                        <button type="button" id="btnCopyLessonCode" class="btn btn-sm btn-ghost">Copy</button>
                        <button type="button" id="btnResetLessonCode" class="btn btn-sm btn-ghost">Reset</button>
                    </div>
                </div>

                <label for="lessonCodeEditor" class="sr-only">Code Editor</label>
                <textarea id="lessonCodeEditor" class="code-textarea" spellcheck="false" data-lang="<?= Security::e(strtolower($lesson['code_language'])) ?>"><?= Security::e($lesson['starter_code']) ?></textarea>
                <textarea id="lessonStarterBackup" hidden><?= Security::e($lesson['starter_code']) ?></textarea>

                <div class="preview-header">
                    <span>Live Output / Sandboxed Preview</span>
                    <small class="muted">Interactive sandbox execution</small>
                </div>
                <iframe id="lessonSandboxFrame"
                        title="Sandboxed Code Output"
                        sandbox="allow-scripts"
                        class="sandbox-iframe"></iframe>

                <div class="preview-header">
                    <span>Execution Console</span>
                    <small class="muted">stdout / logs</small>
                </div>
                <pre id="lessonConsoleOut" class="lesson-console-box">Ready to run code...</pre>
            </section>
        </div>
    </div>
</section>
