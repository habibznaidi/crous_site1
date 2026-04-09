<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="container" style="padding-top:40px; min-height:calc(100vh - 150px);">

    <div style="margin-bottom:32px;">
        <span class="hero-badge">🏛️ Back-office CROUS Versailles</span>
        <h1 style="font-size:2rem; font-weight:800; margin:10px 0 6px; color:var(--dark);">
            Bonjour, <?= htmlspecialchars($_SESSION['user']['prenom'] ?? 'Admin') ?> 👋
        </h1>
        <p style="color:var(--muted);">
            <?= date('l d F Y') ?> — <?= date('H:i') ?>
        </p>
    </div>

    <!-- KPIs rapides -->
    <div class="admin-kpi-grid">
        <div class="admin-kpi-card" style="border-top-color:#E30613;">
            <div class="kpi-icon">📦</div>
            <div class="kpi-val" id="kpi-commandes">—</div>
            <div class="kpi-label">Commandes aujourd'hui</div>
        </div>
        <div class="admin-kpi-card" style="border-top-color:#16a34a;">
            <div class="kpi-icon">💰</div>
            <div class="kpi-val" id="kpi-ca">—</div>
            <div class="kpi-label">CA aujourd'hui</div>
        </div>
        <div class="admin-kpi-card" style="border-top-color:#f59e0b;">
            <div class="kpi-icon">⏳</div>
            <div class="kpi-val" id="kpi-attente">—</div>
            <div class="kpi-label">En attente</div>
        </div>
        <div class="admin-kpi-card" style="border-top-color:#3b82f6;">
            <div class="kpi-icon">🛍️</div>
            <div class="kpi-val" id="kpi-prete">—</div>
            <div class="kpi-label">Prêtes au retrait</div>
        </div>
    </div>

    <!-- Accès rapides -->
    <h2 style="font-size:1.2rem; font-weight:800; margin:32px 0 16px; color:var(--dark);">⚡ Accès rapides</h2>
    <div class="admin-quick-grid">
        <a href="index.php?page=admin_commandes" class="admin-quick-card">
            <span class="admin-quick-icon">📦</span>
            <div>
                <div class="admin-quick-title">Commandes reçues</div>
                <div class="admin-quick-sub">Gérer et mettre à jour les statuts</div>
            </div>
            <span class="admin-quick-arrow">→</span>
        </a>
                <a href="index.php?page=admin_users" class="admin-quick-card">
            <span class="admin-quick-icon">👥</span>
            <div>
                <div class="admin-quick-title">Gestion des utilisateurs</div>
                <div class="admin-quick-sub">Consulter, rechercher, filtrer et exporter</div>
            </div>
            <span class="admin-quick-arrow">→</span>
        </a>
<a href="index.php?page=admin_plats" class="admin-quick-card">
            <span class="admin-quick-icon">🍽️</span>
            <div>
                <div class="admin-quick-title">Gérer le menu</div>
                <div class="admin-quick-sub">Ajouter, modifier, supprimer des plats</div>
            </div>
            <span class="admin-quick-arrow">→</span>
        </a>
        <a href="index.php?page=admin_stats" class="admin-quick-card">
            <span class="admin-quick-icon">📊</span>
            <div>
                <div class="admin-quick-title">Statistiques</div>
                <div class="admin-quick-sub">CA, plats populaires, historique</div>
            </div>
            <span class="admin-quick-arrow">→</span>
        </a>
    </div>

    <!-- Créneaux du jour -->
    <h2 style="font-size:1.2rem; font-weight:800; margin:32px 0 16px; color:var(--dark);">⏰ Créneaux du jour</h2>
    <div class="admin-creneaux-grid" id="creneaux-grid">
        <?php
        $creneaux = ['11h30','11h45','12h00','12h15','12h30','12h45','13h00'];
        foreach ($creneaux as $c): ?>
            <div class="creneau-stat-card" id="creneau-<?= $c ?>">
                <div class="creneau-heure"><?= $c ?></div>
                <div class="creneau-nb" id="nb-<?= $c ?>">—</div>
                <div class="creneau-label">commandes</div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Heure actuelle -->
    <div class="admin-time-banner">
        🕐 Heure actuelle : <strong id="heure-now"><?= date('H:i:s') ?></strong>
        &nbsp;|&nbsp;
        Commandes acceptées jusqu'à <strong>13h15</strong>
        &nbsp;|&nbsp;
        Ouverture à <strong>08h00</strong>
    </div>
</main>

<script>
// Heure en temps réel
setInterval(function() {
    var now = new Date();
    var h = String(now.getHours()).padStart(2,'0');
    var m = String(now.getMinutes()).padStart(2,'0');
    var s = String(now.getSeconds()).padStart(2,'0');
    var el = document.getElementById('heure-now');
    if (el) el.textContent = h + ':' + m + ':' + s;
}, 1000);

// Charge les KPIs
fetch('index.php?page=api_admin_kpis')
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (!d.success) return;
        document.getElementById('kpi-commandes').textContent = d.commandes_jour;
        document.getElementById('kpi-ca').textContent = parseFloat(d.ca_jour).toFixed(2).replace('.',',') + ' €';
        document.getElementById('kpi-attente').textContent = d.en_attente;
        document.getElementById('kpi-prete').textContent = d.prete;

        // Créneaux
        var creneaux = ['11h30','11h45','12h00','12h15','12h30','12h45','13h00'];
        creneaux.forEach(function(c) {
            var el = document.getElementById('nb-' + c);
            if (el) el.textContent = (d.creneaux && d.creneaux[c]) ? d.creneaux[c] : '0';
        });
    })
    .catch(function() {});
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
