<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="container" style="padding-top:36px;min-height:calc(100vh - 150px);">

    <!-- En-tête -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px;">
        <div>
            <a href="index.php?page=home" style="color:var(--muted);text-decoration:none;font-size:13px;">← Retour au tableau de bord</a>
            <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);margin:6px 0 4px;">👥 Gestion des utilisateurs</h1>
            <p style="color:var(--muted);">Consultez, recherchez et filtrez tous les comptes.</p>
        </div>
        <a href="index.php?page=admin_users&action=export_pdf&search=<?= urlencode($_GET['search'] ?? '') ?>&filter=<?= urlencode($_GET['filter'] ?? 'tous') ?>"
           target="_blank"
           class="primary-btn" style="text-decoration:none;">
            📄 Exporter en PDF
        </a>
    </div>

    <!-- Statistiques -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:28px;">
        <?php
        $kpis = [
            ['icon'=>'👥','val'=>$stats['total']??0,        'label'=>'Total utilisateurs', 'color'=>'#3b82f6'],
            ['icon'=>'🛠️','val'=>$stats['admins']??0,       'label'=>'Administrateurs',    'color'=>'#E30613'],
            ['icon'=>'🎓','val'=>$stats['etudiants']??0,    'label'=>'Étudiants',          'color'=>'#8b5cf6'],
            ['icon'=>'✅','val'=>$stats['boursiers']??0,    'label'=>'Boursiers',          'color'=>'#16a34a'],
            ['icon'=>'🔶','val'=>$stats['non_boursiers']??0,'label'=>'Non-boursiers',      'color'=>'#f59e0b'],
            ['icon'=>'📧','val'=>$stats['confirmes']??0,    'label'=>'Comptes activés',    'color'=>'#0ea5e9'],
        ];
        foreach ($kpis as $k): ?>
        <div style="background:var(--card);border:1px solid var(--border);border-top:4px solid <?= $k['color'] ?>;border-radius:14px;padding:16px;text-align:center;box-shadow:var(--shadow);">
            <div style="font-size:26px;margin-bottom:6px;"><?= $k['icon'] ?></div>
            <div style="font-size:24px;font-weight:800;color:<?= $k['color'] ?>;"><?= $k['val'] ?></div>
            <div style="font-size:12px;color:var(--muted);margin-top:4px;"><?= $k['label'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Recherche + Filtres -->
    <form method="GET" action="index.php" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:flex-end;">
        <input type="hidden" name="page" value="admin_users">
        <div style="flex:1;min-width:200px;">
            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:5px;">🔍 Recherche</label>
            <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                   placeholder="Nom, prénom ou email..."
                   style="width:100%;padding:11px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;">
        </div>
        <div>
            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:5px;">🎚️ Filtre</label>
            <select name="filter" style="padding:11px 14px;border:2px solid var(--border);border-radius:10px;font-size:14px;outline:none;cursor:pointer;background:#fff;">
                <?php
                $filters = [
                    'tous'        => 'Tous les utilisateurs',
                    'admin'       => 'Admins uniquement',
                    'etudiant'    => 'Étudiants uniquement',
                    'boursier'    => 'Boursiers',
                    'non_boursier'=> 'Non-boursiers',
                ];
                $currentFilter = $_GET['filter'] ?? 'tous';
                foreach ($filters as $val => $label): ?>
                    <option value="<?= $val ?>" <?= $currentFilter === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="primary-btn">Filtrer</button>
        <?php if (!empty($_GET['search']) || ($currentFilter !== 'tous')): ?>
            <a href="index.php?page=admin_users" style="padding:11px 16px;background:var(--surface);border:2px solid var(--border);border-radius:10px;font-size:14px;text-decoration:none;color:var(--text);font-weight:600;">✕ Réinitialiser</a>
        <?php endif; ?>
    </form>

    <!-- Résultat count -->
    <div style="font-size:13px;color:var(--muted);margin-bottom:12px;">
        <?= $total ?> utilisateur(s) trouvé(s) · Page <?= $page ?> / <?= max(1,$totalPages) ?>
    </div>

    <!-- Tableau -->
    <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;box-shadow:var(--shadow);">
        <?php if (empty($users)): ?>
            <div style="padding:50px;text-align:center;color:var(--muted);">
                <div style="font-size:40px;margin-bottom:12px;">😕</div>
                <p>Aucun utilisateur trouvé.</p>
            </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--surface);border-bottom:2px solid var(--border);">
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">#</th>
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">Nom complet</th>
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">Email</th>
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">Rôle</th>
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">Statut</th>
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">Compte</th>
                    <th style="padding:14px 16px;text-align:left;font-size:13px;color:var(--muted);font-weight:700;">Solde Izly</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $i => $u):
                $isAdmin  = $u['role'] === 'admin';
                $isBoursier = !$isAdmin && $u['boursier'];
                $confirmed  = ($u['email_confirmed'] ?? 1) == 1;
            ?>
                <tr style="border-bottom:1px solid var(--border);transition:background 0.15s;" onmouseover="this.style.background='var(--surface)'" onmouseout="this.style.background=''">
                    <td style="padding:14px 16px;color:var(--muted);font-size:13px;"><?= $u['id'] ?></td>
                    <td style="padding:14px 16px;">
                        <div style="font-weight:700;font-size:14px;"><?= htmlspecialchars(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')) ?></div>
                    </td>
                    <td style="padding:14px 16px;font-size:13px;color:var(--muted);"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="padding:14px 16px;">
                        <?php if ($isAdmin): ?>
                            <span style="background:#fee2e2;color:#b91c1c;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700;">🛠️ Admin</span>
                        <?php else: ?>
                            <span style="background:#eff6ff;color:#1d4ed8;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700;">🎓 Étudiant</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;">
                        <?php if ($isAdmin): ?>
                            <span style="color:var(--muted);font-size:13px;">—</span>
                        <?php elseif ($isBoursier): ?>
                            <span style="background:#dcfce7;color:#166534;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700;">✅ Boursier</span>
                        <?php else: ?>
                            <span style="background:#fef3c7;color:#92400e;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700;">🔶 Non-boursier</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;">
                        <?php if ($confirmed): ?>
                            <span style="color:#16a34a;font-size:13px;font-weight:600;">✅ Activé</span>
                        <?php else: ?>
                            <span style="color:#f59e0b;font-size:13px;font-weight:600;">⏳ En attente</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:14px 16px;font-weight:700;color:var(--primary);">
                        <?= $isAdmin ? '—' : number_format((float)($u['izly_balance'] ?? 0), 2, ',', ' ') . ' €' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="display:flex;justify-content:center;gap:8px;margin-top:24px;flex-wrap:wrap;">
        <?php for ($p = 1; $p <= $totalPages; $p++):
            $qs = http_build_query(['page'=>'admin_users','p'=>$p,'search'=>$_GET['search']??'','filter'=>$_GET['filter']??'tous']);
        ?>
            <a href="index.php?<?= $qs ?>"
               style="padding:9px 16px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;
                      <?= $p === $page
                          ? 'background:var(--primary);color:#fff;'
                          : 'background:var(--card);border:2px solid var(--border);color:var(--text);' ?>">
                <?= $p ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
