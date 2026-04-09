<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="container" style="padding-top:40px; min-height:calc(100vh - 150px);">

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; flex-wrap:wrap; gap:16px;">
        <h1 style="font-size:2.2rem; display:flex; align-items:center; gap:15px;">
            <span style="font-size:2.5rem;">📦</span> Mes commandes
        </h1>
        <a href="index.php?page=menu" class="primary-btn">🍽️ Commander un repas</a>
    </div>

    <!-- Stats rapides -->
    <div class="cmd-stats-bar">
        <div class="cmd-stat">
            <span class="cmd-stat-val"><?= (int)($statsUser['repas_ce_mois'] ?? 0) ?></span>
            <span class="cmd-stat-label">Repas ce mois</span>
        </div>
        <div class="cmd-stat">
            <span class="cmd-stat-val"><?= number_format((float)($statsUser['total_depense'] ?? 0),2,',',' ') ?> €</span>
            <span class="cmd-stat-label">Total dépensé</span>
        </div>
        <div class="cmd-stat">
            <span class="cmd-stat-val"><?= (int)($statsUser['total_commandes'] ?? 0) ?></span>
            <span class="cmd-stat-label">Commandes totales</span>
        </div>
        <?php if ($statsUser['plat_favori']): ?>
        <div class="cmd-stat">
            <span class="cmd-stat-val" style="font-size:0.95rem;"><?= htmlspecialchars($statsUser['plat_favori']) ?></span>
            <span class="cmd-stat-label">Plat favori</span>
        </div>
        <?php endif; ?>
    </div>

    <?php
    $enCours    = array_filter($commandes, fn($c) => in_array($c['statut'], ['en_attente','validee','prete']));
    $historique = array_filter($commandes, fn($c) => !in_array($c['statut'], ['en_attente','validee','prete']));
    ?>

    <!-- ══ EN COURS ══ -->
    <section style="margin-bottom:50px;">
        <h2 class="section-title">Commandes en cours</h2>
        <?php if (empty($enCours)): ?>
            <div class="empty-state-box">
                <span style="font-size:2.5rem;">🍽️</span>
                <p>Aucune commande en cours.</p>
                <a href="index.php?page=menu" class="primary-btn" style="margin-top:12px;">Commander maintenant</a>
            </div>
        <?php else: ?>
        <div style="display:grid; gap:20px;">
        <?php foreach ($enCours as $cmd): ?>
            <div class="commande-card active-cmd" id="cmd-<?= $cmd['id'] ?>">
                <div class="cmd-header">
                    <div>
                        <?php 
                        $timeStart = str_replace('h', ':', $cmd['creneau']);
                        $timeEnd   = date('H:i', strtotime($timeStart) + 900);
                        ?>
                        <div class="cmd-num">Commande #<?= str_pad($cmd['id'],5,'0',STR_PAD_LEFT) ?></div>
                        <div class="cmd-creneau">Retrait prévu : <strong style="color:var(--primary);"><?= $timeStart ?> — <?= $timeEnd ?></strong></div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <div class="status-badge status-<?= $cmd['statut'] ?>">
                            <?php
                            $labels = [
                                'en_attente' => '⏳ En préparation',
                                'validee'    => '✅ Commande validée',
                                'prete'      => '🛍️ PRÊTE AU RETRAIT',
                                'perdu'      => '⏰ Non récupérée'
                            ];
                            echo $labels[$cmd['statut']] ?? $cmd['statut'];
                            ?>
                        </div>

                        <?php if ($cmd['statut'] === 'en_attente'): ?>
                            <button class="btn-annuler" data-id="<?= $cmd['id'] ?>" data-prix="<?= $cmd['total_prix'] ?>">✕ Annuler</button>
                        <?php endif; ?>

                        <?php if ($cmd['statut'] === 'prete'): ?>
                            <button class="btn-recuperer primary-btn" data-id="<?= $cmd['id'] ?>"
                                style="background:#16a34a; font-size:13px; padding:10px 16px; border:2px solid #fff; box-shadow:0 0 15px rgba(22,163,74,0.4);">
                                🍱 CONFIRMER LA RÉCEPTION
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($cmd['statut'] === 'prete'): ?>
                <div class="prete-alert" style="background:#f0fdf4; border-left:5px solid #16a34a; padding:15px; margin:15px; border-radius:10px;">
                    🛍️ <strong>Ton repas est chaud et t'attend !</strong><br>
                    Rends-toi au comptoir avant <strong><?= $timeEnd ?></strong> (fin de ton créneau).<br>
                    <span style="font-size:0.9em; color:#15803d;">Une fois ton plateau en main, clique sur le bouton vert ci-dessus.</span>
                </div>
                <?php endif; ?>

                <div class="cmd-body">
                    <div class="cmd-plats">
                        <h4 class="cmd-plats-title">Contenu du repas</h4>
                        <ul class="cmd-plats-list">
                            <?php foreach ($cmd['plats'] as $plat): ?>
                            <li>
                                <span><?= htmlspecialchars($plat['nom']) ?></span>
                                <?php if ((float)$plat['prix_supp']>0): ?>
                                    <span class="plat-pts supp">+1,00 €</span>
                                <?php else: ?>
                                    <span class="plat-pts"><?= $plat['points'] ?> pts</span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="cmd-total">
                            <span>Total payé</span>
                            <strong><?= number_format($cmd['total_prix'],2,',',' ') ?> €</strong>
                        </div>
                    </div>
                    <div class="cmd-qr">
                        <div class="qr-label">CODE DE RETRAIT</div>
                        <div class="qr-visual">
                            <?php for($i=0;$i<25;$i++): ?>
                                <div style="background:<?= (crc32($cmd['id'].$i)%2==0)?'#111827':'transparent' ?>;"></div>
                            <?php endfor; ?>
                        </div>
                        <div class="qr-code"><?= strtoupper(substr(md5($cmd['id']),0,6)) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- ══ HISTORIQUE ══ -->
    <section>
        <h2 class="section-title">Historique des commandes</h2>
        <?php if (empty($historique)): ?>
            <div class="empty-state-box"><span style="font-size:2rem;">📋</span><p>Aucune commande passée.</p></div>
        <?php else: ?>
        <div class="historique-list">
        <?php foreach ($historique as $cmd): ?>
            <div class="historique-item" onclick="toggleDetail(<?= $cmd['id'] ?>)">
                <div class="historique-left">
                    <?php 
                    $hStart = str_replace('h', ':', $cmd['creneau']);
                    $hEnd   = date('H:i', strtotime($hStart) + 900);
                    ?>
                    <span class="historique-date"><?= date('d/m/Y', strtotime($cmd['created_at'])) ?></span>
                    <span class="historique-info"><?= count($cmd['plats']) ?> article<?= count($cmd['plats'])>1?'s':'' ?> — <?= number_format($cmd['total_prix'],2,',',' ') ?> €</span>
                    <span class="historique-creneau">⏰ <?= $hStart ?> - <?= $hEnd ?></span>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <?php if ($cmd['statut']==='recuperee'): ?>
                        <span class="badge-ok">✔ Récupérée</span>
                    <?php elseif ($cmd['statut']==='perdu'): ?>
                        <span class="badge-perdu">⏰ Non récupérée</span>
                    <?php else: ?>
                        <span class="badge-ko">✖ Annulée</span>
                    <?php endif; ?>
                    <span class="toggle-icon" id="toggle-<?= $cmd['id'] ?>">▼</span>
                </div>
            </div>
            <div class="historique-detail" id="detail-<?= $cmd['id'] ?>" style="display:none;">
                <?php foreach ($cmd['plats'] as $plat): ?>
                    <div class="hist-plat-row">
                        <span><?= htmlspecialchars($plat['nom']) ?></span>
                        <?php if ((float)$plat['prix_supp']>0): ?><span>+1,00 €</span>
                        <?php else: ?><span><?= $plat['points'] ?> pts</span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="hist-plat-row" style="border-top:1px solid var(--border);margin-top:6px;padding-top:8px;font-weight:700;">
                    <span>Total</span><span><?= number_format($cmd['total_prix'],2,',',' ') ?> €</span>
                </div>
                <?php if ($cmd['statut']==='perdu'): ?>
                <div style="margin-top:8px; padding:8px 10px; background:#fee2e2; border-radius:8px; font-size:13px; color:#b91c1c;">
                    ⚠️ Cette commande n'a pas été récupérée dans les temps. Aucun remboursement.
                </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</main>

