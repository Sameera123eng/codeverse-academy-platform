<section class="auth-section">
    <div class="auth-card">
        <h1>Welcome Back</h1>
        <p class="muted">Log in to track your lessons, bookmarks, notes, and quiz scores.</p>
        <form method="POST" action="<?= Security::e($baseUrl) ?>/login" class="stack-form">
            <input type="hidden" name="_csrf" value="<?= Security::e($csrfToken) ?>">
            <div class="form-group">
                <label for="loginEmail">Email Address</label>
                <input type="email" id="loginEmail" name="email" required autocomplete="email" placeholder="you@example.com">
            </div>
            <div class="form-group">
                <label for="loginPassword">Password</label>
                <input type="password" id="loginPassword" name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>
        <p class="auth-switch muted">New to CodeVerse Academy? <a href="<?= Security::e($baseUrl) ?>/register">Create a free account</a></p>
    </div>
</section>
