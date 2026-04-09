<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="menu-page">

    <!-- Titre -->
    <section class="page-title-row">
        <span class="hero-badge">🗓️ Aujourd'hui au CROUS</span>
        <h1>Menu du jour</h1>
        <?php if (!empty($menuDuJour)): ?>
            <p><?= htmlspecialchars($menuDuJour['label'] ?? '') ?> &nbsp;—&nbsp;
               <?= (new DateTime($menuDuJour['jour']))->format('l d F Y') ?></p>
        <?php else: ?>
            <p class="text-muted">Aucun menu disponible aujourd'hui.</p>
        <?php endif; ?>
    </section>

    <!-- Heure + statut restaurant -->
    <div class="resto-status-bar" id="resto-status-bar">
        <span id="resto-clock">⏰ —:—</span>
        <span id="resto-status-label" class="resto-open">✅ Restaurant ouvert — commandes acceptées jusqu'à 13h15</span>
    </div>

    <?php if ($isWeekend): ?>
        <div class="no-menu-box weekend-box">
            <span class="no-menu-icon">🏖️</span>
            <h2>Restaurant fermé ce weekend</h2>
            <p>Le CROUS de Versailles est ouvert du <strong>lundi au vendredi</strong>.<br>Reviens lundi !</p>
            <div class="weekend-days">
                <?php foreach(['Lun','Mar','Mer','Jeu','Ven'] as $i=>$d): ?>
                    <span class="wday <?= date('w')==$i+1?'today':'' ?>"><?= $d ?></span>
                <?php endforeach; ?>
                <span class="wday wend <?= date('w')==6?'today':'' ?>">Sam</span>
                <span class="wday wend <?= date('w')==0?'today':'' ?>">Dim</span>
            </div>
        </div>
    <?php elseif ($noMenuAujourdhui): ?>
        <div class="no-menu-box">
            <span class="no-menu-icon">😴</span>
            <h2>Pas de menu aujourd'hui</h2>
            <p>Aucun menu n'a été saisi par le personnel pour aujourd'hui.</p>
        </div>
    <?php else: ?>

    <!-- Filtres -->
    <form class="filters-bar" method="GET" action="index.php" id="filter-form">
        <input type="hidden" name="page" value="menu">
        <div class="filters-left">
            <span class="filters-label">🔍 Filtres :</span>
            <label class="filter-chip <?= !empty($filtres['vegetarien'])?'active':'' ?>">
                <input type="checkbox" name="vegetarien" value="1" <?= !empty($filtres['vegetarien'])?'checked':'' ?> onchange="this.form.submit()">🥗 Végétarien</label>
            <label class="filter-chip <?= !empty($filtres['halal'])?'active':'' ?>">
                <input type="checkbox" name="halal" value="1" <?= !empty($filtres['halal'])?'checked':'' ?> onchange="this.form.submit()">☪️ Halal</label>
            <label class="filter-chip <?= !empty($filtres['sans_porc'])?'active':'' ?>">
                <input type="checkbox" name="sans_porc" value="1" <?= !empty($filtres['sans_porc'])?'checked':'' ?> onchange="this.form.submit()">🚫🐷 Sans porc</label>
            <label class="filter-chip <?= !empty($filtres['sans_gluten'])?'active':'' ?>">
                <input type="checkbox" name="sans_gluten" value="1" <?= !empty($filtres['sans_gluten'])?'checked':'' ?> onchange="this.form.submit()">🌾 Sans gluten</label>
        </div>
        <div class="filters-right">
            <div class="search-wrap">
                <input type="text" name="search" id="search-input" placeholder="Rechercher un plat…"
                    value="<?= htmlspecialchars($filtres['search'] ?? '') ?>" autocomplete="off">
                <?php if (!empty($filtres['search'])): ?>
                    <a href="index.php?page=menu" class="search-clear">✕</a>
                <?php endif; ?>
            </div>
            <?php if (array_filter($filtres)): ?>
                <a href="index.php?page=menu" class="btn-reset">Tout effacer</a>
            <?php endif; ?>
        </div>
    </form>

    <section class="menu-layout">
        <!-- Liste plats -->
        <div id="menu-list">
        <?php
        $categories   = ['Entrée','Plat principal','Dessert'];
        $catEmoji     = ['Entrée'=>'🥗','Plat principal'=>'🍽️','Dessert'=>'🍮'];
        $platsNormaux = array_values(array_filter($plats, fn($p) => $p['categorie'] !== 'Supplément'));
        $supplements  = array_values(array_filter($plats, fn($p) => $p['categorie'] === 'Supplément'));
        $suppGratuits = array_values(array_filter($supplements, fn($p) => (float)$p['prix_supp'] <= 0));
        $suppPayants  = array_values(array_filter($supplements, fn($p) => (float)$p['prix_supp'] > 0));

        // Groupe par catégorie
        foreach ($categories as $cat):
            $platsCat = array_filter($platsNormaux, fn($p) => $p['categorie'] === $cat);
            if (empty($platsCat)) continue;
        ?>
        <div class="category-section">
            <div class="category-title"><?= $catEmoji[$cat] ?> <?= htmlspecialchars($cat) ?>s</div>
            <div class="menu-grid">
                <?php foreach ($platsCat as $plat): echo renderPlatCard($plat, false); endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>


        <!-- Suppléments gratuits -->
        <?php if (!empty($suppGratuits)): ?>
        <div class="category-section">
            <div class="category-title">➕ Suppléments inclus</div>
            <div class="menu-grid">
                <?php foreach ($suppGratuits as $plat): echo renderPlatCard($plat, false); endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Suppléments payants -->
        <?php if (!empty($suppPayants)): ?>
        <div class="category-section">
            <div class="category-title supp-payant-title">💳 Suppléments payants — 1,00 € chacun</div>
            <div class="supp-payant-info">Ces suppléments s'ajoutent pour <strong>1,00 €</strong> chacun.</div>
            <div class="menu-grid">
                <?php foreach ($suppPayants as $plat): echo renderPlatCard($plat, true); endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($plats)): ?>
            <div class="no-results">
                <p>😕 Aucun plat ne correspond à tes filtres.</p>
                <a href="index.php?page=menu" class="primary-btn" style="margin-top:12px;display:inline-flex">Voir tous les plats</a>
            </div>
        <?php endif; ?>
        </div>

        <!-- Panier -->
        <aside class="cart-box" id="cart-box">
            <div class="cart-panel-handle" aria-hidden="true"></div>
            <button id="cart-panel-close" class="cart-panel-close" aria-label="Fermer le panier">✕</button>

            <?php
            $soldeFloat     = (float)($_SESSION['user']['izly_balance'] ?? 0);
            $soldeFormatted = number_format($soldeFloat, 2, ',', ' ');
            ?>
            <div class="izly-balance" id="izly-block" data-solde="<?= $soldeFloat ?>">
                <div class="izly-balance-header">
                    <span class="izly-icon">💳</span>
                    <span class="izly-label">Solde Izly</span>
                    <span class="izly-amount" id="izly-amount"><?= $soldeFormatted ?> €</span>
                </div>
                <div class="izly-bar-bg">
                    <div class="izly-bar-fill" id="izly-bar" style="width:100%"></div>
                </div>
                <div class="izly-remaining">Après paiement : <strong id="izly-after"><?= $soldeFormatted ?> €</strong></div>
            </div>

            <div class="cart-header">
                <h2>🛒 Mon repas</h2>
                <button id="cart-toggle" class="cart-toggle-btn" title="Réduire/Afficher" style="display:none">Réduire</button>
            </div>

            <div id="cart-items-wrapper" class="cart-items-wrapper">
                <div id="cart-empty" class="cart-empty"><p>Aucun plat sélectionné.<br>Ajoute des plats à gauche !</p></div>
                <div id="cart-items" class="cart-items" style="display:none"></div>

                <div id="cart-supp-section" style="display:none">
                    <div class="cart-supp-title">💳 Suppléments (+1,00 €/unité)</div>
                    <div id="cart-supp-items" class="cart-items"></div>
                </div>
            </div>

            <div class="cart-summary">
                <div class="cart-summary-row"><span>Points repas</span><strong id="summary-pts">0 / 6</strong></div>
                <div class="cart-summary-row"><span>Suppléments</span><strong id="summary-supp">0,00 €</strong></div>
                <div class="cart-summary-row" style="border-top:1px solid var(--border);padding-top:8px;margin-top:4px">
                    <span><strong>Total</strong></span>
                    <span class="cart-total-price" id="summary-price">0,00 €</span>
                </div>
            </div>

            <button class="primary-btn full-width" id="pay-btn" type="button" disabled>Payer avec Izly</button>

            <div id="insuff-msg" class="insuff-msg" style="display:none;">
                <div class="insuff-icon">💳</div>
                <div class="insuff-text">
                    <strong>Solde Izly insuffisant</strong><br>
                    Il te manque <strong id="insuff-manque">0,00 €</strong> pour payer.
                </div>
                <a href="https://www.izly.fr" target="_blank" class="insuff-link">Recharger sur izly.fr →</a>
            </div>

            <!-- Créneau horaire -->
            <div class="creneau-section" id="creneau-section" style="display:none">
                <label class="creneau-label" for="creneau-select">⏰ Choisir un créneau de retrait : <span style="color:var(--primary)">*</span></label>
                <select id="creneau-select" class="creneau-select">
                    <option value="">-- Choisir un créneau --</option>
                    <option value="11h30">11h30 – 11h45</option>
                    <option value="11h45">11h45 – 12h00</option>
                    <option value="12h00">12h00 – 12h15</option>
                    <option value="12h15">12h15 – 12h30</option>
                    <option value="12h30">12h30 – 12h45</option>
                    <option value="12h45">12h45 – 13h00</option>
                    <option value="13h00">13h00 – 13h15</option>
                </select>
                <div id="creneau-warn" class="creneau-warn" style="display:none">⚠️ Ce créneau est déjà passé, choisis-en un autre.</div>
                <div id="creneau-required" class="creneau-warn" style="display:none">⚠️ Tu dois choisir un créneau avant de payer.</div>
            </div>
        </aside>
    </section>
    <?php endif; ?>
