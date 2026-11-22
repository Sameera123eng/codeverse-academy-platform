<section class="auth-section">
    <div class="auth-card">
        <h1>Create Student Account</h1>
        <p class="muted">Start learning interactively and earn XP, badges, and course certificates.</p>
        <form method="POST" action="<?= Security::e($baseUrl) ?>/register" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
            <div class="form-group">
                <label for="regName">Full Name</label>
                <input type="text" id="regName" name="name" required minlength="2" maxlength="100" placeholder="Your name">
            </div>
            <div class="form-group">
                <label for="regEmail">Email Address</label>
                <input type="email" id="regEmail" name="email" required autocomplete="email" placeholder="you@example.com">
            </div>
            <div class="form-group">
                <label for="regPassword">Password (min 8 characters)</label>
                <input type="password" id="regPassword" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
            </div>
            <div class="form-group">
                <label for="regPasswordConfirm">Confirm Password</label>
                <input type="password" id="regPasswordConfirm" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>
        <p class="auth-switch muted">Already have an account? <a href="<?= Security::e($baseUrl) ?>/login">Log in</a></p>
    </div>
</section>
