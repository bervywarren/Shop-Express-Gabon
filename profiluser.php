<?php
// profiluser.php — Profil client avec bouton évaluation livreur
require_once 'includes/config.php';
check_client_access();
$user = $_SESSION['user'];

$stmt = $pdo->prepare("
    SELECT c.id, c.montant_total, c.statut, c.date_commande, c.livreur_id,
           u.nom AS livreur_nom,
           (SELECT COUNT(*) FROM evaluations_livreurs e WHERE e.commande_id=c.id AND e.client_id=?) AS deja_evalue
    FROM commandes c
    LEFT JOIN utilisateurs u ON c.livreur_id=u.id
    WHERE c.utilisateur_id=?
    ORDER BY c.date_commande DESC
");
$stmt->execute([$user['id'],$user['id']]);
$commandes = $stmt->fetchAll();

$total_commandes   = count($commandes);
$total_depense     = array_sum(array_column($commandes,'montant_total'));
$en_cours          = count(array_filter($commandes,fn($c)=>in_array($c['statut'],['en_attente','confirmee','en_livraison'])));

include 'includes/header.php';
?>
<div class="container" style="margin-top:2rem;">
    <?php display_message(); ?>

    <div style="background:linear-gradient(135deg,var(--primary-color),var(--secondary-color));color:white;padding:2.5rem;border-radius:14px;margin-bottom:2.5rem;box-shadow:0 10px 30px rgba(102,126,234,.3);">
        <div style="display:flex;align-items:center;gap:1.5rem;">
            <div style="width:80px;height:80px;background:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2rem;">👤</div>
            <div>
                <h1 style="margin:0 0 .4rem;font-size:1.8rem;">Bienvenue, <?= htmlspecialchars($user['nom']) ?></h1>
                <p style="margin:0;opacity:.9;font-size:.95rem;">✉️ <?= htmlspecialchars($user['email']) ?></p>
                <p style="margin:.25rem 0 0;opacity:.9;font-size:.95rem;">📱 <?= htmlspecialchars($user['telephone']) ?></p>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.2rem;margin-bottom:2.5rem;">
        <div class="card" style="text-align:center;padding:1.5rem;">
            <div style="font-size:2.2rem;margin-bottom:.6rem;"></div>
            <h3 style="margin:0 0 .3rem;font-size:1.8rem;color:var(--primary-color);"><?= $total_commandes ?></h3>
            <p style="margin:0;color:var(--text-light);font-size:.9rem;">Commandes totales</p>
        </div>
        <div class="card" style="text-align:center;padding:1.5rem;">
            <div style="font-size:2.2rem;margin-bottom:.6rem;"></div>
            <h3 style="margin:0 0 .3rem;font-size:1.8rem;color:var(--warning-color);"><?= $en_cours ?></h3>
            <p style="margin:0;color:var(--text-light);font-size:.9rem;">En cours</p>
        </div>
        <div class="card" style="text-align:center;padding:1.5rem;">
            <div style="font-size:2.2rem;margin-bottom:.6rem;"></div>
            <h3 style="margin:0 0 .3rem;font-size:1.2rem;color:var(--success-color);"><?= format_price($total_depense) ?></h3>
            <p style="margin:0;color:var(--text-light);font-size:.9rem;">Total dépensé</p>
        </div>
    </div>

    <div class="card" style="padding:1.5rem;">
        <h2 style="margin-bottom:1.5rem;font-size:1.4rem;"> Historique de mes commandes</h2>
        <?php if (!empty($commandes)): ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr><th>N°</th><th>Date</th><th>Montant</th><th>Statut</th><th>Livreur</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $c): ?>
                    <tr>
                        <td><strong>#<?= str_pad($c['id'],5,'0',STR_PAD_LEFT) ?></strong></td>
                        <td><?= format_date($c['date_commande']) ?></td>
                        <td><strong><?= format_price($c['montant_total']) ?></strong></td>
                        <td><span class="status-badge status-<?= $c['statut'] ?>"><?= get_status_label($c['statut']) ?></span></td>
                        <td style="font-size:.85rem;"><?= $c['livreur_nom'] ? ' '.htmlspecialchars($c['livreur_nom']) : '<span style="color:#aaa;">—</span>' ?></td>
                        <td>
                            <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                                <a href="confirmation.php?commande=<?= $c['id'] ?>" class="btn btn-secondary btn-sm">Détails</a>
                                <?php if ($c['statut']==='livree' && $c['livreur_id'] && !$c['deja_evalue']): ?>
                                <a href="evaluer.php?commande=<?= $c['id'] ?>" class="btn btn-primary btn-sm" style="background:#f59e0b;border-color:#d97706;">⭐ Évaluer</a>
                                <?php elseif ($c['statut']==='livree' && $c['deja_evalue']): ?>
                                <span style="font-size:.75rem;color:#10b981;font-weight:600;">✓ Évalué</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:3rem;background:var(--light-bg);border-radius:12px;">
            <div style="font-size:4rem;margin-bottom:1rem;"></div>
            <h3>Aucune commande pour l'instant</h3>
            <a href="produits.php" class="btn btn-primary" style="margin-top:1rem;">Découvrir nos produits</a>
        </div>
        <?php endif; ?>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.2rem;margin-top:2rem;">
        <a href="produits.php" class="card" style="text-decoration:none;color:inherit;text-align:center;padding:1.5rem;transition:var(--transition);">
            <div style="font-size:2.2rem;margin-bottom:.6rem;"></div><h3 style="font-size:1rem;">Nos produits</h3>
        </a>
        <a href="panier.php" class="card" style="text-decoration:none;color:inherit;text-align:center;padding:1.5rem;transition:var(--transition);">
            <div style="font-size:2.2rem;margin-bottom:.6rem;"></div><h3 style="font-size:1rem;">Mon panier</h3>
            <p style="color:var(--text-light);font-size:.85rem;margin-top:.3rem;"><?= compterArticlesPanier() ?> article(s)</p>
        </a>
        <a href="logout.php" class="card" style="text-decoration:none;color:inherit;text-align:center;padding:1.5rem;transition:var(--transition);">
            <div style="font-size:2.2rem;margin-bottom:.6rem;"></div><h3 style="font-size:1rem;">Déconnexion</h3>
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>