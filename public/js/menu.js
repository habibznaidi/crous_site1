// ═══════════════════════════════════════════════════════
//  menu.js  –  CROUS Versailles
//  Fonctionnalités : Izly balance, stock temps réel,
//  animations ajout, panier mobile slide-up
// ═══════════════════════════════════════════════════════

window.MAX_POINTS = 6;
window.PRIX_REPAS = (typeof window.IS_BOURSIER !== 'undefined' && window.IS_BOURSIER) ? 1.00 : 3.30;
window.PRIX_SUPP  = 1.00;

window.cartNormal = [];
window.cartPayant = [];

// ── Solde Izly (lu depuis le data-attribute HTML) ────────
var izlyBlock  = document.getElementById('izly-block');
var IZLY_SOLDE = izlyBlock ? parseFloat(izlyBlock.getAttribute('data-solde')) : 15.50;

// ── Éléments DOM – panier desktop ────────────────────────
var elPtsLabel    = document.getElementById('pts-label');
var elPtsBar      = document.getElementById('pts-bar');
var elCartEmpty   = document.getElementById('cart-empty');
var elCartItems   = document.getElementById('cart-items');
var elCartSuppSec = document.getElementById('cart-supp-section');
var elCartSupp    = document.getElementById('cart-supp-items');
var elSumPts      = document.getElementById('summary-pts');
var elSumSupp     = document.getElementById('summary-supp');
var elSumPrice    = document.getElementById('summary-price');
var elPayBtn      = document.getElementById('pay-btn');
var elCreneauSec  = document.getElementById('creneau-section');
var elCreneauSel  = document.getElementById('creneau-select');

// ── Éléments DOM – Izly ──────────────────────────────────
var elIzlyAmount = document.getElementById('izly-amount');
var elIzlyBar    = document.getElementById('izly-bar');
var elIzlyAfter  = document.getElementById('izly-after');

// ── Éléments DOM – popups ────────────────────────────────
var elPopup      = document.getElementById('popup');
var elPopupSum   = document.getElementById('popup-summary');
var elPopupPrice = document.getElementById('popup-price');
var elPopupCren  = document.getElementById('popup-creneau');
var elSuccess    = document.getElementById('popup-success');
var elSuccessDet = document.getElementById('success-details');

// ── Éléments DOM – mobile ────────────────────────────────
var elCartBox        = document.getElementById('cart-box');
var elCartPanelOver  = document.getElementById('cart-panel-overlay');
var elCartPanelClose = document.getElementById('cart-panel-close');
var elMobileCartBtn  = document.getElementById('mobile-cart-btn');
var elMobileCartBdg  = document.getElementById('mobile-cart-badge');
var elMobilePrise    = document.getElementById('mobile-cart-price');

// -- Éléments Collapsibles
var elCartToggle      = document.getElementById('cart-toggle');
var elCartItemsWrapper = document.getElementById('cart-items-wrapper');

// Init state
if (elCartToggle && elCartItemsWrapper) {
    var wasCollapsed = localStorage.getItem('crous-cart-collapsed') === '1';
    if (wasCollapsed) {
        elCartItemsWrapper.classList.add('collapsed');
        elCartToggle.textContent = 'Afficher';
    }
    elCartToggle.addEventListener('click', function() {
        elCartItemsWrapper.classList.toggle('collapsed');
        var isCollapsed = elCartItemsWrapper.classList.contains('collapsed');
        elCartToggle.textContent = isCollapsed ? 'Afficher' : 'Réduire';
        localStorage.setItem('crous-cart-collapsed', isCollapsed ? '1' : '0');
    });
}

// ════════════════════════════════════════════════════════
//  AJOUT AU PANIER
// ════════════════════════════════════════════════════════
document.querySelectorAll('.add-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var card      = btn.closest('.dish-card');
        var payantVal = card.getAttribute('data-payant');
        var estPayant = (payantVal === '1');
        var item = {
            uid:    Date.now() + Math.random(),
            id:     parseInt(card.getAttribute('data-id')),
            nom:    card.getAttribute('data-nom'),
            points: parseInt(card.getAttribute('data-points')) || 0
        };

        if (estPayant) {
            window.cartPayant.push(item);
            toast('✅ "' + item.nom + '" ajouté (+1,00 €)');
        } else {
            if (ptsTotal() + item.points > window.MAX_POINTS) {
                toast('⚠️ Limite ' + window.MAX_POINTS + ' pts atteinte !', 'warn');
                // Shake la carte
                card.classList.add('shake');
                setTimeout(function() { card.classList.remove('shake'); }, 400);
                return;
            }
            window.cartNormal.push(item);
            toast('✅ "' + item.nom + '" ajouté');
        }

        // ── Animation carte ──────────────────────────────
        card.classList.add('adding');
        btn.classList.add('confirming');
        setTimeout(function() {
            card.classList.remove('adding');
            btn.classList.remove('confirming');
        }, 500);

        // ── Décrémente le stock visuellement ────────────
        decrementStockUI(card, item.id);

        render();
    });
});

