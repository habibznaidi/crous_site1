<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="login-page">
    <section class="login-card">
        <div class="login-brand">
            <h1>🍽️ CROUS Versailles</h1>
            <p>Plateforme de commande de repas</p>
        </div>

        <h2>🔑 Mot de passe oublié</h2>
        <p style="text-align:center;color:var(--muted);font-size:14px;margin-bottom:22px;">
            Entrez votre email et nous vous enverrons un lien pour réinitialiser votre mot de passe.
        </p>

        <?php if (!empty($success)): ?>
            <div class="success-message">✅ <?= $success ?></div>
            <div class="auth-links" style="margin-top:20px;">
                <a href="index.php?page=login" class="auth-link">← Retour à la connexion</a>
            </div>
        <?php else: ?>
        <form action="index.php?page=forgot_password&action=send" method="POST" class="login-form" novalidate>

            <div class="form-group">
                <label for="email">Adresse email</label>
                <input type="email" id="email" name="email" placeholder="Votre email" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <!-- CAPTCHA -->
            <div class="captcha-box">
                <label class="captcha-label">🤖 Vérification anti-robot</label>
                <div class="captcha-row">
                    <span class="captcha-question" id="captcha-question">chargement...</span>
                    <span class="captcha-eq">= ?</span>
                    <input type="number" name="captcha_answer" id="captcha-answer" class="captcha-input" placeholder="?" required min="0" max="99">
                    <button type="button" class="captcha-refresh" onclick="loadCaptcha()" title="Nouvelle question">🔄</button>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <p class="error-message">⚠️ <?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <button type="submit" class="primary-btn full-width" style="margin-top:8px;">
                📧 Envoyer le lien de réinitialisation
            </button>
        </form>

        <div class="auth-links">
            <a href="index.php?page=login" class="auth-link">← Retour à la connexion</a>
        </div>
        <?php endif; ?>
    </section>
</main>
<script>
function loadCaptcha() {
    fetch('index.php?page=captcha')
        .then(r => r.json())
        .then(data => {
            document.getElementById('captcha-question').textContent = data.question;
            document.getElementById('captcha-answer').value = '';
        });
}
loadCaptcha();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
