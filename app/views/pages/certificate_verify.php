<section class="section">
    <div class="container narrow-container">
        <h1>Certificate Verification</h1>
        <p class="muted">Verify the authenticity of a CodeVerse Academy course completion certificate.</p>

        <form method="GET" action="<?= Security::e($baseUrl) ?>/verify" class="filter-bar mt-1">
            <input type="text" name="code" value="<?= Security::e($code ?? '') ?>" placeholder="Enter Certificate Code (e.g., CV-A1B2C3D4E5)" required>
            <button type="submit" class="btn btn-primary">Verify</button>
        </form>

        <?php if (!empty($code)): ?>
            <?php if (!empty($cert)): ?>
                <div class="cert-verified-card mt-2">
                    <span class="badge-ok">✓ Verified Certificate</span>
                    <h2><?= Security::e($cert['course_title']) ?></h2>
                    <p>Awarded to: <strong><?= Security::e($cert['student_name']) ?></strong></p>
                    <p class="muted">Certificate ID: <code><?= Security::e($cert['certificate_code']) ?></code> · Issued: <?= Security::e($cert['issued_at']) ?></p>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mt-2">No certificate found matching code <code><?= Security::e($code) ?></code>.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