// ════════════════════════════════════════════════════════
//  STOCK EN TEMPS RÉEL
// ════════════════════════════════════════════════════════
function decrementStockUI(card, id) {
    var stock = parseInt(card.getAttribute('data-stock')) || 0;
    if (stock <= 0) return;
    stock--;
    card.setAttribute('data-stock', stock);
    updateStockSpan(card, id, stock);
}

function incrementStockUI(card, id) {
    var stock = parseInt(card.getAttribute('data-stock')) || 0;
    stock++;
    card.setAttribute('data-stock', stock);
    updateStockSpan(card, id, stock);
}

function updateStockSpan(card, id, stock) {
    var span = document.getElementById('stock-' + id);
    if (!span) return;

    // Reset classes
    span.classList.remove('stock-low', 'stock-out', 'stock-changed');

    if (stock <= 0) {
        span.textContent = 'Épuisé';
        span.classList.add('stock-out');
        // Désactive le bouton
        var addBtn = card.querySelector('.add-btn');
        if (addBtn) addBtn.disabled = true;
        updateStatusBadge(card, 'Épuisé');
    } else if (stock <= 10) {
        span.textContent = stock + ' restant' + (stock > 1 ? 's' : '');
        span.classList.add('stock-low');
        updateStatusBadge(card, 'Bientôt épuisé');
    } else {
        span.textContent = stock + ' restants';
        updateStatusBadge(card, 'Disponible');
    }

    // Animation pulse
    void span.offsetWidth; // force reflow
    span.classList.add('stock-changed');
    setTimeout(function() { span.classList.remove('stock-changed'); }, 450);
}

function updateStatusBadge(card, statut) {
    var badge = card.querySelector('.dish-status');
    if (!badge) return;
    badge.textContent = statut;
    badge.className = 'dish-status';
    if      (statut === 'Épuisé')         badge.classList.add('status-danger');
    else if (statut === 'Bientôt épuisé') badge.classList.add('status-warning');
    else                                   badge.classList.add('status-available');
}

function findCardById(id) {
    return document.querySelector('.dish-card[data-id="' + id + '"]');
}

// ════════════════════════════════════════════════════════
//  CALCULS
// ════════════════════════════════════════════════════════
function ptsTotal() {
    var s = 0;
    for (var i = 0; i < window.cartNormal.length; i++) s += window.cartNormal[i].points;
    return s;
}
function suppMontant() { return window.cartPayant.length * window.PRIX_SUPP; }
function total() {
    var base = (window.cartNormal.length > 0) ? window.PRIX_REPAS : 0;
    return base + window.cartPayant.length * window.PRIX_SUPP;
}

