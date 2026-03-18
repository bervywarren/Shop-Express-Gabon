<?php
// admin/sa_products.php — Catalogue Produits
// Variables : $kpi, $pdo
$produits_list = $pdo->query("
    SELECT p.*, c.nom AS cat_nom
    FROM produits p LEFT JOIN categories c ON p.categorie_id=c.id
    ORDER BY p.stock ASC, p.date_ajout DESC
")->fetchAll();
?>

<div class="sa-section-title">
    <i class="fas fa-box"></i> Catalogue Produits
    <span><?= count($produits_list) ?></span>
</div>

<!-- Stats -->
<div class="kpi-grid" style="margin-bottom:2rem;">
    <div class="kpi-card" style="--accent:var(--elec);">
        <div class="kpi-icon-wrap" style="background:var(--elec-bg);"><i class="fas fa-box" style="color:var(--elec);"></i></div>
        <div class="kpi-label">Total produits</div>
        <div class="kpi-value"><?= $kpi['produits'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--green);">
        <div class="kpi-icon-wrap" style="background:var(--green-bg);"><i class="fas fa-check" style="color:var(--green);"></i></div>
        <div class="kpi-label">En stock</div>
        <div class="kpi-value"><?= $kpi['produits'] - $kpi['rupture'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--amber);">
        <div class="kpi-icon-wrap" style="background:var(--amber-bg);"><i class="fas fa-triangle-exclamation" style="color:var(--amber);"></i></div>
        <div class="kpi-label">Stock bas (≤5)</div>
        <div class="kpi-value"><?= $kpi['stock_bas'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--red);">
        <div class="kpi-icon-wrap" style="background:var(--red-bg);"><i class="fas fa-times-circle" style="color:var(--red);"></i></div>
        <div class="kpi-label">Ruptures</div>
        <div class="kpi-value"><?= $kpi['rupture'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--purple);">
        <div class="kpi-icon-wrap" style="background:var(--purple-bg);"><i class="fas fa-tags" style="color:var(--purple);"></i></div>
        <div class="kpi-label">Catégories</div>
        <div class="kpi-value"><?= $kpi['categories'] ?></div>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-hd">
        <div class="sa-card-title"><i class="fas fa-list"></i> Tous les produits</div>
        <a href="produits.php" class="sa-btn primary sm"><i class="fas fa-pen"></i> Gérer</a>
    </div>
    <div class="sa-table-wrap">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Catégorie</th>
                    <th>Prix</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($produits_list)): ?>
                <tr><td colspan="4"><div class="sa-empty"><i class="fas fa-box-open"></i><p>Aucun produit</p></div></td></tr>
                <?php else: ?>
                <?php foreach ($produits_list as $p): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:.65rem;">
                            <img src="<?= UPLOAD_DIR . htmlspecialchars($p['image']) ?>"
                                 style="width:36px;height:36px;border-radius:8px;object-fit:cover;flex-shrink:0;background:var(--bg-hover);"
                                 onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                            <span style="color:var(--tx1);font-weight:500;font-size:.82rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;">
                                <?= htmlspecialchars($p['nom']) ?>
                            </span>
                        </div>
                    </td>
                    <td>
                        <span class="sa-badge muted" style="font-size:.7rem;"><?= htmlspecialchars($p['cat_nom'] ?? '—') ?></span>
                    </td>
                    <td style="white-space:nowrap;color:var(--gold-lt);font-weight:600;font-size:.82rem;">
                        <?= number_format($p['prix'],0,',',' ') ?> FCFA
                    </td>
                    <td>
                        <?php if ($p['stock'] == 0): ?>
                            <span class="sa-badge red">Rupture</span>
                        <?php elseif ($p['stock'] <= 5): ?>
                            <span class="sa-badge amber"><?= $p['stock'] ?> unités</span>
                        <?php else: ?>
                            <span class="sa-badge green"><?= $p['stock'] ?> unités</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>