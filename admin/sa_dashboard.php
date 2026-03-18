<?php
// admin/sa_dashboard.php — Vue d'ensemble
// Variables disponibles : $kpi, $ca_12mois, $cmds_recentes, $top_produits
?>

<!-- Hero -->
<div class="sa-hero">
    <div>
        <div class="sa-hero-title">
            Bonjour, <span class="sa-hero-gold"><?= htmlspecialchars(explode(' ', $super_nom)[0]) ?></span> 
        </div>
        <div class="sa-hero-sub">
            Voici l'état de votre plateforme au <?= date('d/m/Y à H:i') ?>
        </div>
    </div>
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <a href="commandes.php" class="sa-btn primary">
            <i class="fas fa-cart-shopping"></i> Gérer les commandes
        </a>
        <a href="?tab=analytics" class="sa-btn ghost">
            <i class="fas fa-chart-line"></i> Analytiques
        </a>
    </div>
</div>

<!-- KPI -->
<div class="kpi-grid">
    <?php
    $kpis_list = [
        ['CA Total',    number_format($kpi['ca_total'],0,',',' ').' FCFA', 'lg', 'fa-coins',       '--gold',   'fa-arrow-up',  number_format($kpi['ca_mois'],0,',',' ').' FCFA ce mois'],
        ['Commandes',   $kpi['commandes'],   '', 'fa-cart-shopping', '--elec',   null, $kpi['cmd_attente'].' en attente'],
        ['Livrées',     $kpi['cmd_livree'],  '', 'fa-circle-check',  '--green',  null, 'sur '.$kpi['commandes'].' total'],
        ['Clients',     $kpi['clients'],     '', 'fa-users',         '--purple', null, $kpi['admins'].' admin(s)'],
        ['Livreurs',    $kpi['livreurs'],    '', 'fa-motorcycle',    '--amber',  null, $kpi['livreurs_dispo'].' disponible(s)'],
        ['Produits',    $kpi['produits'],    '', 'fa-box',           '--elec',   null, $kpi['rupture'].' rupture(s)'],
        ['Notifications',$kpi['notifs_nl'],  '', 'fa-bell',          '--red',    null, 'non lues'],
        ['Logs',        $kpi['logs'],        '', 'fa-history',       '--tx3',    null, 'entrées'],
    ];
    foreach ($kpis_list as [$label, $val, $size, $icon, $accent, $trend, $sub]):
    ?>
    <div class="kpi-card" style="--accent:var(<?= $accent ?>);--accent-bg:rgba(var(<?= $accent ?>-rgb,100,100,100),.1);">
        <div class="kpi-icon-wrap" style="background:rgba(255,255,255,.05);">
            <i class="fas <?= $icon ?>" style="color:var(<?= $accent ?>);"></i>
        </div>
        <div class="kpi-label"><?= $label ?></div>
        <div class="kpi-value <?= $size ?>"><?= $val ?></div>
        <?php if ($sub): ?>
        <div class="kpi-sub"><?= $sub ?></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Graphique CA + Commandes récentes -->
<div class="g2" style="margin-bottom:1.5rem;align-items:start;">

    <!-- Graphique CA -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-chart-bar"></i> CA mensuel</div>
            <a href="?tab=analytics" class="sa-btn ghost sm">Voir tout</a>
        </div>
        <div class="sa-card-body">
            <div class="chart-wrap" style="height:220px;">
                <canvas id="caChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Top 5 produits -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-trophy"></i> Top produits</div>
        </div>
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produit</th>
                        <th>Vendus</th>
                        <th>CA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($top_produits)): ?>
                    <tr><td colspan="4"><div class="sa-empty"><i class="fas fa-box-open"></i><p>Aucune vente</p></div></td></tr>
                    <?php else: ?>
                    <?php foreach (array_slice($top_produits, 0, 5) as $i => $p): ?>
                    <tr>
                        <td>
                            <span style="font-family:'Playfair Display', Georgia, serif;font-weight:800;font-size:.9rem;color:<?= $i===0?'var(--gold)':($i===1?'#94a3b8':($i===2?'#cd7c51':'var(--tx3)')) ?>;">
                                <?= $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':'#'.($i+1))) ?>
                            </span>
                        </td>
                        <td style="color:var(--tx1);font-weight:500;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= htmlspecialchars($p['nom']) ?>
                        </td>
                        <td><span class="sa-badge gold"><?= $p['vendu'] ?></span></td>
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
</div>

