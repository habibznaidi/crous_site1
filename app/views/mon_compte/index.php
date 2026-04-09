<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="container" style="padding-top:40px; min-height:calc(100vh - 150px);">

    <h1 style="margin-bottom:30px; font-size:2.2rem; display:flex; align-items:center; gap:15px;">
        <span style="font-size:2.5rem;">👤</span> Mon compte
    </h1>

    <?php if (!empty($success)): ?>
        <div class="toast-banner success-banner">✅ Profil mis à jour avec succès !</div>
    <?php endif; ?>

    <div class="compte-grid">

        <!-- ── Infos personnelles ── -->
        <div class="compte-card">
            <h2 class="compte-card-title">📋 Informations personnelles</h2>
            <form method="POST" action="index.php?page=mon_compte&action=update" class="profil-form">
                <div class="profil-row">
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" value="<?= htmlspecialchars($user['prenom'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" value="<?= htmlspecialchars($user['nom'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Rôle</label>
                    <input type="text" value="<?= htmlspecialchars(ucfirst($user['role'] ?? '')) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Statut boursier</label>
                    <input type="text" value="<?= !empty($user['boursier']) ? '✅ Boursier (tarif 1€)' : '❌ Non boursier (tarif 3,30€)' ?>" disabled>
                </div>
                <button type="submit" class="primary-btn" style="margin-top:8px;">💾 Enregistrer</button>
            </form>
        </div>

        <!-- ── Solde Izly ── -->
        <div class="compte-card">
            <h2 class="compte-card-title">💳 Solde Izly</h2>
            <?php $solde = (float)($user['izly_balance'] ?? 0); ?>

            <div class="izly-big-balance">
                <div class="izly-big-amount" id="izly-montant"><?= number_format($solde, 2, ',', ' ') ?> €</div>
                <div class="izly-big-label">Solde disponible</div>
            </div>

            <div class="izly-bar-bg" style="margin-top:12px; margin-bottom:16px;">
                <div class="izly-bar-fill" id="izly-barre" style="width:<?= min(100, ($solde/30)*100) ?>%"></div>
            </div>

            <!-- Étapes pour recharger -->
            <div class="izly-steps">
                <div class="izly-step">
                    <span class="izly-step-num">1</span>
                    <span>Va sur <a href="https://www.izly.fr" target="_blank" class="izly-link">izly.fr</a> et recharge ton compte</span>
                </div>
                <div class="izly-step">
                    <span class="izly-step-num">2</span>
                    <span>Reviens ici et clique sur le bouton ci-dessous</span>
                </div>
                <div class="izly-step">
                    <span class="izly-step-num">3</span>
                    <span>Ton solde sera mis à jour automatiquement</span>
                </div>
            </div>

            <!-- Bouton sync -->
            <button id="btn-sync-izly" class="btn-sync-izly">
                <span id="sync-icon">🔄</span>
                <span id="sync-text">Actualiser mon solde Izly</span>
            </button>

            <!-- Message résultat -->
            <div id="sync-result" class="sync-result" style="display:none;"></div>
        </div>

        <!-- ── Stats personnelles ── -->
        <div class="compte-card compte-card-wide">
            <h2 class="compte-card-title">📊 Mes statistiques</h2>
            <div class="stats-perso-grid">
                <div class="stat-perso-box">
                    <div class="stat-perso-val"><?= (int)($statsUser['total_commandes'] ?? 0) ?></div>
                    <div class="stat-perso-label">Commandes totales</div>
                </div>
                <div class="stat-perso-box">
                    <div class="stat-perso-val"><?= (int)($statsUser['repas_ce_mois'] ?? 0) ?></div>
                    <div class="stat-perso-label">Repas ce mois</div>
                </div>
                <div class="stat-perso-box">
                    <div class="stat-perso-val"><?= number_format((float)($statsUser['total_depense'] ?? 0), 2, ',', ' ') ?> €</div>
                    <div class="stat-perso-label">Total dépensé</div>
                </div>
                <div class="stat-perso-box">
                    <div class="stat-perso-val" style="font-size:1rem;">
                        <?= $statsUser['plat_favori'] ? htmlspecialchars($statsUser['plat_favori']) : '—' ?>
                    </div>
                    <div class="stat-perso-label">Plat favori</div>
                </div>
            </div>
        </div>

        <!-- ── Accès rapides ── -->
        <div class="compte-card compte-card-wide">
            <h2 class="compte-card-title">⚡ Accès rapides</h2>
            <div class="quick-links">
                <a href="index.php?page=menu" class="quick-link-btn">🍽️ Menu du jour</a>
                <a href="index.php?page=commande" class="quick-link-btn">📦 Mes commandes</a>
                <a href="index.php?page=avis" class="quick-link-btn">⭐ Mes avis</a>
                <a href="index.php?page=reclamation" class="quick-link-btn">📝 Réclamations</a>
                <a href="index.php?page=logout" class="quick-link-btn danger-link">🚪 Déconnexion</a>
            </div>
        </div>

    </div>
</main>
<script>
var btnSync   = document.getElementById('btn-sync-izly');
var syncIcon  = document.getElementById('sync-icon');
var syncText  = document.getElementById('sync-text');
var syncResult= document.getElementById('sync-result');
var izlyMont  = document.getElementById('izly-montant');
var izlyBarre = document.getElementById('izly-barre');
var navSolde  = document.getElementById('nav-izly-solde');

if (btnSync) {
    btnSync.addEventListener('click', function() {
        // Etat chargement
        btnSync.disabled = true;
        syncIcon.textContent = '⏳';
        syncText.textContent = 'Synchronisation en cours...';
        btnSync.classList.add('syncing');
        syncResult.style.display = 'none';

        fetch('index.php?page=api_sync_izly', { method: 'POST' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btnSync.disabled = false;
            btnSync.classList.remove('syncing');
            syncIcon.textContent = '🔄';
            syncText.textContent = 'Actualiser mon solde Izly';

            if (data.success) {
                var nouveau = parseFloat(data.nouveauSolde);
                var fmt = nouveau.toFixed(2).replace('.', ',') + ' €';

                // Met à jour l'affichage du solde
                if (izlyMont) izlyMont.textContent = fmt;
                if (izlyBarre) izlyBarre.style.width = Math.min(100, (nouveau / 30) * 100) + '%';
                if (navSolde)  navSolde.textContent  = nouveau.toFixed(2).replace('.', ',');

                // Affiche le message résultat
                syncResult.style.display = '';
                if (data.recharge) {
                    syncResult.className = 'sync-result sync-ok';
                    syncResult.innerHTML =
                        '✅ <strong>Solde mis à jour !</strong><br>' +
                        'Recharge détectée : <strong>+' + parseFloat(data.montantRecharge).toFixed(2).replace('.', ',') + ' €</strong><br>' +
                        'Nouveau solde : <strong>' + fmt + '</strong>';
                } else {
                    syncResult.className = 'sync-result sync-info';
                    syncResult.innerHTML =
                        'ℹ️ Aucune recharge détectée.<br>' +
                        'Ton solde actuel est <strong>' + fmt + '</strong>.<br>' +
                        '<small>Si tu viens de recharger sur izly.fr, attends quelques secondes et réessaie.</small>';
                }
            } else {
                syncResult.style.display = '';
                syncResult.className = 'sync-result sync-error';
                syncResult.innerHTML = '❌ Erreur lors de la synchronisation. Réessaie.';
            }
        })
        .catch(function() {
            btnSync.disabled = false;
            btnSync.classList.remove('syncing');
            syncIcon.textContent = '🔄';
            syncText.textContent = 'Actualiser mon solde Izly';
            syncResult.style.display = '';
            syncResult.className = 'sync-result sync-error';
            syncResult.innerHTML = '❌ Erreur réseau. Vérifie ta connexion.';
        });
    });
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
