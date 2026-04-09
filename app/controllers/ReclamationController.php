<?php
class ReclamationController {
    public function index(): void {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        require_once "config/database.php";
        $pdo = (new Database())->getConnection();
        $stmt = $pdo->query("SELECT id, nom, type, message, created_at FROM reclamations ORDER BY created_at DESC");
        $reclamations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $successMessage = isset($_GET['success']) ? 'Votre réclamation a bien été envoyée.' : null;
        $errorMessage = isset($_GET['error']) ? htmlspecialchars(urldecode($_GET['error'])) : null;
        require_once "app/views/reclamation/index.php";
    }

    public function store(): void {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $nom = trim($_POST['nom'] ?? '');
        $type = $_POST['type'] ?? 'suggestion';
        $message = trim($_POST['message'] ?? '');

        if ($nom === '' || $message === '' || !in_array($type, ['suggestion', 'probleme'], true)) {
            header('Location: index.php?page=reclamation&error=Veuillez+remplir+tous+les+champs+et+choisir+un+type.');
            exit;
        }

        require_once "config/database.php";
        try {
            $pdo = (new Database())->getConnection();
            $stmt = $pdo->prepare("INSERT INTO reclamations (nom, type, message) VALUES (:nom, :type, :message)");
            $stmt->execute([
                ':nom' => $nom,
                ':type' => $type,
                ':message' => $message,
            ]);
            header('Location: index.php?page=reclamation&success=1');
            exit;
        } catch (PDOException $e) {
            header('Location: index.php?page=reclamation&error=Erreur+serveur+lors+de+l%27enregistrement.');
            exit;
        }
    }
}