// ════════════════════════════════════════════════════════
//  RENDER
// ════════════════════════════════════════════════════════
function render() {
    var pts    = ptsTotal();
    var supp   = suppMontant();
    var tot    = total();
    var hasAny = (window.cartNormal.length > 0) || (window.cartPayant.length > 0);
    var pct    = Math.min((pts / window.MAX_POINTS) * 100, 100);

    // Barre de points
    if (elPtsLabel) elPtsLabel.textContent = pts + ' / ' + window.MAX_POINTS;
    if (elPtsBar) {
        elPtsBar.style.width      = pct + '%';
        elPtsBar.style.background = pts >= window.MAX_POINTS ? '#b91c1c' : pts >= 4 ? '#f59e0b' : '#E30613';
    }

    // Résumé
    if (elSumPts)   elSumPts.textContent   = pts + ' / ' + window.MAX_POINTS;
    if (elSumSupp)  elSumSupp.textContent  = fmt(supp);
    if (elSumPrice) elSumPrice.textContent = hasAny ? fmt(tot) : '0,00 €';

    // Visibilité éléments panier
    if (elCartEmpty)   elCartEmpty.style.display   = hasAny ? 'none' : '';
    if (elCartItems)   elCartItems.style.display   = window.cartNormal.length > 0 ? '' : 'none';
    if (elCartSuppSec) elCartSuppSec.style.display = window.cartPayant.length > 0 ? '' : 'none';
    
    // Affichage bouton toggle seulement si panier non vide
    if (elCartToggle) elCartToggle.style.display = hasAny ? 'block' : 'none';
    // Bloquer si solde insuffisant
    var soldeInsuff = hasAny && (IZLY_SOLDE < tot);
    if (elPayBtn) {
        elPayBtn.disabled = !hasAny || soldeInsuff;
        elPayBtn.textContent = soldeInsuff ? '⚠️ Solde insuffisant' : 'Payer avec Izly';
        elPayBtn.style.background = soldeInsuff ? '#6b7280' : '';
    }

    // Afficher/cacher le bloc "recharge Izly"
    var elInsuffMsg = document.getElementById('insuff-msg');
    if (elInsuffMsg) {
        elInsuffMsg.style.display = soldeInsuff ? '' : 'none';
        if (soldeInsuff) {
            var manque = tot - IZLY_SOLDE;
            var elManque = document.getElementById('insuff-manque');
            if (elManque) elManque.textContent = manque.toFixed(2).replace('.', ',') + ' €';
        }
    }
    if (elCreneauSec)  elCreneauSec.style.display  = hasAny ? '' : 'none';

    // Items normaux
    var htmlNormal = '';
    for (var i = 0; i < window.cartNormal.length; i++) {
        var item = window.cartNormal[i];
        htmlNormal += '<div class="cart-item">' +
            '<span class="cart-item-name">' + escHtml(item.nom) + '</span>' +
            '<span class="cart-item-pts">' + item.points + ' pt' + (item.points !== 1 ? 's' : '') + '</span>' +
            '<button class="remove-btn" data-uid="' + item.uid + '" data-id="' + item.id + '" data-payant="0">✕</button>' +
            '</div>';
    }
    if (elCartItems) elCartItems.innerHTML = htmlNormal;

    // Items suppléments payants
    var htmlSupp = '';
    for (var j = 0; j < window.cartPayant.length; j++) {
        var sItem = window.cartPayant[j];
        htmlSupp += '<div class="cart-item supp-item">' +
            '<span class="cart-item-name">' + escHtml(sItem.nom) + '</span>' +
            '<span class="cart-item-pts">1,00 €</span>' +
            '<button class="remove-btn" data-uid="' + sItem.uid + '" data-id="' + sItem.id + '" data-payant="1">✕</button>' +
            '</div>';
    }
    if (elCartSupp) elCartSupp.innerHTML = htmlSupp;

    // Listeners boutons supprimer
    document.querySelectorAll('.remove-btn').forEach(function(b) {
        b.addEventListener('click', function() {
            var uid    = parseFloat(b.getAttribute('data-uid'));
            var id     = parseInt(b.getAttribute('data-id'));
            var payant = b.getAttribute('data-payant') === '1';

            // Réincrémente le stock
            var card = findCardById(id);
            if (card) incrementStockUI(card, id);

            if (payant) {
                window.cartPayant = window.cartPayant.filter(function(i) { return i.uid !== uid; });
            } else {
                window.cartNormal = window.cartNormal.filter(function(i) { return i.uid !== uid; });
            }
            render();
        });
    });

    // Izly balance
    updateIzlyBalance(tot, hasAny);

    // Barre mobile
    updateMobileBar(tot);
}

// ════════════════════════════════════════════════════════
//  SOLDE IZLY
// ════════════════════════════════════════════════════════
function updateIzlyBalance(tot, hasAny) {
    if (!izlyBlock) return;
    var after  = IZLY_SOLDE - (hasAny ? tot : 0);
    var pct    = Math.max(0, Math.min(100, (after / IZLY_SOLDE) * 100));
    var insuff = after < 0;

    if (elIzlyAfter) elIzlyAfter.textContent = fmt(Math.max(0, after));
    if (elIzlyBar)   elIzlyBar.style.width   = pct + '%';

    if (insuff) {
        izlyBlock.classList.add('insufficient');
        // Message insuffisant
        if (!document.getElementById('izly-warn')) {
            var msg = document.createElement('div');
            msg.id = 'izly-warn';
            msg.className = 'izly-insufficient-msg';
            msg.textContent = '⚠️ Solde insuffisant pour payer';
            izlyBlock.appendChild(msg);
        }
    } else {
        izlyBlock.classList.remove('insufficient');
        var warn = document.getElementById('izly-warn');
        if (warn) warn.remove();
    }
}

