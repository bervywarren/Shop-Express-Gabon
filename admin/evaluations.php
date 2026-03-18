<?php
// =============================================
// admin/evaluations.php — Évaluations des livreurs par mois
// =============================================
require_once '../includes/config.php';
check_admin_access();

$mois_selectionne = $_GET['mois'] ?? date('Y-m');
$livreur_id_filtre = isset($_GET['livreur']) ? (int)$_GET['livreur'] : 0;

[$annee, $mois] = explode('-', $mois_selectionne);

// Liste des livreurs
$livreurs = $pdo->query("SELECT id, nom FROM utilisateurs WHERE role='livreur' ORDER BY nom")->fetchAll();

// Classement mensuel des livreurs (avec notes moyennes)
$sql_classement = "
    SELECT
        u.id,
        u.nom,
        u.statut,
        COUNT(DISTINCT c.id) AS nb_livraisons,
        COUNT(DISTINCT e.id) AS nb_evaluations,
        IFNULL(ROUND(AVG(e.note),2), 0) AS note_moy,
        IFNULL(ROUND(AVG(e.rapidite),2), 0) AS rapidite_moy,
        IFNULL(ROUND(AVG(e.politesse),2), 0) AS politesse_moy,
        IFNULL(ROUND(AVG(e.etat_colis),2), 0) AS etat_colis_moy,
        IFNULL(SUM(c.montant_total), 0) AS valeur_livree
    FROM utilisateurs u
    LEFT JOIN commandes c
        ON c.livreur_id = u.id
        AND c.statut = 'livree'
        AND YEAR(c.date_livraison) = :annee
        AND MONTH(c.date_livraison) = :mois
    LEFT JOIN evaluations_livreurs e
        ON e.livreur_id = u.id
        AND YEAR(e.date_evaluation) = :annee2
        AND MONTH(e.date_evaluation) = :mois2
    WHERE u.role = 'livreur'
    GROUP BY u.id
    ORDER BY note_moy DESC, nb_livraisons DESC
";
$stmt = $pdo->prepare($sql_classement);
$stmt->execute([':annee'=>$annee,':mois'=>$mois,':annee2'=>$annee,':mois2'=>$mois]);
$classement = $stmt->fetchAll();

// Évaluations détaillées d'un livreur spécifique
$evaluations_detail = [];
if ($livreur_id_filtre) {
    $stmt = $pdo->prepare("
        SELECT e.*, u.nom AS client_nom, c.adresse_livraison, c.montant_total,
               DATE_FORMAT(e.date_evaluation,'%d/%m/%Y') AS date_fmt
        FROM evaluations_livreurs e
        JOIN utilisateurs u ON e.client_id = u.id
        JOIN commandes c ON e.commande_id = c.id
        WHERE e.livreur_id = ?
          AND YEAR(e.date_evaluation) = ?
          AND MONTH(e.date_evaluation) = ?
        ORDER BY e.date_evaluation DESC
    ");
    $stmt->execute([$livreur_id_filtre, $annee, $mois]);
    $evaluations_detail = $stmt->fetchAll();
}

// Mois disponibles
$mois_dispo = $pdo->query("
    SELECT DISTINCT DATE_FORMAT(date_evaluation,'%Y-%m') AS mois
    FROM evaluations_livreurs ORDER BY mois DESC
")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($mois_selectionne, $mois_dispo)) {
    $mois_dispo[] = $mois_selectionne;
    rsort($mois_dispo);
}

include 'includes/header.php';

function etoiles($note) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($note >= $i) $html .= '<i class="fas fa-star" style="color:#f59e0b;font-size:.8rem;"></i>';
        elseif ($note >= $i - 0.5) $html .= '<i class="fas fa-star-half-alt" style="color:#f59e0b;font-size:.8rem;"></i>';
        else $html .= '<i class="far fa-star" style="color:#d1d5db;font-size:.8rem;"></i>';
    }
    return $html;
}
?>

<h1 class="page-title"><i class="fas fa-star"></i> Évaluations des Livreurs</h1>

