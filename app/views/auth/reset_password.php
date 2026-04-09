<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="login-page">
    <section class="login-card">
        <div class="login-brand">
            <h1>🍽️ CROUS Versailles</h1>
            <p>Plateforme de commande de repas</p>
        </div>

        <h2>🔐 Nouveau mot de passe</h2>

        <?php if (!empty($success)): ?>
            <div class="success-message">✅ <?= $success ?></div>
            <div class="auth-links" style="margin-top:20px;">
                <a href="index.php?page=login" class="primary-btn full-width" style="text-decoration:none;display:block;text-align:center;">Se connecter →</a>
            </div>
        <?php elseif (!empty($error) && empty($token)): ?>
            <div class="error-message">⚠️ <?= htmlspecialchars($error) ?></div>
            <div class="auth-links" style="margin-top:20px;">
                <a href="index.php?page=forgot_password" class="auth-link">← Redemander un lien</a>
            </div>
        <?php else: ?>
        <p style="text-align:center;color:var(--muted);font-size:14px;margin-bottom:22px;">
            Choisissez un nouveau mot de passe pour votre compte.
        </p>
        <form action="index.php?page=reset_password&action=reset" method="POST" class="login-form" novalidate>
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <div class="form-group">
                <label for="password">Nouveau mot de passe</label>
                <div class="input-eye-wrap">
                    <input type="password" id="password" name="password" placeholder="Minimum 4 caractères" required>
                    <button type="button" class="eye-btn" onclick="togglePwd('password', this)">👁️</button>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm">Confirmer le mot de passe</label>
                <div class="input-eye-wrap">
                    <input type="password" id="confirm" name="confirm" placeholder="Répétez le mot de passe" required>
                    <button type="button" class="eye-btn" onclick="togglePwd('confirm', this)">👁️</button>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <p class="error-message">⚠️ <?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <button type="submit" class="primary-btn full-width" style="margin-top:10px;">
                ✅ Enregistrer le nouveau mot de passe
            </button>
        </form>
        <div class="auth-links">
            <a href="index.php?page=login" class="auth-link">← Retour à la connexion</a>
        </div>
        <?php endif; ?>
    </section>
</main>
<script>
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
