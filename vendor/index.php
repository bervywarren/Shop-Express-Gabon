<?php
// =============================================
// marketplace/vendor/index.php
// Dashboard vendeur — revenus temps réel
// =============================================
require_once '../includes/config.php';
check_vendor_access();

$vendeur_id = get_user_id();
$boutique   = get_boutique_by_vendeur($pdo, $vendeur_id);

// Si pas de boutique validée → attente
if (!$boutique || $boutique['statut'] !== 'active') {
    $statut_demande = 'inconnu';
    $stmt = $pdo->prepare("SELECT statut FROM demandes_vendeur WHERE utilisateur_id=? ORDER BY date_demande DESC LIMIT 1");
    $stmt->execute([$vendeur_id]);
    $dem = $stmt->fetch();
    $statut_demande = $dem['statut'] ?? 'en_attente';
    include '../includes/header.php';
    ?>
    <div class="mp-container" style="max-width:600px;text-align:center;padding:4rem 1rem;">
        <div style="font-size:4rem;margin-bottom:1rem;">
            <?= $statut_demande==='rejetee' ? '❌' : '⏳' ?>
        </div>
        <h2 style="margin-bottom:.75rem;">
            <?= $statut_demande==='rejetee' ? 'Demande rejetée' : 'Demande en cours d\'examen' ?>
        </h2>
        <p style="color:var(--tx3);margin-bottom:2rem;">
            <?php if ($statut_demande === 'rejetee'): ?>
                Votre demande a été rejetée. Contactez-nous pour plus d'informations.
            <?php else: ?>
                Notre équipe examine votre demande. Vous serez notifié par email dès validation (24-48h).
            <?php endif; ?>
        </p>
        <a href="../index.php" class="btn btn-primary">Retour à l'accueil</a>
    </div>
    <?php
    include '../includes/footer.php';
    exit;
}

$boutique_id = $boutique['id'];

// ── KPIs revenus ──────────────────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT
        COUNT(DISTINCT cm.id)        AS nb_commandes,
        IFNULL(SUM(d.montant_vendeur),0)     AS gains_total,
        IFNULL(SUM(d.montant_commission),0)  AS commissions_total,
        IFNULL(SUM(d.quantite),0)            AS articles_vendus
    FROM details_commande_mp d
    JOIN commandes_mp cm ON d.commande_id = cm.id AND cm.statut='livree'
    WHERE d.vendeur_id = ?
");
$stmt->execute([$vendeur_id]);
$kpi = $stmt->fetch();

// KPI ce mois
$stmt = $pdo->prepare("
    SELECT
        COUNT(DISTINCT cm.id) AS nb_mois,
        IFNULL(SUM(d.montant_vendeur),0) AS gains_mois
    FROM details_commande_mp d
    JOIN commandes_mp cm ON d.commande_id = cm.id AND cm.statut='livree'
    WHERE d.vendeur_id = ?
    AND MONTH(cm.date_commande)=MONTH(CURRENT_DATE)
    AND YEAR(cm.date_commande)=YEAR(CURRENT_DATE)
");
$stmt->execute([$vendeur_id]);
$kpi_mois = $stmt->fetch();

// Commandes en attente
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT cm.id) FROM commandes_mp cm
    JOIN details_commande_mp d ON d.commande_id=cm.id
    WHERE d.vendeur_id=? AND cm.statut IN ('en_attente','confirmee','en_livraison')
");
$stmt->execute([$vendeur_id]);
$nb_en_cours = $stmt->fetchColumn();

