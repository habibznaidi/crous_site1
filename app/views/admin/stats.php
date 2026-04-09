<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">
    <section class="page-title-row">
        <span class="hero-badge">📊 Statistiques</span>
        <h1>Performances du CROUS</h1>
        <p>Analyse des commandes et revenus d'aujourd'hui et historique.</p>
        <div style="margin-top: 15px;">
            <button onclick="exportToPDF()" class="primary-btn" style="background-color: #ef4444; border:none; display:inline-flex; align-items:center; gap:8px;">
                📄 Exporter en PDF
            </button>
        </div>
    </section>

    <!-- Zone contenant ce qui sera converti en PDF -->
    <div id="pdf-content" style="background: var(--bg); padding: 20px; border-radius: 10px; font-family: sans-serif;">
        
        <!-- En-tête visible uniquement sur l'export PDF -->
        <div id="pdf-header" style="display:none; text-align:center; margin-bottom: 30px; border-bottom: 2px solid #ccc; padding-bottom: 15px;">
            <h1 style="color:var(--text); margin:0;">📊 Rapport de Performances du CROUS</h1>
            <p style="color:#666; font-size:1.1rem;">Généré le : <?= date('d/m/Y à H:i') ?></p>
        </div>

        <!-- KPIs -->
        <div style="display:flex; gap: 20px; flex-wrap: wrap; margin-bottom: 2rem;">
            <div style="flex:1; background: var(--surface); padding: 20px; border-radius: 12px; border: 1px solid var(--border); text-align:center; page-break-inside: avoid;">
                <h3 style="color:var(--text-light); margin:0 0 10px 0; font-size:1rem;">CA Aujourd'hui</h3>
                <strong style="font-size:2rem; color: #10b981;"><?= number_format((float)$kpis['ca_jour'], 2, ',', ' ') ?> €</strong>
            </div>
            <div style="flex:1; background: var(--surface); padding: 20px; border-radius: 12px; border: 1px solid var(--border); text-align:center; page-break-inside: avoid;">
                <h3 style="color:var(--text-light); margin:0 0 10px 0; font-size:1rem;">Commandes Aujourd'hui</h3>
                <strong style="font-size:2rem; color: #3b82f6;"><?= (int)$kpis['commandes_jour'] ?></strong>
            </div>
            <div style="flex:1; background: var(--surface); padding: 20px; border-radius: 12px; border: 1px solid var(--border); text-align:center; page-break-inside: avoid;">
                <h3 style="color:var(--text-light); margin:0 0 10px 0; font-size:1rem;">CA Global</h3>
                <strong style="font-size:2rem; color: #f59e0b;"><?= number_format((float)$kpis['ca_total'], 2, ',', ' ') ?> €</strong>
            </div>
            <div style="flex:1; background: var(--surface); padding: 20px; border-radius: 12px; border: 1px solid var(--border); text-align:center; page-break-inside: avoid;">
                <h3 style="color:var(--text-light); margin:0 0 10px 0; font-size:1rem;">Total Commandes</h3>
                <strong style="font-size:2rem; color: var(--text);"><?= (int)$kpis['commandes_total'] ?></strong>
            </div>
        </div>

        <!-- Deux colonnes: Historique et Top Plats -->
        <div style="display:flex; gap: 2rem; flex-wrap: wrap;">
            
            <!-- Historique par jour -->
            <div style="flex:2; min-width:300px; background: var(--surface); padding: 20px; border-radius: 12px; border: 1px solid var(--border); page-break-inside: avoid;">
                <h2>📅 Historique des 30 derniers jours</h2>
                <p style="font-size: 0.85em; color: var(--text-light);" id="hint-click">Astuce : Cliquez sur un en-tête pour trier le tableau.</p>
                <div style="overflow-x:auto;">
                    <table class="stats-table" id="histTable" style="width:100%; border-collapse: collapse; margin-top:10px; font-size:0.95rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid var(--border); cursor:pointer;">
                                <th onclick="sortTable('histTable', 0, 'string')" style="text-align:left; padding:10px;">Date ↕</th>
                                <th onclick="sortTable('histTable', 1, 'number')" style="text-align:center; padding:10px;">Nb Commandes ↕</th>
                                <th onclick="sortTable('histTable', 2, 'number')" style="text-align:right; padding:10px;">Revenus (€) ↕</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historique as $h): ?>
                            <tr style="border-bottom: 1px solid var(--border);">
                                <td style="padding:10px;"><?= htmlspecialchars($h['date_cmd']) ?></td>
                                <td style="text-align:center; padding:10px;"><?= (int)$h['nb'] ?></td>
                                <td style="text-align:right; padding:10px; font-weight:bold; color:#10b981;"><?= number_format((float)$h['ca'], 2, ',', ' ') ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($historique)): ?>
                            <tr><td colspan="3" style="text-align:center; padding: 20px;">Aucune donnée disponible.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Plats -->
            <div style="flex:1; min-width:250px; background: var(--surface); padding: 20px; border-radius: 12px; border: 1px solid var(--border); page-break-inside: avoid;">
                <h2>🏆 Top 15 Plats</h2>
                 <table class="stats-table" id="platsTable" style="width:100%; border-collapse: collapse; margin-top:10px; font-size:0.9rem;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border); cursor:pointer;">
                            <th onclick="sortTable('platsTable', 0, 'string')" style="text-align:left; padding:8px;">Plat ↕</th>
                            <th onclick="sortTable('platsTable', 1, 'number')" style="text-align:right; padding:8px;">Ventes ↕</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($topPlats as $tp): ?>
                        <tr style="border-bottom: 1px solid var(--border);">
                            <td style="padding:8px;">
                                <span style="font-size:0.8em; color:var(--text-light); display:block;"><?= htmlspecialchars($tp['categorie']) ?></span>
                                <?= htmlspecialchars($tp['nom']) ?>
                            </td>
                            <td style="text-align:right; padding:8px; font-weight:bold;"><?= (int)$tp['ventes'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($topPlats)): ?>
                        <tr><td colspan="2" style="text-align:center; padding: 20px;">Aucune donnée.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</main>

