<?php
// admin/sa_logs.php — Logs d'activité
// Variables : $logs_recents, $kpi
?>

<div class="sa-section-title">
    <i class="fas fa-history"></i> Journal d'activité
    <span><?= $kpi['logs'] ?> entrées</span>
</div>

<div class="sa-card">
    <div class="sa-card-hd">
        <div class="sa-card-title"><i class="fas fa-stream"></i> 50 dernières actions</div>
        <form method="POST" onsubmit="return confirm('Vider tous les logs ? Action irréversible.')">
            <input type="hidden" name="action" value="vider_logs">
            <button type="submit" class="sa-btn danger sm">
                <i class="fas fa-trash"></i> Vider les logs
            </button>
        </form>
    </div>
    <div class="sa-table-wrap">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>Date / Heure</th>
                    <th>Utilisateur</th>
                    <th>Action</th>
                    <th>Table</th>
                    <th>Détails</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs_recents)): ?>
                <tr>
                    <td colspan="6">
                        <div class="sa-empty">
                            <i class="fas fa-history"></i>
                            <p>Aucun log enregistré</p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($logs_recents as $log):
                    $role_color = match($log['user_role'] ?? '') {
                        'super_admin' => 'var(--gold)',
                        'admin'       => 'var(--amber)',
                        'livreur'     => 'var(--elec)',
                        default       => 'var(--tx3)',
                    };
                ?>
                <tr>
                    <td style="white-space:nowrap;font-size:.75rem;color:var(--tx3);font-family:monospace;">
                        <?= date('d/m H:i:s', strtotime($log['date_action'])) ?>
                    </td>
                    <td>
                        <?php if ($log['user_nom']): ?>
                        <div style="font-weight:600;color:var(--tx1);font-size:.8rem;"><?= htmlspecialchars(mb_substr($log['user_nom'],0,20)) ?></div>
                        <div style="font-size:.68rem;" style="color:<?= $role_color ?>;">
                            <span style="color:<?= $role_color ?>;"><?= htmlspecialchars(str_replace('_',' ',ucfirst($log['user_role'] ?? ''))) ?></span>
                        </div>
                        <?php else: ?>
                        <span style="color:var(--tx3);font-size:.78rem;font-style:italic;">Système</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="sa-badge elec" style="font-size:.68rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= htmlspecialchars(mb_substr($log['action'],0,30)) ?>
                        </span>
                    </td>
                    <td style="font-family:monospace;font-size:.72rem;color:var(--purple);">
                        <?= $log['table_affectee'] ? htmlspecialchars($log['table_affectee']) : '—' ?>
                    </td>
                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.75rem;color:var(--tx3);" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                        <?= htmlspecialchars(mb_substr($log['details'] ?? '—', 0, 40)) ?>
                    </td>
                    <td style="font-family:monospace;font-size:.72rem;color:var(--tx3);">
                        <?= htmlspecialchars($log['ip_adresse'] ?? '—') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>