// Produits actifs / en révision
$stmt = $pdo->prepare("SELECT statut, COUNT(*) AS nb FROM produits_mp WHERE vendeur_id=? GROUP BY statut");
$stmt->execute([$vendeur_id]);
$produits_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Dernières commandes
$stmt = $pdo->prepare("
    SELECT cm.*, GROUP_CONCAT(p.nom SEPARATOR ', ') AS produits_noms
    FROM commandes_mp cm
    JOIN details_commande_mp d ON d.commande_id=cm.id AND d.vendeur_id=?
    JOIN produits_mp p ON p.id=d.produit_id
    GROUP BY cm.id
    ORDER BY cm.date_commande DESC
    LIMIT 8
");
$stmt->execute([$vendeur_id]);
$dernières_commandes = $stmt->fetchAll();

// Revenus 6 derniers mois
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(cm.date_commande,'%Y-%m') AS mois,
           IFNULL(SUM(d.montant_vendeur),0) AS gains
    FROM details_commande_mp d
    JOIN commandes_mp cm ON d.commande_id=cm.id AND cm.statut='livree'
    WHERE d.vendeur_id=?
    AND cm.date_commande >= DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
    GROUP BY mois ORDER BY mois ASC
");
$stmt->execute([$vendeur_id]);
$revenus_6mois = $stmt->fetchAll();

// Top produits du vendeur
$stmt = $pdo->prepare("
    SELECT p.nom, SUM(d.quantite) AS vendu, SUM(d.montant_vendeur) AS gains
    FROM details_commande_mp d
    JOIN produits_mp p ON p.id=d.produit_id
    JOIN commandes_mp cm ON cm.id=d.commande_id AND cm.statut='livree'
    WHERE d.vendeur_id=?
    GROUP BY p.id ORDER BY vendu DESC LIMIT 5
");
$stmt->execute([$vendeur_id]);
$top_produits = $stmt->fetchAll();

$page_title = 'Mon espace vendeur';
include '../includes/header.php';
?>

<style>
.vendor-layout { display: flex; gap: 0; min-height: calc(100vh - 130px); }

/* Sidebar vendeur */
.vendor-sidebar {
    width: 220px;
    min-width: 220px;
    background: var(--white);
    border-right: 1px solid var(--bd);
    padding: 1.5rem 0;
    position: sticky;
    top: 130px;
    height: fit-content;
}
.vendor-sidebar-brand {
    padding: .5rem 1.25rem 1.25rem;
    border-bottom: 1px solid var(--bd);
    margin-bottom: .75rem;
}
.vendor-sidebar-logo {
    width: 44px; height: 44px;
    border-radius: var(--radius-sm);
    background: var(--gold);
    display: flex; align-items: center; justify-content: center;
    font-family: 'Montserrat',sans-serif;
    font-weight: 800; font-size: 1.1rem; color: white;
    margin-bottom: .5rem; overflow: hidden;
}
.vendor-sidebar-logo img { width:100%;height:100%;object-fit:cover; }
.vendor-sidebar-name { font-family:'Montserrat',sans-serif;font-weight:700;font-size:.85rem;color:var(--tx1); }
.vendor-sidebar-stat { font-size:.7rem;color:var(--tx3);margin-top:.15rem; }

.vendor-nav-item {
    display: flex; align-items: center; gap: .65rem;
    padding: .6rem 1.25rem;
    color: var(--tx2); font-size: .85rem; font-weight: 500;
    text-decoration: none;
    transition: all .12s;
    border-left: 3px solid transparent;
}
.vendor-nav-item:hover { background: var(--bd-lt); color: var(--tx1); }
.vendor-nav-item.active { background: var(--gold-bg); color: var(--gold); border-left-color: var(--gold); font-weight: 600; }
.vendor-nav-item i { width: 16px; text-align: center; color: var(--tx3); font-size: .8rem; }
.vendor-nav-item.active i { color: var(--gold); }
.vendor-nav-section { padding: .75rem 1.25rem .3rem; font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--tx4); }

/* Main vendeur */
.vendor-main { flex: 1; padding: 2rem; min-width: 0; }

/* KPI */
.vendor-kpis { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin-bottom: 2rem; }
.vendor-kpi {
    background: var(--white);
    border: 1px solid var(--bd);
    border-radius: var(--radius-lg);
    padding: 1.25rem;
    position: relative; overflow: hidden;
}
.vendor-kpi::before {
    content:''; position:absolute; top:0;left:0;right:0;height:3px;
    background: var(--accent, var(--gold));
}
.vendor-kpi .icon {
    width:36px;height:36px;border-radius:var(--radius-sm);
    background:var(--accent-bg, var(--gold-bg));
    display:flex;align-items:center;justify-content:center;
    font-size:.9rem;color:var(--accent,var(--gold));margin-bottom:.75rem;
}
.vendor-kpi .label { font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx4);margin-bottom:.3rem; }
.vendor-kpi .value { font-family:'Montserrat',sans-serif;font-size:1.5rem;font-weight:800;color:var(--tx1);line-height:1; }
.vendor-kpi .value.lg { font-size:1.15rem; }
.vendor-kpi .sub { font-size:.7rem;color:var(--tx4);margin-top:.35rem; }

@media (max-width: 900px) {
    .vendor-layout { flex-direction: column; }
    .vendor-sidebar { width: 100%; position: static; }
    .vendor-kpis { grid-template-columns: repeat(2,1fr); }
}

