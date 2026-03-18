<?php
require_once 'includes/config.php';
$page_title = 'Produits';

$search     = trim($_GET['q']   ?? '');
$cat_id     = (int)($_GET['cat'] ?? 0);
$boutique_id= (int)($_GET['boutique'] ?? 0);
$tri        = $_GET['tri'] ?? 'populaire';
$page_num   = max(1, (int)($_GET['page'] ?? 1));
$par_page   = 20;
$offset     = ($page_num - 1) * $par_page;

// Requête produits
$where  = ["p.statut='actif'", "p.stock > 0", "b.statut='active'"];
$params = [];

if ($search)      { $where[] = "p.nom LIKE ?";          $params[] = "%$search%"; }
if ($cat_id)      { $where[] = "p.categorie_id = ?";    $params[] = $cat_id; }
if ($boutique_id) { $where[] = "p.boutique_id = ?";     $params[] = $boutique_id; }

$order = match($tri) {
    'recent'  => 'p.date_ajout DESC',
    'prix_asc'=> 'p.prix ASC',
    'prix_desc'=> 'p.prix DESC',
    default   => 'p.nb_ventes DESC, p.vues DESC',
};

$sql_base = "FROM produits_mp p
             JOIN boutiques b ON p.boutique_id=b.id
             LEFT JOIN categories c ON p.categorie_id=c.id
             WHERE " . implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) $sql_base");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$nb_pages = max(1, ceil($total / $par_page));

$stmt = $pdo->prepare("SELECT p.*, b.nom AS boutique_nom, b.slug AS boutique_slug, c.nom AS cat_nom
                        $sql_base ORDER BY $order LIMIT $par_page OFFSET $offset");
$stmt->execute($params);
$produits = $stmt->fetchAll();

$categories = $pdo->query("SELECT id,nom,icone FROM categories ORDER BY nom")->fetchAll();

include 'includes/header.php';
?>
<div class="mp-container" style="padding-top:1.5rem;">
    <div style="display:flex;gap:1.5rem;align-items:start;">

        <!-- Filtres latéraux -->
        <aside style="width:220px;min-width:220px;background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1.25rem;position:sticky;top:140px;">
            <div style="font-family:'Montserrat',sans-serif;font-weight:700;font-size:.875rem;color:var(--tx1);margin-bottom:1rem;">Filtrer par</div>

            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--tx4);margin-bottom:.5rem;">Catégorie</div>
            <a href="produits.php?<?= http_build_query(array_merge($_GET,['cat'=>'','page'=>1])) ?>"
               style="display:block;padding:.4rem .5rem;border-radius:var(--radius-sm);font-size:.82rem;
                      <?= !$cat_id?'background:var(--gold-bg);color:var(--gold);font-weight:600;':'color:var(--tx2);' ?>
                      text-decoration:none;margin-bottom:.15rem;">
                Toutes les catégories
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="produits.php?<?= http_build_query(array_merge($_GET,['cat'=>$cat['id'],'page'=>1])) ?>"
               style="display:flex;align-items:center;gap:.5rem;padding:.4rem .5rem;border-radius:var(--radius-sm);font-size:.82rem;
                      <?= $cat_id==$cat['id']?'background:var(--gold-bg);color:var(--gold);font-weight:600;':'color:var(--tx2);' ?>
                      text-decoration:none;margin-bottom:.1rem;">
                <i class="fas <?= htmlspecialchars($cat['icone']) ?>" style="width:14px;font-size:.75rem;"></i>
                <?= htmlspecialchars($cat['nom']) ?>
            </a>
            <?php endforeach; ?>

            <?php if ($search || $cat_id || $boutique_id): ?>
            <hr style="border:none;border-top:1px solid var(--bd);margin:1rem 0;">
            <a href="produits.php" style="display:flex;align-items:center;gap:.4rem;font-size:.8rem;color:var(--red);text-decoration:none;">
                <i class="fas fa-times"></i> Effacer les filtres
            </a>
            <?php endif; ?>
        </aside>

        <!-- Liste produits -->
        <div style="flex:1;min-width:0;">
            <!-- Barre résultats -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
                <div style="font-size:.875rem;color:var(--tx3);">
                    <?= $total ?> produit<?= $total!=1?'s':'' ?>
                    <?= $search ? " pour \"<strong>".htmlspecialchars($search)."</strong>\"" : '' ?>
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;">
                    <span style="font-size:.8rem;color:var(--tx3);">Trier :</span>
                    <?php foreach (['populaire'=>'Populaires','recent'=>'Récents','prix_asc'=>'Prix ↑','prix_desc'=>'Prix ↓'] as $k=>$v): ?>
                    <a href="produits.php?<?= http_build_query(array_merge($_GET,['tri'=>$k,'page'=>1])) ?>"
                       style="padding:.3rem .65rem;border-radius:20px;font-size:.75rem;font-weight:600;text-decoration:none;
                              <?= $tri===$k?'background:var(--gold);color:white;':'background:var(--bd-lt);color:var(--tx2);' ?>">
                        <?= $v ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($produits)): ?>
            <div style="text-align:center;padding:4rem 2rem;background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--bd);">
                <div style="font-size:3rem;margin-bottom:1rem;">🔍</div>
                <h3 style="margin-bottom:.5rem;">Aucun produit trouvé</h3>
                <p style="color:var(--tx3);font-size:.875rem;">Essayez d'autres filtres ou <a href="produits.php" style="color:var(--gold);">voir tout</a></p>
            </div>
            <?php else: ?>
            <div class="mp-product-grid">
                <?php foreach ($produits as $p): ?>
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
                            <a href="boutique.php?slug=<?= htmlspecialchars($p['boutique_slug']) ?>" style="color:inherit;">
                                <?= htmlspecialchars(mb_substr($p['boutique_nom'],0,20)) ?>
                            </a>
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

            <!-- Pagination -->
            <?php if ($nb_pages > 1): ?>
            <div style="display:flex;justify-content:center;gap:.35rem;margin-top:2rem;flex-wrap:wrap;">
                <?php for ($i = 1; $i <= $nb_pages; $i++): ?>
                <a href="produits.php?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"
                   style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:var(--radius-sm);font-size:.85rem;font-weight:600;text-decoration:none;
                          <?= $i===$page_num?'background:var(--gold);color:white;':'background:var(--white);border:1px solid var(--bd);color:var(--tx2);' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>