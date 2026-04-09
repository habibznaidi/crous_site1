<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="container" style="padding-top:36px;min-height:calc(100vh - 150px);">

    <!-- Wrapper centré max-width -->
    <div class="faq-wrapper">

        <!-- En-tête -->
        <div style="margin-bottom:32px;text-align:center;">
            <h1 style="font-size:2rem;font-weight:800;color:var(--dark);margin:0 0 8px;">❓ Foire Aux Questions</h1>
            <p style="color:var(--muted);font-size:1rem;max-width:560px;margin:0 auto;">
                Retrouvez toutes les réponses aux questions les plus fréquentes sur le CROUS Versailles.
            </p>
        </div>

        <!-- Compteur + info pagination -->
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:18px;">
            <span style="font-size:13px;color:var(--muted);">
                <?= $total ?> question(s) au total
            </span>
            <?php if ($pages > 1): ?>
            <span style="font-size:13px;color:var(--muted);">
                Page <strong style="color:var(--dark);"><?= $page ?></strong> / <?= $pages ?>
                &nbsp;·&nbsp; <?= $perPage ?> FAQ par page (question + réponse)
            </span>
            <?php endif; ?>
        </div>

        <!-- FAQ Accordéon -->
        <?php if (empty($faqs)): ?>
            <div style="text-align:center;padding:60px;color:var(--muted);">
                <div style="font-size:48px;margin-bottom:12px;">🤫</div>
                <p>Aucune FAQ disponible pour l'instant.</p>
            </div>
        <?php else: ?>
            <?php foreach ($faqs as $i => $faq):
                $num = $i + 1 + ($page - 1) * $perPage;
            ?>
            <div class="faq-item" id="faq-item-<?= $faq['id'] ?>">
                <button class="faq-question" onclick="toggleFAQ(<?= $faq['id'] ?>)"
                        aria-expanded="false" id="faq-btn-<?= $faq['id'] ?>">
                    <span style="display:flex;align-items:center;gap:10px;">
                        <span class="faq-num"><?= $num ?></span>
                        <?= htmlspecialchars($faq['question']) ?>
                    </span>
                    <span class="faq-icon" id="faq-icon-<?= $faq['id'] ?>">+</span>
                </button>
                <div class="faq-answer" id="faq-answer-<?= $faq['id'] ?>" style="display:none;">
                    <p><?= nl2br(htmlspecialchars($faq['reponse'])) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Pagination (toujours visible dès qu'il y a plusieurs pages) -->
        <?php if ($pages > 1): ?>
        <div class="faq-pagination">
            <?php if ($page > 1): ?>
                <a href="index.php?page=faq&p=<?= $page-1 ?>" class="faq-page-btn">← Précédent</a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="index.php?page=faq&p=<?= $p ?>"
                   class="faq-page-btn <?= $p === $page ? 'active' : '' ?>">
                    <?= $p ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $pages): ?>
                <a href="index.php?page=faq&p=<?= $page+1 ?>" class="faq-page-btn">Suivant →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Lien forum -->
        <div style="margin-top:36px;text-align:center;padding:28px;
                    background:var(--card);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);">
            <div style="font-size:32px;margin-bottom:10px;">💬</div>
            <p style="font-weight:700;font-size:1.1rem;margin:0 0 8px;color:var(--dark);">Vous n'avez pas trouvé votre réponse ?</p>
            <p style="color:var(--muted);margin:0 0 16px;">Posez votre question directement sur notre forum étudiant.</p>
            <a href="index.php?page=forum" class="primary-btn" style="text-decoration:none;">Accéder au Forum</a>
        </div>

    </div><!-- /.faq-wrapper -->

</main>

<style>
/* ── Wrapper centré ───────────────────────────────────── */
.faq-wrapper {
    max-width: 800px;
    margin: 0 auto;
    padding-bottom: 40px;
}

/* ── Items accordéon ─────────────────────────────────── */
.faq-item {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    margin-bottom: 12px;
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: box-shadow .2s;
}
.faq-item:hover { box-shadow: 0 4px 20px rgba(0,0,0,.09); }

.faq-question {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 22px;
    background: none;
    border: none;
    cursor: pointer;
    font-size: 15px;
    font-weight: 700;
    color: var(--dark);
    text-align: left;
    transition: background .15s;
    font-family: inherit;
}
.faq-question:hover { background: var(--surface); }
.faq-question[aria-expanded="true"] { color: var(--primary); }

.faq-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    flex-shrink: 0;
}

.faq-icon {
    font-size: 22px;
    font-weight: 300;
    color: var(--muted);
    flex-shrink: 0;
    transition: transform .25s;
    line-height: 1;
}

.faq-answer {
    padding: 4px 24px 20px 62px;
    font-size: 14px;
    line-height: 1.75;
    color: var(--muted);
    border-top: 1px solid var(--border);
}
.faq-answer p { margin: 14px 0 0; }

/* ── Pagination ──────────────────────────────────────── */
.faq-pagination {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 24px;
    margin-bottom: 8px;
}
.faq-page-btn {
    padding: 9px 16px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    font-size: 14px;
    background: var(--card);
    border: 2px solid var(--border);
    color: var(--text);
    transition: all .15s;
}
.faq-page-btn:hover { border-color: var(--primary); color: var(--primary); }
.faq-page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
</style>

<script>
function toggleFAQ(id) {
    const answer = document.getElementById('faq-answer-' + id);
    const btn    = document.getElementById('faq-btn-'    + id);
    const icon   = document.getElementById('faq-icon-'   + id);
    const isOpen = answer.style.display !== 'none';

    answer.style.display = isOpen ? 'none' : 'block';
    btn.setAttribute('aria-expanded', String(!isOpen));
    icon.textContent     = isOpen ? '+' : '−';
    icon.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
