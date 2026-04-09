<?php
class Reclamation {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAll(int $page = 1, int $perPage = 10): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare(
            "SELECT * FROM reclamations ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM reclamations")->fetchColumn();
    }

    public function updateStatut(int $id, string $statut): bool {
        return $this->pdo->prepare(
            "UPDATE reclamations SET statut = :statut WHERE id = :id"
        )->execute([':statut' => $statut, ':id' => $id]);
    }

    public function delete(int $id): bool {
        return $this->pdo->prepare("DELETE FROM reclamations WHERE id = :id")->execute([':id' => $id]);
    }

    public function create(string $nom, string $type, string $message): bool {
        return $this->pdo->prepare(
            "INSERT INTO reclamations (nom, type, message) VALUES (:nom, :type, :message)"
        )->execute([':nom'=>$nom, ':type'=>$type, ':message'=>$message]);
    }
}
