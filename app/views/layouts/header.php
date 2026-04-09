<?php $currentPage = $_GET['page'] ?? 'home'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CROUS Versailles</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
    <!-- Init thème AVANT rendu pour éviter le flash blanc -->
    <script>
        (function(){
            var t = localStorage.getItem('crous-theme');
            if (t === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>
<body>
<header class="site-header">
    <nav class="navbar">
        <a href="index.php?page=home" class="logo">
            <img src="public/images/logo-crous.png" alt="Logo" class="nav-logo">
            <span>CROUS Versailles</span>
        </a>
        <?php if (isset($_SESSION['user'])): ?>
            <ul class="nav-links">
                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                    <li><a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="index.php?page=home">Accueil</a></li>
                    <li><a class="<?= $currentPage === 'admin_plats' ? 'active' : '' ?>" href="index.php?page=admin_plats">Gérer le Menu</a></li>
                    <li><a class="<?= $currentPage === 'admin_commandes' ? 'active' : '' ?>" href="index.php?page=admin_commandes">Commandes reçues</a></li>
                    <li><a class="<?= $currentPage === 'admin_stats' ? 'active' : '' ?>" href="index.php?page=admin_stats">Statistiques</a></li>
                    <li><a class="<?= $currentPage === 'admin_forum' ? 'active' : '' ?>" href="index.php?page=admin_forum">Forum</a></li>
                    <li><a class="<?= $currentPage === 'admin_faq' ? 'active' : '' ?>" href="index.php?page=admin_faq">FAQ</a></li>
                    <li><a class="<?= $currentPage === 'admin_reclamations' ? 'active' : '' ?>" href="index.php?page=admin_reclamations">Réclamations</a></li>
                    <li><a class="<?= $currentPage === 'admin_avis' ? 'active' : '' ?>" href="index.php?page=admin_avis">Avis</a></li>
                <?php else: ?>
                    <li><a class="<?= $currentPage === 'home' ? 'active' : '' ?>" href="index.php?page=home">Accueil</a></li>
                    <li><a class="<?= $currentPage === 'menu' ? 'active' : '' ?>" href="index.php?page=menu">Menu du jour</a></li>
                    <li><a class="<?= $currentPage === 'commande' ? 'active' : '' ?>" href="index.php?page=commande">Mes commandes</a></li>
                    <li><a class="<?= $currentPage === 'reclamation' ? 'active' : '' ?>" href="index.php?page=reclamation">Réclamation</a></li>
                    <li><a class="<?= $currentPage === 'avis' ? 'active' : '' ?>" href="index.php?page=avis">Avis</a></li>
                    <li><a class="<?= $currentPage === 'forum' ? 'active' : '' ?>" href="index.php?page=forum">Forum</a></li>
                    <li><a class="<?= $currentPage === 'faq' ? 'active' : '' ?>" href="index.php?page=faq">FAQ</a></li>
                    <li><a class="<?= $currentPage === 'mon_compte' ? 'active' : '' ?>" href="index.php?page=mon_compte">Mon compte</a></li>
                <?php endif; ?>
            </ul>
            <div class="user-actions">
                <button id="theme-toggle" class="theme-toggle" title="Mode sombre" aria-label="Mode sombre">🌙</button>
                
                <?php if ($_SESSION['user']['role'] === 'etudiant'): ?>
                    <div class="notif-wrapper">
                        <button id="notif-btn" class="notif-btn" title="Notifications">🔔</button>
                        <span id="notif-badge" class="notif-badge">0</span>
                        <div id="notif-dropdown" class="notif-dropdown">
                            <div class="notif-header">🔔 Mes Notifications</div>
                            <div id="notif-list" class="notif-list">
                                <div class="notif-empty">Aucune nouvelle notification</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($_SESSION['user']['role'] === 'etudiant'): ?>
                <div class="izly-nav-badge">
                    💳 <span id="nav-izly-solde"><?= number_format((float)($_SESSION['user']['izly_balance'] ?? 0), 2, ',', ' ') ?></span> €
                </div>
                <?php endif; ?>
                <span class="user-badge"><?= htmlspecialchars($_SESSION['user']['role']) ?></span>
                <?php if (!empty($_SESSION['user']['boursier'])): ?>
                    <span class="user-badge" style="background:#16a34a;">Tarif Boursier 1€</span>
                <?php endif; ?>
                <a class="logout-link" href="index.php?page=logout">Déconnexion</a>
            </div>
        <?php endif; ?>
    </nav>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const notifBtn = document.getElementById('notif-btn');
    const notifBadge = document.getElementById('notif-badge');
    const notifDropdown = document.getElementById('notif-dropdown');
    const notifList = document.getElementById('notif-list');

    if (!notifBtn) return;

    function checkNotifications() {
        fetch('index.php?page=api_notifications')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.unreadCount > 0) {
                    notifBadge.innerText = data.unreadCount;
                    notifBadge.classList.add('show');
                    
                    let html = '';
                    data.notifications.forEach(n => {
                        let msg = `Votre commande #${n.id} est maintenant <b>${n.statut}</b>.`;
                        if (n.statut === 'prete') msg = `🍱 <b>Votre commande #${n.id} est prête !</b> Vous pouvez venir la récupérer.`;
                        if (n.statut === 'validee') msg = `✅ Votre commande #${n.id} a été validée par le CROUS.`;
                        if (n.statut === 'annulee') msg = `❌ Votre commande #${n.id} a été annulée.`;

                        html += `<div class="notif-item unread">${msg}</div>`;
                    });
                    notifList.innerHTML = html;
                } else {
                    notifBadge.classList.remove('show');
                    notifList.innerHTML = '<div class="notif-empty">Aucune nouvelle notification</div>';
                }
            })
            .catch(err => console.error('Erreur notifications:', err));
    }

    notifBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        notifDropdown.classList.toggle('show');
        
        if (notifDropdown.classList.contains('show') && notifBadge.classList.contains('show')) {
            // Mark as read
            fetch('index.php?page=api_notifications_read')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        setTimeout(() => {
                            notifBadge.classList.remove('show');
                            document.querySelectorAll('.notif-item').forEach(i => i.classList.remove('unread'));
                        }, 1000);
                    }
                });
        }
    });

    document.addEventListener('click', () => {
        if (notifDropdown) notifDropdown.classList.remove('show');
    });

    // Polling toutes les 15 secondes
    checkNotifications();
    setInterval(checkNotifications, 15000);
});
</script>
