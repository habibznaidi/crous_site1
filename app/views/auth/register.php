<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="login-page">
    <section class="login-card" style="max-width:500px;">
        <div class="login-brand">
            <h1>🍽️ CROUS Versailles</h1>
            <p>Plateforme de commande de repas</p>
        </div>

        <h2>Créer un compte étudiant</h2>

        <?php if (!empty($success)): ?>
            <div class="success-message">✅ <?= $success ?></div>
            <div class="auth-links" style="margin-top:20px;">
                <a href="index.php?page=login" class="primary-btn full-width" style="text-align:center;text-decoration:none;">← Se connecter</a>
            </div>
        <?php else: ?>
        <form action="index.php?page=register&action=register" method="POST" class="login-form" novalidate>

            <div class="form-row">
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" placeholder="Votre prénom" required
                           value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Votre nom" required
                           value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email universitaire</label>
                <input type="email" id="email" name="email" placeholder="votre@email.fr" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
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

            <div class="info-note">
                ℹ️ Tout nouveau compte est enregistré comme <strong>non-boursier</strong> par défaut.
            </div>

            <?php if (!empty($error)): ?>
                <p class="error-message">⚠️ <?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <button type="submit" class="primary-btn full-width" style="margin-top:10px;">Créer mon compte</button>
        </form>

        <div class="auth-links">
            <a href="index.php?page=login" class="auth-link">← Déjà inscrit ? Se connecter</a>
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
