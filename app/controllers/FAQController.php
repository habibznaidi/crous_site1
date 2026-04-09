<?php
require_once 'config/database.php';
require_once 'app/models/FAQ.php';

class FAQController {
    private PDO $pdo;
    private FAQ $model;

    public function __construct() {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }
        $db = new Database();
        $this->pdo   = $db->getConnection();
        $this->model = new FAQ($this->pdo);
    }

    public function index(): void {
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 5;
        $total   = $this->model->countAll();
        $pages   = (int)ceil($total / $perPage);
        $faqs    = $this->model->getAll($page, $perPage);
        require_once 'app/views/faq/index.php';
    }
}
