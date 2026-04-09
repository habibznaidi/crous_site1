<?php
require_once "app/models/Commande.php";
require_once "app/models/Menu.php";

class CommandeController {

    public function index(): void {
        if (!isset($_SESSION['user'])) { header('Location: index.php?page=login'); exit; }

        require_once "config/database.php";
        $pdo  = (new Database())->getConnection();
        $model = new Commande($pdo);
        $userId = (int)$_SESSION['user']['id'];

        $commandesRaw = $model->getUserCommandes($userId);
        $commandes = [];
        foreach ($commandesRaw as $cmd) {
            $cmd['plats'] = $model->getPlatsForCommande((int)$cmd['id']);
            $commandes[] = $cmd;
        }

        // Marque automatiquement comme "perdu" les commandes 'prete' dont le créneau est dépassé
        $this->marquerCommandesPerdues($pdo);

        // Stats perso
        $statsUser = $model->getStatsUser($userId);

        require_once "app/views/commande/index.php";
    }

    public function store(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user'])) { echo json_encode(['success'=>false,'error'=>'Non authentifié']); exit; }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) { echo json_encode(['success'=>false,'error'=>'Données invalides']); exit; }

        $creneau = $input['creneau'] ?? '00:00:00';
        $platIds = $input['platIds'] ?? [];
        if (empty($platIds)) { echo json_encode(['success'=>false,'error'=>'Panier vide']); exit; }

        require_once "config/database.php";
        $pdo   = (new Database())->getConnection();
        $model = new Commande($pdo);
        $userId = (int)$_SESSION['user']['id'];

        $plats          = $model->getPlatsByIds($platIds);
        $requestedCount = array_count_values($platIds);
        $totalPts       = 0;
        $totalSuppPrix  = 0.0;

        foreach ($plats as $plat) {
            $qty = $requestedCount[$plat['id']] ?? 0;
            if ($plat['stock'] < $qty) {
                echo json_encode(['success'=>false,'error'=>"'{$plat['nom']}' est épuisé ou stock insuffisant."]);
                exit;
            }
            if ((float)$plat['prix_supp'] > 0) {
                $totalSuppPrix += (float)$plat['prix_supp'] * $qty;
            } else {
                $totalPts += (int)$plat['points'] * $qty;
            }
        }

        if ($totalPts > 6) {
            echo json_encode(['success'=>false,'error'=>"Limite de 6 points dépassée ($totalPts pts)."]);
            exit;
        }

        require_once "app/models/User.php";
        $userModel   = new User();
        $izlyBalance = $userModel->getIzlyBalance($userId);
        $basePrice   = !empty($_SESSION['user']['boursier']) ? 1.00 : 3.30;
        $finalPrice  = ($totalPts > 0 ? $basePrice : 0) + $totalSuppPrix;

        if ($izlyBalance < $finalPrice) {
            echo json_encode(['success'=>false,'error'=>"Solde Izly insuffisant. (Solde: {$izlyBalance}€, Total: {$finalPrice}€)"]);
            exit;
        }

        $menuModel  = new Menu($pdo);
        $menuDuJour = $menuModel->getMenuDuJour();
        $menuId     = $menuDuJour ? (int)$menuDuJour['id'] : 1;

        $success = $model->createCommande($userId, $menuId, $totalPts, $finalPrice, $creneau, $platIds);

        if ($success) {
            $newBalance = $izlyBalance - $finalPrice;
            $userModel->updateIzlyBalance($userId, $newBalance);
            $_SESSION['user']['izly_balance'] = $newBalance;
            echo json_encode(['success'=>true,'newBalance'=>$newBalance]);
        } else {
            echo json_encode(['success'=>false,'error'=>'Erreur lors de la création de la commande']);
        }
    }

