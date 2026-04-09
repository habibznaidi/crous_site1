<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="container" style="padding-top:36px;min-height:calc(100vh - 150px);">

    <!-- En-tête -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px;">
        <div>
            <a href="index.php?page=home" style="color:var(--muted);text-decoration:none;font-size:13px;">← Retour au tableau de bord</a>
            <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);margin:6px 0 4px;">💬 Modération du Forum</h1>
            <p style="color:var(--muted);margin:0;">Gérez les commentaires, signalez ou supprimez selon les besoins.</p>
        </div>
    </div>

    <!-- Barre filtres + recherche -->
    <form method="GET" action="index.php" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px;align-items:flex-end;">
        <input type="hidden" name="page" value="admin_forum">
        <!-- Recherche -->
        <div style="flex:1;min-width:200px;">
            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:5px;">🔍 Recherche par nom d'utilisateur</label>
            <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                   placeholder="Nom, prénom ou email..."
                   style="width:100%;padding:11px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;background:var(--surface);color:var(--text);box-sizing:border-box;">
        </div>
        <!-- Filtre statut -->
        <div>
            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:5px;">🎚️ Statut</label>
            <select name="filter"
                    style="padding:11px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;cursor:pointer;background:var(--surface);color:var(--text);">
                <?php foreach(['tous'=>'Tous','signales'=>'Signalés','non_signales'=>'Non signalés'] as $val=>$lbl): ?>
                    <option value="<?= $val ?>" <?= ($filter??'tous')===$val?'selected':'' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Tri date -->
        <div>
            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:5px;">📅 Tri par date</label>
            <select name="sort"
                    style="padding:11px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;cursor:pointer;background:var(--surface);color:var(--text);">
                <option value="desc" <?= ($sort??'desc')==='desc'?'selected':'' ?>>Plus récents</option>
                <option value="asc"  <?= ($sort??'desc')==='asc' ?'selected':'' ?>>Plus anciens</option>
            </select>
        </div>
        <button type="submit" class="primary-btn">Filtrer</button>
        <?php if (!empty($_GET['search']) || (($_GET['filter']??'tous') !== 'tous')): ?>
            <a href="index.php?page=admin_forum"
               style="padding:11px 16px;background:var(--surface);border:2px solid var(--border);border-radius:10px;font-size:14px;text-decoration:none;color:var(--text);font-weight:600;">
                ✕ Réinitialiser
            </a>
        <?php endif; ?>
    </form>

    <!-- Compteur -->
    <div style="font-size:13px;color:var(--muted);margin-bottom:14px;">
        <?= count($comments) ?> commentaire(s) trouvé(s)
    </div>

    <!-- Flash message -->
    <div id="admin-flash" style="display:none;margin-bottom:14px;padding:12px 16px;border-radius:10px;font-weight:700;font-size:14px;"></div>

    <!-- Tableau -->
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;box-shadow:var(--shadow);">
        <?php if (empty($comments)): ?>
            <div style="padding:50px;text-align:center;color:var(--muted);">
                <div style="font-size:40px;margin-bottom:12px;">😕</div>
                <p>Aucun commentaire trouvé.</p>
            </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--surface);border-bottom:2px solid var(--border);">
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">#</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Utilisateur</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Commentaire</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Type</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Réactions</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Date</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Statut</th>
                    <th style="padding:13px 16px;text-align:left;font-size:12px;color:var(--muted);font-weight:700;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <tr id="row-<?= $c['id'] ?>" style="border-bottom:1px solid var(--border);transition:background .15s;"
                    onmouseover="this.style.background='var(--surface)'" onmouseout="this.style.background=''">
                    <td style="padding:14px 16px;color:var(--muted);font-size:13px;"><?= $c['id'] ?></td>
                    <td style="padding:14px 16px;">
                        <?php if ($c['anonyme']): ?>
                            <span style="color:var(--muted);font-style:italic;font-size:13px;">🕵️ Anonyme</span>
                        <?php else: ?>
                            <!-- Détails utilisateur -->
                            <div>
                                <div style="font-weight:700;font-size:14px;color:var(--dark);">
                                    <?= htmlspecialchars(($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? '')) ?>
                                </div>
                                <div style="font-size:12px;color:var(--muted);"><?= htmlspecialchars($c['email'] ?? '') ?></div>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;max-width:300px;">
                        <div style="font-size:13px;line-height:1.5;color:var(--text);word-break:break-word;">
                            <?= nl2br(htmlspecialchars(mb_strimwidth($c['contenu'], 0, 120, '…'))) ?>
                        </div>
                        <?php if ($c['nb_replies'] > 0): ?>
                            <span style="font-size:11px;color:var(--muted);">💬 <?= $c['nb_replies'] ?> réponse(s)</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;">
                        <?php if ($c['parent_id']): ?>
                            <span style="background:#eff6ff;color:#1d4ed8;padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700;">↳ Réponse</span>
                        <?php else: ?>
                            <span style="background:#f3f4f6;color:#374151;padding:3px 9px;border-radius:12px;font-size:11px;font-weight:700;">💬 Commentaire</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;font-size:13px;">
                        <span style="color:#16a34a;font-weight:700;">👍 <?= $c['likes'] ?></span>
                        &nbsp;
                        <span style="color:#b91c1c;font-weight:700;">👎 <?= $c['dislikes'] ?></span>
                    </td>
                    <td style="padding:14px 16px;font-size:13px;color:var(--muted);white-space:nowrap;">
                        <?= date('d/m/Y', strtotime($c['created_at'])) ?><br>
                        <span style="font-size:11px;"><?= date('H:i', strtotime($c['created_at'])) ?></span>
                    </td>
                    <td style="padding:14px 16px;">
                        <?php if ($c['signale']): ?>
                            <span id="badge-<?= $c['id'] ?>" style="background:#fee2e2;color:#b91c1c;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;">⚠️ Signalé</span>
                        <?php else: ?>
                            <span id="badge-<?= $c['id'] ?>" style="background:#dcfce7;color:#166534;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;">✅ OK</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <!-- Signaler / Annuler signalement -->
                            <button onclick="toggleSignal(<?= $c['id'] ?>, this)"
                                    data-signale="<?= $c['signale'] ?>"
                                    style="padding:6px 12px;border-radius:8px;border:none;cursor:pointer;font-size:12px;font-weight:700;
                                           <?= $c['signale'] ? 'background:#fef3c7;color:#92400e;' : 'background:#fee2e2;color:#b91c1c;' ?>">
                                <?= $c['signale'] ? '✅ Annuler signal.' : '⚠️ Signaler' ?>
                            </button>
                            <!-- Supprimer -->
                            <form method="POST" action="index.php?page=admin_forum&action=delete"
                                  onsubmit="return confirm('Supprimer ce commentaire ?')">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit"
                                        style="padding:6px 12px;border-radius:8px;border:none;cursor:pointer;font-size:12px;font-weight:700;background:#fee2e2;color:#b91c1c;">
                                    🗑️ Supprimer
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

