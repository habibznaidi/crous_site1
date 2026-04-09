<?php
require_once __DIR__ . '/../models/User.php';

class AdminUsersController
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../config/database.php';
        $db = new Database();
        $this->pdo = $db->getConnection();
    }

    // ── Liste des utilisateurs (avec recherche, filtre, pagination) ─
    public function index(): void
    {
        $search  = trim($_GET['search'] ?? '');
        $filter  = trim($_GET['filter'] ?? 'tous');   // tous | admin | etudiant | boursier | non_boursier
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 3;

        [$users, $total, $stats] = $this->getUsers($search, $filter, $page, $perPage);
        $totalPages = (int)ceil($total / $perPage);

        require __DIR__ . '/../views/admin/users.php';
    }

    // ── Export PDF ─────────────────────────────────────────────────
    public function exportPdf(): void
    {
        $search = trim($_GET['search'] ?? '');
        $filter = trim($_GET['filter'] ?? 'tous');

        [$users,,] = $this->getUsers($search, $filter, 1, 9999);

        // Génération HTML → PDF (via mPDF ou simple HTML printable)
        // On génère une page HTML spéciale qu'on envoie avec header PDF
        header('Content-Type: text/html; charset=UTF-8');
        // On génère une page auto-print qui se télécharge via le navigateur
        $this->renderPdfHtml($users, $search, $filter);
        exit;
    }

    // ── Données ────────────────────────────────────────────────────
    private function getUsers(string $search, string $filter, int $page, int $perPage): array
    {
        $where  = [];
        $params = [];

        if ($search !== '') {
            $where[]      = '(nom LIKE :s OR prenom LIKE :s2 OR email LIKE :s3)';
            $like          = "%$search%";
            $params[':s']  = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
        }

        switch ($filter) {
            case 'admin':        $where[] = "role = 'admin'";                  break;
            case 'etudiant':     $where[] = "role = 'etudiant'";               break;
            case 'boursier':     $where[] = "role='etudiant' AND boursier=1";  break;
            case 'non_boursier': $where[] = "role='etudiant' AND boursier=0";  break;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Total
        $countSql = "SELECT COUNT(*) FROM users $whereClause";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Résultats paginés
        $offset = ($page - 1) * $perPage;
        $sql    = "SELECT id, nom, prenom, email, role, boursier, izly_balance, email_confirmed
                   FROM users $whereClause ORDER BY id ASC LIMIT :limit OFFSET :offset";
        $stmt   = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Stats globales
        $stats = $this->pdo->query(
            "SELECT
                COUNT(*) as total,
                SUM(role='admin') as admins,
                SUM(role='etudiant') as etudiants,
                SUM(role='etudiant' AND boursier=1) as boursiers,
                SUM(role='etudiant' AND boursier=0) as non_boursiers,
                SUM(email_confirmed=1) as confirmes
             FROM users"
        )->fetch(PDO::FETCH_ASSOC);

        return [$users, $total, $stats];
    }

    // ── Template PDF imprimable ─────────────────────────────────────
    private function renderPdfHtml(array $users, string $search, string $filter): void
    {
        $date = date('d/m/Y H:i');
        $filterLabel = match($filter) {
            'admin'       => 'Admins uniquement',
            'etudiant'    => 'Étudiants uniquement',
            'boursier'    => 'Étudiants boursiers',
            'non_boursier'=> 'Étudiants non-boursiers',
            default       => 'Tous les utilisateurs',
        };
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">
        <title>Export Utilisateurs – CROUS Versailles</title>
        <style>
            body{font-family:Arial,sans-serif;font-size:13px;color:#222;margin:30px;}
            h1{color:#E30613;font-size:20px;margin-bottom:4px;}
            .meta{color:#666;font-size:12px;margin-bottom:20px;}
            table{width:100%;border-collapse:collapse;margin-top:10px;}
            th{background:#E30613;color:#fff;padding:8px 10px;text-align:left;font-size:12px;}
            td{padding:7px 10px;border-bottom:1px solid #eee;font-size:12px;}
            tr:nth-child(even) td{background:#f9fafb;}
            .badge-admin{background:#fee2e2;color:#b91c1c;padding:2px 8px;border-radius:20px;font-weight:700;}
            .badge-etudiant{background:#eff6ff;color:#1d4ed8;padding:2px 8px;border-radius:20px;}
            .badge-boursier{background:#dcfce7;color:#166534;padding:2px 7px;border-radius:20px;font-size:11px;}
            .badge-non{background:#fef3c7;color:#92400e;padding:2px 7px;border-radius:20px;font-size:11px;}
            @media print{@page{margin:15mm;}button{display:none!important;}}
        </style>
        </head><body onload="window.print()">
        <h1>🍽️ CROUS Versailles — Gestion des utilisateurs</h1>
        <div class="meta">Exporté le ' . $date . ' · Filtre : ' . htmlspecialchars($filterLabel) . ($search ? ' · Recherche : "' . htmlspecialchars($search) . '"' : '') . ' · ' . count($users) . ' utilisateur(s)</div>
        <button onclick="window.print()" style="background:#E30613;color:#fff;border:none;padding:8px 16px;border-radius:8px;cursor:pointer;margin-bottom:12px;">🖨️ Imprimer / Enregistrer PDF</button>
        <table>
            <thead><tr>
                <th>#</th><th>Nom</th><th>Prénom</th><th>Email</th>
                <th>Rôle</th><th>Statut</th><th>Compte</th><th>Solde Izly</th>
            </tr></thead>
            <tbody>';
        foreach ($users as $i => $u) {
            $role    = $u['role'] === 'admin' ? '<span class="badge-admin">Admin</span>' : '<span class="badge-etudiant">Étudiant</span>';
            $statut  = ($u['role'] === 'etudiant')
                ? ($u['boursier'] ? '<span class="badge-boursier">Boursier</span>' : '<span class="badge-non">Non-boursier</span>')
                : '—';
            $compte  = ($u['email_confirmed'] ?? 1) ? '✅ Activé' : '⏳ En attente';
            $solde   = number_format((float)($u['izly_balance'] ?? 0), 2, ',', ' ') . ' €';
            echo '<tr>
                <td>' . ($i + 1) . '</td>
                <td>' . htmlspecialchars($u['nom'] ?? '') . '</td>
                <td>' . htmlspecialchars($u['prenom'] ?? '') . '</td>
                <td>' . htmlspecialchars($u['email']) . '</td>
                <td>' . $role . '</td>
                <td>' . $statut . '</td>
                <td>' . $compte . '</td>
                <td>' . $solde . '</td>
            </tr>';
        }
        echo '</tbody></table></body></html>';
    }
}
