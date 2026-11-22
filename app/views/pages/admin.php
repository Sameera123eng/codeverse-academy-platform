<section class="section">
    <div class="container">
        <h1>Admin Control Center</h1>
        <p class="muted">Manage courses, interactive lessons, and user permissions with server-side RBAC enforcement.</p>

        <div class="dash-stats-grid">
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['users'] ?></span><span class="muted">Registered Users</span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['courses'] ?></span><span class="muted">Courses</span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['lessons'] ?></span><span class="muted">Interactive Lessons</span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['completions'] ?></span><span class="muted">Lesson Completions</span></div>
            <div class="stat-card"><span class="stat-num"><?= (int)$stats['quizzes'] ?></span><span class="muted">Quiz Submissions</span></div>
        </div>

        <div class="two-col-layout mt-2">
            <div class="panel-card">
                <h2>Create New Course</h2>
                <form method="POST" action="<?= Security::e($baseUrl) ?>/admin/courses/create" class="stack-form">
                    <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                    <div class="form-group">
                        <label for="cTitle">Course Title</label>
                        <input type="text" id="cTitle" name="title" required placeholder="e.g., Master Go">
                    </div>
                    <div class="form-group">
                        <label for="cSub">Subtitle</label>
                        <input type="text" id="cSub" name="subtitle" placeholder="e.g., Fast Concurrent Services">
                    </div>
                    <div class="form-group">
                        <label for="cCat">Category</label>
                        <select id="cCat" name="category_id">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>"><?= Security::e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cDiff">Difficulty</label>
                        <select id="cDiff" name="difficulty">
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="cLang">Language Key</label>
                            <input type="text" id="cLang" name="language_key" value="go">
                        </div>
                        <div class="form-group">
                            <label for="cBadge">Badge</label>
                            <input type="text" id="cBadge" name="icon_badge" value="GO" maxlength="8">
                        </div>
                        <div class="form-group">
                            <label for="cColor">Accent Hex</label>
                            <input type="color" id="cColor" name="accent_color" value="#38bdf8">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="cDesc">Description</label>
                        <textarea id="cDesc" name="description" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Publish Course</button>
                </form>
            </div>

            <div class="panel-card">
                <h2>Add Interactive Lesson</h2>
                <form method="POST" action="<?= Security::e($baseUrl) ?>/admin/lessons/create" class="stack-form">
                    <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                    <div class="form-group">
                        <label for="lCourse">Target Course</label>
                        <select id="lCourse" name="course_id" required>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= Security::e($c['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="lTitle">Lesson Title</label>
                        <input type="text" id="lTitle" name="title" required placeholder="e.g., Variables & Constants">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="lLang">Sandbox Mode</label>
                            <select id="lLang" name="code_language">
                                <option value="html">html (Live DOM + JS)</option>
                                <option value="python">python</option>
                                <option value="javascript">javascript</option>
                                <option value="java">java</option>
                                <option value="csharp">csharp</option>
                                <option value="sql">sql</option>
                                <option value="rust">rust</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="lOrder">Order #</label>
                            <input type="number" id="lOrder" name="lesson_order" value="3" min="1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="lSummary">Summary</label>
                        <input type="text" id="lSummary" name="summary" placeholder="Short lesson summary">
                    </div>
                    <div class="form-group">
                        <label for="lExp">Explanation (HTML)</label>
                        <textarea id="lExp" name="explanation_html" rows="2" placeholder="<p>Explain the concept clearly.</p>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="lCode">Starter Code</label>
                        <textarea id="lCode" name="starter_code" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="lOut">Expected Output</label>
                        <input type="text" id="lOut" name="expected_output" placeholder="Expected result">
                    </div>
                    <button type="submit" class="btn btn-accent">Create Lesson</button>
                </form>
            </div>
        </div>

        <div class="panel-card mt-2">
            <h2>Courses Management</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Title</th><th>Category</th><th>Level</th><th>Lessons</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><a href="<?= Security::e($baseUrl) ?>/course/<?= Security::e($c['slug']) ?>"><?= Security::e($c['title']) ?></a></td>
                                <td><?= Security::e($c['category_name'] ?? 'General') ?></td>
                                <td><?= Security::e(ucfirst($c['difficulty'])) ?></td>
                                <td><?= (int)$c['lesson_count'] ?></td>
                                <td><?= ((int)$c['is_published'] === 1) ? '<span class="badge-ok">Published</span>' : '<span class="badge-warn">Draft</span>' ?></td>
                                <td>
                                    <form method="POST" action="<?= Security::e($baseUrl) ?>/admin/courses/toggle" class="inline-form">
                                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                                        <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-ghost">Toggle Status</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel-card mt-2">
            <h2>Users &amp; Role Management</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Update</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= Security::e($u['name']) ?></td>
                                <td><?= Security::e($u['email']) ?></td>
                                <td><?= Security::e($u['role']) ?></td>
                                <td><?= Security::e($u['status']) ?></td>
                                <td>
                                    <form method="POST" action="<?= Security::e($baseUrl) ?>/admin/users/role" class="inline-role-form">
                                        <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role" aria-label="Role for <?= Security::e($u['name']) ?>">
                                            <?php foreach (['student', 'instructor', 'admin'] as $r): ?>
                                                <option value="<?= $r ?>" <?= ($u['role'] === $r) ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status" aria-label="Status for <?= Security::e($u['name']) ?>">
                                            <option value="active" <?= ($u['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="suspended" <?= ($u['status'] === 'suspended') ? 'selected' : '' ?>>Suspended</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline">Apply</button>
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