    public function annuler(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user'])) { echo json_encode(['success'=>false,'error'=>'Non authentifié']); exit; }

        $input = json_decode(file_get_contents('php://input'), true);
        $commandeId = (int)($input['commande_id'] ?? 0);
        if (!$commandeId) { echo json_encode(['success'=>false,'error'=>'ID invalide']); exit; }

        require_once "config/database.php";
        $pdo    = (new Database())->getConnection();
        $model  = new Commande($pdo);
        $userId = (int)$_SESSION['user']['id'];

        // Récupère le prix avant annulation pour rembourser
        $stmt = $pdo->prepare("SELECT total_prix FROM commandes WHERE id=:id AND user_id=:uid AND statut='en_attente'");
        $stmt->execute([':id'=>$commandeId,':uid'=>$userId]);
        $cmd = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cmd) { echo json_encode(['success'=>false,'error'=>'Commande introuvable ou déjà traitée']); exit; }

        $success = $model->annulerCommande($commandeId, $userId);

        if ($success) {
            // Remboursement Izly
            require_once "app/models/User.php";
            $userModel  = new User();
            $newBalance = $userModel->getIzlyBalance($userId) + (float)$cmd['total_prix'];
            $userModel->updateIzlyBalance($userId, $newBalance);
            $_SESSION['user']['izly_balance'] = $newBalance;
            echo json_encode(['success'=>true,'newBalance'=>$newBalance,'remboursement'=>$cmd['total_prix']]);
        } else {
            echo json_encode(['success'=>false,'error'=>'Impossible d\'annuler cette commande']);
        }
    }

    public function notifications(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user'])) { echo json_encode(['success'=>false,'unreadCount'=>0]); exit; }
        require_once "config/database.php";
        $pdo   = (new Database())->getConnection();
        $model = new Commande($pdo);
        $notifs = $model->getUnreadNotifications((int)$_SESSION['user']['id']);
        echo json_encode(['success'=>true,'unreadCount'=>count($notifs),'notifications'=>$notifs]);
    }

    public function markNotificationsRead(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user'])) { echo json_encode(['success'=>false]); exit; }
        require_once "config/database.php";
        $pdo = (new Database())->getConnection();
        $ok  = (new Commande($pdo))->markNotificationsAsRead((int)$_SESSION['user']['id']);
        echo json_encode(['success'=>$ok]);
    }

    public function recuperer(): void {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user'])) { echo json_encode(['success'=>false]); exit; }

        $input = json_decode(file_get_contents('php://input'), true);
        $commandeId = (int)($input['commande_id'] ?? 0);
        if (!$commandeId) { echo json_encode(['success'=>false,'error'=>'ID invalide']); exit; }

        require_once "config/database.php";
        $pdo    = (new Database())->getConnection();
        $model  = new Commande($pdo);
        $userId = (int)$_SESSION['user']['id'];

        $success = $model->recuperer($commandeId, $userId);
        echo json_encode(['success' => $success]);
    }


    private function marquerCommandesPerdues(PDO $pdo): void {
        // Récupère les commandes "prete" du jour avec créneau dépassé
        $stmt = $pdo->query(
            "SELECT id, creneau FROM commandes
             WHERE statut = 'prete' AND DATE(created_at) = CURDATE()"
        );
        if (!$stmt) return;
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $now = new DateTime();
        foreach ($commandes as $cmd) {
            // Parse le créneau ex: "12h00" → 12:00
            $creneau = str_replace('h', ':', $cmd['creneau']);
            $parts   = explode('-', $creneau);
            $heure   = trim($parts[0]); // "12:00"
            $hParts  = explode(':', $heure);
            if (count($hParts) < 2) continue;

            // Fin du créneau = heure + 15 min
            $dt = new DateTime();
            $dt->setTime((int)$hParts[0], (int)$hParts[1] + 15, 0);

            if ($now > $dt) {
                $pdo->prepare("UPDATE commandes SET statut='perdu', alert_student=1 WHERE id=:id")
                    ->execute([':id' => $cmd['id']]);
            }
        }
    }

}