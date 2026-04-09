<?php
require_once 'config/database.php';
require_once 'app/models/FAQ.php';

class AdminFAQController {
    private PDO $pdo;
    private FAQ $model;

    public function __construct() {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            header('Location: index.php');
            exit;
        }
        $db = new Database();
        $this->pdo   = $db->getConnection();
        $this->model = new FAQ($this->pdo);
    }

    // ── Liste ─────────────────────────────────────────────────────
    public function index(): void {
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 5;
        $total   = $this->model->countAll();
        $pages   = (int)ceil($total / $perPage);
        $faqs    = $this->model->getAll($page, $perPage);
        require_once 'app/views/admin/faq.php';
    }

    // ── Créer ─────────────────────────────────────────────────────
    public function store(): void {
        $question = trim($_POST['question'] ?? '');
        $reponse  = trim($_POST['reponse']  ?? '');
        $ordre    = (int)($_POST['ordre']   ?? 0);
        if ($question && $reponse) {
            $this->model->create($question, $reponse, $ordre);
        }
        header('Location: index.php?page=admin_faq');
        exit;
    }

    // ── Modifier ──────────────────────────────────────────────────
    public function update(): void {
        $id       = (int)($_POST['id']       ?? 0);
        $question = trim($_POST['question']  ?? '');
        $reponse  = trim($_POST['reponse']   ?? '');
        $ordre    = (int)($_POST['ordre']    ?? 0);
        if ($id && $question && $reponse) {
            $this->model->update($id, $question, $reponse, $ordre);
        }
        header('Location: index.php?page=admin_faq');
        exit;
    }

    // ── Supprimer ─────────────────────────────────────────────────
    public function delete(): void {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $this->model->delete($id);
        }
        header('Location: index.php?page=admin_faq');
        exit;
    }
}
