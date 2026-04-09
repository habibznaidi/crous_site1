<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">

    <section class="page-title-row">
        <span class="hero-badge">⚙️ Administration</span>
        <h1>Gestion des Plats du Jour</h1>
        <?php if (!empty($menuDuJour)): ?>
            <p>Menu actuel : <b><?= htmlspecialchars($menuDuJour['label']) ?></b></p>
        <?php else: ?>
            <p class="text-danger">Alerte : Aucun menu configuré pour aujourd'hui.</p>
        <?php endif; ?>
    </section>

    <?php if (!empty($menuDuJour)): ?>

    <!-- Wrapper -->
    <div style="display: flex; gap: 2rem; flex-wrap: wrap; margin-top: 2rem;">
        
        <!-- Liste des Plats Existant pour Mises à Jour Simples -->
        <div style="flex: 2; margin-bottom: 2rem;">
            <h2>📝 Plats de Aujourd'hui</h2>
            <div style="display:flex; flex-direction:column; gap:15px; margin-top: 1rem;">
                <?php foreach ($plats as $p): ?>
                <div style="background: var(--surface); padding: 15px; border-radius: 12px; border: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <div style="flex: 2; min-width: 250px;">
                        <span class="dish-category" style="margin-bottom: 5px; display: inline-block;"><?= htmlspecialchars($p['categorie']) ?></span>
                        <h3 style="margin: 0; font-size: 1.1rem;"><?= htmlspecialchars($p['nom']) ?></h3>
                        <div style="font-size: 0.85em; color: var(--text-light); margin-top: 4px;">
                            <?php if ($p['vegetarien']) echo "🥗 Végé "; ?>
                            <?php if ($p['halal']) echo "☪️ Halal "; ?>
                            <?php if ($p['sans_gluten']) echo "🌾 SF "; ?>
                        </div>
                    </div>
                    
                    <!-- Formulaire d'édition rapide (Stock & Points) -->
                    <form action="index.php?page=admin_plats&action=update" method="POST" style="flex: 3; display: flex; gap: 10px; align-items: center;">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <div>
                            <label style="font-size:0.8rem;display:block;">Stock</label>
                            <input type="number" name="stock" value="<?= (int)$p['stock'] ?>" style="width: 70px; padding: 5px; border-radius: 6px; border: 1px solid var(--border);">
                        </div>
                        <div>
                            <label style="font-size:0.8rem;display:block;">Pts</label>
                            <input type="number" name="points" value="<?= (int)$p['points'] ?>" style="width: 60px; padding: 5px; border-radius: 6px; border: 1px solid var(--border);">
                        </div>
                        <div>
                            <label style="font-size:0.8rem;display:block;">Pri. Supp (€)</label>
                            <input type="number" step="0.01" name="prix_supp" value="<?= htmlspecialchars($p['prix_supp'] ?? '') ?>" placeholder="Inclus dans 6 pts" style="width: 100px; padding: 5px; border-radius: 6px; border: 1px solid var(--border);">
                        </div>
                        <button type="submit" class="primary-btn" style="padding: 7px 12px; margin-top: auto;">Maj</button>
                    </form>

                    <!-- Bouton de suppression -->
                    <form action="index.php?page=admin_plats&action=delete" method="POST" onSubmit="return confirm('Sûr de vouloir retirer ce plat du menu ?');">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" style="background:#ef4444; color:white; border:none; padding:10px; border-radius:8px; cursor:pointer;" title="Supprimer">🗑️</button>
                    </form>
                </div>
                <?php endforeach; ?>
                <?php if(empty($plats)): ?>
                    <p>Aucun plat n'a été inséré pour le menu du jour.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Formulaire d'Ajout d'un Nouveau Plat -->
        <aside style="flex: 1; min-width: 300px; background: var(--surface); padding: 25px; border-radius: 16px; border: 1px solid var(--border); height: fit-content;">
            <h2>➕ Ajouter au Menu</h2>
            <form action="index.php?page=admin_plats&action=store" method="POST" style="display:flex; flex-direction:column; gap: 15px; margin-top: 15px;">
                <input type="hidden" name="menu_id" value="<?= (int)$menuDuJour['id'] ?>">

                <div>
                    <label style="font-weight:bold;font-size:0.9em;">Nom du Plat *</label>
                    <input type="text" name="nom" required style="width:100%; padding: 8px; border-radius: 6px; border: 1px solid var(--border);" placeholder="Ex: Gratin dauphinois">
                </div>

                <div>
                    <label style="font-weight:bold;font-size:0.9em;">Catégorie *</label>
                    <select name="categorie" required style="width:100%; padding: 8px; border-radius: 6px; border: 1px solid var(--border);">
                        <option value="Entrée">Entrée</option>
                        <option value="Plat principal">Plat principal</option>
                        <option value="Dessert">Dessert</option>
                        <option value="Supplément">Supplément</option>
                    </select>
                </div>

                <div>
                    <label style="font-weight:bold;font-size:0.9em;">Description</label>
                    <textarea name="description" rows="2" style="width:100%; padding: 8px; border-radius: 6px; border: 1px solid var(--border);resize:vertical;"></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <div style="flex:1;">
                        <label style="font-weight:bold;font-size:0.9em;">Points *</label>
                        <input type="number" name="points" required value="0" min="0" style="width:100%; padding: 8px; border-radius: 6px; border: 1px solid var(--border);">
                    </div>
                    <div style="flex:1;">
                        <label style="font-weight:bold;font-size:0.9em;">Prix Supp (Opt.)</label>
                        <input type="number" step="0.01" name="prix_supp" placeholder="Ex: 1.00" style="width:100%; padding: 8px; border-radius: 6px; border: 1px solid var(--border);">
                    </div>
                </div>

                <div>
                    <label style="font-weight:bold;font-size:0.9em;">Stock Initial *</label>
                    <input type="number" name="stock" required value="50" min="1" style="width:100%; padding: 8px; border-radius: 6px; border: 1px solid var(--border);">
                </div>

                <div>
                    <label style="font-weight:bold;font-size:0.9em;">Attributs</label>
                    <div style="display: flex; gap: 15px; margin-top:5px; flex-wrap:wrap; font-size: 0.9em;">
                        <label><input type="checkbox" name="vegetarien" value="1"> Végétarien</label>
                        <label><input type="checkbox" name="halal" value="1"> Halal</label>
                        <label><input type="checkbox" name="sans_porc" value="1"> Sans porc</label>
                        <label><input type="checkbox" name="sans_gluten" value="1"> Sans gluten</label>
                    </div>
                </div>

                <button type="submit" class="primary-btn full-width" style="margin-top: 10px;">Ajouter le Plat</button>
            </form>
        </aside>

    </div>

    <?php endif; ?>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
