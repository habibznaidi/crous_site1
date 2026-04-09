<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="container" style="padding-top:36px;min-height:calc(100vh - 150px);">

    <!-- En-tête -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px;">
        <div>
            <a href="index.php?page=home" style="color:var(--muted);text-decoration:none;font-size:13px;">← Retour au tableau de bord</a>
            <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);margin:6px 0 4px;">❓ Gestion des FAQ</h1>
            <p style="color:var(--muted);margin:0;">Ajoutez, modifiez ou supprimez les questions fréquentes.</p>
        </div>
        <button onclick="openModal('modal-create')" class="primary-btn">+ Ajouter une FAQ</button>
    </div>

    <!-- Compteur -->
    <div style="font-size:13px;color:var(--muted);margin-bottom:14px;">
        <?= $total ?> FAQ au total · Page <?= $page ?>/<?= max(1,$pages) ?>
    </div>

    <!-- Flash message -->
    <?php if (!empty($_GET['success'])): ?>
    <div style="margin-bottom:16px;padding:12px 16px;background:#dcfce7;color:#166534;border-radius:10px;font-weight:700;font-size:14px;">
        ✅ Opération effectuée avec succès.
    </div>
    <?php endif; ?>

    <!-- Liste FAQ -->
    <div style="display:flex;flex-direction:column;gap:14px;margin-bottom:28px;">
        <?php if (empty($faqs)): ?>
            <div style="text-align:center;padding:60px;background:var(--card);border:1px solid var(--border);border-radius:16px;color:var(--muted);">
                <div style="font-size:40px;margin-bottom:12px;">🤫</div>
                <p>Aucune FAQ créée. Commencez par en ajouter une !</p>
            </div>
        <?php else: ?>
        <?php foreach ($faqs as $faq): ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px 22px;
                    box-shadow:var(--shadow);display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;
                                 border-radius:50%;background:var(--primary);color:#fff;font-size:11px;font-weight:800;flex-shrink:0;">
                        <?= $faq['ordre'] ?: '?' ?>
                    </span>
                    <h3 style="margin:0;font-size:15px;font-weight:800;color:var(--dark);">
                        <?= htmlspecialchars($faq['question']) ?>
                    </h3>
                </div>
                <p style="margin:0;font-size:13px;color:var(--muted);line-height:1.6;">
                    <?= htmlspecialchars(mb_strimwidth($faq['reponse'], 0, 180, '…')) ?>
                </p>
                <div style="margin-top:8px;font-size:11px;color:var(--muted);">
                    Créé le <?= date('d/m/Y', strtotime($faq['created_at'])) ?>
                </div>
            </div>
            <!-- Actions -->
            <div style="display:flex;gap:8px;flex-shrink:0;">
                <button onclick="openEditModal(<?= $faq['id'] ?>, <?= htmlspecialchars(json_encode($faq['question']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($faq['reponse']), ENT_QUOTES) ?>, <?= (int)$faq['ordre'] ?>)"
                        style="padding:8px 14px;border-radius:8px;border:2px solid var(--border);background:var(--surface);color:var(--text);font-size:13px;font-weight:700;cursor:pointer;">
                    ✏️ Modifier
                </button>
                <form method="POST" action="index.php?page=admin_faq&action=delete"
                      onsubmit="return confirm('Supprimer cette FAQ ?')">
                    <input type="hidden" name="id" value="<?= $faq['id'] ?>">
                    <button type="submit"
                            style="padding:8px 14px;border-radius:8px;border:none;background:#fee2e2;color:#b91c1c;font-size:13px;font-weight:700;cursor:pointer;">
                        🗑️ Supprimer
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-bottom:28px;">
        <?php if ($page > 1): ?>
            <a href="index.php?page=admin_faq&p=<?= $page-1 ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;background:var(--card);border:2px solid var(--border);color:var(--text);">← Précédent</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="index.php?page=admin_faq&p=<?= $p ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;
                      <?= $p===$page ? 'background:var(--primary);color:#fff;' : 'background:var(--card);border:2px solid var(--border);color:var(--text);' ?>">
                <?= $p ?>
            </a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="index.php?page=admin_faq&p=<?= $page+1 ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;background:var(--card);border:2px solid var(--border);color:var(--text);">Suivant →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>

