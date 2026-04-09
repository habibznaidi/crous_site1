<?php
require_once "app/models/Menu.php";
require_once "app/models/Commande.php";
require_once "config/database.php";

class AdminController {
    private PDO $pdo;

    public function __construct() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            header('Location: index.php');
            exit;
        }
        $db = new Database();
        $this->pdo = $db->getConnection();
    }

    public function index(): void {
        header('Location: index.php?page=admin_commandes');
        exit;
    }

    public function commandes(): void {
        $commandeModel = new Commande($this->pdo);

        $filters = [
            'date' => $_GET['date'] ?? '',
            'statut' => $_GET['statut'] ?? ''
        ];

        $commandes = $commandeModel->getAllCommandes($filters);

        // Enrich with plats if needed (for display)
        foreach ($commandes as &$cmd) {
            $cmd['plats'] = $commandeModel->getPlatsForCommande((int)$cmd['id']);
        }
        unset($cmd);

        require_once "app/views/admin/commandes.php";
    }

    public function updateStatutCommande(): void {
        $commandeId = (int)($_POST['commande_id'] ?? 0);
        $statut = $_POST['statut'] ?? '';

        if ($commandeId > 0 && in_array($statut, ['en_attente', 'validee', 'prete', 'recuperee', 'annulee', 'perdu'])) {
            $commandeModel = new Commande($this->pdo);
            $commandeModel->updateStatut($commandeId, $statut);
        }

        header('Location: index.php?page=admin_commandes');
        exit;
    }

    public function plats(): void {
        $menuModel  = new Menu($this->pdo);
        // Crée automatiquement le menu du jour s'il n'existe pas encore
        $menuDuJour = $menuModel->getOrCreateMenuDuJour();
        $plats      = $menuModel->getPlatsByMenu((int)$menuDuJour['id']);
        require_once "app/views/admin/plats.php";
    }

    public function storePlat(): void {
        $menuModel = new Menu($this->pdo);
        
        // Setup default boolean flags
        $_POST['vegetarien'] = isset($_POST['vegetarien']) ? 1 : 0;
        $_POST['halal'] = isset($_POST['halal']) ? 1 : 0;
        $_POST['sans_porc'] = isset($_POST['sans_porc']) ? 1 : 0;
        $_POST['sans_gluten'] = isset($_POST['sans_gluten']) ? 1 : 0;

        $menuModel->addPlat($_POST);
        header('Location: index.php?page=admin_plats');
        exit;
    }

    public function updatePlat(): void {
        $menuModel = new Menu($this->pdo);
        $id = (int)($_POST['id'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $points = (int)($_POST['points'] ?? 0);
        $prix_supp = (trim($_POST['prix_supp'] ?? '') !== '') ? (float)$_POST['prix_supp'] : null;

        if ($id > 0) {
            $menuModel->updatePlatStockEtPoints($id, $stock, $points, $prix_supp);
        }
        header('Location: index.php?page=admin_plats');
        exit;
    }

    public function deletePlat(): void {
        $menuModel = new Menu($this->pdo);
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $menuModel->deletePlat($id);
        }
        header('Location: index.php?page=admin_plats');
        exit;
    }

    public function stats(): void {
        $commandeModel = new Commande($this->pdo);
        $stats = $commandeModel->getStatistiquesGlobales();
        
        $kpis = $stats['kpis'];
        $topPlats = $stats['topPlats'];
        $historique = $stats['historique'];

        require_once "app/views/admin/stats.php";
    }

    public function kpis(): void {
        header('Content-Type: application/json');
        $commandeModel = new Commande($this->pdo);

        $kpis = $this->pdo->query(
            "SELECT
                COUNT(CASE WHEN DATE(created_at)=CURDATE() THEN 1 END) as commandes_jour,
                SUM(CASE WHEN DATE(created_at)=CURDATE() AND statut NOT IN ('annulee','perdu') THEN total_prix ELSE 0 END) as ca_jour,
                COUNT(CASE WHEN statut='en_attente' THEN 1 END) as en_attente,
                COUNT(CASE WHEN statut='prete' THEN 1 END) as prete
             FROM commandes"
        )->fetch(PDO::FETCH_ASSOC);

        // Commandes par créneau aujourd'hui
        $stmtC = $this->pdo->query(
            "SELECT creneau, COUNT(*) as nb FROM commandes
             WHERE DATE(created_at)=CURDATE() AND statut NOT IN ('annulee','perdu')
             GROUP BY creneau"
        );
        $creneaux = [];
        foreach ($stmtC->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $creneaux[$row['creneau']] = $row['nb'];
        }

        echo json_encode([
            'success'        => true,
            'commandes_jour' => (int)$kpis['commandes_jour'],
            'ca_jour'        => (float)$kpis['ca_jour'],
            'en_attente'     => (int)$kpis['en_attente'],
            'prete'          => (int)$kpis['prete'],
            'creneaux'       => $creneaux
        ]);
    }


    // ── Réclamations ──────────────────────────────────────
    public function reclamations(): void {
        require_once "app/models/Reclamation.php";
        $model   = new Reclamation($this->pdo);

        $perPage = 10;
        $currentPage = max(1, (int)($_GET['p'] ?? 1));

        // Filtres
        $type   = $_GET['type']   ?? '';
        $statut = $_GET['statut'] ?? '';

        // Construction requête avec filtres
        $where = "WHERE 1=1";
        $params = [];
        if ($type)   { $where .= " AND type=:type";     $params[':type']=$type; }
        if ($statut) { $where .= " AND statut=:statut"; $params[':statut']=$statut; }

        $totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM reclamations $where");
        $totalStmt->execute($params);
        $totalRecl = (int)$totalStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRecl / $perPage));
        $currentPage = min($currentPage, $totalPages);

        $offset = ($currentPage - 1) * $perPage;
        $stmt = $this->pdo->prepare("SELECT * FROM reclamations $where ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        $reclamations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Stats
        $statsStmt = $this->pdo->query("SELECT statut, COUNT(*) as nb FROM reclamations GROUP BY statut");
        $statsRows = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
        $nbNouvelles = $nbEnCours = $nbTraitees = 0;
        foreach ($statsRows as $s) {
            if ($s['statut']==='nouvelle')  $nbNouvelles = $s['nb'];
            if ($s['statut']==='en_cours')  $nbEnCours   = $s['nb'];
            if ($s['statut']==='traitee')   $nbTraitees  = $s['nb'];
        }

        require_once "app/views/admin/reclamations.php";
    }

    public function updateStatutReclamation(): void {
        require_once "app/models/Reclamation.php";
        $id     = (int)($_POST['id'] ?? 0);
        $statut = $_POST['statut'] ?? '';
        if ($id && in_array($statut, ['nouvelle','en_cours','traitee'])) {
            (new Reclamation($this->pdo))->updateStatut($id, $statut);
        }
        header('Location: index.php?page=admin_reclamations');
        exit;
    }

    public function deleteReclamation(): void {
        require_once "app/models/Reclamation.php";
        $id = (int)($_POST['id'] ?? 0);
        if ($id) (new Reclamation($this->pdo))->delete($id);
        header('Location: index.php?page=admin_reclamations');
        exit;
    }

    // ── Avis ──────────────────────────────────────────────
    public function avis(): void {
        require_once "app/models/Avis.php";
        $model = new Avis($this->pdo);

        $perPage     = 10;
        $currentPage = max(1, (int)($_GET['p'] ?? 1));
        $totalAvis   = $model->countAll();
        $totalPages  = max(1, (int)ceil($totalAvis / $perPage));
        $currentPage = min($currentPage, $totalPages);

        $avis          = $model->getAll($currentPage, $perPage);
        $moyenneGlobale= $model->getMoyenneGlobale();
        $distribution  = $model->getDistributionNotes();

        require_once "app/views/admin/avis.php";
    }

    public function deleteAvis(): void {
        require_once "app/models/Avis.php";
        $id = (int)($_POST['id'] ?? 0);
        if ($id) (new Avis($this->pdo))->deleteAdmin($id);
        header('Location: index.php?page=admin_avis');
        exit;
    }

}