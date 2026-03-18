<?php
// =============================================
// index.php — Page d'accueil ShopExpress Gabon
// =============================================
require_once 'includes/config.php';

$stmt = $pdo->query("
    SELECT p.*, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON p.categorie_id = c.id
    ORDER BY p.date_ajout DESC
    LIMIT 6
");
$produits = $stmt->fetchAll();

include 'includes/header.php';
?>

<section class="hero">
    <div class="container">
        <p style="display:inline-flex;align-items:center;gap:.5rem;background:rgba(251,191,36,.15);color:#fbbf24;font-size:.8125rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;padding:.375rem 1rem;border-radius:9999px;margin-bottom:1.5rem;border:1px solid rgba(251,191,36,.25);">
            <i class="fas fa-star"></i> Gabon's Premier Shop
        </p>
        <h2>Bienvenue sur <?= SITE_NAME ?></h2>
        <p>Parfums, Sous-vêtements, Soins de beauté - livrés directement chez vous à Libreville.</p>
        <a href="produits.php" class="btn btn-primary" style="font-size:1.0625rem;padding:.875rem 2rem;">
            <i class="fas fa-box-open"></i> Découvrir nos produits
        </a>
    </div>
</section>

<?php
$flash = get_flash_message();
if ($flash):
?>
<div class="container">
    <div class="alert alert-<?= $flash['type'] ?>">
        <?= htmlspecialchars($flash['content']) ?>
    </div>
</div>
<?php endif; ?>

<section class="produits-section">
    <div class="container">
        <h2>Produits Populaires</h2>

        <?php if (empty($produits)): ?>
        <div style="text-align:center;padding:3rem;background:white;border-radius:12px;margin-top:2rem;">
            <div style="font-size:4rem;margin-bottom:1rem;"></div>
            <h3>Aucun produit disponible</h3>
            <p style="color:var(--text-light);margin:1rem 0;">Les produits seront bientôt disponibles !</p>
            <?php if (is_admin_or_super()): ?>
            <a href="admin/produits.php" class="btn btn-primary">Ajouter des produits</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="produits-grid">
            <?php foreach ($produits as $produit): ?>
            <div class="produit-card">
                <img src="<?= UPLOAD_DIR . htmlspecialchars($produit['image']) ?>"
                     alt="<?= htmlspecialchars($produit['nom']) ?>"
                     onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                <h3><?= htmlspecialchars($produit['nom']) ?></h3>
                <span class="categorie"><?= htmlspecialchars($produit['categorie_nom'] ?? '') ?></span>
                <p class="prix"><?= number_format($produit['prix'], 0, ',', ' ') ?> FCFA</p>
                <div class="actions">
                    <a href="details.php?id=<?= $produit['id'] ?>" class="btn btn-secondary">Détails</a>
                    <?php if ($produit['stock'] > 0): ?>
                    <a href="panier.php?action=ajouter&id=<?= $produit['id'] ?>" class="btn btn-primary">
                        <i class="fas fa-cart-plus"></i> Ajouter
                    </a>
                    <?php else: ?>
                    <button class="btn btn-secondary" disabled>Rupture</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="text-align:center;margin-top:2.5rem;">
            <a href="produits.php" class="btn btn-secondary" style="padding:.75rem 2rem;">
                <i class="fas fa-th-large"></i> Voir tout le catalogue
            </a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>