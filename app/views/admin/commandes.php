<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">

    <section class="page-title-row">
        <span class="hero-badge">⚙️ Administration</span>
        <h1>Commandes reçues</h1>
        <p>Suivi en temps réel des commandes étudiantes</p>
    </section>

    <form class="filters-bar" method="GET" action="index.php">
        <input type="hidden" name="page" value="admin_commandes">
        <div class="filters-left">
            <span class="filters-label">🔍 Filtrer :</span>
            <input type="date" name="date" class="search-input" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>" />
            <select name="statut" class="search-input" style="padding: 6px; border-radius: 4px;">
                <option value="">-- Tous les statuts --</option>
                <option value="en_attente" <?= (($_GET['statut']??'') === 'en_attente') ? 'selected' : '' ?>>En attente</option>
                <option value="validee" <?= (($_GET['statut']??'') === 'validee') ? 'selected' : '' ?>>Validée</option>
                <option value="prete" <?= (($_GET['statut']??'') === 'prete') ? 'selected' : '' ?>>Prête</option>
                <option value="recuperee" <?= (($_GET['statut']??'') === 'recuperee') ? 'selected' : '' ?>>Récupérée</option>
                <option value="perdu" <?= (($_GET['statut']??'') === 'perdu') ? 'selected' : '' ?>>Perdue</option>
                <option value="annulee" <?= (($_GET['statut']??'') === 'annulee') ? 'selected' : '' ?>>Annulée</option>
            </select>
            <button type="submit" class="primary-btn" style="padding: 6px 12px; font-size: 0.9em;">Appliquer</button>
        </div>
        <div class="filters-right">
            <a href="index.php?page=admin_commandes" class="btn-reset">Réinitialiser</a>
        </div>
    </form>

    <section style="margin-top: 2rem;">
        <?php if (empty($commandes)): ?>
            <div class="no-menu-box" style="margin: 2rem auto; max-width: 600px;">
                <span class="no-menu-icon">📭</span>
                <h2>Aucune commande</h2>
                <p>Il n'y a pas de commandes correspondant à ces critères.</p>
            </div>
        <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($commandes as $cmd): 
                    $color = '#64748b'; // gris
                    if ($cmd['statut'] === 'prete') $color = '#10b981'; // vert
                    if ($cmd['statut'] === 'annulee') $color = '#ef4444'; // rouge
                    if ($cmd['statut'] === 'validee') $color = '#3b82f6'; // bleu
                    if ($cmd['statut'] === 'perdu') $color = '#991b1b'; // rouge foncé
                ?>
                    <article class="dish-card" style="box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                        <div class="dish-card-top" style="margin-bottom: 10px;">
                            <span class="dish-category">#<?= (int)$cmd['id'] ?></span>
                            <span class="dish-status" style="background: <?= $color ?>; color: white;">
                                <?= htmlspecialchars($cmd['statut']) ?>
                            </span>
                        </div>
                        <h3 style="margin: 5px 0; font-size: 1.1rem;">👤 <?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?></h3>
                        <p style="margin: 0; color: var(--text-light); font-size: 0.95rem;">Créneau : <b><?= htmlspecialchars($cmd['creneau']) ?></b></p>
                        <p style="margin: 0; color: var(--text-light); font-size: 0.95rem;">Total : <b><?= number_format((float)$cmd['total_prix'], 2, ',', ' ') ?> €</b></p>
                        
                        <div style="margin: 15px 0;">
                            <strong style="display:block; margin-bottom: 5px; font-size: 0.9em;">Plats :</strong>
                            <ul style="padding-left: 20px; margin: 0; font-size: 0.85em; color: var(--text);">
                                <?php foreach ($cmd['plats'] as $p): ?>
                                    <li><?= htmlspecialchars($p['nom']) ?> 
                                        <?php if ((float)$p['prix_supp'] > 0): ?> <span style="color:#eab308">[Supp.]</span><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <form action="index.php?page=admin_commandes&action=update_statut" method="POST" style="margin-top: auto; display: flex; gap: 10px;">
                            <input type="hidden" name="commande_id" value="<?= (int)$cmd['id'] ?>">
                            <select name="statut" style="flex: 1; padding: 6px; border-radius: 4px; border: 1px solid var(--border);">
                                <option value="en_attente" <?= $cmd['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                <option value="validee" <?= $cmd['statut'] === 'validee' ? 'selected' : '' ?>>Validée</option>
                                <option value="prete" <?= $cmd['statut'] === 'prete' ? 'selected' : '' ?>>Prête</option>
                                <option value="recuperee" <?= $cmd['statut'] === 'recuperee' ? 'selected' : '' ?>>Récupérée</option>
                                <option value="perdu" <?= $cmd['statut'] === 'perdu' ? 'selected' : '' ?>>Perdue</option>
                                <option value="annulee" <?= $cmd['statut'] === 'annulee' ? 'selected' : '' ?>>Annulée</option>
                            </select>
                            <button type="submit" class="primary-btn" style="padding: 6px 12px; font-size: 0.8em;">Maj</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
            
            <style>
                .orders-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                    gap: 20px;
                }
            </style>
        <?php endif; ?>
    </section>

</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
