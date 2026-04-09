<?php
require_once 'config/database.php';
require_once 'app/models/ForumComment.php';

class AdminForumController {
    private PDO $pdo;
    private ForumComment $model;

    public function __construct() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            header('Location: index.php');
            exit;
        }
        $db = new Database();
        $this->pdo   = $db->getConnection();
        $this->model = new ForumComment($this->pdo);
    }

    // ── Liste des commentaires ────────────────────────────────────
    public function index(): void {
        $search  = trim($_GET['search'] ?? '');
        $filter  = in_array($_GET['filter'] ?? '', ['tous','signales','non_signales']) ? $_GET['filter'] : 'tous';
        $sort    = in_array($_GET['sort']   ?? '', ['asc','desc'])                    ? $_GET['sort']   : 'desc';
        $comments = $this->model->getAdminComments($search, $filter, $sort);
        require_once 'app/views/admin/forum.php';
    }

    // ── Signalement toggle (AJAX) ─────────────────────────────────
    public function toggleSignalement(): void {
        header('Content-Type: application/json');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false]);
            exit;
        }
        $this->model->toggleSignalement($id);
        echo json_encode(['success' => true]);
        exit;
    }

    // ── Suppression ───────────────────────────────────────────────
    public function delete(): void {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $this->model->deleteComment($id);
        }
        header('Location: index.php?page=admin_forum');
        exit;
    }
}