<!-- Popup annulation -->
<div class="popup-overlay" id="popup-annulation">
    <div class="popup-card" style="max-width:380px; text-align:center;">
        <div style="font-size:2.5rem; margin-bottom:10px;">⚠️</div>
        <h2 style="margin-bottom:8px;">Annuler la commande ?</h2>
        <p style="color:var(--muted); margin-bottom:20px; font-size:14px;">
            Tu seras remboursé <strong id="annul-prix"></strong> sur ton solde Izly.
        </p>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <button class="secondary-btn" id="annul-cancel">Garder</button>
            <button class="primary-btn" id="annul-confirm" style="background:#b91c1c;">Oui, annuler</button>
        </div>
    </div>
</div>

<script>
function toggleDetail(id) {
    var el  = document.getElementById('detail-' + id);
    var ico = document.getElementById('toggle-' + id);
    if (!el) return;
    var open = el.style.display !== 'none';
    el.style.display = open ? 'none' : 'block';
    if (ico) ico.textContent = open ? '▼' : '▲';
}

// ── Annulation ────────────────────────────────────────────
var popupAnnul   = document.getElementById('popup-annulation');
var annulPrix    = document.getElementById('annul-prix');
var annulCancel  = document.getElementById('annul-cancel');
var annulConfirm = document.getElementById('annul-confirm');
var currentCmdId = null;