</main>

<!-- Barre mobile -->
<div id="mobile-cart-bar" class="mobile-cart-bar">
    <div class="mobile-cart-info">
        <button id="mobile-cart-btn" class="mobile-cart-btn" type="button">
            🛒 <span class="mobile-cart-badge" id="mobile-cart-badge">0</span>&nbsp;Mon repas
        </button>
        <span id="mobile-cart-price" class="mobile-cart-price">0,00 €</span>
    </div>
</div>
<div id="cart-panel-overlay" class="cart-panel-overlay"></div>

<!-- Popup paiement -->
<div class="popup-overlay" id="popup">
    <div class="popup-card">
        <div class="popup-icon">✅</div>
        <h2>Confirmer le paiement</h2>
        <p>Vérifie ton repas avant de valider.</p>
        <div class="popup-summary" id="popup-summary"></div>
        <div class="popup-price" id="popup-price">0,00 €</div>
        <div class="popup-creneau" id="popup-creneau"></div>
        <div class="popup-btns">
            <button class="secondary-btn" id="popup-cancel">Annuler</button>
            <button class="primary-btn" id="popup-confirm">Confirmer et payer</button>
        </div>
    </div>
</div>

<!-- Popup succès -->
<div class="popup-overlay" id="popup-success">
    <div class="popup-card popup-success-card">
        <div class="popup-icon success-icon">🎉</div>
        <h2>Commande confirmée !</h2>
        <p>Présente-toi au CROUS à l'heure choisie.</p>
        <div id="success-details" class="success-details"></div>
        <button class="primary-btn full-width" id="success-close" style="margin-top:20px">Fermer</button>
    </div>
