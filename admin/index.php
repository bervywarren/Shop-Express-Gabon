<?php
// =============================================
// admin/index.php — Dashboard Administrateur
// =============================================
require_once '../includes/config.php';
check_admin_access();

$role = $_SESSION['user']['role'];

// Statistiques rapides
$stats = [
    'commandes_total'   => $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
    'commandes_attente' => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='en_attente'")->fetchColumn(),
    'commandes_livree'  => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='livree'")->fetchColumn(),
    'ca_total'          => $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes WHERE statut='livree'")->fetchColumn(),
    'ca_mois'           => $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes WHERE statut='livree' AND MONTH(date_commande)=MONTH(CURRENT_DATE) AND YEAR(date_commande)=YEAR(CURRENT_DATE)")->fetchColumn(),
    'produits'          => $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn(),
    'rupture'           => $pdo->query("SELECT COUNT(*) FROM produits WHERE stock=0")->fetchColumn(),
    'clients'           => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='client'")->fetchColumn(),
    'livreurs'          => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='livreur'")->fetchColumn(),
    'notifs'            => $pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=FALSE")->fetchColumn(),
];

// Commandes récentes
$commandes_recentes = $pdo->query("
    SELECT c.*, u.nom AS client_nom
    FROM commandes c LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id
    ORDER BY c.date_commande DESC LIMIT 8
")->fetchAll();

// Top produits
$top_produits = $pdo->query("
    SELECT p.nom, SUM(dc.quantite) AS total_vendu
    FROM details_commande dc JOIN produits p ON dc.produit_id=p.id
    GROUP BY p.id ORDER BY total_vendu DESC LIMIT 5
")->fetchAll();

// Évolution 7 jours
$evol = $pdo->query("
    SELECT DATE(date_commande) AS jour, COUNT(*) AS nb, IFNULL(SUM(montant_total),0) AS ca
    FROM commandes
    WHERE date_commande >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
    GROUP BY DATE(date_commande) ORDER BY jour ASC
")->fetchAll();

include 'includes/header.php';
?>

<h1 class="page-title"><i class="fas fa-gauge-high"></i> Tableau de bord</h1>

<!-- KPI Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:2rem;">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-cart-shopping"></i></div>
        <div class="stat-label">Commandes totales</div>
        <div class="stat-value"><?= $stats['commandes_total'] ?></div>
        <div class="stat-sub" style="color:#f59e0b;font-size:.8rem;margin-top:.3rem;">
            <?= $stats['commandes_attente'] ?> en attente
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
        <div class="stat-label">CA Total</div>
        <div class="stat-value" style="font-size:1.1rem;white-space:nowrap;"><?= number_format($stats['ca_total'],0,',',' ') ?> FCFA</div>
        <div class="stat-sub" style="font-size:.8rem;color:var(--slate-400);margin-top:.3rem;white-space:nowrap;">
            <?= number_format($stats['ca_mois'],0,',',' ') ?> FCFA ce mois
        </div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon"><i class="fas fa-box"></i></div>
        <div class="stat-label">Produits</div>
        <div class="stat-value"><?= $stats['produits'] ?></div>
        <?php if ($stats['rupture'] > 0): ?>
        <div class="stat-sub" style="color:#ef4444;font-size:.8rem;margin-top:.3rem;">
            <?= $stats['rupture'] ?> en rupture
        </div>
        <?php endif; ?>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-label">Clients</div>
        <div class="stat-value"><?= $stats['clients'] ?></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon"><i class="fas fa-motorcycle"></i></div>
        <div class="stat-label">Livreurs actifs</div>
        <div class="stat-value"><?= $stats['livreurs'] ?></div>
    </div>
    <div class="stat-card" style="border-top:3px solid #8b5cf6;">
        <div class="stat-icon" style="background:#ede9fe;color:#7c3aed;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-label">Livrées</div>
        <div class="stat-value" style="color:#7c3aed;"><?= $stats['commandes_livree'] ?></div>
    </div>
</div>

<!-- ── Accès rapide Marketplace ────────────────────────────────── -->
<?php
// Stats marketplace (si tables existent)
$mp_boutiques = 0; $mp_vendeurs = 0; $mp_commandes = 0; $mp_ca = 0;
try {
    $mp_boutiques = $pdo->query("SELECT COUNT(*) FROM boutiques WHERE statut='active'")->fetchColumn();
    $mp_vendeurs  = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='vendeur'")->fetchColumn();
    $mp_commandes = $pdo->query("SELECT COUNT(*) FROM commandes_mp WHERE statut NOT IN ('annulee')")->fetchColumn();
    $mp_ca        = $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes_mp WHERE statut='livree'")->fetchColumn();
} catch (Exception $e) {}
?>
<div style="background:linear-gradient(135deg,#1e1b4b,#312e81);border-radius:var(--radius-xl);padding:1.5rem 2rem;margin-bottom:2rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:1rem;">
        <div style="width:48px;height:48px;background:rgba(217,119,6,.2);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.25rem;">🛍️</div>
        <div>
            <div style="font-weight:800;font-size:1rem;color:#fff;font-family:'Montserrat',sans-serif;">GabonMarket — Marketplace</div>
            <div style="font-size:.78rem;color:rgba(255,255,255,.55);margin-top:.15rem;">
                <?= $mp_boutiques ?> boutiques · <?= $mp_vendeurs ?> vendeurs · <?= $mp_commandes ?> commandes · <strong style="color:#fbbf24;"><?= number_format($mp_ca,0,',',' ') ?> FCFA</strong> CA
            </div>
        </div>
    </div>
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <a href="http://localhost/marketplace/admin/vendeurs.php" style="background:#d97706;color:#fff;padding:.5rem 1.1rem;border-radius:8px;font-size:.82rem;font-weight:700;text-decoration:none;display:flex;align-items:center;gap:.4rem;white-space:nowrap;">
            <i class="fas fa-store-alt"></i> Gérer les vendeurs
        </a>
        <a href="http://localhost/marketplace" target="_blank" style="background:rgba(255,255,255,.1);color:rgba(255,255,255,.75);padding:.5rem 1.1rem;border-radius:8px;font-size:.82rem;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,.15);display:flex;align-items:center;gap:.4rem;white-space:nowrap;">
            <i class="fas fa-external-link-alt"></i> Voir la marketplace
        </a>
    </div>
</div>

<!-- Graphique 7 jours + Top produits -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;margin-bottom:2rem;">

    <div class="table-container" style="padding:1.5rem;">
        <h3 style="margin-bottom:1rem;font-size:1rem;color:var(--slate-700);">
            <i class="fas fa-chart-line" style="color:var(--p-500);margin-right:.5rem;"></i>
            Commandes — 7 derniers jours
        </h3>
        <canvas id="evolChart" height="120"></canvas>
    </div>

    <div class="table-container" style="padding:1.5rem;">
        <h3 style="margin-bottom:1rem;font-size:1rem;color:var(--slate-700);">
            <i class="fas fa-trophy" style="color:#f59e0b;margin-right:.5rem;"></i>
            Top 5 produits
        </h3>
        <?php foreach ($top_produits as $i => $p): ?>
        <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">
            <span style="font-size:.75rem;font-weight:800;color:var(--slate-400);width:16px;"><?= $i+1 ?></span>
            <div style="flex:1;font-size:.85rem;font-weight:600;color:var(--slate-700);">
                <?= htmlspecialchars($p['nom']) ?>
            </div>
            <span class="badge badge-success"><?= $p['total_vendu'] ?> vendus</span>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Commandes récentes -->
<div class="table-container">
    <div class="table-header">
        <span class="table-title"><i class="fas fa-history"></i> Commandes récentes</span>
        <a href="commandes.php" class="btn btn-secondary btn-sm">Voir tout</a>
    </div>
    <table class="data-table">
        <thead>
            <tr><th>N°</th><th>Client</th><th>Montant</th><th>Statut</th><th>Date</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($commandes_recentes as $c): ?>
            <tr>
                <td><strong>#<?= str_pad($c['id'],5,'0',STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($c['client_nom']) ?></td>
                <td style="white-space:nowrap;"><strong><?= number_format($c['montant_total'],0,',',' ') ?> FCFA</strong></td>
                <td><span class="status-badge status-<?= $c['statut'] ?>"><?= get_status_label($c['statut']) ?></span></td>
                <td class="text-muted text-sm" style="white-space:nowrap;"><?= date('d/m/Y H:i',strtotime($c['date_commande'])) ?></td>
                <td><a href="commandes.php?id=<?= $c['id'] ?>" class="btn btn-secondary btn-sm">Voir</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const evol = <?= json_encode($evol) ?>;
new Chart(document.getElementById('evolChart'), {
    type: 'bar',
    data: {
        labels: evol.map(d => {
            const dt = new Date(d.jour);
            return dt.toLocaleDateString('fr-FR',{weekday:'short',day:'2-digit'});
        }),
        datasets: [{
            label: 'Commandes',
            data: evol.map(d => d.nb),
            backgroundColor: 'rgba(99,102,241,.7)',
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>

<?php include 'includes/footer.php'; ?>