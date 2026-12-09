<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="hero-section">
    <div class="hero-3d-stage" aria-hidden="true">
        <div class="cube-3d cube-violet">
            <div class="cube-face front">&lt;/&gt;</div>
            <div class="cube-face back">PY</div>
            <div class="cube-face right">JS</div>
            <div class="cube-face left">SQL</div>
            <div class="cube-face top">3D</div>
            <div class="cube-face bottom">AI</div>
        </div>
        <div class="orbit-ring ring-one"></div>
        <div class="orbit-ring ring-two"></div>
    </div>

    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="pill-badge"><bdi>Sameera Khaled Altashi</bdi> — <?= $cvAr ? 'منصة تعليم تفاعلية' : 'Interactive EdTech Platform' ?></span>
            <h1><?= $cvAr ? 'افتح عالم البرمجة: أتقن البرمجة الحديثة' : 'Unlock the Universe of Code: Master Modern Programming' ?></h1>
            <p class="lead">
                <?= $cvAr ? 'البرمجة للجميع — تعلّم Python وJavaScript وJava وC# وSQL وRust وتطوير الويب عبر دروس منظمة ومحرر كود مباشر معزول واختبارات ذكية وتتبع حقيقي للتقدم.' : 'Coding for everyone — learn Python, JavaScript, Java, C#, SQL, Rust, and Web Development through structured lessons, a sandboxed live code editor, smart quizzes, and real progress tracking.' ?>
            </p>
            <div class="hero-actions">
                <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-primary btn-lg"><?= $cvAr ? 'ابدأ التعلم الآن' : 'Start Learning Now' ?></a>
                <a href="<?= Security::e(View::url('/playground')) ?>" class="btn btn-outline btn-lg"><?= $cvAr ? 'افتح مختبر الكود المباشر' : 'Open Live Sandbox' ?></a>
            </div>
            <div class="hero-metrics">
                <div><strong><?= count($courses) ?></strong><span><?= $cvAr ? 'مسارات أساسية' : 'Core Tracks' ?></span></div>
                <div><strong><?= array_sum(array_map(static fn($c) => (int)($c['lesson_count'] ?? 0), $courses)) ?>+</strong><span><?= $cvAr ? 'دروس تفاعلية' : 'Interactive Lessons' ?></span></div>
                <div><strong>100%</strong><span><?= $cvAr ? 'تنفيذ معزول وآمن' : 'Sandboxed Execution' ?></span></div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="code-preview-card tilt-3d">
                <div class="window-dots"><span></span><span></span><span></span><small>sameera_khaled_altashi.js</small></div>
                <pre><code>// CodeVerse Academy — Sameera Khaled Altashi
