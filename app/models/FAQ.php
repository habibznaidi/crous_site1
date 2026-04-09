<?php
class FAQ {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ── Lecture ───────────────────────────────────────────────────
    public function getAll(int $page = 1, int $perPage = 5): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare("
            SELECT * FROM faq ORDER BY ordre ASC, id ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM faq")->fetchColumn();
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM faq WHERE id=:id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // ── CRUD ──────────────────────────────────────────────────────
    public function create(string $question, string $reponse, int $ordre = 0): void {
        $stmt = $this->pdo->prepare("
            INSERT INTO faq (question, reponse, ordre) VALUES (:q, :r, :o)
        ");
        $stmt->execute([':q' => $question, ':r' => $reponse, ':o' => $ordre]);
    }

    public function update(int $id, string $question, string $reponse, int $ordre = 0): void {
        $stmt = $this->pdo->prepare("
            UPDATE faq SET question=:q, reponse=:r, ordre=:o WHERE id=:id
        ");
        $stmt->execute([':q' => $question, ':r' => $reponse, ':o' => $ordre, ':id' => $id]);
    }

    public function delete(int $id): void {
        $this->pdo->prepare("DELETE FROM faq WHERE id=:id")->execute([':id' => $id]);
    }
}
