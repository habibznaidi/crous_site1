<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="login-split-page">

    <!-- ── Panneau gauche : section bienvenue ── -->
    <div class="login-welcome-panel">
        <div class="login-welcome-inner">
            <div class="welcome-logo">
                <img src="public/images/logo-crous.png" alt="Logo CROUS" class="login-welcome-logo">
            </div>
            <h1 class="welcome-title">CROUS Versailles</h1>
            <p class="welcome-sub">Plateforme de commande de repas en ligne</p>

            <ul class="welcome-features">
                <li>
                    <span class="wf-icon">📋</span>
                    <div>
                        <strong>Consultez le menu du jour</strong>
                        <p>Entrées, plats, desserts et suppléments disponibles chaque jour.</p>
                    </div>
                </li>
                <li>
                    <span class="wf-icon">🛒</span>
                    <div>
                        <strong>Composez votre repas</strong>
                        <p>Sélectionnez vos plats selon votre quota de 6 points.</p>
                    </div>
                </li>
                <li>
                    <span class="wf-icon">💳</span>
                    <div>
                        <strong>Payez avec Izly</strong>
                        <p>Règlement sécurisé directement via votre compte étudiant.</p>
                    </div>
                </li>
                <li>
                    <span class="wf-icon">⚡</span>
                    <div>
                        <strong>Récupérez sans attente</strong>
                        <p>Votre repas est préparé à l'avance, plus de file d'attente !</p>
                    </div>
                </li>
                <li>
                    <span class="wf-icon">🌱</span>
                    <div>
                        <strong>Réduisez le gaspillage</strong>
                        <p>Commande à la demande = zéro gaspillage alimentaire.</p>
                    </div>
                </li>
            </ul>

            <div class="welcome-footer-note">
                Réservé aux étudiants et personnels du CROUS de Versailles
            </div>
        </div>
    </div>

    <!-- ── Panneau droit : formulaire ── -->
    <div class="login-form-panel">
        <section class="login-card">
            <div class="login-brand">
                <h2>Connexion</h2>
                <p>Accédez à votre espace personnel</p>
            </div>

            <form action="index.php?page=login&action=login" method="POST" class="login-form" novalidate>
                <div class="role-selector">
                    <button type="button" class="role-btn active" data-role="etudiant">🎓 Étudiant</button>
                    <button type="button" class="role-btn" data-role="admin">🛠️ Personnel / Admin</button>
                </div>
                <input type="hidden" name="selected_role" id="selected_role" value="etudiant">

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Entrez votre email" required>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-eye-wrap">
                        <input type="password" id="password" name="password" placeholder="Entrez votre mot de passe" required>
                        <button type="button" class="eye-btn" onclick="togglePwd('password',this)">👁️</button>
                    </div>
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

                <button type="submit" class="primary-btn full-width" style="margin-top:8px;">Se connecter</button>
            </form>

            <div class="auth-links">
                <a href="index.php?page=forgot_password" class="auth-link">🔑 Mot de passe oublié ?</a>
                <span class="auth-sep">·</span>
                <a href="index.php?page=register" class="auth-link">✨ Créer un compte</a>
            </div>
        </section>
    </div>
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

document.querySelectorAll('.role-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('selected_role').value = btn.dataset.role;
    });
});

function togglePwd(id, btn) {
    const input = document.getElementById(id);
    if (input.type === 'password') { input.type = 'text'; btn.textContent = '🙈'; }
    else { input.type = 'password'; btn.textContent = '👁️'; }
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
