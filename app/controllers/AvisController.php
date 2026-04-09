<?php
require_once "app/models/Avis.php";

class AvisController {
    public function index(): void {
        if (!isset($_SESSION['user'])) { header('Location: index.php?page=login'); exit; }

        require_once "config/database.php";
        $pdo    = (new Database())->getConnection();
        $model  = new Avis($pdo);
        $userId = (int)$_SESSION['user']['id'];

        $perPage   = 3;
        $page      = max(1, (int)($_GET['p'] ?? 1));
        $total     = $model->countByUser($userId);
        $totalPages= max(1, (int)ceil($total / $perPage));
        $page      = min($page, $totalPages);
        $avis      = $model->getByUser($userId, $page, $perPage);
        $moyenne   = $model->getMoyenneByUser($userId);
        $success   = $_GET['sent']    ?? false;
        $deleted   = $_GET['deleted'] ?? false;

        require_once "app/views/avis/index.php";
    }

    public function store(): void {
        if (!isset($_SESSION['user'])) { header('Location: index.php?page=login'); exit; }

        $titre      = trim($_POST['titre']       ?? '');
        $description= trim($_POST['description'] ?? '');
        $note       = (int)($_POST['note']       ?? 0);

        if ($titre && $description && $note >= 1 && $note <= 5) {
            require_once "config/database.php";
            $pdo = (new Database())->getConnection();
            (new Avis($pdo))->create((int)$_SESSION['user']['id'], $titre, $description, $note);
            header('Location: index.php?page=avis&sent=1');
        } else {
            header('Location: index.php?page=avis&error=1');
        }
        exit;
    }

    public function delete(): void {
        if (!isset($_SESSION['user'])) { header('Location: index.php?page=login'); exit; }

        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            require_once "config/database.php";
            $pdo = (new Database())->getConnection();
            (new Avis($pdo))->delete($id, (int)$_SESSION['user']['id']);
        }
        header('Location: index.php?page=avis&deleted=1');
        exit;
    }
}
