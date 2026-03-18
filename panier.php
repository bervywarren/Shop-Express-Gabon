<?php
require_once 'includes/config.php';
$page_title = 'Mon panier';

// ── Actions ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $produit_id = (int)($_POST['produit_id'] ?? 0);
    $client_id  = get_user_id();

    if (!$client_id) { set_flash_message("Connectez-vous pour gérer votre panier.", "danger"); redirect('login.php'); }

    if ($action === 'ajouter' && $produit_id) {
        // Vérifier que le produit existe et est actif
        $stmt = $pdo->prepare("SELECT p.*, b.vendeur_id FROM produits_mp p JOIN boutiques b ON b.id=p.boutique_id WHERE p.id=? AND p.statut='actif' AND p.stock>0 AND b.statut='active'");
        $stmt->execute([$produit_id]);
        $prod = $stmt->fetch();
        if ($prod) {
            try {
                $pdo->prepare("INSERT INTO panier_mp (client_id,produit_id,vendeur_id,quantite) VALUES (?,?,?,1)
                               ON DUPLICATE KEY UPDATE quantite = LEAST(quantite+1, ?)")
                    ->execute([$client_id, $produit_id, $prod['vendeur_id'], $prod['stock']]);
                set_flash_message("Produit ajouté au panier.", "success");
            } catch (Exception $e) {
                set_flash_message("Erreur : ".$e->getMessage(), "danger");
            }
        }
        redirect(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'panier.php');
    }

    if ($action === 'modifier' && $produit_id) {
        $qte = max(1, (int)($_POST['quantite'] ?? 1));
        $pdo->prepare("UPDATE panier_mp SET quantite=? WHERE client_id=? AND produit_id=?")->execute([$qte, $client_id, $produit_id]);
        redirect('panier.php');
    }

    if ($action === 'supprimer' && $produit_id) {
        $pdo->prepare("DELETE FROM panier_mp WHERE client_id=? AND produit_id=?")->execute([$client_id, $produit_id]);
        redirect('panier.php');
    }

    if ($action === 'vider') {
        $pdo->prepare("DELETE FROM panier_mp WHERE client_id=?")->execute([$client_id]);
        redirect('panier.php');
    }
}

// ── Données panier ───────────────────────────────────────────────
$client_id = get_user_id();
$items = [];
$total_brut = 0;

