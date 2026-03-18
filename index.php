<?php
// =============================================
// marketplace/index.php — Accueil GabonMarket
// =============================================
require_once 'includes/config.php';
$page_title = 'Accueil';

// KPI publics
$nb_boutiques = $pdo->query("SELECT COUNT(*) FROM boutiques WHERE statut='active'")->fetchColumn();
$nb_produits  = $pdo->query("SELECT COUNT(*) FROM produits_mp WHERE statut='actif'")->fetchColumn();
$nb_vendeurs  = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='vendeur'")->fetchColumn();

// Produits vedettes
$produits_vedettes = $pdo->query("
    SELECT p.*, b.nom AS boutique_nom, b.slug AS boutique_slug, c.nom AS cat_nom
    FROM produits_mp p
    JOIN boutiques b ON p.boutique_id = b.id AND b.statut='active'
    LEFT JOIN categories c ON p.categorie_id = c.id
    WHERE p.statut = 'actif' AND p.stock > 0
    ORDER BY p.nb_ventes DESC, p.vues DESC
    LIMIT 12
")->fetchAll();

// Nouvelles arrivées
$nouveaux = $pdo->query("
    SELECT p.*, b.nom AS boutique_nom, b.slug AS boutique_slug
    FROM produits_mp p
    JOIN boutiques b ON p.boutique_id = b.id AND b.statut='active'
    WHERE p.statut = 'actif' AND p.stock > 0
    ORDER BY p.date_ajout DESC
    LIMIT 8
")->fetchAll();

// Boutiques en vedette
$boutiques_top = $pdo->query("
    SELECT b.*, COUNT(p.id) AS nb_produits
    FROM boutiques b
    LEFT JOIN produits_mp p ON p.boutique_id = b.id AND p.statut='actif'
    WHERE b.statut = 'active'
    GROUP BY b.id
    ORDER BY b.nb_ventes DESC
    LIMIT 6
")->fetchAll();

// Catégories avec compte
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS nb_produits
    FROM categories c
    LEFT JOIN produits_mp p ON p.categorie_id = c.id AND p.statut='actif'
    GROUP BY c.id
    ORDER BY nb_produits DESC
    LIMIT 8
")->fetchAll();

include 'includes/header.php';
?>

<div class="mp-container">

    <!-- ── Hero ──────────────────────────────────────────────── -->
    <div class="mp-hero">
        <div class="mp-hero-inner">
            <h1>Bienvenue sur <span>GabonMarket</span></h1>
            <p>La place de marché gabonaise. Achetez auprès de vendeurs locaux vérifiés, livraison partout à Libreville.</p>
            <div class="mp-hero-actions">
                <a href="produits.php" class="mp-hero-btn-gold">
                    <i class="fas fa-shopping-bag"></i> Explorer les produits
                </a>
                <a href="devenir-vendeur.php" class="mp-hero-btn-white">
                    <i class="fas fa-store"></i> Ouvrir ma boutique
                </a>
            </div>
            <div class="mp-hero-stats">
                <div class="mp-hero-stat">
                    <div class="val"><?= number_format($nb_boutiques) ?></div>
                    <div class="lbl">Boutiques actives</div>
                </div>
                <div class="mp-hero-stat">
                    <div class="val"><?= number_format($nb_produits) ?></div>
                    <div class="lbl">Produits disponibles</div>
                </div>
                <div class="mp-hero-stat">
                    <div class="val"><?= number_format($nb_vendeurs) ?></div>
                    <div class="lbl">Vendeurs inscrits</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Catégories ─────────────────────────────────────────── -->
    <div class="mp-section">
        <div class="mp-section-header">
            <div class="mp-section-title"><i class="fas fa-th"></i> Catégories</div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.875rem;">
            <?php foreach ($categories as $cat): ?>
            <a href="produits.php?cat=<?= $cat['id'] ?>" style="
                background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);
                padding:1.25rem .75rem;text-align:center;text-decoration:none;
                transition:all .15s;display:block;
            " onmouseover="this.style.borderColor='var(--gold-border)';this.style.boxShadow='var(--shadow)'"
               onmouseout="this.style.borderColor='var(--bd)';this.style.boxShadow='none'">
                <i class="fas <?= htmlspecialchars($cat['icone']) ?>" style="font-size:1.5rem;color:var(--gold);margin-bottom:.5rem;display:block;"></i>
                <div style="font-family:'Montserrat',sans-serif;font-size:.78rem;font-weight:700;color:var(--tx1);"><?= htmlspecialchars($cat['nom']) ?></div>
                <div style="font-size:.68rem;color:var(--tx4);margin-top:.2rem;"><?= $cat['nb_produits'] ?> produit<?= $cat['nb_produits']!=1?'s':'' ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ── Produits vedettes ──────────────────────────────────── -->
    <?php if (!empty($produits_vedettes)): ?>
    <div class="mp-section">
        <div class="mp-section-header">
            <div class="mp-section-title"><i class="fas fa-trophy"></i> Produits populaires</div>
            <a href="produits.php" class="btn btn-secondary btn-sm">Voir tout <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="mp-product-grid">
            <?php foreach ($produits_vedettes as $p): ?>
            <div class="mp-product-card">
                <a href="produit.php?id=<?= $p['id'] ?>">
                    <img class="mp-product-img"
                         src="<?= UPLOAD_DIR . htmlspecialchars($p['image']) ?>"
                         alt="<?= htmlspecialchars($p['nom']) ?>"
                         onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                </a>
                <div class="mp-product-body">
                    <div class="mp-product-boutique">
                        <i class="fas fa-store-alt"></i>
                        <a href="boutique.php?slug=<?= htmlspecialchars($p['boutique_slug']) ?>" style="color:inherit;text-decoration:none;">
                            <?= htmlspecialchars(mb_substr($p['boutique_nom'],0,22)) ?>
                        </a>
                    </div>
                    <a href="produit.php?id=<?= $p['id'] ?>" style="text-decoration:none;">
                        <div class="mp-product-name"><?= htmlspecialchars($p['nom']) ?></div>
                    </a>
                    <div class="mp-product-price">
                        <?= number_format($p['prix'],0,',',' ') ?> FCFA
                        <?php if ($p['prix_promo'] && $p['prix_promo'] < $p['prix']): ?>
                        <span class="promo"><?= number_format($p['prix'],0,',',' ') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="mp-product-footer">
                        <?php if ($p['stock'] > 0): ?>
                        <form method="POST" action="panier.php" style="flex:1;">
                            <input type="hidden" name="action" value="ajouter">
                            <input type="hidden" name="produit_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="mp-add-cart">
                                <i class="fas fa-cart-plus"></i> Ajouter
                            </button>
                        </form>
                        <?php else: ?>
                        <span class="badge badge-danger" style="flex:1;justify-content:center;">Rupture</span>
                        <?php endif; ?>
                        <a href="produit.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Bannière vendeur -->
    <div style="
        background:linear-gradient(135deg,#1e1b4b,#312e81);
        border-radius:var(--radius-xl);
        padding:2.5rem;
        margin-bottom:3rem;
        display:flex;align-items:center;justify-content:space-between;
        gap:2rem;flex-wrap:wrap;
        color:white;
    ">
        <div>
            <div style="font-family:'Montserrat',sans-serif;font-size:1.5rem;font-weight:800;margin-bottom:.5rem;">
                Vendez sur GabonMarket 
            </div>
            <p style="color:rgba(255,255,255,.7);font-size:.9rem;margin-bottom:0;">
                Ouvrez votre boutique gratuitement. Commission à partir de 6% par vente.
                Rejoignez <?= $nb_vendeurs ?> vendeurs actifs.
            </p>
        </div>
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            <a href="devenir-vendeur.php" style="
                background:var(--gold);color:white;padding:.75rem 1.75rem;
                border-radius:var(--radius);font-weight:700;font-size:.95rem;
                text-decoration:none;white-space:nowrap;
                box-shadow:var(--shadow-gold);
            ">
                <i class="fas fa-store"></i> Ouvrir ma boutique
            </a>
            <a href="boutiques.php" style="
                background:rgba(255,255,255,.12);color:white;padding:.75rem 1.5rem;
                border-radius:var(--radius);font-weight:600;font-size:.95rem;
                text-decoration:none;border:1px solid rgba(255,255,255,.2);white-space:nowrap;
            ">
                Voir les boutiques
            </a>
        </div>
    </div>

    <!-- ── Boutiques en vedette -->
    <?php if (!empty($boutiques_top)): ?>
    <div class="mp-section">
        <div class="mp-section-header">
            <div class="mp-section-title"><i class="fas fa-store-alt"></i> Boutiques populaires</div>
            <a href="boutiques.php" class="btn btn-secondary btn-sm">Voir toutes <i class="fas fa-arrow-right"></i></a>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;">
            <?php foreach ($boutiques_top as $b): ?>
            <a href="boutique.php?slug=<?= htmlspecialchars($b['slug']) ?>" class="mp-boutique-card">
                <div class="mp-boutique-banner" style="background:linear-gradient(135deg,var(--primary),#4338ca);">
                    <?php if ($b['banniere']): ?>
                    <img src="<?= UPLOAD_DIR . htmlspecialchars($b['banniere']) ?>" style="width:100%;height:80px;object-fit:cover;" onerror="this.style.display='none'">
                    <?php endif; ?>
                </div>
                <div class="mp-boutique-body">
                    <div class="mp-boutique-logo-wrap">
                        <?php if ($b['logo'] && $b['logo'] !== 'default_boutique.jpg'): ?>
                        <img src="<?= UPLOAD_DIR . htmlspecialchars($b['logo']) ?>" class="mp-boutique-logo" onerror="this.style.display='none'">
                        <?php else: ?>
                        <div style="width:100%;height:100%;background:var(--gold);display:flex;align-items:center;justify-content:center;font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.2rem;color:white;">
                            <?= strtoupper(mb_substr($b['nom'],0,1)) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="mp-boutique-name"><?= htmlspecialchars(mb_substr($b['nom'],0,25)) ?></div>
                    <div class="mp-boutique-meta">
                        <?= $b['nb_produits'] ?> produit<?= $b['nb_produits']!=1?'s':'' ?>
                        · <?= htmlspecialchars($b['ville']) ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Nouvelles arrivées ─────────────────────────────────── -->
    <?php if (!empty($nouveaux)): ?>
    <div class="mp-section">
        <div class="mp-section-header">
            <div class="mp-section-title"><i class="fas fa-clock"></i> Nouvelles arrivées</div>
            <a href="produits.php?tri=recent" class="btn btn-secondary btn-sm">Voir tout <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="mp-product-grid">
            <?php foreach ($nouveaux as $p): ?>
            <div class="mp-product-card">
                <a href="produit.php?id=<?= $p['id'] ?>">
                    <img class="mp-product-img"
                         src="<?= UPLOAD_DIR . htmlspecialchars($p['image']) ?>"
                         alt="<?= htmlspecialchars($p['nom']) ?>"
                         onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                </a>
                <div class="mp-product-body">
                    <div class="mp-product-boutique">
                        <i class="fas fa-store-alt"></i>
                        <?= htmlspecialchars(mb_substr($p['boutique_nom'],0,20)) ?>
                        <span class="badge badge-success" style="margin-left:.25rem;font-size:.6rem;">Nouveau</span>
                    </div>
                    <a href="produit.php?id=<?= $p['id'] ?>" style="text-decoration:none;">
                        <div class="mp-product-name"><?= htmlspecialchars($p['nom']) ?></div>
                    </a>
                    <div class="mp-product-price"><?= number_format($p['prix'],0,',',' ') ?> FCFA</div>
                    <div class="mp-product-footer">
                        <?php if ($p['stock'] > 0): ?>
                        <form method="POST" action="panier.php" style="flex:1;">
                            <input type="hidden" name="action" value="ajouter">
                            <input type="hidden" name="produit_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="mp-add-cart"><i class="fas fa-cart-plus"></i> Ajouter</button>
                        </form>
                        <?php else: ?>
                        <span class="badge badge-danger" style="flex:1;justify-content:center;">Rupture</span>
                        <?php endif; ?>
                        <a href="produit.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm"><i class="fas fa-eye"></i></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Avantages plateforme ───────────────────────────────── -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.5rem;margin-bottom:3rem;">
        <?php
        $avantages = [
            ['','Vendeurs vérifiés','Toutes les boutiques sont validées par notre équipe avant d\'être actives.'],
            ['','Livraison rapide','Nos livreurs partenaires livrent partout à Libreville sous 24-48h.'],
            ['','Prix FCFA','Tous les prix sont en Francs CFA, sans surprise de conversion.'],
            ['','Paiement mobile','Airtel Money, Moov Money ou cash à la livraison.'],
        ];
        foreach ($avantages as [$icon,$titre,$desc]):
        ?>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1.5rem;text-align:center;">
            <div style="font-size:2rem;margin-bottom:.75rem;"><?= $icon ?></div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:700;font-size:.9rem;color:var(--tx1);margin-bottom:.4rem;"><?= $titre ?></div>
            <div style="font-size:.78rem;color:var(--tx3);"><?= $desc ?></div>
        </div>
        <?php endforeach; ?>
    </div>

</div><!-- /.mp-container -->

<?php include 'includes/footer.php'; ?>