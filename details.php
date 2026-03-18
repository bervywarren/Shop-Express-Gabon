<?php
// =============================================
// details.php - Détails produit professionnel
// =============================================
require_once 'includes/config.php';

if (!isset($_GET['id'])) {
    redirect('produits.php');
}

$produit_id = (int)$_GET['id'];

// Récupérer le produit
$stmt = $pdo->prepare("
    SELECT p.*, c.nom as categorie_nom 
    FROM produits p 
    LEFT JOIN categories c ON p.categorie_id = c.id 
    WHERE p.id = ?
");
$stmt->execute([$produit_id]);
$produit = $stmt->fetch();

if (!$produit) {
    redirect('produits.php');
}

// Incrémenter le compteur de vues
try {
    $pdo->prepare("UPDATE produits SET vues = vues + 1 WHERE id = ?")->execute([$produit_id]);
} catch (PDOException $e) {
    error_log("Erreur incrémentation vues: " . $e->getMessage());
}

// Produits similaires
$stmt = $pdo->prepare("
    SELECT * FROM produits 
    WHERE categorie_id = ? AND id != ? AND stock > 0
    LIMIT 4
");
$stmt->execute([$produit['categorie_id'], $produit_id]);
$produits_similaires = $stmt->fetchAll();

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produit['nom']) ?> - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .product-detail-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .breadcrumb a {
            color: #6366f1;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .breadcrumb a:hover {
            color: #4f46e5;
        }
        
        .product-main {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 4rem;
        }
        
        .product-image-section {
            position: relative;
        }
        
        .product-main-image {
            width: 100%;
            height: 600px;
            object-fit: cover;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            transition: transform 0.3s;
        }
        
        .product-main-image:hover {
            transform: scale(1.02);
        }
        
        .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 30px;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .product-badge.rupture {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }
        
        .product-info-section {
            display: flex;
            flex-direction: column;
        }
        
        .product-category {
            display: inline-block;
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
            padding: 0.5rem 1.25rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1rem;
            width: fit-content;
        }
        
        .product-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .product-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .stars {
            color: #f59e0b;
            font-size: 1.125rem;
        }
        
        .views-count {
            color: #6b7280;
            font-size: 0.875rem;
            margin-left: 1rem;
        }
        
        .product-price-section {
            background: linear-gradient(135deg, #f9fafb, #f3f4f6);
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border: 2px solid #e5e7eb;
        }
        
        .product-price {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, #6366f1, #ec4899);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        
        .price-label {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .product-stock {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            margin-bottom: 2rem;
        }
        
        .stock-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        .stock-indicator.disponible {
            background: #10b981;
        }
        
        .stock-indicator.rupture {
            background: #ef4444;
        }
        
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }
        
        .product-description {
            background: #f9fafb;
            padding: 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border-left: 4px solid #6366f1;
        }
        
        .product-description h3 {
            color: #1f2937;
            font-size: 1.25rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .product-description p {
            color: #4b5563;
            line-height: 1.8;
            font-size: 1rem;
        }
        
        .product-actions {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: white;
            padding: 1rem;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
        }
        
        .quantity-selector label {
            font-weight: 600;
            color: #374151;
        }
        
        .quantity-input {
            width: 100px;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-align: center;
            font-size: 1.125rem;
            font-weight: 600;
        }
        
        .btn-add-cart {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            color: white;
            padding: 1.25rem 2rem;
            border: none;
            border-radius: 12px;
            font-size: 1.125rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }
        
        .btn-add-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }
        
        .btn-back {
            background: #f3f4f6;
            color: #374151;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .product-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #f3f4f6;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .meta-item i {
            color: #6366f1;
            font-size: 1.125rem;
        }
        
        .similar-products-section {
            margin-top: 4rem;
        }
        
        .section-title {
            font-size: 2rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .similar-products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        @media (max-width: 1024px) {
            .product-main {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .product-main-image {
                height: 400px;
            }
            
            .product-title {
                font-size: 2rem;
            }
            
            .product-price {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>

<div class="product-detail-container">
    
    <?php display_message(); ?>
    
    <!-- Fil d'Ariane -->
    <nav class="breadcrumb">
        <a href="index.php"><i class="fas fa-home"></i> Accueil</a>
        <i class="fas fa-chevron-right"></i>
        <a href="produits.php"><i class="fas fa-box-open"></i> Produits</a>
        <i class="fas fa-chevron-right"></i>
        <a href="produits.php?categorie=<?= $produit['categorie_id'] ?>">
            <?= htmlspecialchars($produit['categorie_nom']) ?>
        </a>
        <i class="fas fa-chevron-right"></i>
        <span><?= htmlspecialchars($produit['nom']) ?></span>
    </nav>
    
    <!-- Contenu Principal -->
    <div class="product-main">
        
        <!-- Section Image -->
        <div class="product-image-section">
            <img src="<?= UPLOAD_DIR . htmlspecialchars($produit['image']) ?>" 
                 alt="<?= htmlspecialchars($produit['nom']) ?>"
                 class="product-main-image"
                 onerror="this.src='uploads/default.jpg'">
            
            <?php if ($produit['stock'] > 0): ?>
                <div class="product-badge">
                    <i class="fas fa-check-circle"></i> En Stock
                </div>
            <?php else: ?>
                <div class="product-badge rupture">
                    <i class="fas fa-times-circle"></i> Rupture
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Section Informations -->
        <div class="product-info-section">
            
            <span class="product-category">
                <i class="fas fa-tag"></i> <?= htmlspecialchars($produit['categorie_nom']) ?>
            </span>
            
            <h1 class="product-title"><?= htmlspecialchars($produit['nom']) ?></h1>
            
            <div class="product-rating">
                <div class="stars">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star-half-alt"></i>
                </div>
                <span style="color: #6b7280; font-weight: 600;">4.5/5</span>
                <span class="views-count">
                    <i class="far fa-eye"></i> <?= number_format($produit['vues'] ?? 0) ?> vues
                </span>
            </div>
            
            <!-- Prix -->
            <div class="product-price-section">
                <div class="product-price"><?= format_price($produit['prix']) ?></div>
                <div class="price-label">Prix TTC | Livraison disponible</div>
            </div>
            
            <!-- Stock -->
            <div class="product-stock">
                <div class="stock-indicator <?= $produit['stock'] > 0 ? 'disponible' : 'rupture' ?>"></div>
                <div>
                    <?php if ($produit['stock'] > 0): ?>
                        <strong style="color: #10b981;">
                            <i class="fas fa-check-circle"></i> En stock
                        </strong>
                        <span style="color: #6b7280; font-size: 0.875rem; margin-left: 0.5rem;">
                            (<?= $produit['stock'] ?> unités disponibles)
                        </span>
                    <?php else: ?>
                        <strong style="color: #ef4444;">
                            <i class="fas fa-times-circle"></i> Rupture de stock
                        </strong>
                        <span style="color: #6b7280; font-size: 0.875rem; margin-left: 0.5rem;">
                            Bientôt disponible
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Description -->
            <div class="product-description">
                <h3><i class="fas fa-info-circle"></i> Description</h3>
                <p><?= nl2br(htmlspecialchars($produit['description'])) ?></p>
            </div>
            
            <!-- Actions -->
            <?php if ($produit['stock'] > 0): ?>
            <form method="POST" action="panier.php?action=ajouter&id=<?= $produit['id'] ?>" class="product-actions">
                <div class="quantity-selector">
                    <label for="quantite"><i class="fas fa-sort-numeric-up"></i> Quantité :</label>
                    <input type="number" 
                           id="quantite" 
                           name="quantite" 
                           value="1" 
                           min="1" 
                           max="<?= $produit['stock'] ?>" 
                           class="quantity-input">
                    <span style="color: #6b7280;">/ <?= $produit['stock'] ?> disponibles</span>
                </div>
                
                <button type="submit" class="btn-add-cart">
                    <i class="fas fa-shopping-cart"></i>
                    Ajouter au Panier
                </button>
                
                <a href="produits.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i>
                    Retour aux Produits
                </a>
            </form>
            <?php else: ?>
            <div class="product-actions">
                <button class="btn-add-cart" style="background: linear-gradient(135deg, #9ca3af, #6b7280); cursor: not-allowed;" disabled>
                    <i class="fas fa-ban"></i>
                    Produit Indisponible
                </button>
                
                <a href="produits.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i>
                    Retour aux Produits
                </a>
            </div>
            <?php endif; ?>
            
            <!-- Méta Informations -->
            <div class="product-meta">
                <div class="meta-item">
                    <i class="fas fa-truck"></i>
                    <span>Livraison rapide</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-shield-alt"></i>
                    <span>Paiement sécurisé</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-undo"></i>
                    <span>Retour sous 7 jours</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-headset"></i>
                    <span>Support 24/7</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Produits Similaires -->
    <?php if (!empty($produits_similaires)): ?>
    <div class="similar-products-section">
        <h2 class="section-title">
            <i class="fas fa-layer-group"></i>
            Produits Similaires
        </h2>
        <div class="similar-products-grid">
            <?php foreach ($produits_similaires as $similaire): ?>
            <div class="produit-card">
                <img src="<?= UPLOAD_DIR . htmlspecialchars($similaire['image']) ?>" 
                     alt="<?= htmlspecialchars($similaire['nom']) ?>"
                     onerror="this.src='uploads/default.jpg'">
                <h3><?= htmlspecialchars($similaire['nom']) ?></h3>
                <p class="prix"><?= format_price($similaire['prix']) ?></p>
                <div class="actions">
                    <a href="details.php?id=<?= $similaire['id'] ?>" class="btn btn-secondary">
                        <i class="fas fa-eye"></i> Détails
                    </a>
                    <a href="panier.php?action=ajouter&id=<?= $similaire['id'] ?>" class="btn btn-primary">
                        <i class="fas fa-cart-plus"></i> Ajouter
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>