<!-- ─── Modal Créer ────────────────────────────────────────── -->
<div id="modal-create" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;
                               display:none;align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--card);border-radius:20px;padding:28px;width:100%;max-width:580px;
                box-shadow:0 20px 60px rgba(0,0,0,.3);position:relative;">
        <button onclick="closeModal('modal-create')"
                style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--muted);">✕</button>
        <h2 style="margin:0 0 20px;font-size:1.2rem;font-weight:800;color:var(--dark);">➕ Ajouter une FAQ</h2>
        <form method="POST" action="index.php?page=admin_faq&action=store">
            <div style="margin-bottom:14px;">
                <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Question *</label>
                <input type="text" name="question" required
                       style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;box-sizing:border-box;background:var(--surface);color:var(--text);"
                       placeholder="Ex : Comment passer une commande ?">
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Réponse *</label>
                <textarea name="reponse" required rows="5"
                          style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;background:var(--surface);color:var(--text);"
                          placeholder="Réponse détaillée..."></textarea>
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Ordre d'affichage</label>
                <input type="number" name="ordre" min="0" value="0"
                       style="width:100px;padding:10px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;background:var(--surface);color:var(--text);">
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" onclick="closeModal('modal-create')"
                        style="padding:10px 20px;border-radius:10px;border:2px solid var(--border);background:var(--surface);color:var(--text);font-size:14px;font-weight:700;cursor:pointer;">
                    Annuler
                </button>
                <button type="submit" class="primary-btn">Créer la FAQ</button>
            </div>
        </form>
    </div>
</div>

<!-- ─── Modal Modifier ─────────────────────────────────────── -->
<div id="modal-edit" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;
                             align-items:center;justify-content:center;padding:20px;">
    <div style="background:var(--card);border-radius:20px;padding:28px;width:100%;max-width:580px;
                box-shadow:0 20px 60px rgba(0,0,0,.3);position:relative;">
        <button onclick="closeModal('modal-edit')"
                style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;font-size:20px;color:var(--muted);">✕</button>
        <h2 style="margin:0 0 20px;font-size:1.2rem;font-weight:800;color:var(--dark);">✏️ Modifier une FAQ</h2>
        <form method="POST" action="index.php?page=admin_faq&action=update">
            <input type="hidden" name="id" id="edit-id">
            <div style="margin-bottom:14px;">
                <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Question *</label>
                <input type="text" name="question" id="edit-question" required
                       style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;box-sizing:border-box;background:var(--surface);color:var(--text);">
            </div>
            <div style="margin-bottom:14px;">
                <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Réponse *</label>
                <textarea name="reponse" id="edit-reponse" required rows="5"
                          style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;resize:vertical;box-sizing:border-box;font-family:inherit;background:var(--surface);color:var(--text);"></textarea>
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Ordre d'affichage</label>
                <input type="number" name="ordre" id="edit-ordre" min="0"
                       style="width:100px;padding:10px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;background:var(--surface);color:var(--text);">
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" onclick="closeModal('modal-edit')"
                        style="padding:10px 20px;border-radius:10px;border:2px solid var(--border);background:var(--surface);color:var(--text);font-size:14px;font-weight:700;cursor:pointer;">
                    Annuler
                </button>
                <button type="submit" class="primary-btn">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    const el = document.getElementById(id);
    el.style.display = 'flex';
}
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}
function openEditModal(id, question, reponse, ordre) {
    document.getElementById('edit-id').value       = id;
    document.getElementById('edit-question').value = question;
    document.getElementById('edit-reponse').value  = reponse;
    document.getElementById('edit-ordre').value    = ordre;
    openModal('modal-edit');
}
// Fermer en cliquant hors du modal
['modal-create','modal-edit'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) closeModal(id);
    });
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
