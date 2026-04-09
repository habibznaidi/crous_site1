<?php
require_once 'config/database.php';
require_once 'app/models/ForumComment.php';

class ForumController {
    private PDO $pdo;
    private ForumComment $model;

    public function __construct() {
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?page=login');
            exit;
        }
        $db = new Database();
        $this->pdo   = $db->getConnection();
        $this->model = new ForumComment($this->pdo);
    }

    // ── Page principale ──────────────────────────────────────────
    public function index(): void {
        $sort    = in_array($_GET['sort'] ?? '', ['asc','desc']) ? $_GET['sort'] : 'desc';
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 3;
        $total   = $this->model->countComments();
        $pages   = (int)ceil($total / $perPage);
        $comments = $this->model->getComments($page, $perPage, $sort);

        // Enrichir avec réactions utilisateur et réponses
        $userId = (int)$_SESSION['user']['id'];
        foreach ($comments as &$c) {
            $c['user_reaction'] = $this->model->getUserReaction((int)$c['id'], $userId);
            $c['replies']       = $this->model->getReplies((int)$c['id']);
            foreach ($c['replies'] as &$r) {
                $r['user_reaction'] = $this->model->getUserReaction((int)$r['id'], $userId);
            }
        }
        unset($c, $r);

        require_once 'app/views/forum/index.php';
    }

    // ── Poster un commentaire (AJAX) ─────────────────────────────
    public function store(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
            exit;
        }

        $contenu  = trim($_POST['contenu'] ?? '');
        $anonyme  = isset($_POST['anonyme']) && $_POST['anonyme'] == '1';
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

        if (empty($contenu)) {
            echo json_encode(['success' => false, 'message' => 'Le commentaire est vide']);
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $id = $this->model->addComment($userId, $contenu, $anonyme, $parentId);

        echo json_encode(['success' => true, 'id' => $id]);
        exit;
    }

    // ── Réaction like/dislike (AJAX) ──────────────────────────────
    public function react(): void {
        header('Content-Type: application/json');
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $type      = in_array($_POST['type'] ?? '', ['like','dislike']) ? $_POST['type'] : '';

        if (!$commentId || !$type) {
            echo json_encode(['success' => false]);
            exit;
        }

        $userId = (int)$_SESSION['user']['id'];
        $this->model->react($commentId, $userId, $type);
        $counts = $this->model->getReactionCounts($commentId);
        $userReaction = $this->model->getUserReaction($commentId, $userId);

        echo json_encode(['success' => true, 'likes' => $counts['likes'], 'dislikes' => $counts['dislikes'], 'user_reaction' => $userReaction]);
        exit;
    }
}