<!-- Commandes récentes -->
<div class="sa-card">
    <div class="sa-card-hd">
        <div class="sa-card-title"><i class="fas fa-clock-rotate-left"></i> Dernières commandes</div>
        <a href="commandes.php" class="sa-btn ghost sm">Voir toutes</a>
    </div>
    <div class="sa-table-wrap">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Client</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cmds_recentes)): ?>
                <tr><td colspan="6"><div class="sa-empty"><i class="fas fa-shopping-cart"></i><p>Aucune commande</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($cmds_recentes as $c):
                    $badge = match($c['statut']) {
                        'en_attente'   => ['amber', 'En attente'],
                        'confirmee'    => ['blue',  'Confirmée'],
                        'en_livraison' => ['elec',  'En livraison'],
                        'livree'       => ['green', 'Livrée'],
                        'annulee'      => ['red',   'Annulée'],
                        default        => ['muted', $c['statut']],
                    };
                ?>
                <tr>
                    <td style="font-family:'Playfair Display', Georgia, serif;font-weight:700;color:var(--tx1);">
                        #<?= str_pad($c['id'],5,'0',STR_PAD_LEFT) ?>
                    </td>
                    <td style="color:var(--tx1);"><?= htmlspecialchars($c['client_nom'] ?? '—') ?></td>
                    <td style="white-space:nowrap;color:var(--gold-lt);font-weight:600;">
                        <?= number_format($c['montant_total'],0,',',' ') ?> FCFA
                    </td>
                    <td><span class="sa-badge <?= $badge[0] ?>"><?= $badge[1] ?></span></td>
                    <td style="white-space:nowrap;color:var(--tx3);font-size:.78rem;">
                        <?= date('d/m/Y H:i', strtotime($c['date_commande'])) ?>
                    </td>
                    <td>
                        <a href="commandes.php?id=<?= $c['id'] ?>" class="sa-btn ghost sm">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Widget Marketplace dans Super Admin ─────────────────────── -->
<?php
$mp_data = ['boutiques'=>0,'vendeurs'=>0,'commandes'=>0,'ca'=>0,'commissions'=>0,'demandes'=>0];
try {
    $mp_data['boutiques']  = $pdo->query("SELECT COUNT(*) FROM boutiques WHERE statut='active'")->fetchColumn();
    $mp_data['vendeurs']   = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='vendeur'")->fetchColumn();
    $mp_data['commandes']  = $pdo->query("SELECT COUNT(*) FROM commandes_mp WHERE statut NOT IN ('annulee')")->fetchColumn();
    $mp_data['ca']         = $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes_mp WHERE statut='livree'")->fetchColumn();
    $mp_data['commissions']= $pdo->query("SELECT IFNULL(SUM(montant_commission),0) FROM commandes_mp WHERE statut='livree'")->fetchColumn();
    $mp_data['demandes']   = $pdo->query("SELECT COUNT(*) FROM demandes_vendeur WHERE statut='en_attente'")->fetchColumn();
} catch (Exception $e) {}
?>
<div style="margin-top:2rem;">
    <div class="sa-section-title">
        <i class="fas fa-store-alt"></i> GabonMarket — Marketplace
        <?php if ($mp_data['demandes'] > 0): ?>
        <span style="background:var(--red);color:#fff;font-size:.68rem;font-weight:800;padding:.15rem .55rem;border-radius:20px;margin-left:.25rem;">
            <?= $mp_data['demandes'] ?> demande<?= $mp_data['demandes']>1?'s':'' ?> en attente
        </span>
        <?php endif; ?>
    </div>

    <div class="kpi-grid" style="margin-bottom:1.5rem;">
        <div class="kpi-card" style="--accent:var(--gold);">
            <div class="kpi-icon-wrap" style="background:var(--gold-bg);"><i class="fas fa-store" style="color:var(--gold);"></i></div>
            <div class="kpi-label">Boutiques actives</div>
            <div class="kpi-value"><?= $mp_data['boutiques'] ?></div>
            <div class="kpi-sub"><?= $mp_data['vendeurs'] ?> vendeur<?= $mp_data['vendeurs']!=1?'s':'' ?> inscrits</div>
        </div>
        <div class="kpi-card" style="--accent:var(--elec);">
            <div class="kpi-icon-wrap" style="background:var(--elec-bg);"><i class="fas fa-cart-shopping" style="color:var(--elec);"></i></div>
            <div class="kpi-label">Commandes MP</div>
            <div class="kpi-value"><?= $mp_data['commandes'] ?></div>
        </div>
        <div class="kpi-card" style="--accent:var(--green);">
            <div class="kpi-icon-wrap" style="background:var(--green-bg);"><i class="fas fa-coins" style="color:var(--green);"></i></div>
            <div class="kpi-label">CA Marketplace</div>
            <div class="kpi-value lg"><?= number_format($mp_data['ca'],0,',',' ') ?> <span style="font-size:.7rem;color:var(--tx3);">FCFA</span></div>
        </div>
        <div class="kpi-card" style="--accent:var(--amber);">
            <div class="kpi-icon-wrap" style="background:var(--amber-bg);"><i class="fas fa-percentage" style="color:var(--amber);"></i></div>
            <div class="kpi-label">Commissions perçues</div>
            <div class="kpi-value lg"><?= number_format($mp_data['commissions'],0,',',' ') ?> <span style="font-size:.7rem;color:var(--tx3);">FCFA</span></div>
        </div>
    </div>

    <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <a href="http://localhost/marketplace/admin/vendeurs.php" class="sa-btn primary">
            <i class="fas fa-store-alt"></i> Gérer les vendeurs
        </a>
        <a href="http://localhost/marketplace" target="_blank" class="sa-btn ghost">
            <i class="fas fa-external-link-alt"></i> Voir la marketplace
        </a>
        <a href="http://localhost/marketplace/produits.php" target="_blank" class="sa-btn ghost">
            <i class="fas fa-box"></i> Catalogue marketplace
        </a>
    </div>
</div>