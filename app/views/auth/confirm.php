<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="login-page">
    <section class="login-card" style="text-align:center;">
        <div class="login-brand">
            <h1>🍽️ CROUS Versailles</h1>
        </div>

        <?php if (!empty($success)): ?>
            <div class="confirm-icon">✅</div>
            <h2 style="color:#22c55e;margin-bottom:12px;">Compte activé !</h2>
            <div class="success-message"><?= htmlspecialchars($success) ?></div>
            <a href="index.php?page=login" class="primary-btn full-width" style="text-decoration:none;margin-top:20px;display:block;">Se connecter →</a>
        <?php else: ?>
            <div class="confirm-icon">❌</div>
            <h2 style="color:#ef4444;margin-bottom:12px;">Lien invalide</h2>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
            <a href="index.php?page=login" class="auth-link" style="margin-top:20px;display:block;">← Retour à la connexion</a>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
