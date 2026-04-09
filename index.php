<?php
session_start();

require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/HomeController.php';
require_once __DIR__ . '/app/controllers/MenuController.php';
require_once __DIR__ . '/app/controllers/ForumController.php';
require_once __DIR__ . '/app/controllers/FAQController.php';
require_once __DIR__ . '/app/controllers/AdminForumController.php';
require_once __DIR__ . '/app/controllers/AdminFAQController.php';

$page = $_GET['page'] ?? 'login';
$action = $_GET['action'] ?? 'index';

// ── Middleware Sécurité & Rôles ──────────────────────────────────
$publicPages = ['login', 'register', 'forgot_password', 'reset_password', 'confirm_email', 'captcha'];
$etudiantPages = ['home', 'menu', 'commande', 'api_commande', 'api_notifications', 'api_notifications_read', 'api_annuler', 'api_sync_izly', 'api_recuperer', 'logout', 'reclamation', 'avis', 'api_avis_delete', 'forum', 'api_forum_store', 'api_forum_react', 'faq', 'mon_compte'];
$adminPages = ['home', 'admin', 'admin_commandes', 'admin_plats', 'admin_stats', 'admin_users', 'api_admin_kpis', 'api_recuperer', 'logout', 'admin_forum', 'admin_faq', 'faq', 'admin_reclamations', 'admin_avis']; // Ajoute tes futures pages admin ici

$isLoggedIn = isset($_SESSION['user']);
$userRole = $isLoggedIn ? $_SESSION['user']['role'] : null;

// 1. Utilisateur non connecté essayant d'accéder à une page privée
if (!$isLoggedIn && !in_array($page, $publicPages)) {
    header('Location: index.php?page=login');
    exit;
}

// 2. Utilisateur connecté essayant d'accéder à "login" -> rediriger vers home
if ($isLoggedIn && $page === 'login' && $action !== 'logout') {
    header('Location: index.php?page=home');
    exit;
}

// 3. Restriction d'accès selon le rôle (étudiant vs admin)
if ($isLoggedIn) {
    if ($userRole === 'etudiant' && !in_array($page, $etudiantPages)) {
        http_response_code(403);
        die("<h1 style='font-family:sans-serif; text-align:center; padding:50px; color:#d32f2f;'>Accès refusé</h1><p style='text-align:center;font-family:sans-serif;'>L'interface Administrateur est interdite aux étudiants. <a href='index.php?page=home'>Retour à l'accueil</a></p>");
    }
    
    if ($userRole === 'admin' && !in_array($page, $adminPages)) {
        http_response_code(403);
        die("<h1 style='font-family:sans-serif; text-align:center; padding:50px; color:#d32f2f;'>Accès refusé</h1><p style='text-align:center;font-family:sans-serif;'>Cette page est réservée aux étudiants. <a href='index.php?page=home'>Retour au tableau de bord Admin</a></p>");
    }
}
// ──────────────────────────────────────────────────────────────────

