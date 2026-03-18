<?php
// =============================================
// panier.php — Panier d'achats ShopExpress
// =============================================
require_once 'includes/config.php';

// ── Actions ──────────────────────────────────────────────────────
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'ajouter':
            if (isset($_GET['id'])) {
                $qte = max(1, (int)($_POST['quantite'] ?? 1));
                ajouterAuPanier((int)$_GET['id'], $qte);
                set_flash_message("Produit ajouté au panier !", "success");
                redirect('panier.php');
            }
            break;
        case 'retirer':
            if (isset($_GET['id'])) {
                retirerDuPanier((int)$_GET['id']);
                set_flash_message("Produit retiré.", "info");
                redirect('panier.php');
            }
            break;
        case 'vider':
            viderPanier();
            set_flash_message("Panier vidé.", "info");
            redirect('panier.php');
            break;
        case 'modifier':
            if (isset($_POST['produit_id'], $_POST['quantite'])) {
                $pid = (int)$_POST['produit_id'];
                $qte = max(1, (int)$_POST['quantite']);
                // Vérifier stock
                $s = $pdo->prepare("SELECT stock FROM produits WHERE id=?");
                $s->execute([$pid]);
                $prod = $s->fetch();
                if ($prod && $qte <= $prod['stock']) {
                    $_SESSION['panier'][$pid] = $qte;
                    set_flash_message("Quantité mise à jour.", "success");
                } else {
                    set_flash_message("Stock insuffisant.", "danger");
                }
                redirect('panier.php');
            }
            break;
    }
}

$produits_panier = getProduitsPanier($pdo);
$total           = calculerTotalPanier($pdo);
$nb_articles     = compterArticlesPanier();

// Enrichir avec les infos complètes
$items = [];
foreach ($produits_panier as $p) {
    $qte     = $_SESSION['panier'][$p['id']] ?? 1;
    $items[] = array_merge($p, ['quantite' => $qte, 'sous_total' => $p['prix'] * $qte]);
}

include 'includes/header.php';
?>

<!----  STYLES PANIER  ---->
<style>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap');

.cart-page {
    min-height: 80vh;
    padding: 2.5rem 0 4rem;
    background: #f8f7f4;
}

/* ── Titre ── */
.cart-page h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: .3rem;
}
.cart-subtitle {
    font-family: 'DM Sans', sans-serif;
    color: #7c7c8a;
    font-size: .95rem;
    margin-bottom: 2.5rem;
}

/* ── Layout ── */
.cart-layout {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 2rem;
    align-items: start;
}
@media (max-width: 900px) {
    .cart-layout { grid-template-columns: 1fr; }
}

/* ── Cart Items ── */
.cart-items-wrap {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 2px 20px rgba(0,0,0,.06);
}

.cart-header-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1.2fr 1fr auto;
    gap: 1rem;
    padding: .9rem 1.5rem;
    background: #1a1a2e;
    color: rgba(255,255,255,.6);
    font-family: 'DM Sans', sans-serif;
    font-size: .75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .08em;
}

