<?php
/* UI language: ?lang=ar|en > session > cookie > English (see layouts/main.php). */
$cvLang = in_array($_GET['lang'] ?? '', ['ar', 'en'], true) ? $_GET['lang']
    : (in_array($_SESSION['cv_lang'] ?? '', ['ar', 'en'], true) ? $_SESSION['cv_lang']
    : (in_array($_COOKIE['cv_lang'] ?? '', ['ar', 'en'], true) ? $_COOKIE['cv_lang'] : 'en'));
$cvAr = $cvLang === 'ar';
?>
<section class="section">
    <div class="container">
        <h1><?= $cvAr ? 'مركز تحكم الإدارة' : 'Admin Control Center' ?></h1>
        <p class="muted"><?= $cvAr ? 'إدارة الدورات والدروس التفاعلية وصلاحيات المستخدمين مع فرض صلاحيات من الخادم.' : 'Manage courses, interactive lessons, and user permissions with server-side RBAC enforcement.' ?></p>

        <div class="dash-stats-grid">
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['users'] ?></span><span class="muted"><?= $cvAr ? 'مستخدمون مسجلون' : 'Registered Users' ?></span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['courses'] ?></span><span class="muted"><?= $cvAr ? 'دورات' : 'Courses' ?></span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['lessons'] ?></span><span class="muted"><?= $cvAr ? 'دروس تفاعلية' : 'Interactive Lessons' ?></span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['completions'] ?></span><span class="muted"><?= $cvAr ? 'دروس مكتملة' : 'Lesson Completions' ?></span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['quizzes'] ?></span><span class="muted"><?= $cvAr ? 'تسليمات اختبارات' : 'Quiz Submissions' ?></span></div>
        </div>

        <div class="two-col-layout mt-2">
            <div class="panel-card">
                <h2><?= $cvAr ? 'إنشاء دورة جديدة' : 'Create New Course' ?></h2>
                <form method="POST" action="<?= Security::e(View::url('/admin/courses/create')) ?>" class="stack-form">
                    <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                    <div class="form-group">
                        <label for="cTitle"><?= $cvAr ? 'عنوان الدورة' : 'Course Title' ?></label>
                        <input type="text" id="cTitle" name="title" required placeholder="e.g., Master Go">
                    </div>
                    <div class="form-group">
                        <label for="cSub"><?= $cvAr ? 'العنوان الفرعي' : 'Subtitle' ?></label>
                        <input type="text" id="cSub" name="subtitle" placeholder="e.g., Fast Concurrent Services">
                    </div>
                    <div class="form-group">
                        <label for="cCat"><?= $cvAr ? 'التصنيف' : 'Category' ?></label>
                        <select id="cCat" name="category_id">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>"><?= Security::e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cDiff"><?= $cvAr ? 'الصعوبة' : 'Difficulty' ?></label>
                        <select id="cDiff" name="difficulty">
                            <option value="beginner"><?= $cvAr ? 'مبتدئ' : 'Beginner' ?></option>
                            <option value="intermediate"><?= $cvAr ? 'متوسط' : 'Intermediate' ?></option>
                            <option value="advanced"><?= $cvAr ? 'متقدم' : 'Advanced' ?></option>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="cLang"><?= $cvAr ? 'مفتاح اللغة' : 'Language Key' ?></label>
                            <input type="text" id="cLang" name="language_key" value="go">
                        </div>
                        <div class="form-group">
                            <label for="cBadge"><?= $cvAr ? 'الشارة' : 'Badge' ?></label>
                            <input type="text" id="cBadge" name="icon_badge" value="GO" maxlength="8">
                        </div>
                        <div class="form-group">
                            <label for="cColor"><?= $cvAr ? 'لون التمييز' : 'Accent Hex' ?></label>
                            <input type="color" id="cColor" name="accent_color" value="#38bdf8">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="cDesc"><?= $cvAr ? 'الوصف' : 'Description' ?></label>
                        <textarea id="cDesc" name="description" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= $cvAr ? 'نشر الدورة' : 'Publish Course' ?></button>
                </form>
            </div>

            <div class="panel-card">
                <h2><?= $cvAr ? 'إضافة درس تفاعلي' : 'Add Interactive Lesson' ?></h2>
                <form method="POST" action="<?= Security::e(View::url('/admin/lessons/create')) ?>" class="stack-form">
                    <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                    <div class="form-group">
                        <label for="lCourse"><?= $cvAr ? 'الدورة المستهدفة' : 'Target Course' ?></label>
                        <select id="lCourse" name="course_id" required>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="lTitle"><?= $cvAr ? 'عنوان الدرس' : 'Lesson Title' ?></label>
                        <input type="text" id="lTitle" name="title" required placeholder="e.g., Variables & Constants">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="lLang"><?= $cvAr ? 'وضع المختبر' : 'Sandbox Mode' ?></label>
                            <select id="lLang" name="code_language">
                                <option value="html">html (Live DOM + JS)</option>
                                <option value="python">python</option>
                                <option value="javascript">javascript</option>
                                <option value="java">java</option>
                                <option value="csharp">csharp</option>
                                <option value="sql">sql</option>
                                <option value="rust">rust</option>
                                <option value="css">css</option>
                                <option value="php">php</option>
                                <option value="bash">bash (Git)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="lOrder"><?= $cvAr ? 'الترتيب' : 'Order #' ?></label>
                            <input type="number" id="lOrder" name="lesson_order" value="3" min="1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="lSummary"><?= $cvAr ? 'الملخص' : 'Summary' ?></label>
                        <input type="text" id="lSummary" name="summary" placeholder="Short lesson summary">
                    </div>
                    <div class="form-group">
                        <label for="lExp"><?= $cvAr ? 'الشرح (HTML)' : 'Explanation (HTML)' ?></label>
                        <textarea id="lExp" name="explanation_html" rows="2" placeholder="<p>Explain the concept clearly.</p>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="lCode"><?= $cvAr ? 'الكود الابتدائي' : 'Starter Code' ?></label>
                        <textarea id="lCode" name="starter_code" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="lOut"><?= $cvAr ? 'المخرجات المتوقعة' : 'Expected Output' ?></label>
                        <input type="text" id="lOut" name="expected_output" placeholder="Expected result">
                    </div>
                    <div class="form-group">
                        <label for="lExPrompt"><?= $cvAr ? 'تمرين بتصحيح فوري (اختياري)' : 'Instantly Graded Exercise (optional)' ?></label>
                        <textarea id="lExPrompt" name="exercise_prompt" rows="2" placeholder="Exercise prompt shown to the learner"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="lExHint"><?= $cvAr ? 'تلميح التمرين' : 'Exercise Hint' ?></label>
                        <input type="text" id="lExHint" name="exercise_hint" placeholder="Hint (shown on demand)">
                    </div>
                    <div class="form-group">
                        <label for="lExSolution"><?= $cvAr ? 'حل التمرين' : 'Exercise Solution' ?></label>
                        <textarea id="lExSolution" name="exercise_solution" rows="3" placeholder="Reference solution code"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="lExExpected"><?= $cvAr ? 'النتيجة المتوقعة للتمرين' : 'Exercise Expected' ?></label>
                            <input type="text" id="lExExpected" name="exercise_expected" placeholder="Expected output / text">
                        </div>
                        <div class="form-group">
                            <label for="lExCheck"><?= $cvAr ? 'نوع التصحيح' : 'Check Type' ?></label>
                            <select id="lExCheck" name="exercise_check_type">
                                <option value="output">output (exact)</option>
                                <option value="contains">contains</option>
                                <option value="code_contains">code_contains</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accent"><?= $cvAr ? 'إنشاء الدرس' : 'Create Lesson' ?></button>
                </form>
            </div>
        </div>

        <div class="panel-card mt-2">
            <h2><?= $cvAr ? 'إدارة الدورات' : 'Courses Management' ?></h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th><?= $cvAr ? 'العنوان' : 'Title' ?></th><th><?= $cvAr ? 'التصنيف' : 'Category' ?></th><th><?= $cvAr ? 'المستوى' : 'Level' ?></th><th><?= $cvAr ? 'الدروس' : 'Lessons' ?></th><th><?= $cvAr ? 'الحالة' : 'Status' ?></th><th><?= $cvAr ? 'إجراء' : 'Action' ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><a href="<?= Security::e(View::url('/course/' . $c['slug'])) ?>"><?= Security::e($c['title']) ?></a></td>
                                <td><?= Security::e($c['category_name'] ?? 'General') ?></td>
                                <td><?= Security::e(ucfirst($c['difficulty'])) ?></td>
                                <td><?= (int)$c['lesson_count'] ?></td>
                                <td><?= ((int)$c['is_published'] === 1) ? '<span class="badge-ok">' . ($cvAr ? 'منشورة' : 'Published') . '</span>' : '<span class="badge-warn">' . ($cvAr ? 'مسودة' : 'Draft') . '</span>' ?></td>
                                <td>
                                    <form method="POST" action="<?= Security::e(View::url('/admin/courses/toggle')) ?>" class="inline-form">
                                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                                        <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-ghost"><?= $cvAr ? 'تبديل الحالة' : 'Toggle Status' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel-card mt-2">
            <h2><?= $cvAr ? 'إدارة المستخدمين والأدوار' : 'Users &amp; Role Management' ?></h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th><?= $cvAr ? 'الاسم' : 'Name' ?></th><th><?= $cvAr ? 'البريد الإلكتروني' : 'Email' ?></th><th><?= $cvAr ? 'الدور' : 'Role' ?></th><th><?= $cvAr ? 'الحالة' : 'Status' ?></th><th><?= $cvAr ? 'تحديث' : 'Update' ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= Security::e($u['name']) ?></td>
                                <td><?= Security::e($u['email']) ?></td>
                                <td><?= Security::e($u['role']) ?></td>
                                <td><?= Security::e($u['status']) ?></td>
                                <td>
                                    <form method="POST" action="<?= Security::e(View::url('/admin/users/role')) ?>" class="inline-role-form">
                                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role" aria-label="Role for <?= Security::e($u['name']) ?>">
                                            <?php foreach (['student', 'instructor', 'admin'] as $r): ?>
                                                <option value="<?= $r ?>" <?= ($u['role'] === $r) ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status" aria-label="Status for <?= Security::e($u['name']) ?>">
                                            <option value="active" <?= ($u['status'] === 'active') ? 'selected' : '' ?>><?= $cvAr ? 'نشط' : 'Active' ?></option>
                                            <option value="suspended" <?= ($u['status'] === 'suspended') ? 'selected' : '' ?>><?= $cvAr ? 'موقوف' : 'Suspended' ?></option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline"><?= $cvAr ? 'تطبيق' : 'Apply' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