// ════════════════════════════════════════════════════════
//  BARRE MOBILE
// ════════════════════════════════════════════════════════
function updateMobileBar(tot) {
    var count = window.cartNormal.length + window.cartPayant.length;
    if (elMobileCartBdg)  elMobileCartBdg.textContent  = count;
    if (elMobilePrise)    elMobilePrise.textContent    = count > 0 ? fmt(tot) : '0,00 €';
}

// ── Ouverture du panel mobile ────────────────────────────
function openMobilePanel() {
    if (elCartBox)       elCartBox.classList.add('panel-open');
    if (elCartPanelOver) elCartPanelOver.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeMobilePanel() {
    if (elCartBox)       elCartBox.classList.remove('panel-open');
    if (elCartPanelOver) elCartPanelOver.classList.remove('open');
    document.body.style.overflow = '';
}

if (elMobileCartBtn)  elMobileCartBtn.addEventListener('click', openMobilePanel);
if (elCartPanelClose) elCartPanelClose.addEventListener('click', closeMobilePanel);
if (elCartPanelOver)  elCartPanelOver.addEventListener('click', closeMobilePanel);

// ════════════════════════════════════════════════════════
//  POPUP PAIEMENT
// ════════════════════════════════════════════════════════
if (elPayBtn) {
    elPayBtn.addEventListener('click', function() {
        closeMobilePanel();

        // Vérif 1 : restaurant ouvert
        if (typeof window.RESTO_OUVERT !== 'undefined' && !window.RESTO_OUVERT) {
            toast('🔴 Le restaurant est fermé. Commandes acceptées de 08h00 à 13h15.', 'warn');
            return;
        }

        // Vérif 2 : créneau obligatoire
        var creneau = elCreneauSel ? elCreneauSel.value : '';
        if (!creneau) {
            var req = document.getElementById('creneau-required');
            if (req) { req.style.display = ''; setTimeout(function(){ req.style.display='none'; }, 3000); }
            if (elCreneauSel) elCreneauSel.focus();
            toast('⚠️ Tu dois choisir un créneau de retrait !', 'warn');
            return;
        }

        // Vérif 3 : créneau non passé
        var CRENEAUX_MINUTES = {
            '11h30':11*60+30,'11h45':11*60+45,'12h00':12*60,'12h15':12*60+15,
            '12h30':12*60+30,'12h45':12*60+45,'13h00':13*60
        };
        var now = new Date();
        var minsNow = now.getHours()*60 + now.getMinutes();
        if (CRENEAUX_MINUTES[creneau] && CRENEAUX_MINUTES[creneau] <= minsNow) {
            var warn = document.getElementById('creneau-warn');
            if (warn) { warn.style.display = ''; setTimeout(function(){ warn.style.display='none'; }, 3000); }
            toast('⚠️ Ce créneau est déjà passé. Choisis un autre créneau.', 'warn');
            return;
        }

        var creneau = elCreneauSel ? elCreneauSel.value : '';
        var html = '';

        if (window.cartNormal.length > 0) {
            html += '<div class="popup-section-title">🍽️ Repas</div>';
            for (var i = 0; i < window.cartNormal.length; i++) {
                var it = window.cartNormal[i];
                html += '<div class="popup-row"><span>' + escHtml(it.nom) + '</span><b>' + it.points + ' pt' + (it.points !== 1 ? 's' : '') + '</b></div>';
            }
            html += '<div class="popup-row"><span>Prix repas</span><b>' + fmt(window.PRIX_REPAS) + '</b></div>';
        }
        if (window.cartPayant.length > 0) {
            html += '<div class="popup-section-title">💳 Suppléments payants</div>';
            for (var j = 0; j < window.cartPayant.length; j++) {
                var sj = window.cartPayant[j];
                html += '<div class="popup-row"><span>' + escHtml(sj.nom) + '</span><b>1,00 €</b></div>';
            }
            html += '<div class="popup-row"><span>Sous-total suppléments</span><b>' + fmt(suppMontant()) + '</b></div>';
        }
        if (elPopupSum)   elPopupSum.innerHTML     = html;
        if (elPopupPrice) elPopupPrice.textContent = fmt(total());
        if (elPopupCren)  elPopupCren.innerHTML    = creneau
            ? '<div class="popup-creneau-val">⏰ Créneau : <strong>' + creneau + '</strong></div>'
            : '<div class="popup-creneau-warn">⚠️ Pense à choisir un créneau !</div>';
        if (elPopup) elPopup.classList.add('active');
    });
}

// ── Annuler popup ────────────────────────────────────────
var btnCancel = document.getElementById('popup-cancel');
if (btnCancel) btnCancel.addEventListener('click', function() { if (elPopup) elPopup.classList.remove('active'); });
if (elPopup)   elPopup.addEventListener('click', function(e)  { if (e.target === elPopup) elPopup.classList.remove('active'); });

// ── Confirmer paiement ───────────────────────────────────
var btnConfirm = document.getElementById('popup-confirm');
if (btnConfirm) {
    btnConfirm.addEventListener('click', function() {
        var creneau = elCreneauSel ? (elCreneauSel.value || 'Non choisi') : 'Non choisi';
        var tot  = total();
        var supp = suppMontant();
        var nbN  = window.cartNormal.length;
        var nbP  = window.cartPayant.length;

        // Préparation de la requête API
        var platIds = [];
        window.cartNormal.forEach(function(p) { platIds.push(p.id); });
        window.cartPayant.forEach(function(p) { platIds.push(p.id); });

        if (elPopup) elPopup.classList.remove('active');

        // Afficher indicateur de chargement si dispo (sinon btn disabled)
        btnConfirm.disabled = true;

        fetch('index.php?page=api_commande', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                creneau: creneau,
                totalPts: ptsTotal(),
                totalPrix: tot,
                platIds: platIds
            })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            btnConfirm.disabled = false;
            
            if (data.success) {
                if (elSuccessDet) {
                    elSuccessDet.innerHTML =
                        '<div class="success-row">🍽️ ' + nbN + ' plat' + (nbN > 1 ? 's' : '') + ' commandé' + (nbN > 1 ? 's' : '') + '</div>' +
                        (nbP > 0 ? '<div class="success-row">➕ ' + nbP + ' supplément' + (nbP > 1 ? 's' : '') + ' (' + fmt(supp) + ')</div>' : '') +
                        '<div class="success-row">💳 Total : <strong>' + fmt(tot) + '</strong></div>' +
                        '<div class="success-row">⏰ Créneau : <strong>' + creneau + '</strong></div>';
                }
                if (elSuccess) elSuccess.classList.add('active');

                // Déduit le total du vrai Solde Izly simulé
                IZLY_SOLDE = typeof data.newBalance !== 'undefined' ? data.newBalance : Math.max(0, IZLY_SOLDE - tot);
                if (izlyBlock) izlyBlock.setAttribute('data-solde', IZLY_SOLDE);
                if (elIzlyAmount) elIzlyAmount.textContent = fmt(IZLY_SOLDE);
                // Met à jour le solde dans la navbar
                var navSolde = document.getElementById('nav-izly-solde');
                if (navSolde) navSolde.textContent = parseFloat(IZLY_SOLDE).toFixed(2).replace('.', ',');

                window.cartNormal = [];
                window.cartPayant = [];
                render();
            } else {
                toast('❌ Erreur : ' + (data.error || 'Erreur inconnue'), 'warn');
            }
        })
        .catch(function(err) {
            btnConfirm.disabled = false;
            toast('❌ Erreur réseau', 'warn');
            console.error(err);
        });
    });
}

