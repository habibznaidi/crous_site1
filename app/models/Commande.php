<?php
class Commande {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function createCommande(int $userId, int $menuId, int $totalPts, float $totalPrix, string $creneau, array $platIds): bool {
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare(
                "INSERT INTO commandes (user_id, menu_id, total_pts, total_prix, creneau, statut, created_at)
                 VALUES (:uid, :mid, :pts, :prix, :creneau, 'en_attente', NOW())"
            );
            $stmt->execute([':uid'=>$userId,':mid'=>$menuId,':pts'=>$totalPts,':prix'=>$totalPrix,':creneau'=>$creneau]);
            $commandeId = $this->pdo->lastInsertId();

            if (!empty($platIds)) {
                $stmtPlat  = $this->pdo->prepare("INSERT INTO commande_plats (commande_id, plat_id) VALUES (:cid, :pid)");
                $stmtStock = $this->pdo->prepare("UPDATE plats SET stock = GREATEST(0, stock - 1) WHERE id = :pid");
                foreach ($platIds as $pid) {
                    $stmtPlat->execute([':cid'=>$commandeId,':pid'=>$pid]);
                    $stmtStock->execute([':pid'=>$pid]);
                }
            }
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    /** Annuler une commande (seulement si en_attente) + remet le stock */
    public function annulerCommande(int $commandeId, int $userId): bool {
        try {
            $this->pdo->beginTransaction();

            // Vérifie que la commande appartient à l'user et est annulable
            $stmt = $this->pdo->prepare(
                "SELECT id FROM commandes WHERE id=:id AND user_id=:uid AND statut='en_attente'"
            );
            $stmt->execute([':id'=>$commandeId,':uid'=>$userId]);
            if (!$stmt->fetch()) {
                $this->pdo->rollBack();
                return false;
            }

            // Remet le stock des plats
            $stmtPlats = $this->pdo->prepare(
                "SELECT plat_id FROM commande_plats WHERE commande_id = :cid"
            );
            $stmtPlats->execute([':cid'=>$commandeId]);
            $plats = $stmtPlats->fetchAll(PDO::FETCH_COLUMN);

            $stmtStock = $this->pdo->prepare("UPDATE plats SET stock = stock + 1 WHERE id = :pid");
            foreach ($plats as $pid) {
                $stmtStock->execute([':pid'=>$pid]);
            }

            // Annule la commande
            $this->pdo->prepare("UPDATE commandes SET statut='annulee' WHERE id=:id")
                      ->execute([':id'=>$commandeId]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function getUserCommandes(int $userId): array {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, m.jour FROM commandes c
             LEFT JOIN menus m ON c.menu_id = m.id
             WHERE c.user_id = :uid ORDER BY c.created_at DESC"
        );
        $stmt->execute([':uid'=>$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlatsForCommande(int $commandeId): array {
        $stmt = $this->pdo->prepare(
            "SELECT p.nom, p.points, p.prix_supp, p.categorie
             FROM commande_plats cp JOIN plats p ON cp.plat_id = p.id
             WHERE cp.commande_id = :cid"
        );
        $stmt->execute([':cid'=>$commandeId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlatsByIds(array $ids): array {
        if (empty($ids)) return [];
        $ph   = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT id, nom, points, prix_supp, stock, categorie FROM plats WHERE id IN ($ph)");
        $stmt->execute($ids);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllCommandes(array $filters = []): array {
        $sql    = "SELECT c.*, m.jour, u.nom, u.prenom, u.email
                   FROM commandes c JOIN menus m ON c.menu_id=m.id JOIN users u ON c.user_id=u.id WHERE 1=1";
        $params = [];
        if (!empty($filters['date']))   { $sql .= " AND DATE(c.created_at)=:date";   $params[':date']=$filters['date']; }
        if (!empty($filters['statut'])) { $sql .= " AND c.statut=:statut"; $params[':statut']=$filters['statut']; }
        $sql .= " ORDER BY c.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatut(int $commandeId, string $statut): bool {
        $alert = in_array($statut, ['validee','prete','annulee','perdu']) ? 1 : 0;
        $stmt  = $this->pdo->prepare("UPDATE commandes SET statut=:statut, alert_student=:alert WHERE id=:id");
        return $stmt->execute([':statut'=>$statut,':alert'=>$alert,':id'=>$commandeId]);
    }

    public function getUnreadNotifications(int $userId): array {
        $stmt = $this->pdo->prepare(
            "SELECT id, statut, total_prix FROM commandes WHERE user_id=:uid AND alert_student=1 ORDER BY created_at DESC"
        );
        $stmt->execute([':uid'=>$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markNotificationsAsRead(int $userId): bool {
        return $this->pdo->prepare("UPDATE commandes SET alert_student=0 WHERE user_id=:uid")
                         ->execute([':uid'=>$userId]);
    }

    /** Stats perso d'un étudiant */
    public function getStatsUser(int $userId): array {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) as total_commandes,
                SUM(CASE WHEN statut != 'annulee' THEN total_prix ELSE 0 END) as total_depense,
                COUNT(CASE WHEN MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) AND statut!='annulee' THEN 1 END) as repas_ce_mois
             FROM commandes WHERE user_id=:uid"
        );
        $stmt->execute([':uid'=>$userId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        // Plat favori
        $stmt2 = $this->pdo->prepare(
            "SELECT p.nom, COUNT(cp.id) as nb
             FROM commande_plats cp
             JOIN plats p ON cp.plat_id=p.id
             JOIN commandes c ON cp.commande_id=c.id
             WHERE c.user_id=:uid AND c.statut!='annulee' AND p.categorie='Plat principal'
             GROUP BY p.id ORDER BY nb DESC LIMIT 1"
        );
        $stmt2->execute([':uid'=>$userId]);
        $favori = $stmt2->fetch(PDO::FETCH_ASSOC);
        $stats['plat_favori'] = $favori ? $favori['nom'] : null;

        return $stats;
    }

    /** Marque une commande comme perdue (créneau dépassé sans récupération) */
    public function marquerPerdu(int $commandeId): bool {
        return $this->pdo->prepare(
            "UPDATE commandes SET statut='perdu', alert_student=1 WHERE id=:id AND statut='prete'"
        )->execute([':id' => $commandeId]);
    }

    /** Marque une commande comme récupérée par l'étudiant */
    public function recuperer(int $commandeId, int $userId): bool {
        return $this->pdo->prepare(
            "UPDATE commandes SET statut='recuperee' WHERE id=:id AND user_id=:uid AND statut='prete'"
        )->execute([':id' => $commandeId, ':uid' => $userId]);
    }

    /** Récupère les commandes dont le créneau est dépassé et le statut est encore 'prete' */
    public function getCommandesCreneauDepasse(): array {
        $stmt = $this->pdo->query(
            "SELECT id, creneau FROM commandes
             WHERE statut = 'prete'
             AND DATE(created_at) = CURDATE()
             AND STR_TO_DATE(CONCAT(DATE(created_at), ' ', 
                 REPLACE(REPLACE(creneau, 'h', ':'), SUBSTRING_INDEX(creneau,'h',-1),
                 LPAD(SUBSTRING_INDEX(creneau,'h',-1),2,'0'))), '%Y-%m-%d %H:%i') < NOW()"
        );
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function getStatistiquesGlobales(): array {
        $kpis = $this->pdo->query(
            "SELECT
                SUM(CASE WHEN DATE(created_at)=CURDATE() AND statut!='annulee' THEN total_prix ELSE 0 END) as ca_jour,
                SUM(CASE WHEN statut!='annulee' THEN total_prix ELSE 0 END) as ca_total,
                COUNT(CASE WHEN DATE(created_at)=CURDATE() THEN 1 END) as commandes_jour,
                COUNT(*) as commandes_total
             FROM commandes"
        )->fetch(PDO::FETCH_ASSOC);

        $topPlats = $this->pdo->query(
            "SELECT p.nom, p.categorie, COUNT(cp.id) as ventes
             FROM commande_plats cp JOIN plats p ON cp.plat_id=p.id
             JOIN commandes c ON cp.commande_id=c.id WHERE c.statut!='annulee'
             GROUP BY p.id ORDER BY ventes DESC LIMIT 15"
        )->fetchAll(PDO::FETCH_ASSOC);

        $historique = $this->pdo->query(
            "SELECT DATE(created_at) as date_cmd, COUNT(*) as nb, SUM(total_prix) as ca
             FROM commandes WHERE statut!='annulee'
             GROUP BY DATE(created_at) ORDER BY date_cmd DESC LIMIT 30"
        )->fetchAll(PDO::FETCH_ASSOC);

        return ['kpis'=>$kpis,'topPlats'=>$topPlats,'historique'=>$historique];
    }
}
