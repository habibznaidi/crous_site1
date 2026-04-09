<?php
require_once "app/models/User.php";
require_once "app/models/Commande.php";

class MonCompteController {

    public function index(): void {
        if (!isset($_SESSION['user'])) { header('Location: index.php?page=login'); exit; }

        require_once "config/database.php";
        $pdo       = (new Database())->getConnection();
        $userModel = new User();
        $user      = $userModel->getById((int)$_SESSION['user']['id']);

        $commandeModel = new Commande($pdo);
        $statsUser     = $commandeModel->getStatsUser((int)$_SESSION['user']['id']);

        $success = $_GET['updated'] ?? false;
        require_once "app/views/mon_compte/index.php";
    }

    public function update(): void {
        if (!isset($_SESSION['user'])) { header('Location: index.php?page=login'); exit; }

        $nom    = trim($_POST['nom']    ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email  = trim($_POST['email']  ?? '');

        if ($nom && $prenom && $email) {
            $userModel = new User();
            $userModel->updateProfil((int)$_SESSION['user']['id'], $nom, $prenom, $email);
            $_SESSION['user']['nom']    = $nom;
            $_SESSION['user']['prenom'] = $prenom;
            $_SESSION['user']['email']  = $email;
        }
        header('Location: index.php?page=mon_compte&updated=1');
        exit;
    }

    /**
     * Simule une synchronisation du solde Izly.
     * Dans un vrai système : appel à l'API Izly avec token étudiant.
     * Ici : on ajoute un montant simulé aléatoire entre 5€ et 20€
     * uniquement si le solde est bas (< 5€), sinon on retourne le solde actuel.
     */
    public function syncIzly(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user'])) {
            echo json_encode(['success' => false, 'error' => 'Non authentifié']);
            exit;
        }

        $userModel  = new User();
        $userId     = (int)$_SESSION['user']['id'];
        $soldActuel = $userModel->getIzlyBalance($userId);

        // Simulation : si l'étudiant a rechargé sur izly.fr,
        // on simule que le nouveau solde est entre 15€ et 30€
        // (dans la réalité ce serait récupéré via l'API Izly)
        if ($soldActuel < 5.00) {
            // Simule une recharge — montant aléatoire entre 15 et 30€
            $nouveauSolde = round(mt_rand(1500, 3000) / 100, 2);
        } else {
            // Solde déjà suffisant, pas de changement
            $nouveauSolde = $soldActuel;
        }

        $userModel->updateIzlyBalance($userId, $nouveauSolde);
        $_SESSION['user']['izly_balance'] = $nouveauSolde;

        echo json_encode([
            'success'      => true,
            'ancienSolde'  => $soldActuel,
            'nouveauSolde' => $nouveauSolde,
            'recharge'     => ($nouveauSolde > $soldActuel),
            'montantRecharge' => round($nouveauSolde - $soldActuel, 2)
        ]);
    }
}