<style>
/* Affichage propre survol */
.stats-table th:hover { background-color: rgba(0,0,0,0.05); }
[data-theme="dark"] .stats-table th:hover { background-color: rgba(255,255,255,0.05); }

/* ---- STYLES D'IMPRESSION (EXPORT PDF NATIF) ---- */
@media print {
    /* Cacher les éléments inutiles à l'impression */
    header, footer, nav, .user-actions, button, #hint-click {
        display: none !important;
    }
    
    /* Configuration globale */
    body {
        margin: 0;
        padding: 0;
        background: white !important;
        color: black !important;
    }
    
    .menu-page { margin: 0 !important; padding: 0 !important; }
    
    /* Afficher l'en-tête spécial PDF */
    #pdf-header {
        display: block !important;
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #ccc;
        padding-bottom: 10px;
    }
    
    #pdf-content {
        padding: 0 !important;
        background: transparent !important;
    }

    /* Adapter les flexbox pour éviter les cassures */
    div[style*="display:flex"] {
        display: block !important;
    }
    
    /* Blocs principaux */
    #pdf-content > div > div {
        margin-bottom: 15px !important;
        padding: 10px !important;
        box-shadow: none !important;
        border: 1px solid #ccc !important;
        border-radius: 0 !important;
        page-break-inside: avoid;
    }
    
    /* Empêcher coupage d'une ligne de tableau en deux */
    table { width: 100% !important; border-collapse: collapse !important; }
    tr { page-break-inside: avoid; page-break-after: auto; }
    td, th { border-bottom: 1px solid #ddd; padding: 8px !important; }
}
</style>

<script>
// Utilisation de l'outil d'impression natif du navigateur (la méthode la plus fiable et propre pour l'export PDF des tableaux).
window.exportToPDF = function() {
    window.print();
}

// Fonction utilitaire pour le tri paramétrique JS
window.sortTable = function(tableId, colIndex, type) {
    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
    table = document.getElementById(tableId);
    switching = true;
    dir = "asc"; // Direction init: ascendant 
    
    while (switching) {
        switching = false;
        rows = table.rows;
        // parcours de tbody uniquement (skip index 0 if thead)
        for (i = 1; i < (rows.length - 1); i++) {
            shouldSwitch = false;
            x = rows[i].getElementsByTagName("TD")[colIndex];
            y = rows[i + 1].getElementsByTagName("TD")[colIndex];
            
            if(!x || !y) continue;

            let valX = x.innerText || x.textContent;
            let valY = y.innerText || y.textContent;

            if(type === 'number') {
                // Parsing propre (dégage les unités et espaces)
                valX = parseFloat(valX.replace(',', '.').replace(/[^0-9.-]+/g,"")) || 0;
                valY = parseFloat(valY.replace(',', '.').replace(/[^0-9.-]+/g,"")) || 0;
            } else {
                valX = valX.toLowerCase();
                valY = valY.toLowerCase();
            }

            if (dir == "asc") {
                if (valX > valY) {
                    shouldSwitch = true;
                    break;
                }
            } else if (dir == "desc") {
                if (valX < valY) {
                    shouldSwitch = true;
                    break;
                }
            }
        }
        if (shouldSwitch) {
            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
            switching = true;
            switchcount ++;      
        } else {
            // Inversion de sens si aucun switch complet ascendant
            if (switchcount === 0 && dir === "asc") {
                dir = "desc";
                switching = true;
            }
        }
    }
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
