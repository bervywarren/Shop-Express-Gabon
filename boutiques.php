<?php
require_once 'includes/config.php';
$page_title = 'Boutiques';

$search = trim($_GET['q'] ?? '');
$params = ['active'];
$where  = "b.statut = ?";
if ($search) { $where .= " AND (b.nom LIKE ? OR b.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$boutiques = $pdo->prepare("
    SELECT b.*, COUNT(p.id) AS nb_produits, u.nom AS vendeur_nom
    FROM boutiques b
    JOIN utilisateurs u ON b.vendeur_id = u.id
    LEFT JOIN produits_mp p ON p.boutique_id=b.id AND p.statut='actif'
    WHERE $where GROUP BY b.id ORDER BY b.nb_ventes DESC
");
$boutiques->execute($params);
$boutiques = $boutiques->fetchAll();

include 'includes/header.php';
?>
<div class="mp-container" style="padding-top:1.5rem;">
    <div class="mp-section-header">
        <div class="mp-section-title"><i class="fas fa-store-alt"></i> Boutiques <span style="font-size:.75rem;color:var(--tx4);font-weight:400;margin-left:.25rem;">(<?= count($boutiques) ?>)</span></div>
        <form method="GET" style="display:flex;gap:.5rem;">
            <input type="text" name="q" placeholder="Rechercher une boutique…" value="<?= htmlspecialchars($search) ?>"
                   style="padding:.5rem .9rem;border:1.5px solid var(--bd);border-radius:var(--radius-sm);font-size:.85rem;font-family:'Inter',sans-serif;outline:none;width:240px;">
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
            <?php if ($search): ?><a href="boutiques.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i></a><?php endif; ?>
        </form>
    </div>

    <?php if (empty($boutiques)): ?>
    <div style="text-align:center;padding:4rem;background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--bd);">
        <div style="font-size:3rem;margin-bottom:1rem;"></div>
        <h3 style="margin-bottom:.5rem;">Aucune boutique trouvée</h3>
        <a href="boutiques.php" style="color:var(--gold);">Voir toutes les boutiques</a>
    </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.25rem;">
        <?php foreach ($boutiques as $b): ?>
        <a href="boutique.php?slug=<?= htmlspecialchars($b['slug']) ?>" class="mp-boutique-card">
            <!-- Bannière -->
            <div style="width:100%;height:90px;background:linear-gradient(135deg,var(--primary),#4338ca);overflow:hidden;">
                <?php if ($b['banniere']): ?>
                <img src="<?= UPLOAD_DIR . htmlspecialchars($b['banniere']) ?>" style="width:100%;height:90px;object-fit:cover;" onerror="this.style.display='none'">
                <?php endif; ?>
            </div>
            <div class="mp-boutique-body">
                <!-- Logo -->
                <div class="mp-boutique-logo-wrap">
                    <?php if ($b['logo'] && $b['logo']!=='default_boutique.jpg'): ?>
                    <img src="<?= UPLOAD_DIR . htmlspecialchars($b['logo']) ?>" class="mp-boutique-logo" onerror="this.style.display='none'">
                    <?php else: ?>
                    <div style="width:100%;height:100%;background:var(--gold);display:flex;align-items:center;justify-content:center;font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.3rem;color:white;">
                        <?= strtoupper(mb_substr($b['nom'],0,1)) ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="mp-boutique-name"><?= htmlspecialchars($b['nom']) ?></div>
                <?php if ($b['description']): ?>
                <div style="font-size:.75rem;color:var(--tx3);margin-top:.3rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                    <?= htmlspecialchars($b['description']) ?>
                </div>
                <?php endif; ?>
                <div class="mp-boutique-meta" style="margin-top:.5rem;display:flex;align-items:center;justify-content:space-between;">
                    <span><i class="fas fa-box" style="color:var(--gold);font-size:.7rem;"></i> <?= $b['nb_produits'] ?> produit<?= $b['nb_produits']!=1?'s':'' ?></span>
                    <span><i class="fas fa-map-marker-alt" style="color:var(--tx4);font-size:.7rem;"></i> <?= htmlspecialchars($b['ville']) ?></span>
                </div>
                <?php if ($b['nb_ventes'] > 0): ?>
                <div style="margin-top:.5rem;">
                    <span class="badge badge-success" style="font-size:.65rem;"><?= $b['nb_ventes'] ?> vente<?= $b['nb_ventes']>1?'s':'' ?></span>
                </div>
                <?php endif; ?>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- CTA vendeur -->
    <div style="background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:var(--radius-xl);padding:2rem;text-align:center;margin-top:3rem;">
        <h3 style="font-size:1.1rem;font-weight:800;margin-bottom:.5rem;">Vous voulez vendre ici aussi ?</h3>
        <p style="color:var(--tx3);font-size:.875rem;margin-bottom:1.25rem;">Créez votre boutique gratuitement. Commission à partir de 6%.</p>
        <a href="devenir-vendeur.php" class="btn btn-primary"><i class="fas fa-store"></i> Ouvrir ma boutique</a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>