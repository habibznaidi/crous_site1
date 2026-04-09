<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">

    <section class="page-title-row">
        <span class="hero-badge">⚙️ Administration</span>
        <h1>Réclamations & Suggestions</h1>
        <p>Gestion de tous les messages envoyés par les étudiants.</p>
    </section>

    <!-- Stats rapides -->
    <div class="admin-recl-stats">
        <div class="admin-recl-stat">
            <span class="recl-stat-val"><?= $totalRecl ?></span>
            <span class="recl-stat-label">Total messages</span>
        </div>
        <div class="admin-recl-stat">
            <span class="recl-stat-val"><?= $nbNouvelles ?></span>
            <span class="recl-stat-label">Nouvelles</span>
        </div>
        <div class="admin-recl-stat">
            <span class="recl-stat-val"><?= $nbEnCours ?></span>
            <span class="recl-stat-label">En cours</span>
        </div>
        <div class="admin-recl-stat">
            <span class="recl-stat-val"><?= $nbTraitees ?></span>
            <span class="recl-stat-label">Traitées</span>
        </div>
    </div>

    <!-- Filtres -->
    <form class="filters-bar" method="GET" action="index.php" style="margin-bottom:20px;">
        <input type="hidden" name="page" value="admin_reclamations">
        <div class="filters-left">
            <span class="filters-label">🔍 Filtrer :</span>
            <select name="type" class="search-input" style="padding:8px;border-radius:8px;border:1px solid var(--border);">
                <option value="">Tous les types</option>
                <option value="suggestion" <?= ($_GET['type']??'')==='suggestion'?'selected':'' ?>>💡 Suggestions</option>
                <option value="probleme"   <?= ($_GET['type']??'')==='probleme'  ?'selected':'' ?>>⚠️ Problèmes</option>
            </select>
            <select name="statut" class="search-input" style="padding:8px;border-radius:8px;border:1px solid var(--border);">
                <option value="">Tous les statuts</option>
                <option value="nouvelle"  <?= ($_GET['statut']??'')==='nouvelle' ?'selected':'' ?>>🔴 Nouvelle</option>
                <option value="en_cours"  <?= ($_GET['statut']??'')==='en_cours' ?'selected':'' ?>>🟡 En cours</option>
                <option value="traitee"   <?= ($_GET['statut']??'')==='traitee'  ?'selected':'' ?>>🟢 Traitée</option>
            </select>
            <button type="submit" class="primary-btn" style="padding:8px 16px;">Appliquer</button>
        </div>
        <div class="filters-right">
            <a href="index.php?page=admin_reclamations" class="btn-reset">Réinitialiser</a>
        </div>
    </form>

    <!-- Tableau -->
    <?php if (empty($reclamations)): ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:40px;text-align:center;color:var(--muted);">
            📭 Aucune réclamation trouvée.
        </div>
    <?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Message</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reclamations as $r): ?>
                <tr>
                    <td style="font-weight:700;color:var(--muted)">#<?= $r['id'] ?></td>
                    <td><strong><?= htmlspecialchars($r['nom']) ?></strong></td>
                    <td>
                        <span class="recl-type-badge <?= $r['type'] ?>">
                            <?= $r['type']==='suggestion' ? '💡 Suggestion' : '⚠️ Problème' ?>
                        </span>
                    </td>
                    <td style="max-width:300px;">
                        <div class="recl-msg-preview"><?= htmlspecialchars(mb_substr($r['message'],0,100)) ?><?= mb_strlen($r['message'])>100?'…':'' ?></div>
                    </td>
                    <td style="font-size:13px;color:var(--muted)"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                    <td>
                        <form method="POST" action="index.php?page=admin_reclamations&action=update_statut" style="display:inline">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <select name="statut" class="statut-select" onchange="this.form.submit()">
                                <option value="nouvelle"  <?= $r['statut']==='nouvelle' ?'selected':'' ?>>🔴 Nouvelle</option>
                                <option value="en_cours"  <?= $r['statut']==='en_cours' ?'selected':'' ?>>🟡 En cours</option>
                                <option value="traitee"   <?= $r['statut']==='traitee'  ?'selected':'' ?>>🟢 Traitée</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="index.php?page=admin_reclamations&action=delete"
                              onsubmit="return confirm('Supprimer cette réclamation ?')">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn-delete-small">🗑️</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination" style="margin-top:20px;">
        <?php
        $qBase = http_build_query(array_filter(['page'=>'admin_reclamations','type'=>$_GET['type']??'','statut'=>$_GET['statut']??'']));
        ?>
        <?php if ($currentPage > 1): ?>
            <a href="index.php?<?= $qBase ?>&p=<?= $currentPage-1 ?>" class="page-btn">← Préc.</a>
        <?php endif; ?>
        <?php for ($i=1;$i<=$totalPages;$i++): ?>
            <a href="index.php?<?= $qBase ?>&p=<?= $i ?>"
               class="page-btn <?= $i===$currentPage?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($currentPage < $totalPages): ?>
            <a href="index.php?<?= $qBase ?>&p=<?= $currentPage+1 ?>" class="page-btn">Suiv. →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
