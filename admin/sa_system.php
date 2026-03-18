<?php
// admin/sa_system.php — Système & Maintenance
// Variables : $kpi, $pdo
$db_tables = $pdo->query("
    SELECT TABLE_NAME, TABLE_ROWS,
           ROUND((DATA_LENGTH + INDEX_LENGTH)/1024, 1) AS size_kb
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = '".DB_NAME."'
    ORDER BY TABLE_ROWS DESC
")->fetchAll();

$total_tables = count($db_tables);
$total_kb     = array_sum(array_column($db_tables, 'size_kb'));
?>

<div class="sa-section-title">
    <i class="fas fa-server"></i> Système & Maintenance
</div>

<!-- Infos système -->
<div class="kpi-grid" style="margin-bottom:2rem;">
    <div class="kpi-card" style="--accent:var(--elec);">
        <div class="kpi-icon-wrap" style="background:var(--elec-bg);"><i class="fas fa-database" style="color:var(--elec);"></i></div>
        <div class="kpi-label">Tables BDD</div>
        <div class="kpi-value"><?= $total_tables ?></div>
        <div class="kpi-sub"><?= $total_kb ?> Ko total</div>
    </div>
    <div class="kpi-card" style="--accent:var(--purple);">
        <div class="kpi-icon-wrap" style="background:var(--purple-bg);"><i class="fas fa-history" style="color:var(--purple);"></i></div>
        <div class="kpi-label">Logs activité</div>
        <div class="kpi-value"><?= $kpi['logs'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--amber);">
        <div class="kpi-icon-wrap" style="background:var(--amber-bg);"><i class="fas fa-bell" style="color:var(--amber);"></i></div>
        <div class="kpi-label">Notifs non lues</div>
        <div class="kpi-value"><?= $kpi['notifs_nl'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--green);">
        <div class="kpi-icon-wrap" style="background:var(--green-bg);"><i class="fas fa-circle-check" style="color:var(--green);"></i></div>
        <div class="kpi-label">PHP</div>
        <div class="kpi-value lg"><?= PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION ?></div>
    </div>
</div>

<div class="g2" style="align-items:start;margin-bottom:1.5rem;">

    <!-- Actions maintenance -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-tools"></i> Actions de maintenance</div>
        </div>
        <div class="sa-card-body" style="display:flex;flex-direction:column;gap:1rem;">

            <?php
            $actions = [
                ['vider_logs',         'fa-trash',     'Vider les logs d\'activité',      "Supprimer les {$kpi['logs']} entrées de logs",          'danger',  'system'],
                ['vider_notifications','fa-bell-slash', 'Supprimer notifs lues',           'Libérer les notifications déjà lues',                   'ghost',   'system'],
                ['vider_paniers',      'fa-cart-arrow-down','Vider tous les paniers',      'Vider les paniers de tous les clients',                  'danger',  'system'],
            ];
            foreach ($actions as [$act, $ic, $title, $desc, $style, $redir]): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem;background:var(--bg-hover);border:1px solid var(--bd);border-radius:var(--radius);gap:1rem;flex-wrap:wrap;">
                <div>
                    <div style="font-weight:600;font-size:.85rem;color:var(--tx1);display:flex;align-items:center;gap:.5rem;">
                        <i class="fas <?= $ic ?>" style="color:<?= $style==='danger'?'var(--red)':'var(--tx3)' ?>;"></i>
                        <?= $title ?>
                    </div>
                    <div style="font-size:.75rem;color:var(--tx3);margin-top:.2rem;"><?= $desc ?></div>
                </div>
                <form method="POST" onsubmit="return confirm('Confirmer : <?= addslashes($title) ?> ?')">
                    <input type="hidden" name="action" value="<?= $act ?>">
                    <button type="submit" class="sa-btn <?= $style ?> sm">
                        <i class="fas <?= $ic ?>"></i>
                        Exécuter
                    </button>
                </form>
            </div>
            <?php endforeach; ?>

            <!-- Infos serveur -->
            <div style="padding:1rem;background:var(--bg-hover);border:1px solid var(--bd);border-radius:var(--radius);">
                <div style="font-weight:600;font-size:.85rem;color:var(--tx1);margin-bottom:.75rem;display:flex;align-items:center;gap:.5rem;">
                    <i class="fas fa-info-circle" style="color:var(--elec);"></i> Informations serveur
                </div>
                <?php
                $infos = [
                    ['PHP',           PHP_VERSION],
                    ['Serveur OS',    php_uname('s').' '.php_uname('r')],
                    ['Date/Heure',    date('d/m/Y H:i:s')],
                    ['Base de données', DB_NAME],
                    ['upload_max_filesize', ini_get('upload_max_filesize')],
                    ['max_execution_time',  ini_get('max_execution_time').'s'],
                ];
                foreach ($infos as [$k, $v]):
                ?>
                <div class="sa-stat-row">
                    <span class="k"><?= $k ?></span>
                    <span class="v" style="font-family:monospace;font-size:.78rem;"><?= htmlspecialchars($v) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Tables BDD -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-database"></i> Tables de la base de données</div>
        </div>
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr><th>Table</th><th>Lignes</th><th>Taille</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($db_tables as $t): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:.78rem;color:var(--elec);"><?= htmlspecialchars($t['TABLE_NAME']) ?></td>
                        <td>
                            <span style="font-family:'Playfair Display', Georgia, serif;font-weight:700;color:var(--tx1);">
                                <?= number_format($t['TABLE_ROWS']) ?>
                            </span>
                        </td>
                        <td style="color:var(--tx3);font-size:.78rem;white-space:nowrap;"><?= $t['size_kb'] ?> Ko</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>