// ── Fermer popup succès ──────────────────────────────────
var btnSuccessClose = document.getElementById('success-close');
if (btnSuccessClose) btnSuccessClose.addEventListener('click', function() { if (elSuccess) elSuccess.classList.remove('active'); });
if (elSuccess) elSuccess.addEventListener('click', function(e) { if (e.target === elSuccess) elSuccess.classList.remove('active'); });

// ════════════════════════════════════════════════════════
//  TOAST
// ════════════════════════════════════════════════════════
function toast(msg, type) {
    var el = document.createElement('div');
    el.className = 'toast' + (type === 'warn' ? ' toast-warn' : '');
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(function() { el.classList.add('show'); }, 10);
    setTimeout(function() {
        el.classList.remove('show');
        setTimeout(function() { el.remove(); }, 300);
    }, 2600);
}

// ════════════════════════════════════════════════════════
//  UTILITAIRES
// ════════════════════════════════════════════════════════
function fmt(n) {
    return parseFloat(n).toFixed(2).replace('.', ',') + ' €';
}

function escHtml(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

// ── Recherche (Enter = submit) ───────────────────────────
var searchInput = document.getElementById('search-input');
if (searchInput) {
    searchInput.addEventListener('keydown', function(e) {
        var form = document.getElementById('filter-form');
        if (e.key === 'Enter' && form) form.submit();
    });
}

// ── Initialisation ───────────────────────────────────────
render();