if ($client_id) {
    $stmt = $pdo->prepare("
        SELECT pm.quantite, p.*, b.nom AS boutique_nom, b.slug AS boutique_slug,
               b.vendeur_id, c.id AS cat_id
        FROM panier_mp pm
        JOIN produits_mp p ON p.id = pm.produit_id
        JOIN boutiques b ON b.id = p.boutique_id
        LEFT JOIN categories c ON c.id = p.categorie_id
        WHERE pm.client_id = ?
        ORDER BY b.nom, p.nom
    ");
    $stmt->execute([$client_id]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $taux   = get_taux_commission($pdo, $row['cat_id']);
        $calc   = calculer_commission($row['prix'], $row['quantite'], $taux);
        $items[] = array_merge($row, $calc);
        $total_brut += $calc['sous_total'];
    }
}

// Grouper par boutique pour l'affichage
$par_boutique = [];
foreach ($items as $item) {
    $par_boutique[$item['boutique_slug']][] = $item;
}

include 'includes/header.php';
?>

<div class="mp-container" style="padding-top:1.5rem;">
    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
        <button onclick="history.back()" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;cursor:pointer;font-family:'Inter',sans-serif;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-arrow-left"></i> Retour
        </button>
        <a href="<?= MP_BASE ?>produits.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;text-decoration:none;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-th"></i> Continuer mes achats
        </a>
        <?php if (!empty($items)): ?>
        <a href="<?= MP_BASE ?>commande.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--gold);border-radius:var(--radius-sm);background:var(--gold);color:#fff;font-size:.8rem;font-weight:700;text-decoration:none;margin-left:auto;">
            Commander <i class="fas fa-arrow-right"></i>
        </a>
        <?php endif; ?>
    </div>
    <h1 style="font-size:1.4rem;font-weight:800;margin-bottom:1.75rem;">
        <i class="fas fa-shopping-cart" style="color:var(--gold);"></i>
        Mon panier
        <?php if (!empty($items)): ?>
        <span style="font-size:.85rem;font-weight:500;color:var(--tx3);">(<?= array_sum(array_column($items,'quantite')) ?> article<?= array_sum(array_column($items,'quantite'))>1?'s':'' ?>)</span>
        <?php endif; ?>
    </h1>

    <?php display_message(); ?>

    <?php if (empty($items)): ?>
    <!-- Panier vide -->
    <div style="text-align:center;padding:4rem 2rem;background:var(--white);border-radius:var(--radius-xl);border:1px solid var(--bd);">
        <div style="font-size:4rem;margin-bottom:1rem;">🛒</div>
        <h3 style="margin-bottom:.75rem;">Votre panier est vide</h3>
        <p style="color:var(--tx3);margin-bottom:1.5rem;">Découvrez nos produits et ajoutez-en à votre panier</p>
        <a href="produits.php" class="btn btn-primary btn-lg"><i class="fas fa-shopping-bag"></i> Explorer les produits</a>
    </div>

    <?php else: ?>
    <div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem;align-items:start;">

        <!-- Articles groupés par boutique -->
        <div>
            <?php foreach ($par_boutique as $slug => $boutique_items):
                $boutique_nom = $boutique_items[0]['boutique_nom'];
                $sous_total_boutique = array_sum(array_column($boutique_items, 'sous_total'));
            ?>
            <div class="mp-card" style="margin-bottom:1.25rem;">
                <!-- En-tête boutique -->
                <div style="display:flex;align-items:center;justify-content:space-between;padding:.875rem 1.25rem;border-bottom:1px solid var(--bd);background:var(--bd-lt);border-radius:var(--radius-lg) var(--radius-lg) 0 0;">
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <i class="fas fa-store-alt" style="color:var(--gold);"></i>
                        <a href="boutique.php?slug=<?= htmlspecialchars($slug) ?>" style="font-family:'Montserrat',sans-serif;font-weight:700;font-size:.875rem;color:var(--tx1);">
                            <?= htmlspecialchars($boutique_nom) ?>
                        </a>
                    </div>
                    <span style="font-size:.78rem;color:var(--tx3);"><?= count($boutique_items) ?> article<?= count($boutique_items)>1?'s':'' ?></span>
                </div>

                <?php foreach ($boutique_items as $item): ?>
                <div style="display:flex;align-items:center;gap:1rem;padding:1rem 1.25rem;border-bottom:1px solid var(--bd-lt);">
                    <!-- Image -->
                    <a href="produit.php?id=<?= $item['id'] ?>">
                        <img src="<?= UPLOAD_DIR . htmlspecialchars($item['image']) ?>"
                             style="width:70px;height:70px;object-fit:cover;border-radius:var(--radius-sm);flex-shrink:0;border:1px solid var(--bd);"
                             onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                    </a>
                    <!-- Infos -->
                    <div style="flex:1;min-width:0;">
                        <a href="produit.php?id=<?= $item['id'] ?>" style="font-family:'Montserrat',sans-serif;font-weight:700;font-size:.875rem;color:var(--tx1);text-decoration:none;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                            <?= htmlspecialchars($item['nom']) ?>
                        </a>
                        <div style="font-size:.78rem;color:var(--tx3);margin-top:.2rem;">
                            <?= number_format($item['prix'],0,',',' ') ?> FCFA × <?= $item['quantite'] ?>
                        </div>
                        <?php if ($item['stock'] <= 5): ?>
                        <div style="font-size:.7rem;color:var(--red);margin-top:.2rem;"> Plus que <?= $item['stock'] ?> en stock</div>
                        <?php endif; ?>
                    </div>
                    <!-- Quantité + prix -->
                    <div style="display:flex;align-items:center;gap:1rem;flex-shrink:0;">
                        <form method="POST" style="display:flex;align-items:center;gap:.25rem;">
                            <input type="hidden" name="action" value="modifier">
                            <input type="hidden" name="produit_id" value="<?= $item['id'] ?>">
                            <button type="submit" onclick="this.previousElementSibling.value=Math.max(1,parseInt(this.form.quantite.value)-1)"
                                    style="width:28px;height:28px;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);cursor:pointer;font-size:.9rem;">−</button>
                            <input type="number" name="quantite" value="<?= $item['quantite'] ?>" min="1" max="<?= $item['stock'] ?>"
                                   style="width:42px;height:28px;text-align:center;border:1px solid var(--bd);border-radius:var(--radius-sm);font-size:.82rem;font-family:'Inter',sans-serif;">
                            <button type="submit" onclick="this.previousElementSibling.value=Math.min(<?= $item['stock'] ?>,parseInt(this.form.quantite.value)+1)"
                                    style="width:28px;height:28px;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);cursor:pointer;font-size:.9rem;">+</button>
                        </form>
                        <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:.95rem;color:var(--tx1);min-width:90px;text-align:right;">
                            <?= number_format($item['sous_total'],0,',',' ') ?> FCFA
                        </div>
                        <form method="POST" onsubmit="return confirm('Retirer cet article ?')">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="produit_id" value="<?= $item['id'] ?>">
                            <button type="submit" style="background:none;border:none;color:var(--red);cursor:pointer;font-size:.9rem;padding:.25rem;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>

                <div style="padding:.75rem 1.25rem;text-align:right;font-size:.82rem;color:var(--tx3);">
                    Sous-total boutique : <strong style="color:var(--tx1);"><?= number_format($sous_total_boutique,0,',',' ') ?> FCFA</strong>
                </div>
            </div>
            <?php endforeach; ?>

            <div style="display:flex;justify-content:space-between;align-items:center;">
                <a href="produits.php" style="color:var(--tx3);font-size:.85rem;text-decoration:none;display:flex;align-items:center;gap:.4rem;">
                    <i class="fas fa-arrow-left"></i> Continuer mes achats
                </a>
                <form method="POST" onsubmit="return confirm('Vider tout le panier ?')">
                    <input type="hidden" name="action" value="vider">
                    <button type="submit" class="btn btn-secondary btn-sm" style="color:var(--red);">
                        <i class="fas fa-trash"></i> Vider le panier
                    </button>
                </form>
            </div>
        </div>

        <!-- Récapitulatif -->
        <div class="mp-card" style="position:sticky;top:140px;">
            <div class="mp-card-hd">
                <div class="mp-card-title"><i class="fas fa-receipt"></i> Récapitulatif</div>
            </div>
            <div class="mp-card-body">
                <div style="display:flex;flex-direction:column;gap:.6rem;margin-bottom:1.25rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;">
                        <span style="color:var(--tx3);">Sous-total</span>
                        <span style="font-weight:600;"><?= number_format($total_brut,0,',',' ') ?> FCFA</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;">
                        <span style="color:var(--tx3);">Livraison</span>
                        <span style="color:var(--green);font-weight:600;">Calculée à la commande</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;">
                        <span style="color:var(--tx3);">Vendeur<?= count($par_boutique)>1?'s':'' ?></span>
                        <span style="font-weight:600;"><?= count($par_boutique) ?></span>
                    </div>
                </div>
                <div style="border-top:2px solid var(--bd);padding-top:1rem;margin-bottom:1.25rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-family:'Montserrat',sans-serif;font-weight:700;">Total</span>
                        <span style="font-family:'Montserrat',sans-serif;font-size:1.3rem;font-weight:800;color:var(--tx1);">
                            <?= number_format($total_brut,0,',',' ') ?> FCFA
                        </span>
                    </div>
                </div>
                <?php if (is_logged_in()): ?>
                <a href="commande.php" class="btn btn-primary btn-full btn-lg">
                    <i class="fas fa-lock"></i> Passer la commande
                </a>
                <?php else: ?>
                <a href="login.php?redirect=commande.php" class="btn btn-primary btn-full btn-lg">
                    <i class="fas fa-right-to-bracket"></i> Connexion pour commander
                </a>
                <?php endif; ?>
                <div style="margin-top:1rem;display:flex;flex-direction:column;gap:.4rem;">
                    <div style="font-size:.72rem;color:var(--tx4);display:flex;align-items:center;gap:.4rem;">
                        <i class="fas fa-shield-alt" style="color:var(--green);"></i> Paiement sécurisé
                    </div>
                    <div style="font-size:.72rem;color:var(--tx4);display:flex;align-items:center;gap:.4rem;">
                        <i class="fas fa-truck" style="color:var(--blue);"></i> Livraison 24-48h à Libreville
                    </div>
                    <div style="font-size:.72rem;color:var(--tx4);display:flex;align-items:center;gap:.4rem;">
                        <i class="fas fa-check-circle" style="color:var(--gold);"></i> Vendeurs vérifiés
                    </div>
                </div>
            </div>
        </div>

    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>