<?php
class Menu {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Retourne le menu du jour (ou null si aucun menu pour aujourd'hui).
     */
    public function getMenuDuJour(): ?array {
        // Cherche le menu du jour exact
        $stmt = $this->pdo->prepare("SELECT * FROM menus WHERE jour = CURDATE() AND actif = 1 LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Retourne le menu du jour, et le crée automatiquement s'il n'existe pas.
     * Utilisé par le back-office et le front (lundi-vendredi).
     */
    public function getOrCreateMenuDuJour(): array {
        $jourSemaine = (int)date('w'); // 0=dim,1=lun,...,6=sam
        $jours = [0=>'Dimanche',1=>'Lundi',2=>'Mardi',3=>'Mercredi',4=>'Jeudi',5=>'Vendredi',6=>'Samedi'];

        // Cherche si le menu existe déjà aujourd'hui
        $stmt = $this->pdo->prepare("SELECT * FROM menus WHERE jour = CURDATE() AND actif = 1 LIMIT 1");
        $stmt->execute();
        $menu = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($menu) return $menu;

        // Crée le menu du jour
        $label = 'Menu ' . $jours[$jourSemaine];
        $this->pdo->prepare("INSERT INTO menus (jour, label, actif) VALUES (CURDATE(), :label, 1)")
                  ->execute([':label' => $label]);
        $newId = (int)$this->pdo->lastInsertId();

        // Copie les plats du menu prédéfini correspondant au jour de la semaine
        $this->copierPlatsPredefinis($newId, $jourSemaine);

        return ['id' => $newId, 'jour' => date('Y-m-d'), 'label' => $label, 'actif' => 1];
    }

    /**
     * Copie les plats du menu_template du jour correspondant dans le nouveau menu.
     * Les templates sont stockés dans la table menu_templates.
     */
    private function copierPlatsPredefinis(int $menuId, int $jourSemaine): void {
        // Vérifie si la table menu_templates existe
        $check = $this->pdo->query("SHOW TABLES LIKE 'menu_templates'")->fetchColumn();
        if (!$check) return;

        // Récupère le template du jour (1=lun...5=ven)
        $stmt = $this->pdo->prepare(
            "SELECT * FROM menu_templates WHERE jour_semaine = :jour ORDER BY categorie, nom"
        );
        $stmt->execute([':jour' => $jourSemaine]);
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($templates)) return;

        // Copie chaque plat template dans le nouveau menu
        $insert = $this->pdo->prepare(
            "INSERT INTO plats
             (menu_id, categorie, nom, description, points, prix_supp, stock,
              vegetarien, halal, sans_porc, sans_gluten, calories, allergenes)
             VALUES
             (:menu_id, :categorie, :nom, :description, :points, :prix_supp, :stock,
              :vegetarien, :halal, :sans_porc, :sans_gluten, :calories, :allergenes)"
        );
        foreach ($templates as $t) {
            $insert->execute([
                ':menu_id'    => $menuId,
                ':categorie'  => $t['categorie'],
                ':nom'        => $t['nom'],
                ':description'=> $t['description'],
                ':points'     => $t['points'],
                ':prix_supp'  => $t['prix_supp'],
                ':stock'      => $t['stock_defaut'],
                ':vegetarien' => $t['vegetarien'],
                ':halal'      => $t['halal'],
                ':sans_porc'  => $t['sans_porc'],
                ':sans_gluten'=> $t['sans_gluten'],
                ':calories'   => $t['calories'],
                ':allergenes' => $t['allergenes'],
            ]);
        }
    }

    /**
     * Retourne tous les plats d'un menu, avec filtres optionnels.
     */
    public function getPlatsByMenu(int $menuId, array $filtres = []): array {
        $sql = "SELECT * FROM plats WHERE menu_id = :menu_id";
        $params = ['menu_id' => $menuId];

        if (!empty($filtres['vegetarien'])) {
            $sql .= " AND vegetarien = 1";
        }
        if (!empty($filtres['halal'])) {
            $sql .= " AND halal = 1";
        }
        if (!empty($filtres['sans_porc'])) {
            $sql .= " AND sans_porc = 1";
        }
        if (!empty($filtres['sans_gluten'])) {
            $sql .= " AND sans_gluten = 1";
        }
        if (!empty($filtres['search'])) {
            $sql .= " AND (nom LIKE :search OR description LIKE :search2)";
            $params['search']  = '%' . $filtres['search'] . '%';
            $params['search2'] = '%' . $filtres['search'] . '%';
        }

        $sql .= " ORDER BY FIELD(categorie,'Entrée','Plat principal','Dessert','Supplément'), nom";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Décrémenter le stock d'un plat après commande.
     */
    public function decrementStock(int $platId): void {
        $this->pdo->prepare("UPDATE plats SET stock = GREATEST(stock - 1, 0) WHERE id = :id")
                  ->execute(['id' => $platId]);
    }

    /**
     * Ajoutez un plat.
     */
    public function addPlat(array $data): bool {
        $sql = "INSERT INTO plats (menu_id, categorie, nom, description, points, prix_supp, stock, vegetarien, halal, sans_porc, sans_gluten, calories, allergenes) 
                VALUES (:menu_id, :categorie, :nom, :description, :points, :prix_supp, :stock, :vegetarien, :halal, :sans_porc, :sans_gluten, :calories, :allergenes)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':menu_id' => $data['menu_id'],
            ':categorie' => $data['categorie'],
            ':nom' => $data['nom'],
            ':description' => $data['description'],
            ':points' => $data['points'],
            ':prix_supp' => ($data['prix_supp'] !== '' && $data['prix_supp'] !== null) ? (float)$data['prix_supp'] : null,
            ':stock' => (int)$data['stock'],
            ':vegetarien' => !empty($data['vegetarien']) ? 1 : 0,
            ':halal' => !empty($data['halal']) ? 1 : 0,
            ':sans_porc' => !empty($data['sans_porc']) ? 1 : 0,
            ':sans_gluten' => !empty($data['sans_gluten']) ? 1 : 0,
            ':calories' => !empty($data['calories']) ? (int)$data['calories'] : null,
            ':allergenes' => $data['allergenes'] ?? null
        ]);
    }

    public function updatePlatStockEtPoints(int $id, int $stock, int $points, ?float $prix_supp): bool {
        $sql = "UPDATE plats SET stock = :stock, points = :points, prix_supp = :prix_supp WHERE id = :id";
        return $this->pdo->prepare($sql)->execute([
            ':stock' => $stock,
            ':points' => $points,
            ':prix_supp' => $prix_supp,
            ':id' => $id
        ]);
    }

    public function deletePlat(int $id): bool {
        return $this->pdo->prepare("DELETE FROM plats WHERE id = :id")->execute([':id' => $id]);
    }

    /**
     * Calcule le statut d'un plat selon son stock.
     */
    public static function statutStock(int $stock): string {
        if ($stock <= 0)  return 'Épuisé';
        if ($stock <= 10) return 'Bientôt épuisé';
        return 'Disponible';
    }
}