<!-- Filtres -->
<div style="display:flex;gap:1rem;align-items:center;margin-bottom:2rem;flex-wrap:wrap;">
    <form method="GET" style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
        <div>
            <label style="font-size:.8rem;color:var(--slate-500);font-weight:600;display:block;margin-bottom:.3rem;">Mois</label>
            <select name="mois" class="form-control" onchange="this.form.submit()">
                <?php
                // Afficher les 12 derniers mois
                for ($i = 0; $i < 12; $i++) {
                    $m = date('Y-m', strtotime("-$i months"));
                    $label = strftime('%B %Y', strtotime("$m-01"));
                    echo "<option value='$m' ".($m===$mois_selectionne?'selected':'').">$label</option>";
                }
                ?>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;color:var(--slate-500);font-weight:600;display:block;margin-bottom:.3rem;">Livreur (détail)</label>
            <select name="livreur" class="form-control" onchange="this.form.submit()">
                <option value="">— Vue globale —</option>
                <?php foreach ($livreurs as $l): ?>
                <option value="<?= $l['id'] ?>" <?= $livreur_id_filtre==$l['id']?'selected':'' ?>>
                    <?= htmlspecialchars($l['nom']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<!-- ── Podium du mois ── -->
<?php if (!$livreur_id_filtre && !empty($classement)): ?>
<?php $top3 = array_slice(array_filter($classement, fn($l) => $l['nb_livraisons'] > 0), 0, 3); ?>
<?php if (!empty($top3)): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-bottom:2rem;">
    <?php
    $podium_styles = [
        ['🥇', 'linear-gradient(135deg,#f59e0b,#d97706)', 'white', 'Or'],
        ['🥈', 'linear-gradient(135deg,#94a3b8,#64748b)', 'white', 'Argent'],
        ['🥉', 'linear-gradient(135deg,#cd7c51,#a0522d)', 'white', 'Bronze'],
    ];
    foreach ($top3 as $i => $l):
        [$medal, $bg, $color, $rang] = $podium_styles[$i];
    ?>
    <div style="background:<?= $bg ?>;border-radius:16px;padding:1.5rem;text-align:center;color:<?= $color ?>;box-shadow:0 4px 16px rgba(0,0,0,.15);">
        <div style="font-size:2.5rem;margin-bottom:.5rem;"><?= $medal ?></div>
        <div style="font-size:1.1rem;font-weight:800;margin-bottom:.3rem;"><?= htmlspecialchars($l['nom']) ?></div>
        <div style="opacity:.9;font-size:.85rem;margin-bottom:.75rem;"><?= $rang ?> du mois</div>
        <div style="font-size:2rem;font-weight:900;"><?= number_format($l['note_moy'],1) ?>/5</div>
        <div style="opacity:.9;font-size:.8rem;margin-top:.3rem;"><?= $l['nb_livraisons'] ?> livraisons · <?= $l['nb_evaluations'] ?> avis</div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- ── Classement complet ── -->
<?php if (!$livreur_id_filtre): ?>
<div style="background:white;border-radius:12px;border:1px solid var(--slate-100);box-shadow:var(--shadow-subtle);overflow:hidden;margin-bottom:2rem;">
    <div class="table-header" style="padding:1.25rem 1.5rem;">
        <span class="table-title">
            <i class="fas fa-ranking-star"></i>
            Classement — <?= strftime('%B %Y', strtotime("$mois_selectionne-01")) ?>
        </span>
        <span class="badge badge-secondary"><?= count($classement) ?> livreurs</span>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Rang</th>
                <th>Livreur</th>
                <th>Livraisons</th>
                <th>Note globale</th>
                <th>Rapidité</th>
                <th>Politesse</th>
                <th>État colis</th>
                <th>Valeur livrée</th>
                <th>Détail</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($classement as $rang => $l): ?>
            <tr style="<?= $rang===0&&$l['nb_livraisons']>0?'background:#fffbeb;':'' ?>">
                <td>
                    <?php if ($l['nb_livraisons'] > 0): ?>
                    <span style="font-weight:800;color:<?= $rang===0?'#d97706':($rang===1?'#6b7280':'#a0522d') ?>;">
                        <?= $rang===0?'🥇':($rang===1?'🥈':($rang===2?'🥉':'#'.($rang+1))) ?>
                    </span>
                    <?php else: ?>
                    <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <div style="width:34px;height:34px;border-radius:50%;background:var(--p-100);color:var(--p-600);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;">
                            <?= strtoupper(mb_substr($l['nom'],0,1)) ?>
                        </div>
                        <div>
                            <strong style="font-size:.875rem;"><?= htmlspecialchars($l['nom']) ?></strong>
                            <p class="text-xs" style="color:<?= $l['statut']==='disponible'?'#10b981':'#f59e0b' ?>;">
                                <?= $l['statut']==='disponible'?'🟢 Disponible':'🟡 En course' ?>
                            </p>
                        </div>
                    </div>
                </td>
                <td>
                    <?php if ($l['nb_livraisons'] > 0): ?>
                    <strong><?= $l['nb_livraisons'] ?></strong>
                    <span class="text-muted text-xs"> (<?= $l['nb_evaluations'] ?> avis)</span>
                    <?php else: ?>
                    <span class="text-muted">Aucune</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($l['nb_evaluations'] > 0): ?>
                    <div><?= etoiles($l['note_moy']) ?></div>
                    <span style="font-size:.8rem;font-weight:700;color:#1f2937;"><?= number_format($l['note_moy'],1) ?>/5</span>
                    <?php else: ?>
                    <span class="text-muted text-sm">Pas d'avis</span>
                    <?php endif; ?>
                </td>
                <td><?= $l['nb_evaluations']>0?number_format($l['rapidite_moy'],1).'/5':'—' ?></td>
                <td><?= $l['nb_evaluations']>0?number_format($l['politesse_moy'],1).'/5':'—' ?></td>
                <td><?= $l['nb_evaluations']>0?number_format($l['etat_colis_moy'],1).'/5':'—' ?></td>
                <td><strong><?= number_format($l['valeur_livree'],0,',',' ') ?> F</strong></td>
                <td>
                    <a href="evaluations.php?mois=<?= $mois_selectionne ?>&livreur=<?= $l['id'] ?>"
                       class="btn btn-secondary btn-sm">
                        <i class="fas fa-eye"></i> Voir
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ── Détail évaluations d'un livreur ── -->
<?php if ($livreur_id_filtre): ?>
<?php
$livreur_info = array_filter($classement, fn($l) => $l['id'] == $livreur_id_filtre);
$livreur_info = reset($livreur_info);
?>
<div style="background:white;border-radius:12px;padding:1.5rem;border:1px solid var(--slate-100);box-shadow:var(--shadow-subtle);margin-bottom:2rem;">
    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <div style="width:56px;height:56px;border-radius:50%;background:var(--p-100);color:var(--p-600);display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800;">
            <?= strtoupper(mb_substr($livreur_info['nom'],0,1)) ?>
        </div>
        <div>
            <h2 style="margin:0;font-size:1.25rem;"><?= htmlspecialchars($livreur_info['nom']) ?></h2>
            <p class="text-muted text-sm">
                <?= $livreur_info['nb_livraisons'] ?> livraisons ·
                <?= $livreur_info['nb_evaluations'] ?> avis ·
                <?= strftime('%B %Y', strtotime("$mois_selectionne-01")) ?>
            </p>
        </div>
        <div style="margin-left:auto;display:flex;gap:.5rem;">
            <?php if ($livreur_info['nb_evaluations'] > 0): ?>
            <div style="text-align:center;background:var(--slate-50);border-radius:8px;padding:.75rem 1.25rem;">
                <div style="font-size:1.75rem;font-weight:800;color:#1f2937;"><?= number_format($livreur_info['note_moy'],1) ?></div>
                <div><?= etoiles($livreur_info['note_moy']) ?></div>
                <div class="text-xs text-muted">Note globale</div>
            </div>
            <?php endif; ?>
            <a href="evaluations.php?mois=<?= $mois_selectionne ?>" class="btn btn-secondary btn-sm" style="align-self:center;">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <?php if (!empty($evaluations_detail)): ?>
    <!-- Graphique radar -->
    <div style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;margin-bottom:1.5rem;align-items:center;">
        <div style="max-width:220px;margin:0 auto;width:100%;">
            <canvas id="radarChart"></canvas>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem;">
            <?php foreach (['rapidite_moy'=>'Rapidité','politesse_moy'=>'Politesse','etat_colis_moy'=>'État colis'] as $k=>$label): ?>
            <div style="text-align:center;background:var(--slate-50);border-radius:8px;padding:1rem;">
                <div style="font-size:1.4rem;font-weight:800;color:#1f2937;"><?= number_format($livreur_info[$k],1) ?>/5</div>
                <div style="font-size:.8rem;color:var(--slate-500);margin-top:.25rem;"><?= $label ?></div>
                <div style="margin-top:.4rem;"><?= etoiles($livreur_info[$k]) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Liste des évaluations -->
    <h3 style="margin-bottom:1rem;font-size:.95rem;color:var(--slate-600);">Avis clients détaillés</h3>
    <div style="display:flex;flex-direction:column;gap:.75rem;">
        <?php foreach ($evaluations_detail as $ev): ?>
        <div style="background:var(--slate-50);border-radius:8px;padding:1rem;border-left:3px solid <?= $ev['note']>=4?'#10b981':($ev['note']>=3?'#f59e0b':'#ef4444') ?>;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong style="font-size:.875rem;"><?= htmlspecialchars($ev['client_nom']) ?></strong>
                    <span class="text-muted text-xs" style="margin-left:.5rem;"><?= $ev['date_fmt'] ?></span>
                </div>
                <div style="display:flex;gap:1rem;font-size:.8rem;">
                    <span><?= etoiles($ev['note']) ?> <strong><?= $ev['note'] ?>/5</strong></span>
                    <span class="text-muted">Rapidité: <?= $ev['rapidite'] ?></span>
                    <span class="text-muted">Politesse: <?= $ev['politesse'] ?></span>
                    <span class="text-muted">Colis: <?= $ev['etat_colis'] ?></span>
                </div>
            </div>
            <?php if ($ev['commentaire']): ?>
            <p style="margin-top:.5rem;font-size:.85rem;color:var(--slate-600);font-style:italic;">
                "<?= htmlspecialchars($ev['commentaire']) ?>"
            </p>
            <?php endif; ?>
            <p class="text-xs text-muted" style="margin-top:.4rem;">
                Commande #<?= $ev['commande_id'] ?> · <?= number_format($ev['montant_total'],0,',',' ') ?> FCFA · <?= htmlspecialchars($ev['adresse_livraison']) ?>
            </p>
        </div>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    new Chart(document.getElementById('radarChart'), {
        type: 'radar',
        data: {
            labels: ['Note globale','Rapidité','Politesse','État colis'],
            datasets: [{
                data: [
                    <?= $livreur_info['note_moy'] ?>,
                    <?= $livreur_info['rapidite_moy'] ?>,
                    <?= $livreur_info['politesse_moy'] ?>,
                    <?= $livreur_info['etat_colis_moy'] ?>
                ],
                backgroundColor: 'rgba(99,102,241,.2)',
                borderColor: '#6366f1',
                pointBackgroundColor: '#6366f1',
            }]
        },
        options: {
            scales: { r: { min: 0, max: 5, ticks: { stepSize: 1 } } },
            plugins: { legend: { display: false } }
        }
    });
    </script>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-icon"><i class="fas fa-star-slash"></i></div>
        <h3>Aucune évaluation ce mois</h3>
        <p>Les clients pourront évaluer ce livreur après réception de leurs commandes.</p>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
