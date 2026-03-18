<?php
require_once 'includes/config.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('produits.php'); }

$stmt = $pdo->prepare("
    SELECT p.*, b.nom AS boutique_nom, b.slug AS boutique_slug, b.telephone AS boutique_tel,
           b.note_moyenne AS boutique_note, b.nb_ventes AS boutique_ventes,
           c.nom AS cat_nom, c.id AS cat_id
    FROM produits_mp p
    JOIN boutiques b ON b.id = p.boutique_id AND b.statut='active'
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.id = ? AND p.statut = 'actif'
");
$stmt->execute([$id]);
$produit = $stmt->fetch();
if (!$produit) { set_flash_message("Produit introuvable.", "danger"); redirect('produits.php'); }

// Incrémenter les vues
$pdo->prepare("UPDATE produits_mp SET vues=vues+1 WHERE id=?")->execute([$id]);

// Taux de commission de ce produit
$taux = get_taux_commission($pdo, $produit['cat_id']);

// Avis sur ce produit
$avis = $pdo->prepare("SELECT a.*, u.nom AS client_nom FROM avis_produits_mp a JOIN utilisateurs u ON u.id=a.client_id WHERE a.produit_id=? ORDER BY a.date_avis DESC LIMIT 10");
$avis->execute([$id]);
$avis = $avis->fetchAll();
$note_moy = count($avis) ? array_sum(array_column($avis,'note'))/count($avis) : 0;

// Produits similaires
$similaires = $pdo->prepare("
    SELECT p.*, b.nom AS boutique_nom, b.slug AS boutique_slug
    FROM produits_mp p JOIN boutiques b ON b.id=p.boutique_id AND b.statut='active'
    WHERE p.statut='actif' AND p.stock>0 AND p.categorie_id=? AND p.id!=?
    ORDER BY p.nb_ventes DESC LIMIT 4
");
$similaires->execute([$produit['cat_id'], $id]);
$similaires = $similaires->fetchAll();

$page_title = htmlspecialchars($produit['nom']);
include 'includes/header.php';
?>
<div class="mp-container" style="padding-top:1.5rem;">

    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
        <!-- Breadcrumb -->
        <div style="font-size:.78rem;color:var(--tx4);display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
            <a href="<?= MP_BASE ?>index.php" style="color:var(--tx3);text-decoration:none;display:flex;align-items:center;gap:.25rem;">
                <i class="fas fa-home" style="font-size:.7rem;"></i> Accueil
            </a>
            <i class="fas fa-chevron-right" style="font-size:.55rem;"></i>
            <a href="<?= MP_BASE ?>produits.php" style="color:var(--tx3);text-decoration:none;">Produits</a>
            <?php if ($produit['cat_nom']): ?>
            <i class="fas fa-chevron-right" style="font-size:.55rem;"></i>
            <a href="<?= MP_BASE ?>produits.php?cat=<?= $produit['cat_id'] ?>" style="color:var(--tx3);text-decoration:none;"><?= htmlspecialchars($produit['cat_nom']) ?></a>
            <?php endif; ?>
            <i class="fas fa-chevron-right" style="font-size:.55rem;"></i>
            <span style="color:var(--tx1);font-weight:500;"><?= htmlspecialchars(mb_substr($produit['nom'],0,35)) ?><?= mb_strlen($produit['nom'])>35?'…':'' ?></span>
        </div>
        <!-- Boutons navigation -->
        <div style="display:flex;gap:.5rem;">
            <button onclick="history.back()" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;cursor:pointer;font-family:'Inter',sans-serif;transition:all .15s;"
                onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
                onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
                <i class="fas fa-arrow-left"></i> Retour
            </button>
            <a href="<?= MP_BASE ?>produits.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;text-decoration:none;transition:all .15s;"
                onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
                onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
                <i class="fas fa-th"></i> Catalogue
            </a>
            <a href="<?= MP_BASE ?>panier.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--gold);border-radius:var(--radius-sm);background:var(--gold);color:#fff;font-size:.8rem;font-weight:600;text-decoration:none;">
                <i class="fas fa-shopping-cart"></i> Panier
            </a>
        </div>
    </div>

    <!-- Fiche produit -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:3rem;margin-bottom:3rem;align-items:start;">
        <!-- Image -->
        <div>
            <img src="<?= UPLOAD_DIR . htmlspecialchars($produit['image']) ?>"
                 style="width:100%;border-radius:var(--radius-xl);border:1px solid var(--bd);object-fit:cover;max-height:460px;"
                 onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
        </div>

        <!-- Infos -->
        <div>
            <!-- Boutique -->
            <a href="boutique.php?slug=<?= htmlspecialchars($produit['boutique_slug']) ?>" style="display:inline-flex;align-items:center;gap:.4rem;background:var(--gold-bg);color:var(--gold);border:1px solid var(--gold-border);border-radius:20px;padding:.25rem .75rem;font-size:.75rem;font-weight:700;text-decoration:none;margin-bottom:1rem;">
                <i class="fas fa-store-alt"></i> <?= htmlspecialchars($produit['boutique_nom']) ?>
            </a>

            <h1 style="font-size:1.6rem;font-weight:900;line-height:1.2;margin-bottom:.75rem;"><?= htmlspecialchars($produit['nom']) ?></h1>

            <!-- Note -->
            <?php if (count($avis) > 0): ?>
            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;">
                <span style="color:var(--gold-lt);font-size:1rem;"><?= str_repeat('★',(int)round($note_moy)) ?><?= str_repeat('☆',5-(int)round($note_moy)) ?></span>
                <span style="font-weight:700;color:var(--tx1);"><?= number_format($note_moy,1) ?></span>
                <span style="color:var(--tx4);font-size:.8rem;">(<?= count($avis) ?> avis)</span>
            </div>
            <?php endif; ?>

            <!-- Prix -->
            <div style="margin-bottom:1.5rem;">
                <?php if ($produit['prix_promo'] && $produit['prix_promo'] < $produit['prix']): ?>
                <div style="font-size:.9rem;color:var(--tx4);text-decoration:line-through;margin-bottom:.25rem;"><?= number_format($produit['prix'],0,',',' ') ?> FCFA</div>
                <div style="font-family:'Montserrat',sans-serif;font-size:2.2rem;font-weight:900;color:var(--red);"><?= number_format($produit['prix_promo'],0,',',' ') ?> FCFA</div>
                <span class="badge badge-danger">Promo</span>
                <?php else: ?>
                <div style="font-family:'Montserrat',sans-serif;font-size:2.2rem;font-weight:900;color:var(--tx1);"><?= number_format($produit['prix'],0,',',' ') ?> FCFA</div>
                <?php endif; ?>
            </div>

            <!-- Stock -->
            <div style="margin-bottom:1.5rem;">
                <?php if ($produit['stock'] > 10): ?>
                <span class="badge badge-success"><i class="fas fa-check"></i> En stock (<?= $produit['stock'] ?> disponibles)</span>
                <?php elseif ($produit['stock'] > 0): ?>
                <span class="badge badge-warning"><i class="fas fa-exclamation-triangle"></i> Plus que <?= $produit['stock'] ?> en stock !</span>
                <?php else: ?>
                <span class="badge badge-danger"><i class="fas fa-times"></i> Rupture de stock</span>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <?php if ($produit['description']): ?>
            <div style="background:var(--bd-lt);border-radius:var(--radius);padding:1rem 1.25rem;margin-bottom:1.5rem;font-size:.875rem;color:var(--tx2);line-height:1.7;">
                <?= nl2br(htmlspecialchars($produit['description'])) ?>
            </div>
            <?php endif; ?>

            <!-- Actions -->
            <?php if ($produit['stock'] > 0): ?>
            <div style="display:flex;gap:.75rem;margin-bottom:1.5rem;">
                <form method="POST" action="panier.php" style="flex:1;">
                    <input type="hidden" name="action" value="ajouter">
                    <input type="hidden" name="produit_id" value="<?= $produit['id'] ?>">
                    <button type="submit" class="btn btn-primary btn-lg btn-full">
                        <i class="fas fa-cart-plus"></i> Ajouter au panier
                    </button>
                </form>
                <a href="panier.php" class="btn btn-dark btn-lg" onclick="
                    fetch('panier.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=ajouter&produit_id=<?= $produit['id'] ?>'})
                ">
                    <i class="fas fa-bolt"></i> Acheter maintenant
                </a>
            </div>
            <?php else: ?>
            <div class="alert alert-danger" style="margin-bottom:1.5rem;">Ce produit est actuellement en rupture de stock.</div>
            <?php endif; ?>

            <!-- Infos livraison -->
            <div style="border:1px solid var(--bd);border-radius:var(--radius);padding:1rem;display:flex;flex-direction:column;gap:.6rem;">
                <div style="font-size:.78rem;color:var(--tx2);display:flex;align-items:center;gap:.6rem;">
                    <i class="fas fa-truck" style="color:var(--elec,#2563eb);width:16px;"></i>
                    Livraison 24-48h à Libreville · Livreurs vérifiés
                </div>
                <div style="font-size:.78rem;color:var(--tx2);display:flex;align-items:center;gap:.6rem;">
                    <i class="fas fa-shield-alt" style="color:var(--green);width:16px;"></i>
                    Paiement sécurisé · Cash, Airtel Money, Moov Money
                </div>
                <div style="font-size:.78rem;color:var(--tx2);display:flex;align-items:center;gap:.6rem;">
                    <i class="fas fa-store" style="color:var(--gold);width:16px;"></i>
                    Vendu par <a href="boutique.php?slug=<?= htmlspecialchars($produit['boutique_slug']) ?>" style="color:var(--gold);font-weight:600;"><?= htmlspecialchars($produit['boutique_nom']) ?></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Avis clients -->
    <div style="margin-bottom:3rem;">
        <h2 style="font-size:1.1rem;font-weight:800;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem;">
            <i class="fas fa-star" style="color:var(--gold);"></i> Avis clients
            <?php if (count($avis) > 0): ?>
            <span style="font-size:.875rem;color:var(--tx4);font-weight:400;">(<?= count($avis) ?>)</span>
            <?php endif; ?>
        </h2>
        <?php if (empty($avis)): ?>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:2rem;text-align:center;color:var(--tx4);">
            <i class="fas fa-star" style="font-size:2rem;opacity:.3;display:block;margin-bottom:.75rem;"></i>
            Aucun avis pour ce produit. Soyez le premier à laisser un avis !
        </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:.875rem;">
            <?php foreach ($avis as $a): ?>
            <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1.1rem 1.25rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.5rem;">
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <div style="width:34px;height:34px;border-radius:50%;background:var(--gold-bg);color:var(--gold);display:flex;align-items:center;justify-content:center;font-weight:700;font-family:'Montserrat',sans-serif;font-size:.9rem;">
                            <?= strtoupper(mb_substr($a['client_nom'],0,1)) ?>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:.875rem;color:var(--tx1);"><?= htmlspecialchars($a['client_nom']) ?></div>
                            <div style="font-size:.7rem;color:var(--tx4);"><?= date('d/m/Y', strtotime($a['date_avis'])) ?></div>
                        </div>
                    </div>
                    <div style="color:var(--gold-lt);"><?= str_repeat('★',$a['note']) ?><?= str_repeat('☆',5-$a['note']) ?></div>
                </div>
                <?php if ($a['commentaire']): ?>
                <p style="font-size:.875rem;color:var(--tx2);margin:0;"><?= htmlspecialchars($a['commentaire']) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Produits similaires -->
    <?php if (!empty($similaires)): ?>
    <div>
        <h2 style="font-size:1.1rem;font-weight:800;margin-bottom:1.25rem;">
            <i class="fas fa-th" style="color:var(--gold);"></i> Produits similaires
        </h2>
        <div class="mp-product-grid" style="grid-template-columns:repeat(4,1fr);">
            <?php foreach ($similaires as $s): ?>
            <div class="mp-product-card">
                <a href="produit.php?id=<?= $s['id'] ?>">
                    <img class="mp-product-img" src="<?= UPLOAD_DIR . htmlspecialchars($s['image']) ?>" alt="" onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'" style="height:160px;">
                </a>
                <div class="mp-product-body">
                    <div class="mp-product-boutique"><i class="fas fa-store-alt"></i> <?= htmlspecialchars(mb_substr($s['boutique_nom'],0,18)) ?></div>
                    <a href="produit.php?id=<?= $s['id'] ?>" style="text-decoration:none;"><div class="mp-product-name"><?= htmlspecialchars($s['nom']) ?></div></a>
                    <div class="mp-product-price"><?= number_format($s['prix'],0,',',' ') ?> FCFA</div>
                    <div class="mp-product-footer">
                        <form method="POST" action="panier.php" style="flex:1;">
                            <input type="hidden" name="action" value="ajouter">
                            <input type="hidden" name="produit_id" value="<?= $s['id'] ?>">
                            <button type="submit" class="mp-add-cart"><i class="fas fa-cart-plus"></i> Ajouter</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>