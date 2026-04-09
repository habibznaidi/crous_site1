<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="avis-page">

    <section class="page-title-row">
        <span class="hero-badge">⭐ Avis & Évaluations</span>
        <h1>Mes avis</h1>
        <p>Note ton expérience au CROUS de Versailles et consulte tes avis précédents.</p>
    </section>

    <?php if (!empty($success)): ?>
        <div class="flash-banner flash-ok">✅ Ton avis a bien été publié !</div>
    <?php endif; ?>
    <?php if (!empty($deleted)): ?>
        <div class="flash-banner flash-ok">🗑️ Avis supprimé avec succès.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <div class="flash-banner flash-err">⚠️ Remplis bien tous les champs et sélectionne une note.</div>
    <?php endif; ?>

    <div class="avis-layout">

        <!-- ── Formulaire nouvel avis ── -->
        <div class="avis-form-card">
            <h2 class="avis-card-title">✍️ Laisser un avis</h2>

            <form method="POST" action="index.php?page=avis&action=store" class="avis-form">

                <div class="avis-form-group">
                    <label>Titre <span class="req">*</span></label>
                    <input type="text" name="titre" placeholder="Ex : Repas du mardi excellent !" required maxlength="200">
                </div>

                <div class="avis-form-group">
                    <label>Description <span class="req">*</span></label>
                    <textarea name="description" rows="4" placeholder="Décris ton expérience en détail…" required maxlength="1000"></textarea>
                </div>

                <div class="avis-form-group">
                    <label>Note <span class="req">*</span></label>
                    <div class="star-rating" id="star-rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?= $i ?>" name="note" value="<?= $i ?>" required>
                            <label for="star<?= $i ?>" title="<?= $i ?> étoile<?= $i>1?'s':'' ?>">★</label>
                        <?php endfor; ?>
                    </div>
                    <div class="star-hint" id="star-hint">Clique sur une étoile pour noter</div>
                </div>

                <button type="submit" class="primary-btn full-width">📤 Publier mon avis</button>
            </form>
        </div>

        <!-- ── Historique ── -->
        <div class="avis-history-card">
            <div class="avis-history-header">
                <h2 class="avis-card-title">📋 Mes avis précédents</h2>
                <div class="avis-moyenne-badge">
                    <span class="avis-moyenne-val"><?= $total > 0 ? number_format($moyenne, 1) : '—' ?></span>
                    <span class="avis-moyenne-stars">
                        <?php if ($total > 0):
                            for ($i = 1; $i <= 5; $i++):
                                echo $i <= round($moyenne) ? '★' : '☆';
                            endfor;
                        endif; ?>
                    </span>
                    <span class="avis-moyenne-label">Note moy. (<?= $total ?> avis)</span>
                </div>
            </div>

            <?php if (empty($avis)): ?>
                <div class="avis-empty">
                    <span style="font-size:2.5rem">⭐</span>
                    <p>Tu n'as pas encore laissé d'avis.<br>Sois le premier à partager ton expérience !</p>
                </div>
            <?php else: ?>
                <div class="avis-list">
                    <?php foreach ($avis as $a): ?>
                    <div class="avis-card">
                        <div class="avis-card-top">
                            <div class="avis-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="<?= $i <= $a['note'] ? 'star-filled' : 'star-empty' ?>">★</span>
                                <?php endfor; ?>
                            </div>
                            <span class="avis-date">🕐 <?= date('d/m/Y', strtotime($a['created_at'])) ?></span>
                        </div>
                        <h4 class="avis-titre"><?= htmlspecialchars($a['titre']) ?></h4>
                        <p class="avis-desc"><?= nl2br(htmlspecialchars($a['description'])) ?></p>
                        <form method="POST" action="index.php?page=avis&action=delete"
                              onsubmit="return confirm('Supprimer cet avis ?')" class="avis-delete-form">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn-delete-avis">🗑️ Supprimer</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination" style="margin-top:16px;">
                    <?php if ($page > 1): ?>
                        <a href="index.php?page=avis&p=<?= $page-1 ?>" class="page-btn">← Préc.</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="index.php?page=avis&p=<?= $i ?>"
                           class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="index.php?page=avis&p=<?= $page+1 ?>" class="page-btn">Suiv. →</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<script>
var hints = ['', 'Très mauvais', 'Mauvais', 'Moyen', 'Bon', 'Excellent !'];
document.querySelectorAll('.star-rating input').forEach(function(inp) {
    inp.addEventListener('change', function() {
        var hintEl = document.getElementById('star-hint');
        if (hintEl) hintEl.textContent = hints[parseInt(this.value)] || '';
    });
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
