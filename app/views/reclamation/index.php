<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page-content reclamation-page">

    <!-- ── EN-TÊTE DE PAGE ── -->
    <div class="reclamation-hero">
        <div class="reclamation-hero-icon">📬</div>
        <div class="reclamation-hero-text">
            <h1>Réclamations & Suggestions</h1>
            <p>Votre avis compte. Envoyez une suggestion ou signalez un problème directement au service CROUS.</p>
        </div>
    </div>

    <!-- ── MESSAGES FLASH ── -->
    <?php if (!empty($successMessage)): ?>
        <div class="alert-flash success-flash">
            <span class="alert-flash-icon">✅</span>
            <span><?= $successMessage ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($errorMessage)): ?>
        <div class="alert-flash error-flash">
            <span class="alert-flash-icon">⚠️</span>
            <span><?= $errorMessage ?></span>
        </div>
    <?php endif; ?>

    <!-- ── GRILLE PRINCIPALE : FORMULAIRE + INFOS ── -->
    <div class="reclamation-layout">

        <!-- FORMULAIRE -->
        <section class="form-card reclamation-form-card">
            <div class="form-card-header">
                <span class="form-card-icon">✍️</span>
                <div>
                    <h2>Nouvelle réclamation</h2>
                    <p>Remplissez le formulaire ci-dessous</p>
                </div>
            </div>

            <form method="post" action="index.php?page=reclamation&action=store" class="reclamation-form">

                <!-- Nom -->
                <div class="rform-group">
                    <label for="rec-nom">
                        <span class="rform-label">👤 Nom</span>
                        <input
                            type="text"
                            id="rec-nom"
                            name="nom"
                            value="<?= htmlspecialchars($_SESSION['user']['nom'] ?? '') ?>"
                            placeholder="Votre nom complet"
                            required
                        >
                    </label>
                </div>

                <!-- Type -->
                <div class="rform-group">
                    <label for="rec-type">
                        <span class="rform-label">🏷️ Type de réclamation</span>
                    </label>
                    <div class="type-selector">
                        <label class="type-option" id="label-suggestion">
                            <input type="radio" name="type" value="suggestion" checked onchange="updateTypeSelector()">
                            <span class="type-option-inner">
                                <span class="type-option-icon">💡</span>
                                <span class="type-option-text">
                                    <strong>Suggestion</strong>
                                    <small>Une idée d'amélioration</small>
                                </span>
                            </span>
                        </label>
                        <label class="type-option" id="label-probleme">
                            <input type="radio" name="type" value="probleme" onchange="updateTypeSelector()">
                            <span class="type-option-inner">
                                <span class="type-option-icon">🚨</span>
                                <span class="type-option-text">
                                    <strong>Problème</strong>
                                    <small>Un dysfonctionnement</small>
                                </span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Message -->
                <div class="rform-group">
                    <label for="rec-message">
                        <span class="rform-label">💬 Message</span>
                        <textarea
                            id="rec-message"
                            name="message"
                            rows="5"
                            placeholder="Décrivez votre demande ou problème en détail…"
                            required
                        ></textarea>
                    </label>
                    <div class="rform-hint">Soyez aussi précis que possible pour nous aider à mieux vous répondre.</div>
                </div>

                <button type="submit" class="primary-btn full-width reclamation-submit-btn">
                    <span>📨</span> Envoyer ma réclamation
                </button>
            </form>
        </section>

        <!-- PANNEAU LATÉRAL INFO -->
        <aside class="reclamation-aside">
            <div class="aside-card">
                <h3>📋 Comment ça marche ?</h3>
                <ol class="aside-steps">
                    <li>
                        <span class="aside-step-num">1</span>
                        <span>Remplissez le formulaire avec votre nom et votre message.</span>
                    </li>
                    <li>
                        <span class="aside-step-num">2</span>
                        <span>Choisissez le type : <strong>suggestion</strong> ou <strong>problème</strong>.</span>
                    </li>
                    <li>
                        <span class="aside-step-num">3</span>
                        <span>Votre réclamation est transmise au service CROUS concerné.</span>
                    </li>
                </ol>
            </div>

            <div class="aside-card aside-card-tip">
                <span class="aside-tip-icon">💡</span>
                <div>
                    <strong>Bon à savoir</strong>
                    <p>Les réclamations sont traitées sous 48h ouvrées. Merci pour votre patience.</p>
                </div>
            </div>
        </aside>

    </div><!-- /.reclamation-layout -->

    <!-- ── LISTE DES RÉCLAMATIONS ── -->
    <section class="reclamations-list-section">
        <div class="reclamations-list-header">
            <h2>📜 Réclamations récentes</h2>
            <?php if (!empty($reclamations)): ?>
                <span class="reclamations-count"><?= count($reclamations) ?> réclamation<?= count($reclamations) > 1 ? 's' : '' ?></span>
            <?php endif; ?>
        </div>

        <?php if (empty($reclamations)): ?>
            <div class="reclamations-empty">
                <span class="reclamations-empty-icon">📭</span>
                <p>Aucune réclamation pour le moment.</p>
                <small>Soyez le premier à nous faire part de vos retours !</small>
            </div>
        <?php else: ?>
            <div class="reclamations-grid">
                <?php foreach ($reclamations as $rec): ?>
                    <div class="reclamation-card <?= $rec['type'] === 'probleme' ? 'card-probleme' : 'card-suggestion' ?>">
                        <div class="reclamation-header">
                            <div class="reclamation-author">
                                <span class="author-avatar"><?= mb_strtoupper(mb_substr(htmlspecialchars($rec['nom']), 0, 1)) ?></span>
                                <span class="reclamation-nom"><?= htmlspecialchars($rec['nom']) ?></span>
                            </div>
                            <span class="reclamation-type <?= $rec['type'] === 'probleme' ? 'probleme' : 'suggestion' ?>">
                                <?= $rec['type'] === 'probleme' ? '🚨 Problème' : '💡 Suggestion' ?>
                            </span>
                        </div>
                        <p class="reclamation-message"><?= htmlspecialchars($rec['message']) ?></p>
                        <div class="reclamation-footer">
                            <span class="reclamation-date">
                                🕐 <?= date('d/m/Y à H:i', strtotime($rec['created_at'])) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<script>
function updateTypeSelector() {
    const radios = document.querySelectorAll('.type-option input[type=radio]');
    radios.forEach(radio => {
        const label = radio.closest('.type-option');
        if (radio.checked) {
            label.classList.add('active');
        } else {
            label.classList.remove('active');
        }
    });
}
// Init au chargement
document.addEventListener('DOMContentLoaded', updateTypeSelector);
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>