document.querySelectorAll('.btn-annuler').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        currentCmdId = parseInt(btn.getAttribute('data-id'));
        annulPrix.textContent = parseFloat(btn.getAttribute('data-prix')).toFixed(2).replace('.',',') + ' €';
        popupAnnul.classList.add('active');
    });
});
if (annulCancel) annulCancel.addEventListener('click', function() { popupAnnul.classList.remove('active'); });
popupAnnul.addEventListener('click', function(e) { if (e.target===popupAnnul) popupAnnul.classList.remove('active'); });

if (annulConfirm) {
    annulConfirm.addEventListener('click', function() {
        if (!currentCmdId) return;
        annulConfirm.disabled = true;
        fetch('index.php?page=api_annuler', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({commande_id: currentCmdId})
        })
        .then(function(r){ return r.json(); })
        .then(function(data) {
            popupAnnul.classList.remove('active');
            annulConfirm.disabled = false;
            if (data.success) {
                var card = document.getElementById('cmd-' + currentCmdId);
                if (card) { card.style.opacity='0'; card.style.transition='opacity 0.4s'; setTimeout(function(){ card.remove(); },400); }
                showToast('✅ Commande annulée. Remboursement : ' + parseFloat(data.remboursement).toFixed(2).replace('.',',') + ' €');
            } else {
                showToast('❌ ' + (data.error || 'Erreur'), 'warn');
            }
        });
    });
}

// ── Bouton "J'ai récupéré mon repas" ─────────────────────
document.querySelectorAll('.btn-recuperer').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var cmdId = parseInt(btn.getAttribute('data-id'));
        btn.disabled = true;
        btn.textContent = '⏳ En cours...';

        fetch('index.php?page=api_recuperer', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify({commande_id: cmdId})
        })
        .then(function(r){ return r.json(); })
        .then(function(data) {
            if (data.success) {
                // Met à jour le badge statut
                var card = document.getElementById('cmd-' + cmdId);
                if (card) {
                    var badge = card.querySelector('.status-badge');
                    if (badge) { badge.textContent = '✔ Récupérée'; badge.className = 'status-badge badge-ok'; }
                    btn.remove();
                    var alertEl = card.querySelector('.prete-alert');
                    if (alertEl) alertEl.remove();
                }
                showToast('✅ Commande validée ! Bon appétit 🍽️');
                // Recharge la page après 2s pour mettre à jour l'historique
                setTimeout(function(){ location.reload(); }, 2000);
            } else {
                btn.disabled = false;
                btn.textContent = '✅ J\'ai récupéré mon repas';
                showToast('❌ ' + (data.error || 'Erreur'), 'warn');
            }
        });
    });
});

// ── Vérification créneaux dépassés (commandes perdues) ────
// Polling toutes les 60s pour vérifier si un créneau est passé
function checkCreneauxDepasses() {
    var now = new Date();
    var minsNow = now.getHours()*60 + now.getMinutes();
    var CRENEAUX = {'11h30':11*60+30,'11h45':11*60+45,'12h00':12*60,'12h15':12*60+15,'12h30':12*60+30,'12h45':12*60+45,'13h00':13*60};

    document.querySelectorAll('.commande-card.active-cmd').forEach(function(card) {
        var creneauText = card.querySelector('.cmd-creneau strong');
        if (!creneauText) return;
        var heure = creneauText.textContent; // ex: "12:00"
        var parts = heure.split(':');
        var cmdMins = parseInt(parts[0])*60 + parseInt(parts[1]);
        // +15min pour la durée du créneau
        if (minsNow > cmdMins + 15) {
            location.reload(); // Recharge pour afficher le nouveau statut
        }
    });
}
setInterval(checkCreneauxDepasses, 30000);

function showToast(msg, type) {
    var el = document.createElement('div');
    el.className = 'toast' + (type==='warn' ? ' toast-warn' : '');
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(function(){ el.classList.add('show'); }, 10);
    setTimeout(function(){ el.classList.remove('show'); setTimeout(function(){ el.remove(); }, 300); }, 3000);
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