switch ($page) {
    case 'login':
        $controller = new AuthController();
        if ($action === 'login') {
            $controller->login();
        } else {
            $controller->index();
        }
        break;

    case 'logout':
        $controller = new AuthController();
        $controller->logout();
        break;


    case 'register':
        $controller = new AuthController();
        if ($action === 'register') {
            $controller->register();
        } else {
            $controller->showRegister();
        }
        break;

    case 'forgot_password':
        $controller = new AuthController();
        if ($action === 'send') {
            $controller->forgotPassword();
        } else {
            $controller->showForgotPassword();
        }
        break;

    case 'reset_password':
        $controller = new AuthController();
        if ($action === 'reset') {
            $controller->resetPassword();
        } else {
            $controller->showResetPassword();
        }
        break;

    case 'confirm_email':
        $controller = new AuthController();
        $controller->confirmEmail();
        break;

    case 'captcha':
        $controller = new AuthController();
        $controller->generateCaptcha();
        break;

    case 'home':
        $controller = new HomeController();
        $controller->index();
        break;

    case 'menu':
        $controller = new MenuController();
        $controller->index();
        break;

    case 'commande':
        require_once __DIR__ . '/app/controllers/CommandeController.php';
        $controller = new CommandeController();
        $controller->index();
        break;

    case 'api_commande':
        require_once __DIR__ . '/app/controllers/CommandeController.php';
        $controller = new CommandeController();
        $controller->store();
        break;

    case 'api_notifications':
        require_once __DIR__ . '/app/controllers/CommandeController.php';
        $controller = new CommandeController();
        $controller->notifications();
        break;

    case 'api_annuler':
        require_once __DIR__ . '/app/controllers/CommandeController.php';
        $controller = new CommandeController();
        $controller->annuler();
        break;

    case 'api_notifications_read':
        require_once __DIR__ . '/app/controllers/CommandeController.php';
        $controller = new CommandeController();
        $controller->markNotificationsRead();
        break;
        
    case 'admin':
    case 'admin_commandes':
    case 'admin_plats':
    case 'admin_stats':
        require_once __DIR__ . '/app/controllers/AdminController.php';
        $controller = new AdminController();
        if ($page === 'admin_plats') {
             $action === 'store' ? $controller->storePlat() : ($action === 'update' ? $controller->updatePlat() : ($action === 'delete' ? $controller->deletePlat() : $controller->plats()));
        } elseif ($page === 'admin_commandes') {
             $action === 'update_statut' ? $controller->updateStatutCommande() : $controller->commandes();
        } elseif ($page === 'api_admin_kpis') {
             $controller->kpis();
        } elseif ($page === 'admin_stats') {
             $controller->stats();
        } else {
             $controller->index();
        }
        break;

    case 'api_sync_izly':
        require_once __DIR__ . '/app/controllers/MonCompteController.php';
        $controller = new MonCompteController();
        $controller->syncIzly();
        break;

    case 'api_admin_kpis':
        require_once __DIR__ . '/app/controllers/AdminController.php';
        $controller = new AdminController();
        $controller->kpis();
        break;

    case 'api_recuperer':
        require_once __DIR__ . '/app/controllers/CommandeController.php';
        $controller = new CommandeController();
        $controller->recuperer();
        break;

    case 'mon_compte':
        require_once __DIR__ . '/app/controllers/MonCompteController.php';
        $controller = new MonCompteController();
        if ($action === 'update') $controller->update(); else $controller->index();
        break;

    case 'admin_reclamations':
        require_once __DIR__ . '/app/controllers/AdminController.php';
        $controller = new AdminController();
        if ($action === 'update_statut') $controller->updateStatutReclamation();
        elseif ($action === 'delete')    $controller->deleteReclamation();
        else                             $controller->reclamations();
        break;

    case 'admin_avis':
        require_once __DIR__ . '/app/controllers/AdminController.php';
        $controller = new AdminController();
        if ($action === 'delete') $controller->deleteAvis();
        else                      $controller->avis();
        break;

    case 'admin_users':
        require_once __DIR__ . '/app/controllers/AdminUsersController.php';
        $controller = new AdminUsersController();
        if ($action === 'export_pdf') {
            $controller->exportPdf();
        } else {
            $controller->index();
        }
        break;

    case 'forum':
        $controller = new ForumController();
        $controller->index();
        break;

    case 'api_forum_store':
        $controller = new ForumController();
        $controller->store();
        break;

    case 'api_forum_react':
        $controller = new ForumController();
        $controller->react();
        break;

    case 'faq':
        $controller = new FAQController();
        $controller->index();
        break;

    case 'admin_forum':
        $controller = new AdminForumController();
        if ($action === 'toggle_signal') {
            $controller->toggleSignalement();
        } elseif ($action === 'delete') {
            $controller->delete();
        } else {
            $controller->index();
        }
        break;

    case 'admin_faq':
        $controller = new AdminFAQController();
        if ($action === 'store') {
            $controller->store();
        } elseif ($action === 'update') {
            $controller->update();
        } elseif ($action === 'delete') {
            $controller->delete();
        } else {
            $controller->index();
        }
        break;

    case 'avis':
        require_once __DIR__ . '/app/controllers/AvisController.php';
        $controller = new AvisController();
        if ($action === 'store')  $controller->store();
        elseif ($action === 'delete') $controller->delete();
        else  $controller->index();
        break;

    case 'reclamation':
        require_once __DIR__ . '/app/controllers/ReclamationController.php';
        $controller = new ReclamationController();
        if ($action === 'store') {
            $controller->store();
        } else {
            $controller->index();
        }
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable.';
        break;
}
