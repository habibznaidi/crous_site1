<?php
require_once "app/models/Menu.php";

class MenuController {
    public function index(): void {
        require_once "config/database.php";
        $pdo       = (new Database())->getConnection();
        $menuModel = new Menu($pdo);

        // 1. Vérifie si on est le weekend (0=dim, 6=sam)
        $jourSemaine = (int)date('w');
        $isWeekend   = ($jourSemaine === 0 || $jourSemaine === 6);

        // 2. Filtres GET
        $filtres = [
            'vegetarien'  => !empty($_GET['vegetarien']),
            'halal'       => !empty($_GET['halal']),
            'sans_porc'   => !empty($_GET['sans_porc']),
            'sans_gluten' => !empty($_GET['sans_gluten']),
            'search'      => trim($_GET['search'] ?? ''),
        ];

        $plats            = [];
        $noMenuAujourdhui = false;

        // 3. Menu du jour — crée automatiquement si absent (lundi-vendredi seulement)
        $menuDuJour = $isWeekend ? null : $menuModel->getOrCreateMenuDuJour();

        if ($menuDuJour) {
            $rawPlats = $menuModel->getPlatsByMenu((int)$menuDuJour['id'], $filtres);

            foreach ($rawPlats as &$p) {
                $p['statut']               = Menu::statutStock((int)$p['stock']);
                $p['est_supplement_payant'] = ((float)$p['prix_supp'] > 0);
            }
            unset($p);

            $plats = $rawPlats;
        } else {
            if (!$isWeekend) $noMenuAujourdhui = true;
        }

        require_once "app/views/menu/index.php";
    }
}
