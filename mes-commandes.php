<?php
require_once 'includes/config.php';
if (!is_logged_in()) { set_flash_message("Connectez-vous pour voir vos commandes.", "danger"); redirect('login.php'); }
$page_title = 'Mes commandes';
$client_id  = get_user_id();

$commandes = $pdo->prepare("
    SELECT cm.*, COUNT(d.id) AS nb_articles
    FROM commandes_mp cm
    LEFT JOIN details_commande_mp d ON d.commande_id=cm.id
    WHERE cm.client_id=?
    GROUP BY cm.id ORDER BY cm.date_commande DESC
");
$commandes->execute([$client_id]);
$commandes = $commandes->fetchAll();

include 'includes/header.php';
?>
<div class="mp-container" style="max-width:900px;padding-top:1.5rem;">
    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
        <a href="<?= MP_BASE ?>index.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;text-decoration:none;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-home"></i> Accueil
        </a>
        <a href="<?= MP_BASE ?>profil.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;text-decoration:none;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-user"></i> Mon profil
        </a>
        <a href="<?= MP_BASE ?>produits.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--gold);border-radius:var(--radius-sm);background:var(--gold);color:#fff;font-size:.8rem;font-weight:700;text-decoration:none;margin-left:auto;">
            <i class="fas fa-shopping-bag"></i> Continuer mes achats
        </a>
    </div>
    <h1 style="font-size:1.4rem;font-weight:800;margin-bottom:2rem;"><i class="fas fa-box" style="color:var(--gold);"></i> Mes commandes</h1>

    <?php if (empty($commandes)): ?>
    <div style="text-align:center;padding:4rem;background:var(--white);border-radius:var(--radius-xl);border:1px solid var(--bd);">
        <div style="font-size:3.5rem;margin-bottom:1rem;"></div>
        <h3 style="margin-bottom:.75rem;">Aucune commande pour l'instant</h3>
        <p style="color:var(--tx3);margin-bottom:1.5rem;">Découvrez nos produits et passez votre première commande !</p>
        <a href="produits.php" class="btn btn-primary btn-lg"><i class="fas fa-shopping-bag"></i> Explorer les produits</a>
    </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:1rem;">
        <?php foreach ($commandes as $cmd):
            $badge = match($cmd['statut']) {
                'en_attente'   => ['warning',' En attente'],
                'confirmee'    => ['info',' Confirmée'],
                'en_livraison' => ['info',' En livraison'],
                'livree'       => ['success',' Livrée'],
                'annulee'      => ['danger',' Annulée'],
                default        => ['muted',$cmd['statut']],
            };
        ?>
        <div class="mp-card">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;border-bottom:1px solid var(--bd);flex-wrap:wrap;gap:.75rem;">
                <div style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;">
                    <div style="font-family:'Montserrat',sans-serif;font-weight:800;color:var(--tx1);">
                        Commande #<?= str_pad($cmd['id'],5,'0',STR_PAD_LEFT) ?>
                    </div>
                    <span class="badge badge-<?= $badge[0] ?>"><?= $badge[1] ?></span>
                    <span style="font-size:.78rem;color:var(--tx3);"><?= date('d/m/Y H:i', strtotime($cmd['date_commande'])) ?></span>
                </div>
                <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.05rem;color:var(--tx1);">
                    <?= format_prix($cmd['montant_total']) ?>
                </div>
            </div>
            <div style="padding:.875rem 1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;">
                <div style="font-size:.82rem;color:var(--tx3);">
                    <i class="fas fa-box" style="color:var(--gold);"></i> <?= $cmd['nb_articles'] ?> article<?= $cmd['nb_articles']>1?'s':'' ?>
                    &nbsp;·&nbsp;
                    <i class="fas fa-map-marker-alt" style="color:var(--tx4);"></i> <?= htmlspecialchars($cmd['ville']) ?>
                    &nbsp;·&nbsp;
                    <?= ['cod'=>' Cash','airtel'=>' Airtel Money','moov'=>' Moov Money'][$cmd['mode_paiement']] ?? $cmd['mode_paiement'] ?>
                </div>
                <a href="confirmation.php?commande=<?= $cmd['id'] ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-eye"></i> Voir le détail
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>