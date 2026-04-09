<?php
class HomeController {
    public function index(): void {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }
        // Admin → tableau de bord admin
        if ($_SESSION['user']['role'] === 'admin') {
            require __DIR__ . '/../views/admin/home.php';
        } else {
            require __DIR__ . '/../views/home/index.php';
        }
    }
}