</main>

<script>
function toggleSignal(id, btn) {
    const fd = new FormData();
    fd.append('id', id);

    fetch('index.php?page=admin_forum&action=toggle_signal', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const badge   = document.getElementById('badge-' + id);
                const signale = btn.dataset.signale === '1';

                if (signale) {
                    // était signalé → maintenant OK
                    badge.textContent = '✅ OK';
                    badge.style.background = '#dcfce7'; badge.style.color = '#166534';
                    btn.textContent = '⚠️ Signaler';
                    btn.style.background = '#fee2e2'; btn.style.color = '#b91c1c';
                    btn.dataset.signale = '0';
                } else {
                    // était OK → maintenant signalé
                    badge.textContent = '⚠️ Signalé';
                    badge.style.background = '#fee2e2'; badge.style.color = '#b91c1c';
                    btn.textContent = '✅ Annuler signal.';
                    btn.style.background = '#fef3c7'; btn.style.color = '#92400e';
                    btn.dataset.signale = '1';
                }

                const flash = document.getElementById('admin-flash');
                flash.textContent = signale ? 'Signalement annulé.' : 'Commentaire signalé.';
                flash.style.background = '#dcfce7'; flash.style.color = '#166534';
                flash.style.display = 'block';
                setTimeout(() => flash.style.display = 'none', 2000);
            }
        });
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
