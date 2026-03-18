<?php
// =============================================
// produits.php — Catalogue des produits (public)
// =============================================
require_once 'includes/config.php';

$categorie_id = isset($_GET['categorie']) ? (int)$_GET['categorie'] : 0;
$search       = trim($_GET['q'] ?? '');

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();

$sql    = "SELECT p.*, c.nom AS categorie_nom FROM produits p LEFT JOIN categories c ON p.categorie_id = c.id WHERE 1=1";
$params = [];

if ($categorie_id) {
    $sql .= " AND p.categorie_id = ?";
    $params[] = $categorie_id;
}
if ($search) {
    $sql .= " AND (p.nom LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY p.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container" style="margin-top:1.5rem;">
    <h1 style="font-size:2rem;margin-bottom:1.5rem;color:var(--text-dark);">
        <i class="fas fa-box-open"></i> Nos Produits
    </h1>

    <?php display_message(); ?>

    <!-- Barre de recherche -->
    <form method="GET" style="display:flex;gap:.5rem;margin-bottom:1.5rem;max-width:480px;">
        <?php if ($categorie_id): ?>
        <input type="hidden" name="categorie" value="<?= $categorie_id ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
               placeholder="Rechercher un produit…"
               class="form-control" style="flex:1;">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
        <?php if ($search): ?>
        <a href="produits.php<?= $categorie_id?"?categorie=$categorie_id":'' ?>" class="btn btn-secondary">✕</a>
        <?php endif; ?>
    </form>

    <!-- Filtres catégories -->
    <div style="display:flex;gap:.75rem;margin-bottom:2rem;flex-wrap:wrap;">
        <a href="produits.php<?= $search?"?q=".urlencode($search):'' ?>"
           class="btn <?= !$categorie_id ? 'btn-primary' : 'btn-secondary' ?>"
           style="padding:.45rem 1rem;font-size:.875rem;">
            Tous les produits
        </a>
        <?php foreach ($categories as $cat): ?>
        <a href="produits.php?categorie=<?= $cat['id'] ?><?= $search?"&q=".urlencode($search):'' ?>"
           class="btn <?= $categorie_id == $cat['id'] ? 'btn-primary' : 'btn-secondary' ?>"
           style="padding:.45rem 1rem;font-size:.875rem;">
            <?= htmlspecialchars($cat['nom']) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Résultats -->
    <?php if ($search || $categorie_id): ?>
    <p style="color:var(--text-light);font-size:.9rem;margin-bottom:1rem;">
        <?= count($produits) ?> produit(s) trouvé(s)
        <?= $search ? ' pour "<strong>'.htmlspecialchars($search).'</strong>"' : '' ?>
        <?php if ($categorie_id):
            $cn = array_column($categories,'nom','id')[$categorie_id] ?? '';
            echo $cn ? ' dans <strong>'.htmlspecialchars($cn).'</strong>' : '';
        endif; ?>
    </p>
    <?php endif; ?>

    <?php if (empty($produits)): ?>
    <div style="text-align:center;padding:3rem;background:white;border-radius:12px;margin-top:2rem;box-shadow:var(--shadow-md);">
        <div style="font-size:4rem;margin-bottom:1rem;">🔍</div>
        <h2 style="font-size:1.5rem;color:var(--text-light);">Aucun produit trouvé</h2>
        <a href="produits.php" class="btn btn-primary" style="margin-top:1rem;">Voir tout le catalogue</a>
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
            <p class="description" style="padding:0 1rem;color:#666;font-size:.85rem;line-height:1.4;">
                <?= htmlspecialchars(mb_substr($produit['description'] ?? '', 0, 80)) ?>
                <?= mb_strlen($produit['description'] ?? '') > 80 ? '…' : '' ?>
            </p>
            <p class="prix"><?= format_price($produit['prix']) ?></p>
            <p style="padding:0 1rem;font-size:.85rem;font-weight:600;color:<?= $produit['stock'] > 0 ? 'var(--success-color)' : 'var(--danger-color)' ?>;">
                <?= $produit['stock'] > 0 ? "✓ En stock ({$produit['stock']} unités)" : '✗ Rupture de stock' ?>
            </p>
            <div class="actions">
                <a href="details.php?id=<?= $produit['id'] ?>" class="btn btn-secondary">Détails</a>
                <?php if ($produit['stock'] > 0): ?>
                <a href="panier.php?action=ajouter&id=<?= $produit['id'] ?>" class="btn btn-primary">
                    <i class="fas fa-cart-plus"></i> Ajouter
                </a>
                <?php else: ?>
                <button class="btn btn-secondary" disabled>Indisponible</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>