.cart-item {
    display: grid;
    grid-template-columns: 2fr 1fr 1.2fr 1fr auto;
    gap: 1rem;
    align-items: center;
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid #f0eee8;
    transition: background .15s;
    font-family: 'DM Sans', sans-serif;
}
.cart-item:last-child { border-bottom: none; }
.cart-item:hover { background: #fdfcf9; }

.item-product {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.item-img {
    width: 68px;
    height: 68px;
    border-radius: 12px;
    object-fit: cover;
    background: #f0eee8;
    flex-shrink: 0;
    border: 2px solid #f0eee8;
    transition: border-color .2s;
}
.cart-item:hover .item-img { border-color: #d4a843; }
.item-name {
    font-weight: 600;
    font-size: .9rem;
    color: #1a1a2e;
    line-height: 1.3;
    margin-bottom: .2rem;
}
.item-cat {
    font-size: .75rem;
    color: #a0a0b0;
}

.item-price {
    font-weight: 600;
    color: #1a1a2e;
    font-size: .9rem;
}

/* Quantité */
.qty-control {
    display: flex;
    align-items: center;
    gap: 0;
    border: 2px solid #e8e4dc;
    border-radius: 10px;
    overflow: hidden;
    width: fit-content;
    background: #fff;
}
.qty-btn {
    width: 32px;
    height: 36px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 1.1rem;
    color: #5a5a6e;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background .15s, color .15s;
    font-family: 'DM Sans', sans-serif;
}
.qty-btn:hover { background: #f0eee8; color: #1a1a2e; }
.qty-input {
    width: 40px;
    height: 36px;
    border: none;
    border-left: 1px solid #e8e4dc;
    border-right: 1px solid #e8e4dc;
    text-align: center;
    font-size: .9rem;
    font-weight: 600;
    color: #1a1a2e;
    font-family: 'DM Sans', sans-serif;
    background: #faf9f6;
    -moz-appearance: textfield;
}
.qty-input::-webkit-outer-spin-button,
.qty-input::-webkit-inner-spin-button { -webkit-appearance: none; }

.item-subtotal {
    font-weight: 700;
    font-size: .95rem;
    color: #1a1a2e;
}

.btn-remove {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: none;
    background: #fff0f0;
    color: #e05c5c;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .85rem;
    transition: background .15s, color .15s, transform .15s;
    text-decoration: none;
}
.btn-remove:hover { background: #e05c5c; color: #fff; transform: scale(1.08); }

/* ── Panier vide ── */
.cart-empty {
    padding: 5rem 2rem;
    text-align: center;
    font-family: 'DM Sans', sans-serif;
}
.cart-empty-icon {
    font-size: 4.5rem;
    margin-bottom: 1.5rem;
    display: block;
    opacity: .35;
    filter: grayscale(1);
}
.cart-empty h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    color: #1a1a2e;
    margin-bottom: .75rem;
}
.cart-empty p { color: #7c7c8a; margin-bottom: 2rem; }

/* ── Récap / Sidebar ── */
.cart-summary {
    background: #1a1a2e;
    border-radius: 20px;
    padding: 2rem;
    color: #fff;
    position: sticky;
    top: 100px;
    font-family: 'DM Sans', sans-serif;
    box-shadow: 0 8px 40px rgba(26,26,46,.3);
}
.summary-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.35rem;
    font-weight: 700;
    margin-bottom: 1.75rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid rgba(255,255,255,.1);
    color: #fff;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: .9rem;
    font-size: .9rem;
}
.summary-line .label { color: rgba(255,255,255,.55); }
.summary-line .val   { color: #fff; font-weight: 500; }

.summary-divider {
    border: none;
    border-top: 1px solid rgba(255,255,255,.1);
    margin: 1.25rem 0;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.75rem;
}
.summary-total .label {
    font-size: 1rem;
    font-weight: 600;
    color: rgba(255,255,255,.8);
}
.summary-total .val {
    font-family: 'Playfair Display', serif;
    font-size: 1.65rem;
    font-weight: 700;
    color: #d4a843;
}

.btn-checkout {
    display: block;
    width: 100%;
    padding: 1rem;
    background: linear-gradient(135deg, #d4a843, #c49030);
    color: #1a1a2e;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
    font-size: 1rem;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    transition: opacity .2s, transform .15s;
    letter-spacing: .02em;
}
.btn-checkout:hover { opacity: .92; transform: translateY(-1px); }
.btn-checkout i { margin-right: .5rem; }

.btn-continue {
    display: block;
    width: 100%;
    padding: .8rem;
    background: transparent;
    color: rgba(255,255,255,.55);
    font-family: 'DM Sans', sans-serif;
    font-size: .875rem;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 12px;
    text-align: center;
    text-decoration: none;
    margin-top: .75rem;
    transition: border-color .2s, color .2s;
}
.btn-continue:hover { border-color: rgba(255,255,255,.4); color: #fff; }

.summary-badge {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    background: rgba(212,168,67,.15);
    color: #d4a843;
    border: 1px solid rgba(212,168,67,.25);
    border-radius: 8px;
    font-size: .75rem;
    font-weight: 600;
    padding: .35rem .75rem;
    margin-bottom: 1.5rem;
    width: 100%;
    justify-content: center;
}

/* ── Actions bas de page ── */
.cart-actions-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.1rem 1.5rem;
    background: #faf9f6;
    border-top: 1px solid #f0eee8;
    font-family: 'DM Sans', sans-serif;
    flex-wrap: wrap;
    gap: .75rem;
}
.btn-clear {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    color: #b0a898;
    font-size: .85rem;
    cursor: pointer;
    background: none;
    border: none;
    padding: .4rem .75rem;
    border-radius: 8px;
    transition: color .15s, background .15s;
    font-family: 'DM Sans', sans-serif;
    text-decoration: none;
}
.btn-clear:hover { color: #e05c5c; background: #fff0f0; }

/* ── Flash alert ── */
.cart-alert {
    border-radius: 12px;
    padding: .9rem 1.25rem;
    margin-bottom: 1.5rem;
    font-family: 'DM Sans', sans-serif;
    font-size: .9rem;
    display: flex;
    align-items: center;
    gap: .6rem;
}
.cart-alert.success { background: #d1fae5; color: #065f46; }
.cart-alert.danger  { background: #fee2e2; color: #991b1b; }
.cart-alert.info    { background: #dbeafe; color: #1e40af; }

/* Mobile */
@media (max-width: 700px) {
    .cart-header-row { display: none; }
    .cart-item {
        grid-template-columns: 1fr auto;
        grid-template-rows: auto auto;
        gap: .75rem;
    }
    .item-price, .item-subtotal { font-size: .85rem; }
    .cart-item .item-price { grid-column: 1; }
    .cart-item .qty-form   { grid-column: 1; }
    .cart-item .item-subtotal { grid-column: 1; font-size: 1rem; }
    .cart-item .btn-remove { grid-row: 1; grid-column: 2; }
}
</style>

<div class="cart-page">
    <div class="container">

        <h1><i class="fas fa-shopping-bag" style="font-size:1.6rem;color:#d4a843;margin-right:.5rem;"></i> Mon Panier</h1>
        <p class="cart-subtitle">
            <?php if ($nb_articles > 0): ?>
                <?= $nb_articles ?> article<?= $nb_articles > 1 ? 's' : '' ?> dans votre panier
            <?php else: ?>
                Votre panier est vide
            <?php endif; ?>
        </p>

        <?php
        $flash = get_flash_message();
        if ($flash):
        ?>
        <div class="cart-alert <?= $flash['type'] ?>">
            <i class="fas fa-<?= $flash['type']==='success'?'check-circle':($flash['type']==='danger'?'exclamation-circle':'info-circle') ?>"></i>
            <?= htmlspecialchars($flash['content']) ?>
        </div>
        <?php endif; ?>

        <?php if (empty($items)): ?>
        <!-- ── Panier vide ── -->
        <div class="cart-items-wrap">
            <div class="cart-empty">
                <span class="cart-empty-icon"></span>
                <h2>Votre panier est vide</h2>
                <p>Découvrez notre catalogue et ajoutez vos produits préférés.</p>
                <a href="produits.php" class="btn btn-primary" style="font-size:1rem;padding:.85rem 2rem;">
                    <i class="fas fa-box-open"></i> Explorer le catalogue
                </a>
            </div>
        </div>

        <?php else: ?>
        <div class="cart-layout">

            <!-- ── Liste des articles ── -->
            <div>
                <div class="cart-items-wrap">
                    <!-- En-têtes colonnes -->
                    <div class="cart-header-row">
                        <span>Produit</span>
                        <span>Prix unitaire</span>
                        <span>Quantité</span>
                        <span>Sous-total</span>
                        <span></span>
                    </div>

                    <!-- Articles -->
                    <?php foreach ($items as $item): ?>
                    <div class="cart-item">

                        <!-- Produit -->
                        <div class="item-product">
                            <img class="item-img"
                                 src="<?= UPLOAD_DIR . htmlspecialchars($item['image']) ?>"
                                 alt="<?= htmlspecialchars($item['nom']) ?>"
                                 onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                            <div>
                                <div class="item-name">
                                    <a href="details.php?id=<?= $item['id'] ?>" style="color:inherit;text-decoration:none;">
                                        <?= htmlspecialchars($item['nom']) ?>
                                    </a>
                                </div>
                                <div class="item-cat">
                                    <?php
                                    $sc = $pdo->prepare("SELECT c.nom FROM categories c JOIN produits p ON p.categorie_id=c.id WHERE p.id=?");
                                    $sc->execute([$item['id']]);
                                    $cn = $sc->fetchColumn();
                                    echo $cn ? htmlspecialchars($cn) : '';
                                    ?>
                                </div>
                            </div>
                        </div>

                        <!-- Prix unitaire -->
                        <div class="item-price">
                            <?= number_format($item['prix'], 0, ',', ' ') ?> <span style="font-size:.75rem;font-weight:400;color:#7c7c8a;">FCFA</span>
                        </div>

                        <!-- Quantité -->
                        <form method="POST" action="panier.php?action=modifier" class="qty-form">
                            <input type="hidden" name="produit_id" value="<?= $item['id'] ?>">
                            <div class="qty-control">
                                <button type="button" class="qty-btn" onclick="changeQty(this,-1)">−</button>
                                <input type="number" name="quantite" class="qty-input"
                                       value="<?= $item['quantite'] ?>"
                                       min="1" max="<?= $item['stock'] ?>"
                                       onchange="this.form.submit()">
                                <button type="button" class="qty-btn" onclick="changeQty(this,1)">+</button>
                            </div>
                        </form>

                        <!-- Sous-total -->
                        <div class="item-subtotal">
                            <?= number_format($item['sous_total'], 0, ',', ' ') ?> <span style="font-size:.75rem;font-weight:400;color:#7c7c8a;">FCFA</span>
                        </div>

                        <!-- Supprimer -->
                        <a href="panier.php?action=retirer&id=<?= $item['id'] ?>"
                           class="btn-remove"
                           title="Retirer"
                           onclick="return confirm('Retirer ce produit ?')">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>

                    <!-- Barre d'actions -->
                    <div class="cart-actions-bar">
                        <a href="produits.php" class="btn-clear">
                            <i class="fas fa-arrow-left"></i> Continuer mes achats
                        </a>
                        <a href="panier.php?action=vider"
                           class="btn-clear"
                           onclick="return confirm('Vider tout le panier ?')">
                            <i class="fas fa-times"></i> Vider le panier
                        </a>
                    </div>
                </div>

                <!-- Infos livraison -->
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-top:1.25rem;">
                    <?php foreach ([
                        ['','Livraison rapide','Libreville et environs'],
                        ['','Paiement sécurisé','Cash, Airtel, Moov Money'],
                        ['↩','Retours acceptés','Sous 7 jours'],
                    ] as [$ic,$t,$d]): ?>
                    <div style="background:#fff;border-radius:14px;padding:1rem 1.25rem;display:flex;align-items:center;gap:.85rem;box-shadow:0 1px 8px rgba(0,0,0,.05);font-family:'DM Sans',sans-serif;">
                        <span style="font-size:1.6rem;"><?= $ic ?></span>
                        <div>
                            <div style="font-weight:600;font-size:.82rem;color:#1a1a2e;"><?= $t ?></div>
                            <div style="font-size:.75rem;color:#7c7c8a;"><?= $d ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ── Récapitulatif ── -->
            <aside class="cart-summary">
                <div class="summary-title">Récapitulatif</div>

                <div class="summary-badge">
                    <i class="fas fa-shield-alt"></i>
                    Commande 100% sécurisée
                </div>

                <!-- Lignes détail -->
                <?php foreach ($items as $item): ?>
                <div class="summary-line">
                    <span class="label" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= htmlspecialchars(mb_substr($item['nom'],0,22)).(mb_strlen($item['nom'])>22?'…':'') ?>
                        <span style="color:rgba(255,255,255,.3);font-size:.75rem;"> ×<?= $item['quantite'] ?></span>
                    </span>
                    <span class="val"><?= number_format($item['sous_total'],0,',',' ') ?> F</span>
                </div>
                <?php endforeach; ?>

                <hr class="summary-divider">

                <div class="summary-line">
                    <span class="label">Sous-total</span>
                    <span class="val"><?= number_format($total,0,',',' ') ?> FCFA</span>
                </div>
                <div class="summary-line">
                    <span class="label">Livraison</span>
                    <span class="val" style="color:#4ade80;font-size:.82rem;">✓ Gratuite</span>
                </div>

                <hr class="summary-divider">

                <div class="summary-total">
                    <span class="label">Total</span>
                    <span class="val"><?= number_format($total,0,',',' ') ?> FCFA</span>
                </div>

                <a href="commande.php" class="btn-checkout">
                    <i class="fas fa-lock"></i> Passer la commande
                </a>
                <a href="produits.php" class="btn-continue">
                    <i class="fas fa-arrow-left"></i> Continuer les achats
                </a>

                <!-- Modes paiement -->
                <div style="margin-top:1.75rem;padding-top:1.25rem;border-top:1px solid rgba(255,255,255,.08);">
                    <p style="font-size:.72rem;color:rgba(255,255,255,.35);text-align:center;margin-bottom:.85rem;text-transform:uppercase;letter-spacing:.08em;">Modes de paiement acceptés</p>
                    <div style="display:flex;justify-content:center;gap:.75rem;flex-wrap:wrap;">
                        <?php foreach ([' Cash',' Airtel',' Moov',' Carte'] as $mp): ?>
                        <span style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:7px;padding:.3rem .7rem;font-size:.72rem;color:rgba(255,255,255,.5);"><?= $mp ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </aside>
        </div>
        <?php endif; ?>

    </div><!-- /.container -->
</div><!-- /.cart-page -->

<script>
function changeQty(btn, delta) {
    const control = btn.closest('.qty-control');
    const input   = control.querySelector('.qty-input');
    const min     = parseInt(input.min) || 1;
    const max     = parseInt(input.max) || 99;
    const newVal  = Math.min(max, Math.max(min, parseInt(input.value || 1) + delta));
    input.value   = newVal;
    // Soumettre le formulaire parent
    input.closest('form').submit();
}
</script>

<?php include 'includes/footer.php'; ?>