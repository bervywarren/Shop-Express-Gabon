<?php
// admin/sa_delivery.php — Livreurs & Évaluations
// Variables : $top_livreurs, $kpi
?>

<div class="sa-section-title">
    <i class="fas fa-motorcycle"></i> Livreurs & Évaluations
    <span><?= $kpi['livreurs'] ?> livreurs</span>
</div>

<!-- Stats livreurs -->
<div class="kpi-grid" style="margin-bottom:2rem;">
    <div class="kpi-card" style="--accent:var(--amber);">
        <div class="kpi-icon-wrap" style="background:var(--amber-bg);"><i class="fas fa-motorcycle" style="color:var(--amber);"></i></div>
        <div class="kpi-label">Total livreurs</div>
        <div class="kpi-value"><?= $kpi['livreurs'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--green);">
        <div class="kpi-icon-wrap" style="background:var(--green-bg);"><i class="fas fa-circle-check" style="color:var(--green);"></i></div>
        <div class="kpi-label">Disponibles</div>
        <div class="kpi-value"><?= $kpi['livreurs_dispo'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--amber);">
        <div class="kpi-icon-wrap" style="background:var(--amber-bg);"><i class="fas fa-road" style="color:var(--amber);"></i></div>
        <div class="kpi-label">En course</div>
        <div class="kpi-value"><?= $kpi['livreurs'] - $kpi['livreurs_dispo'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--gold);">
        <div class="kpi-icon-wrap" style="background:var(--gold-bg);"><i class="fas fa-star" style="color:var(--gold);"></i></div>
        <div class="kpi-label">Livraisons totales</div>
        <div class="kpi-value"><?= $kpi['cmd_livree'] ?></div>
    </div>
</div>

<!-- Classement livreurs -->
<div class="sa-card">
    <div class="sa-card-hd">
        <div class="sa-card-title"><i class="fas fa-ranking-star"></i> Classement des livreurs</div>
        <a href="evaluations.php" class="sa-btn ghost sm">Évaluations détaillées</a>
    </div>
    <div class="sa-table-wrap">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>Rang</th>
                    <th>Livreur</th>
                    <th>Statut</th>
                    <th>Livraisons</th>
                    <th>Note moy.</th>
                    <th>Avis</th>
                    <th>Valeur livrée</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($top_livreurs)): ?>
                <tr><td colspan="7"><div class="sa-empty"><i class="fas fa-motorcycle"></i><p>Aucun livreur</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($top_livreurs as $i => $l):
                    $note = round($l['note_moy'], 1);
                    $stars = '';
                    for ($s = 1; $s <= 5; $s++) {
                        $stars .= $s <= $note
                            ? '<i class="fas fa-star" style="color:var(--gold);font-size:.65rem;"></i>'
                            : '<i class="far fa-star" style="color:var(--tx3);font-size:.65rem;"></i>';
                    }
                ?>
                <tr style="<?= $i===0?'background:rgba(232,160,32,.04);':'' ?>">
                    <td>
                        <span style="font-family:'Playfair Display', Georgia, serif;font-weight:800;font-size:1rem;color:<?= $i===0?'var(--gold)':($i===1?'#94a3b8':($i===2?'#cd7c51':'var(--tx3)')) ?>;">
                            <?= $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':'#'.($i+1))) ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem;">
                            <div class="u-ava" style="background:linear-gradient(135deg,#f59e0b,#c47a0a);">
                                <?= strtoupper(mb_substr($l['nom'],0,1)) ?>
                            </div>
                            <span style="color:var(--tx1);font-weight:600;font-size:.82rem;"><?= htmlspecialchars($l['nom']) ?></span>
                        </div>
                    </td>
                    <td>
                        <?php if ($l['statut'] === 'disponible'): ?>
                            <span class="sa-badge green"><i class="fas fa-circle" style="font-size:.4rem;"></i> Disponible</span>
                        <?php else: ?>
                            <span class="sa-badge amber"><i class="fas fa-circle" style="font-size:.4rem;"></i> En course</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="font-family:'Playfair Display', Georgia, serif;font-weight:700;color:var(--tx1);"><?= $l['nb_livraisons'] ?></span>
                    </td>
                    <td>
                        <?php if ($l['nb_avis'] > 0): ?>
                        <div style="display:flex;align-items:center;gap:.3rem;">
                            <?= $stars ?>
                            <span style="font-size:.75rem;color:var(--gold-lt);font-weight:600;margin-left:.2rem;"><?= number_format($note,1) ?></span>
                        </div>
                        <?php else: ?>
                        <span style="color:var(--tx3);font-size:.75rem;">Pas d'avis</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="sa-badge muted"><?= $l['nb_avis'] ?></span></td>
                    <td style="white-space:nowrap;color:var(--green);font-weight:600;font-size:.8rem;">
                        <?= number_format($l['valeur'],0,',',' ') ?> FCFA
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>