function launchUniverse(creator) {
  const stack = ["Python", "JavaScript", "Java", "C#", "SQL", "Rust"];
  return `${creator} powers ${stack.length} interactive tracks!`;
}
console.log(launchUniverse("Sameera Khaled Altashi"));</code></pre>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><?= $cvAr ? 'استكشف لغات البرمجة' : 'Explore Programming Languages' ?></h2>
                <p class="muted"><?= $cvAr ? 'كل لغة من منهج سميرة خالد الطشي، مطوّرة برسوم مخصصة ومختبرات تفاعلية واختبارات.' : 'Every language from the Sameera Khaled Altashi curriculum, upgraded with custom visual artwork, interactive sandboxes, and quizzes.' ?></p>
            </div>
            <a href="<?= Security::e(View::url('/courses')) ?>" class="btn btn-ghost"><?= $cvAr ? 'عرض كل الدورات' : 'View All Courses' ?> <span class="dir-arrow" aria-hidden="true">→</span></a>
        </div>

        <div class="cards-grid">
            <?php foreach ($courses as $course): ?>
                <?php $slug = strtolower((string)($course['slug'] ?? 'code')); ?>
                <article class="course-card tilt-3d" style="--accent: <?= Security::e($course['accent_color'] ?? '#a855f7') ?>">
                    <div class="lang-illustration" aria-hidden="true">
                        <?php if (str_contains($slug, 'python')): ?>
                            <svg viewBox="0 0 120 72" class="lang-svg">
                                <defs>
                                    <linearGradient id="pyGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#a855f7"/>
                                        <stop offset="100%" stop-color="#38bdf8"/>
                                    </linearGradient>
                                </defs>
                                <rect x="18" y="10" width="44" height="22" rx="8" fill="url(#pyGrad)" opacity="0.9"/>
                                <circle cx="29" cy="17" r="2.6" fill="#090d1a"/>
                                <rect x="58" y="40" width="44" height="22" rx="8" fill="#8b5cf6" opacity="0.85"/>
                                <circle cx="91" cy="55" r="2.6" fill="#090d1a"/>
                                <path d="M36 32 L84 40" stroke="#c084fc" stroke-width="2" stroke-dasharray="4 3"/>
                            </svg>
                        <?php elseif (str_contains($slug, 'java') && !str_contains($slug, 'script')): ?>
                            <svg viewBox="0 0 120 72" class="lang-svg">
                                <defs>
                                    <linearGradient id="javaGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#c084fc"/>
                                        <stop offset="100%" stop-color="#f59e0b"/>
                                    </linearGradient>
                                </defs>
                                <rect x="34" y="22" width="42" height="34" rx="8" fill="url(#javaGrad)" opacity="0.9"/>
                                <path d="M76 28 H84 A7 7 0 0 1 84 42 H76" fill="none" stroke="#e879f9" stroke-width="3.5"/>
                                <path d="M46 14 Q50 9 46 5 M58 14 Q62 9 58 5" fill="none" stroke="#c084fc" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                        <?php elseif (str_contains($slug, 'script') || str_contains($slug, 'js') || str_contains($slug, 'web')): ?>
                            <svg viewBox="0 0 120 72" class="lang-svg">
                                <defs>
                                    <linearGradient id="jsGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#9333ea"/>
                                        <stop offset="100%" stop-color="#e879f9"/>
                                    </linearGradient>
                                </defs>
                                <polygon points="60,8 98,24 88,60 60,68 32,60 22,24" fill="url(#jsGrad)" opacity="0.88"/>
                                <text x="60" y="45" text-anchor="middle" fill="#ffffff" font-size="18" font-weight="800">{ }</text>
                            </svg>
                        <?php elseif (str_contains($slug, 'sql') || str_contains($slug, 'db')): ?>
                            <svg viewBox="0 0 120 72" class="lang-svg">
                                <defs>
                                    <linearGradient id="sqlGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#7c3aed"/>
                                        <stop offset="100%" stop-color="#38bdf8"/>
                                    </linearGradient>
                                </defs>
                                <ellipse cx="60" cy="18" rx="28" ry="8" fill="#a855f7"/>
                                <path d="M32 18 V52 A28 8 0 0 0 88 52 V18" fill="url(#sqlGrad)" opacity="0.85"/>
                                <ellipse cx="60" cy="36" rx="28" ry="7" fill="none" stroke="#e9d5ff" stroke-width="1.6"/>
                            </svg>
                        <?php elseif (str_contains($slug, 'rust')): ?>
                            <svg viewBox="0 0 120 72" class="lang-svg">
                                <circle cx="60" cy="36" r="22" fill="none" stroke="#c084fc" stroke-width="5" stroke-dasharray="10 6"/>
                                <circle cx="60" cy="36" r="10" fill="#9333ea"/>
                                <circle cx="60" cy="36" r="4" fill="#f5d0fe"/>
                            </svg>
                        <?php else: ?>
                            <svg viewBox="0 0 120 72" class="lang-svg">
                                <rect x="28" y="14" width="64" height="44" rx="10" fill="#7e22ce" opacity="0.85"/>
                                <text x="60" y="43" text-anchor="middle" fill="#f3e8ff" font-size="17" font-weight="800">&lt;/&gt;</text>
                            </svg>
                        <?php endif; ?>
                    </div>

                    <div class="card-top">
                        <span class="lang-badge"><?= Security::e($course['icon_badge'] ?? 'CODE') ?></span>
                        <span class="diff-tag diff-<?= Security::e($course['difficulty']) ?>"><?= Security::e(ucfirst($course['difficulty'])) ?></span>
                    </div>
                    <h3><?= Security::e($course['title']) ?></h3>
                    <p class="card-sub"><?= Security::e($course['subtitle']) ?></p>
                    <p class="muted"><?= Security::e($course['description']) ?></p>
                    <div class="card-footer">
                        <span class="lesson-count"><?= (int)($course['lesson_count'] ?? 0) ?> <?= $cvAr ? 'دروس تفاعلية' : 'Interactive Lessons' ?></span>
                        <a href="<?= Security::e(View::url('/course/' . $course['slug'])) ?>" class="btn btn-sm btn-primary"><?= $cvAr ? 'استكشف' : 'Explore' ?> <span class="dir-arrow" aria-hidden="true">→</span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($paths)): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><?= $cvAr ? 'مسارات تعلم منظمة' : 'Structured Learning Paths' ?></h2>
                <p class="muted"><?= $cvAr ? 'اتبع خرائط طريق مختارة متعددة اللغات من أساسيات المبتدئين إلى هندسة الأنظمة.' : 'Follow curated multi-language roadmaps from beginner fundamentals to systems engineering.' ?></p>
            </div>
        </div>
        <div class="paths-grid">
            <?php foreach ($paths as $path): ?>
                <div class="path-card tilt-3d">
                    <div class="card-top">
                        <span class="diff-tag diff-<?= Security::e($path['difficulty']) ?>"><?= Security::e(ucfirst($path['difficulty'])) ?></span>
                        <span class="muted">~<?= (int)$path['estimated_hours'] ?> <?= $cvAr ? 'ساعة' : 'Hours' ?></span>
                    </div>
                    <h3><?= Security::e($path['title']) ?></h3>
                    <p class="muted"><?= Security::e($path['description']) ?></p>
                    <div class="path-pills">
                        <?php foreach ($path['courses'] ?? [] as $pc): ?>
                            <a href="<?= Security::e(View::url('/course/' . $pc['slug'])) ?>" class="mini-pill" style="border-color: <?= Security::e($pc['accent_color'] ?? '#a855f7') ?>">
                                <?= Security::e($pc['title']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