</div>

<?php
function renderPlatCard(array $plat, bool $estPayant): string {
    $statusClass = 'status-available';
    if ($plat['statut'] === 'Bientôt épuisé') $statusClass = 'status-warning';
    if ($plat['statut'] === 'Épuisé')         $statusClass = 'status-danger';

    $badges = '';
    if ($plat['vegetarien'])  $badges .= '<span class="diet-badge vege">🥗 Végé</span>';
    if ($plat['halal'])       $badges .= '<span class="diet-badge halal">☪️ Halal</span>';
    if ($plat['sans_gluten']) $badges .= '<span class="diet-badge gluten">🌾 Sans gluten</span>';

    $prixLabel    = $estPayant ? '1,00 €' : ((int)$plat['points'].' pt'.((int)$plat['points']>1?'s':''));
    $btnLabel     = $estPayant ? '+ Ajouter (1€)' : '+ Ajouter';
    $disabledAttr = ($plat['statut'] === 'Épuisé') ? 'disabled' : '';
    $stockVal     = (int)$plat['stock'];
    $stockCls     = 'stock-count'.($stockVal<=0?' stock-out':($stockVal<=10?' stock-low':''));
    $stockInfo    = '<span class="'.$stockCls.'" id="stock-'.(int)$plat['id'].'">'
                  . ($stockVal>0 ? $stockVal.' restants' : 'Épuisé').'</span>';
    $nutriInfo    = !empty($plat['calories']) ? '<span class="calorie-info">🔥 '.(int)$plat['calories'].' kcal</span>' : '';
    $allerInfo    = !empty($plat['allergenes']) ? '<div class="allerg-info">⚠️ '.htmlspecialchars($plat['allergenes']).'</div>' : '';

    $catMap  = ['Entrée'=>['cat-entree','🥗'],'Plat principal'=>['cat-plat','🍽️'],'Dessert'=>['cat-dessert','🍮'],'Supplément'=>['cat-supp','➕']];
    $catInfo = $catMap[$plat['categorie']] ?? ['cat-supp','🍴'];
    $photoHtml = !empty($plat['photo'])
        ? '<div class="dish-photo-wrap"><img src="'.htmlspecialchars($plat['photo']).'" alt="'.htmlspecialchars($plat['nom']).'" class="dish-photo" loading="lazy"></div>'
        : '<div class="dish-photo-wrap"><div class="dish-photo-placeholder '.$catInfo[0].'">'.$catInfo[1].'</div></div>';

    $nomEsc  = htmlspecialchars($plat['nom']);
    $descEsc = htmlspecialchars($plat['description']);
    $catEsc  = htmlspecialchars($plat['categorie']);
    $statEsc = htmlspecialchars($plat['statut']);
    $dataAttr= 'data-id="'.(int)$plat['id'].'" data-nom="'.$nomEsc.'" data-points="'.(int)$plat['points'].'" data-categorie="'.$catEsc.'" data-payant="'.($estPayant?'1':'0').'" data-stock="'.$stockVal.'"';

    return <<<HTML
<article class="dish-card" {$dataAttr}>
    {$photoHtml}
    <div class="dish-card-top">
        <span class="dish-category">{$catEsc}</span>
        <span class="dish-status {$statusClass}">{$statEsc}</span>
    </div>
    <h3>{$nomEsc}</h3>
    <p>{$descEsc}</p>
    <div class="dish-badges">{$badges}</div>
    {$allerInfo}
    <div class="dish-footer">
        <div class="dish-footer-left">
            <span class="points-badge">{$prixLabel}</span>
            {$stockInfo}
            {$nutriInfo}
        </div>
        <button class="add-btn" type="button" {$disabledAttr}>{$btnLabel}</button>
    </div>
</article>
HTML;
}
?>

