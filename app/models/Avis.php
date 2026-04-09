<?php
class Avis {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getByUser(int $userId, int $page = 1, int $perPage = 3): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare(
            "SELECT * FROM avis WHERE user_id = :uid ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':uid',    $userId,  PDO::PARAM_INT);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countByUser(int $userId): int {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM avis WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function getMoyenneByUser(int $userId): float {
        $stmt = $this->pdo->prepare("SELECT AVG(note) FROM avis WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
        return round((float)$stmt->fetchColumn(), 1);
    }

    public function create(int $userId, string $titre, string $description, int $note): bool {
        return $this->pdo->prepare(
            "INSERT INTO avis (user_id, titre, description, note) VALUES (:uid, :titre, :desc, :note)"
        )->execute([':uid'=>$userId, ':titre'=>$titre, ':desc'=>$description, ':note'=>$note]);
    }

    public function delete(int $id, int $userId): bool {
        return $this->pdo->prepare(
            "DELETE FROM avis WHERE id = :id AND user_id = :uid"
        )->execute([':id'=>$id, ':uid'=>$userId]);
    }

    // ── Admin ──────────────────────────────────────────────
    public function getAll(int $page = 1, int $perPage = 10): array {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.nom, u.prenom, u.email
             FROM avis a JOIN users u ON a.user_id = u.id
             ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM avis")->fetchColumn();
    }

    public function getMoyenneGlobale(): float {
        return round((float)$this->pdo->query("SELECT AVG(note) FROM avis")->fetchColumn(), 1);
    }

    public function deleteAdmin(int $id): bool {
        return $this->pdo->prepare("DELETE FROM avis WHERE id = :id")->execute([':id' => $id]);
    }

    public function getDistributionNotes(): array {
        $stmt = $this->pdo->query(
            "SELECT note, COUNT(*) as nb FROM avis GROUP BY note ORDER BY note DESC"
        );
        $dist = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $dist[(int)$row['note']] = (int)$row['nb'];
        }
        return $dist;
    }
}
