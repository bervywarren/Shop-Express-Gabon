<?php
// admin/sa_analytics.php — Analytiques & Revenus
// Variables : $kpi, $ca_12mois, $top_produits, $top_livreurs, $utilisateurs
?>

<div class="sa-section-title">
    <i class="fas fa-chart-line"></i> Analytiques & Revenus
</div>

<!-- KPI finances -->
<div class="kpi-grid" style="margin-bottom:2rem;">
    <div class="kpi-card" style="--accent:var(--gold);">
        <div class="kpi-icon-wrap" style="background:var(--gold-bg);"><i class="fas fa-coins" style="color:var(--gold);"></i></div>
        <div class="kpi-label">CA Total</div>
        <div class="kpi-value lg"><?= number_format($kpi['ca_total'],0,',',' ') ?> <span style="font-size:.8rem;font-weight:400;color:var(--tx3);">FCFA</span></div>
        <div class="kpi-sub">Toutes livraisons confirmées</div>
    </div>
    <div class="kpi-card" style="--accent:var(--elec);">
        <div class="kpi-icon-wrap" style="background:var(--elec-bg);"><i class="fas fa-calendar-day" style="color:var(--elec);"></i></div>
        <div class="kpi-label">CA Ce Mois</div>
        <div class="kpi-value lg"><?= number_format($kpi['ca_mois'],0,',',' ') ?> <span style="font-size:.8rem;font-weight:400;color:var(--tx3);">FCFA</span></div>
        <div class="kpi-sub"><?= date('F Y') ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--green);">
        <div class="kpi-icon-wrap" style="background:var(--green-bg);"><i class="fas fa-circle-check" style="color:var(--green);"></i></div>
        <div class="kpi-label">Commandes Livrées</div>
        <div class="kpi-value"><?= $kpi['cmd_livree'] ?></div>
        <div class="kpi-sub">sur <?= $kpi['commandes'] ?> total</div>
    </div>
    <div class="kpi-card" style="--accent:var(--purple);">
        <div class="kpi-icon-wrap" style="background:var(--purple-bg);"><i class="fas fa-calculator" style="color:var(--purple);"></i></div>
        <div class="kpi-label">Panier Moyen</div>
        <?php
        $panier_moy = $kpi['cmd_livree'] > 0 ? $kpi['ca_total'] / $kpi['cmd_livree'] : 0;
        ?>
        <div class="kpi-value lg"><?= number_format($panier_moy,0,',',' ') ?> <span style="font-size:.8rem;font-weight:400;color:var(--tx3);">FCFA</span></div>
        <div class="kpi-sub">par commande livrée</div>
    </div>
</div>

<!-- Graphique 12 mois -->
<div class="sa-card" style="margin-bottom:1.5rem;">
    <div class="sa-card-hd">
        <div class="sa-card-title"><i class="fas fa-chart-area"></i> Évolution CA & Commandes - 12 mois</div>
    </div>
    <div class="sa-card-body">
        <div class="chart-wrap" style="height:280px;">
            <canvas id="ca12Chart"></canvas>
        </div>
    </div>
</div>

<!-- Top produits + Top clients -->
<div class="g2" style="margin-bottom:1.5rem;align-items:start;">

    <!-- Top produits -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-box"></i> Top 8 produits vendus</div>
        </div>
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead><tr><th>#</th><th>Produit</th><th>Vendus</th><th>CA</th></tr></thead>
                <tbody>
                    <?php if (empty($top_produits)): ?>
                    <tr><td colspan="4"><div class="sa-empty"><i class="fas fa-box-open"></i><p>Aucune vente</p></div></td></tr>
                    <?php else: ?>
                    <?php foreach ($top_produits as $i => $p): ?>
                    <tr>
                        <td style="font-weight:800;font-family:'Playfair Display', Georgia, serif;color:var(--tx3);"><?= $i+1 ?></td>
                        <td style="color:var(--tx1);font-weight:500;"><?= htmlspecialchars(mb_substr($p['nom'],0,28)).(mb_strlen($p['nom'])>28?'…':'') ?></td>
                        <td><span class="sa-badge gold"><?= number_format($p['vendu']) ?></span></td>
                        <td style="white-space:nowrap;color:var(--gold-lt);font-weight:600;font-size:.8rem;">
                            <?= number_format($p['ca'],0,',',' ') ?> F
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top clients -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-users"></i> Top clients</div>
        </div>
        <div class="sa-table-wrap">
            <?php
            $top_clients = $pdo->query("
                SELECT u.nom, u.email, COUNT(c.id) AS nb, IFNULL(SUM(c.montant_total),0) AS total
                FROM utilisateurs u
                JOIN commandes c ON c.utilisateur_id=u.id AND c.statut='livree'
                WHERE u.role='client'
                GROUP BY u.id ORDER BY total DESC LIMIT 8
            ")->fetchAll();
            ?>
            <table class="sa-table">
                <thead><tr><th>#</th><th>Client</th><th>Cmd</th><th>Total dépensé</th></tr></thead>
                <tbody>
                    <?php if (empty($top_clients)): ?>
                    <tr><td colspan="4"><div class="sa-empty"><i class="fas fa-user"></i><p>Aucune donnée</p></div></td></tr>
                    <?php else: ?>
                    <?php foreach ($top_clients as $i => $cl): ?>
                    <tr>
                        <td style="font-weight:800;font-family:'Playfair Display', Georgia, serif;color:var(--tx3);"><?= $i+1 ?></td>
                        <td>
                            <div style="font-weight:600;color:var(--tx1);font-size:.82rem;"><?= htmlspecialchars(mb_substr($cl['nom'],0,22)) ?></div>
                            <div style="font-size:.7rem;color:var(--tx3);"><?= htmlspecialchars(mb_substr($cl['email'],0,24)) ?></div>
                        </td>
                        <td><span class="sa-badge blue"><?= $cl['nb'] ?></span></td>
                        <td style="white-space:nowrap;color:var(--green);font-weight:600;font-size:.8rem;">
                            <?= number_format($cl['total'],0,',',' ') ?> F
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>