<script>
window.IS_BOURSIER = <?= !empty($_SESSION['user']['boursier']) ? 'true' : 'false' ?>;

// ── Horaires restaurant ──────────────────────────────────
var HEURE_OUVERTURE = 8 * 60;   // 08h00 en minutes
var HEURE_FERMETURE = 13 * 60 + 15; // 13h15

function getMinutes(h, m) { return h * 60 + m; }

function updateRestoClock() {
    var now  = new Date();
    var mins = getMinutes(now.getHours(), now.getMinutes());
    var h    = String(now.getHours()).padStart(2,'0');
    var m    = String(now.getMinutes()).padStart(2,'0');
    var s    = String(now.getSeconds()).padStart(2,'0');

    var clockEl  = document.getElementById('resto-clock');
    var statusEl = document.getElementById('resto-status-label');
    var bar      = document.getElementById('resto-status-bar');
    var payBtn   = document.getElementById('pay-btn');

    if (clockEl) clockEl.textContent = '⏰ ' + h + ':' + m + ':' + s;

    var ouvert = (mins >= HEURE_OUVERTURE && mins < HEURE_FERMETURE);
    window.RESTO_OUVERT = ouvert;

    if (statusEl) {
        if (ouvert) {
            statusEl.textContent = '✅ Restaurant ouvert — commandes acceptées jusqu\'à 13h15';
            statusEl.className   = 'resto-open';
            if (bar) bar.style.background = '#dcfce7';
        } else {
            statusEl.textContent = mins < HEURE_OUVERTURE
                ? '⏳ Restaurant fermé — ouvre à 08h00'
                : '🔴 Restaurant fermé — commandes terminées pour aujourd\'hui';
            statusEl.className   = 'resto-closed';
            if (bar) bar.style.background = '#fee2e2';
            // Désactive le bouton payer si fermé
            if (payBtn && !payBtn.disabled) {
                payBtn.disabled     = true;
                payBtn.textContent  = '🔴 Commandes fermées';
                payBtn.style.background = '#6b7280';
            }
        }
    }

    // Grise les créneaux passés
    griserCreneauxPassés(mins);
}

var CRENEAUX_MINUTES = {
    '11h30': getMinutes(11,30), '11h45': getMinutes(11,45),
    '12h00': getMinutes(12,0),  '12h15': getMinutes(12,15),
    '12h30': getMinutes(12,30), '12h45': getMinutes(12,45),
    '13h00': getMinutes(13,0)
};

function griserCreneauxPassés(minsNow) {
    var sel  = document.getElementById('creneau-select');
    var warn = document.getElementById('creneau-warn');
    if (!sel) return;
    var selectedPasse = false;
    Array.from(sel.options).forEach(function(opt) {
        if (!opt.value) return;
        var mins = CRENEAUX_MINUTES[opt.value];
        if (mins !== undefined && mins <= minsNow) {
            opt.disabled = true;
            opt.textContent = opt.value.replace('h',':').replace(/^(\d):/, '0$1:') + ' (passé)';
            if (opt.selected) selectedPasse = true;
        } else {
            opt.disabled = false;
        }
    });
    if (warn) warn.style.display = selectedPasse ? '' : 'none';
}

setInterval(updateRestoClock, 1000);
updateRestoClock();
</script>
<script>
window.IS_BOURSIER = <?= !empty($_SESSION['user']['boursier']) ? 'true' : 'false' ?>;
</script>
<script src="public/js/menu.js?v=<?= time() ?>"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
