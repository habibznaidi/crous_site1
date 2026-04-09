<?php
class ForumComment {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ── Lecture ───────────────────────────────────────────────────
    public function getComments(int $page = 1, int $perPage = 3, string $sort = 'desc'): array {
        $offset = ($page - 1) * $perPage;
        $order  = $sort === 'asc' ? 'ASC' : 'DESC';
        $stmt = $this->pdo->prepare("
            SELECT c.*, 
                   u.nom, u.prenom, u.email,
                   (SELECT COUNT(*) FROM forum_reactions r WHERE r.comment_id=c.id AND r.type='like')    AS likes,
                   (SELECT COUNT(*) FROM forum_reactions r WHERE r.comment_id=c.id AND r.type='dislike') AS dislikes,
                   (SELECT COUNT(*) FROM forum_comments ch WHERE ch.parent_id=c.id) AS nb_replies
            FROM forum_comments c
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.parent_id IS NULL
            ORDER BY c.created_at $order
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countComments(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM forum_comments WHERE parent_id IS NULL")->fetchColumn();
    }

    public function getReplies(int $parentId): array {
        $stmt = $this->pdo->prepare("
            SELECT c.*, u.nom, u.prenom, u.email,
                   (SELECT COUNT(*) FROM forum_reactions r WHERE r.comment_id=c.id AND r.type='like')    AS likes,
                   (SELECT COUNT(*) FROM forum_reactions r WHERE r.comment_id=c.id AND r.type='dislike') AS dislikes
            FROM forum_comments c
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.parent_id = :pid
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([':pid' => $parentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserReaction(int $commentId, int $userId): ?string {
        $stmt = $this->pdo->prepare("SELECT type FROM forum_reactions WHERE comment_id=:cid AND user_id=:uid");
        $stmt->execute([':cid' => $commentId, ':uid' => $userId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ? $r['type'] : null;
    }

    // ── Création ──────────────────────────────────────────────────
    public function addComment(int $userId, string $contenu, bool $anonyme, ?int $parentId = null): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO forum_comments (user_id, parent_id, contenu, anonyme)
            VALUES (:uid, :pid, :contenu, :anonyme)
        ");
        $stmt->execute([
            ':uid'     => $userId,
            ':pid'     => $parentId,
            ':contenu' => $contenu,
            ':anonyme' => $anonyme ? 1 : 0,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // ── Réactions ─────────────────────────────────────────────────
    public function react(int $commentId, int $userId, string $type): void {
        // Si même réaction → on retire (toggle)
        $existing = $this->getUserReaction($commentId, $userId);
        if ($existing === $type) {
            $stmt = $this->pdo->prepare("DELETE FROM forum_reactions WHERE comment_id=:cid AND user_id=:uid");
            $stmt->execute([':cid' => $commentId, ':uid' => $userId]);
        } else {
            $stmt = $this->pdo->prepare("
                INSERT INTO forum_reactions (comment_id, user_id, type)
                VALUES (:cid, :uid, :type)
                ON DUPLICATE KEY UPDATE type=:type2
            ");
            $stmt->execute([':cid' => $commentId, ':uid' => $userId, ':type' => $type, ':type2' => $type]);
        }
    }

    public function getReactionCounts(int $commentId): array {
        $stmt = $this->pdo->prepare("
            SELECT 
                SUM(type='like')    AS likes,
                SUM(type='dislike') AS dislikes
            FROM forum_reactions WHERE comment_id=:cid
        ");
        $stmt->execute([':cid' => $commentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return ['likes' => (int)($row['likes'] ?? 0), 'dislikes' => (int)($row['dislikes'] ?? 0)];
    }

    // ── Signalement ───────────────────────────────────────────────
    public function toggleSignalement(int $id): void {
        $this->pdo->prepare("UPDATE forum_comments SET signale = NOT signale WHERE id=:id")->execute([':id' => $id]);
    }

    // ── Admin ─────────────────────────────────────────────────────
    public function getAdminComments(string $search = '', string $filter = 'tous', string $sort = 'desc'): array {
        $order = $sort === 'asc' ? 'ASC' : 'DESC';
        $where = 'WHERE 1=1';
        $params = [];

        if ($filter === 'signales') {
            $where .= ' AND c.signale = 1';
        } elseif ($filter === 'non_signales') {
            $where .= ' AND c.signale = 0';
        }

        if ($search !== '') {
            $where .= ' AND (u.nom LIKE :s OR u.prenom LIKE :s2 OR u.email LIKE :s3)';
            $params[':s']  = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
            $params[':s3'] = '%' . $search . '%';
        }

        $stmt = $this->pdo->prepare("
            SELECT c.*,
                   u.nom, u.prenom, u.email,
                   (SELECT COUNT(*) FROM forum_reactions r WHERE r.comment_id=c.id AND r.type='like')    AS likes,
                   (SELECT COUNT(*) FROM forum_reactions r WHERE r.comment_id=c.id AND r.type='dislike') AS dislikes,
                   (SELECT COUNT(*) FROM forum_comments ch WHERE ch.parent_id=c.id) AS nb_replies
            FROM forum_comments c
            LEFT JOIN users u ON c.user_id = u.id
            $where
            ORDER BY c.created_at $order
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteComment(int $id): void {
        $this->pdo->prepare("DELETE FROM forum_comments WHERE id=:id")->execute([':id' => $id]);
    }
}
