<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">

    <section class="page-title-row">
        <span class="hero-badge">⚙️ Administration</span>
        <h1>Avis des étudiants</h1>
        <p>Consultation et modération de tous les avis publiés.</p>
    </section>

    <!-- Stats -->
    <div class="admin-recl-stats" style="margin-bottom:24px;">
        <div class="admin-recl-stat">
            <span class="recl-stat-val"><?= $totalAvis ?></span>
            <span class="recl-stat-label">Total avis</span>
        </div>
        <div class="admin-recl-stat">
            <span class="recl-stat-val" style="color:var(--primary);">
                <?= $totalAvis > 0 ? number_format($moyenneGlobale, 1) : '—' ?> ★
            </span>
            <span class="recl-stat-label">Note moyenne globale</span>
        </div>
        <?php foreach ($distribution as $note => $nb): ?>
        <div class="admin-recl-stat">
            <span class="recl-stat-val" style="font-size:1rem;">
                <?= str_repeat('★', $note) ?>
            </span>
            <span class="recl-stat-label"><?= $nb ?> avis</span>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tableau -->
    <?php if (empty($avis)): ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:40px;text-align:center;color:var(--muted);">
            ⭐ Aucun avis pour le moment.
        </div>
    <?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Étudiant</th>
                    <th>Titre</th>
                    <th>Description</th>
                    <th>Note</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($avis as $a): ?>
                <tr>
                    <td style="color:var(--muted);font-weight:700">#<?= $a['id'] ?></td>
                    <td>
                        <div style="font-weight:700"><?= htmlspecialchars($a['prenom'].' '.$a['nom']) ?></div>
                        <div style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($a['email']) ?></div>
                    </td>
                    <td><strong><?= htmlspecialchars(mb_substr($a['titre'],0,50)) ?></strong></td>
                    <td style="max-width:250px;font-size:13px;color:var(--muted);">
                        <?= htmlspecialchars(mb_substr($a['description'],0,80)) ?><?= mb_strlen($a['description'])>80?'…':'' ?>
                    </td>
                    <td>
                        <div class="avis-stars-small">
                            <?php for ($i=1;$i<=5;$i++): ?>
                                <span class="<?= $i<=$a['note']?'star-filled':'star-empty' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                    </td>
                    <td style="font-size:13px;color:var(--muted)"><?= date('d/m/Y', strtotime($a['created_at'])) ?></td>
                    <td>
                        <form method="POST" action="index.php?page=admin_avis&action=delete"
                              onsubmit="return confirm('Supprimer cet avis ?')">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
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
        <?php if ($currentPage > 1): ?>
            <a href="index.php?page=admin_avis&p=<?= $currentPage-1 ?>" class="page-btn">← Préc.</a>
        <?php endif; ?>
        <?php for ($i=1;$i<=$totalPages;$i++): ?>
            <a href="index.php?page=admin_avis&p=<?= $i ?>"
               class="page-btn <?= $i===$currentPage?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($currentPage < $totalPages): ?>
            <a href="index.php?page=admin_avis&p=<?= $currentPage+1 ?>" class="page-btn">Suiv. →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