<?php include '../includes/vendor_nav.php'; ?>


        <!-- Hero vendeur -->
        <div style="
            background:linear-gradient(135deg,var(--gold-bg),#fff7e6);
            border:1px solid var(--gold-border);
            border-radius:var(--radius-xl);
            padding:1.5rem 2rem;
            margin-bottom:2rem;
            display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;
        ">
            <div>
                <h2 style="font-size:1.2rem;font-weight:800;margin-bottom:.25rem;">
                    Bonjour, <?= htmlspecialchars(explode(' ', $_SESSION['user']['nom'])[0]) ?> 👋
                </h2>
                <p style="color:var(--tx3);font-size:.85rem;">
                    <?php $h=date('H'); echo $h<12?'Bonne matinée':($h<18?'Bon après-midi':'Bonne soirée'); ?>
                    — <?= $nb_en_cours > 0 ? "<strong>$nb_en_cours</strong> commande(s) en cours." : 'Aucune commande en attente.' ?>
                </p>
            </div>
            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <a href="produits.php?action=ajouter" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Ajouter un produit
                </a>
                <a href="../boutique.php?slug=<?= htmlspecialchars($boutique['slug']) ?>" class="btn btn-secondary btn-sm" target="_blank">
                    <i class="fas fa-eye"></i> Voir ma boutique
                </a>
            </div>
        </div>

        <!-- KPIs -->
        <div class="vendor-kpis">
            <!-- Solde disponible -->
            <div class="vendor-kpi" style="--accent:var(--gold);--accent-bg:var(--gold-bg);">
                <div class="icon"><i class="fas fa-wallet"></i></div>
                <div class="label">Solde disponible</div>
                <div class="value lg"><?= format_prix($boutique['solde']) ?></div>
                <div class="sub">
                    <a href="revenus.php" style="color:var(--gold);font-weight:600;">Demander un virement →</a>
                </div>
            </div>
            <!-- Gains totaux -->
            <div class="vendor-kpi" style="--accent:var(--green);--accent-bg:var(--green-bg);">
                <div class="icon"><i class="fas fa-coins"></i></div>
                <div class="label">Gains totaux</div>
                <div class="value lg"><?= format_prix($kpi['gains_total']) ?></div>
                <div class="sub"><?= format_prix($kpi_mois['gains_mois']) ?> ce mois</div>
            </div>
            <!-- Commandes -->
            <div class="vendor-kpi" style="--accent:var(--blue);--accent-bg:var(--blue-bg);">
                <div class="icon"><i class="fas fa-box"></i></div>
                <div class="label">Commandes livrées</div>
                <div class="value"><?= $kpi['nb_commandes'] ?></div>
                <div class="sub"><?= $nb_en_cours ?> en cours</div>
            </div>
            <!-- Produits -->
            <div class="vendor-kpi" style="--accent:#8b5cf6;--accent-bg:rgba(139,92,246,.1);">
                <div class="icon"><i class="fas fa-shopping-bag"></i></div>
                <div class="label">Produits actifs</div>
                <div class="value"><?= $produits_stats['actif'] ?? 0 ?></div>
                <div class="sub"><?= $produits_stats['en_revision'] ?? 0 ?> en révision</div>
            </div>
        </div>

        <!-- Graphique revenus + Top produits -->
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;margin-bottom:1.5rem;align-items:start;">

            <!-- Graphique 6 mois -->
            <div class="mp-card">
                <div class="mp-card-hd">
                    <div class="mp-card-title"><i class="fas fa-chart-bar"></i> Revenus — 6 derniers mois</div>
                </div>
                <div class="mp-card-body">
                    <canvas id="revenusChart" height="180"></canvas>
                </div>
            </div>

            <!-- Top produits -->
            <div class="mp-card">
                <div class="mp-card-hd">
                    <div class="mp-card-title"><i class="fas fa-trophy"></i> Top produits</div>
                </div>
                <div style="padding:.5rem 0;">
                    <?php if (empty($top_produits)): ?>
                    <div style="padding:1.5rem;text-align:center;color:var(--tx4);font-size:.82rem;">Aucune vente pour l'instant</div>
                    <?php else: ?>
                    <?php foreach ($top_produits as $i => $tp): ?>
                    <div style="display:flex;align-items:center;gap:.75rem;padding:.65rem 1.25rem;border-bottom:1px solid var(--bd-lt);">
                        <span style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:.9rem;color:<?= $i===0?'var(--gold)':($i===1?'#94a3b8':($i===2?'#cd7c51':'var(--tx4)')) ?>;">
                            <?= $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':'#'.($i+1))) ?>
                        </span>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:.8rem;color:var(--tx1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(mb_substr($tp['nom'],0,22)) ?></div>
                            <div style="font-size:.7rem;color:var(--tx4);"><?= $tp['vendu'] ?> vendu<?= $tp['vendu']>1?'s':'' ?></div>
                        </div>
                        <div style="font-family:'Montserrat',sans-serif;font-weight:700;font-size:.8rem;color:var(--green);white-space:nowrap;"><?= format_prix($tp['gains']) ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Dernières commandes -->
        <div class="mp-card">
            <div class="mp-card-hd">
                <div class="mp-card-title"><i class="fas fa-clock-rotate-left"></i> Dernières commandes</div>
                <a href="commandes.php" class="btn btn-secondary btn-sm">Voir toutes</a>
            </div>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:var(--bd-lt);">
                            <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;">N°</th>
                            <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;">Client</th>
                            <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;">Produits</th>
                            <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;">Statut</th>
                            <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;">Date</th>
                            <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:right;">Vos gains</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dernières_commandes)): ?>
                        <tr><td colspan="6" style="padding:2.5rem;text-align:center;color:var(--tx4);font-size:.85rem;">Aucune commande pour l'instant</td></tr>
                        <?php else: ?>
                        <?php foreach ($dernières_commandes as $cmd):
                            // Récupérer le montant vendeur pour cette commande
                            $gain_stmt = $pdo->prepare("SELECT IFNULL(SUM(montant_vendeur),0) FROM details_commande_mp WHERE commande_id=? AND vendeur_id=?");
                            $gain_stmt->execute([$cmd['id'], $vendeur_id]);
                            $gain_cmd = $gain_stmt->fetchColumn();

                            $badge = match($cmd['statut']) {
                                'en_attente'   => ['warning','En attente'],
                                'confirmee'    => ['info','Confirmée'],
                                'en_livraison' => ['info','En livraison'],
                                'livree'       => ['success','Livrée'],
                                'annulee'      => ['danger','Annulée'],
                                default        => ['muted',$cmd['statut']],
                            };
                        ?>
                        <tr style="border-bottom:1px solid var(--bd-lt);">
                            <td style="padding:.7rem 1rem;font-family:'Montserrat',sans-serif;font-weight:700;font-size:.82rem;color:var(--tx1);">
                                #<?= str_pad($cmd['id'],5,'0',STR_PAD_LEFT) ?>
                            </td>
                            <td style="padding:.7rem 1rem;font-size:.82rem;color:var(--tx1);"><?= htmlspecialchars(mb_substr($cmd['nom_client'],0,20)) ?></td>
                            <td style="padding:.7rem 1rem;font-size:.75rem;color:var(--tx3);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($cmd['produits_noms']) ?>">
                                <?= htmlspecialchars(mb_substr($cmd['produits_noms'],0,40)) ?>
                            </td>
                            <td style="padding:.7rem 1rem;">
                                <span class="badge badge-<?= $badge[0] ?>"><?= $badge[1] ?></span>
                            </td>
                            <td style="padding:.7rem 1rem;font-size:.75rem;color:var(--tx3);white-space:nowrap;">
                                <?= date('d/m/Y H:i', strtotime($cmd['date_commande'])) ?>
                            </td>
                            <td style="padding:.7rem 1rem;text-align:right;font-family:'Montserrat',sans-serif;font-weight:700;font-size:.85rem;color:var(--green);white-space:nowrap;">
                                <?= format_prix($gain_cmd) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /.vendor-main -->
</div><!-- /.vendor-layout -->

<!-- Graphique Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('revenusChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($revenus_6mois, 'mois')) ?>,
        datasets: [{
            label: 'Gains nets (FCFA)',
            data:  <?= json_encode(array_map(fn($r)=>(float)$r['gains'], $revenus_6mois)) ?>,
            backgroundColor: 'rgba(217,119,6,.7)',
            borderColor: '#d97706',
            borderRadius: 6,
            borderWidth: 1,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { ticks: { color: '#6b7280', font: { size: 10 } }, grid: { display: false } },
            y: { ticks: { color: '#6b7280', font: { size: 10 },
                          callback: v => new Intl.NumberFormat('fr-FR',{notation:'compact'}).format(v)+' F'
                },
                 grid: { color: 'rgba(0,0,0,.05)' }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>