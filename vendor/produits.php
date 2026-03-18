<?php
require_once '../includes/config.php';
check_vendor_access();

$vendeur_id = get_user_id();
$boutique   = get_boutique_by_vendeur($pdo, $vendeur_id);
if (!$boutique || $boutique['statut'] !== 'active') { redirect('index.php'); }
$boutique_id = $boutique['id'];

$message = '';

// ── Suppression ──────────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $chk = $pdo->prepare("SELECT id FROM produits_mp WHERE id=? AND vendeur_id=?");
    $chk->execute([$id, $vendeur_id]);
    if ($chk->fetch()) {
        $pdo->prepare("DELETE FROM produits_mp WHERE id=?")->execute([$id]);
        set_flash_message("Produit supprimé.", "success");
    }
    redirect('produits.php'); exit;
}

// ── POST ajout/modification ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $nom         = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix        = (float)($_POST['prix'] ?? 0);
    $prix_promo  = !empty($_POST['prix_promo']) ? (float)$_POST['prix_promo'] : null;
    $stock       = (int)($_POST['stock'] ?? 0);
    $cat_id      = (int)($_POST['categorie_id'] ?? 0) ?: null;
    $image       = $_POST['image_actuelle'] ?? 'default.jpg';

    if (empty($nom) || $prix <= 0) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Nom et prix valides requis.</div>';
    } else {
        // Upload image
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp','gif','avif'])) {
                if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
                $new_name = 'mp_prod_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH.$new_name)) {
                    $image = $new_name;
                }
            }
        }
        try {
            if ($id > 0) {
                // Vérifier que le produit appartient au vendeur
                $chk = $pdo->prepare("SELECT id FROM produits_mp WHERE id=? AND vendeur_id=?");
                $chk->execute([$id, $vendeur_id]);
                if ($chk->fetch()) {
                    $pdo->prepare("UPDATE produits_mp SET nom=?,description=?,prix=?,prix_promo=?,stock=?,categorie_id=?,image=?,statut='actif' WHERE id=?")
                        ->execute([$nom,$description,$prix,$prix_promo,$stock,$cat_id,$image,$id]);
                    set_flash_message("Produit modifié.", "success");
                }
            } else {
                $pdo->prepare("INSERT INTO produits_mp (vendeur_id,boutique_id,categorie_id,nom,description,prix,prix_promo,stock,image,statut) VALUES (?,?,?,?,?,?,?,?,?,'en_revision')")
                    ->execute([$vendeur_id,$boutique_id,$cat_id,$nom,$description,$prix,$prix_promo,$stock,$image]);
                log_activity($pdo, 'Ajout produit marketplace', 'produits_mp', $pdo->lastInsertId(), $nom);
                set_flash_message("Produit soumis pour révision. Il sera visible après validation.", "success");
            }
            redirect('produits.php'); exit;
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur : '.htmlspecialchars($e->getMessage()).'</div>';
        }
    }
}

// ── Édition ───────────────────────────────────────────────────────
$prod_edit = ['id'=>0,'nom'=>'','description'=>'','prix'=>'','prix_promo'=>'','stock'=>0,'categorie_id'=>'','image'=>'default.jpg'];
$form_open = false;
if (isset($_GET['id_edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM produits_mp WHERE id=? AND vendeur_id=?");
    $stmt->execute([(int)$_GET['id_edit'], $vendeur_id]);
    $row = $stmt->fetch();
    if ($row) { $prod_edit = $row; $form_open = true; }
}

// ── Liste des produits du vendeur ─────────────────────────────────
$produits = $pdo->prepare("
    SELECT p.*, c.nom AS cat_nom
    FROM produits_mp p LEFT JOIN categories c ON p.categorie_id=c.id
    WHERE p.vendeur_id=? ORDER BY p.statut, p.date_ajout DESC
");
$produits->execute([$vendeur_id]);
$produits = $produits->fetchAll();

$categories = $pdo->query("SELECT id,nom FROM categories ORDER BY nom")->fetchAll();

$page_title = 'Mes produits';
include '../includes/header.php';
?>
<style>
.vendor-layout{display:flex;gap:0;}
.vendor-sidebar{width:220px;min-width:220px;background:var(--white);border-right:1px solid var(--bd);padding:1.5rem 0;position:sticky;top:130px;height:fit-content;}
.vendor-main{flex:1;padding:2rem;min-width:0;}
.vendor-nav-item{display:flex;align-items:center;gap:.65rem;padding:.6rem 1.25rem;color:var(--tx2);font-size:.85rem;font-weight:500;text-decoration:none;transition:all .12s;border-left:3px solid transparent;}
.vendor-nav-item:hover{background:var(--bd-lt);color:var(--tx1);}
.vendor-nav-item.active{background:var(--gold-bg);color:var(--gold);border-left-color:var(--gold);font-weight:600;}
.vendor-nav-item i{width:16px;text-align:center;color:var(--tx3);font-size:.8rem;}
.vendor-nav-item.active i{color:var(--gold);}
.vendor-nav-section{padding:.75rem 1.25rem .3rem;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--tx4);}

<?php include '../includes/vendor_nav.php'; ?>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.75rem;flex-wrap:wrap;gap:.75rem;">
        <h1 style="font-size:1.3rem;font-weight:800;">Mes produits <span style="font-size:.875rem;color:var(--tx4);font-weight:400;">(<?= count($produits) ?>)</span></h1>
        <button class="btn btn-primary" onclick="document.getElementById('formPanel').style.display=document.getElementById('formPanel').style.display==='none'?'block':'none'">
            <i class="fas fa-plus"></i> Ajouter un produit
        </button>
    </div>

    <?= $message ?>

    <!-- Formulaire -->
    <div id="formPanel" class="mp-card" style="margin-bottom:2rem;<?= $form_open?'':'display:none;' ?>">
        <div class="mp-card-hd">
            <div class="mp-card-title">
                <i class="fas fa-<?= $prod_edit['id']>0?'pen':'plus' ?>"></i>
                <?= $prod_edit['id']>0 ? 'Modifier : '.htmlspecialchars($prod_edit['nom']) : 'Ajouter un produit' ?>
            </div>
            <?php if ($prod_edit['id']>0): ?>
            <a href="produits.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Annuler</a>
            <?php endif; ?>
        </div>
        <div class="mp-card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $prod_edit['id'] ?>">
                <input type="hidden" name="image_actuelle" value="<?= htmlspecialchars($prod_edit['image']) ?>">
                <div class="form-group">
                    <label class="form-label">Nom du produit *</label>
                    <input type="text" name="nom" required class="form-control" value="<?= htmlspecialchars($prod_edit['nom']) ?>" placeholder="Nom du produit">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Décrivez votre produit…"><?= htmlspecialchars($prod_edit['description']) ?></textarea>
                </div>
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.875rem;">
                    <div class="form-group">
                        <label class="form-label">Prix (FCFA) *</label>
                        <input type="number" name="prix" required class="form-control" min="0" step="100" value="<?= $prod_edit['prix'] ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prix promo (FCFA)</label>
                        <input type="number" name="prix_promo" class="form-control" min="0" step="100" value="<?= $prod_edit['prix_promo'] ?>" placeholder="Optionnel">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" class="form-control" min="0" value="<?= $prod_edit['stock'] ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catégorie</label>
                        <select name="categorie_id" class="form-control">
                            <option value="">— Aucune —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $prod_edit['categorie_id']==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Image du produit</label>
                    <div style="display:flex;align-items:center;gap:1rem;">
                        <?php if ($prod_edit['image'] !== 'default.jpg'): ?>
                        <img src="<?= UPLOAD_DIR . htmlspecialchars($prod_edit['image']) ?>" style="width:50px;height:50px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid var(--bd);">
                        <?php endif; ?>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div style="background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:var(--radius-sm);padding:.75rem 1rem;font-size:.78rem;color:#92400e;margin-bottom:1rem;">
                    <i class="fas fa-info-circle" style="color:var(--gold);"></i>
                    Les nouveaux produits sont soumis à révision avant d'être publiés (généralement sous 24h).
                </div>
                <div style="display:flex;gap:.75rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-<?= $prod_edit['id']>0?'save':'plus' ?>"></i>
                        <?= $prod_edit['id']>0 ? 'Enregistrer' : 'Soumettre le produit' ?>
                    </button>
                    <?php if ($prod_edit['id']>0): ?>
                    <a href="produits.php" class="btn btn-secondary">Annuler</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des produits -->
    <div class="mp-card">
        <div class="mp-card-hd">
            <div class="mp-card-title"><i class="fas fa-list"></i> Catalogue</div>
        </div>
        <?php if (empty($produits)): ?>
        <div style="padding:3rem;text-align:center;color:var(--tx4);">
            <div style="font-size:2.5rem;margin-bottom:.75rem;">📦</div>
            <p>Vous n'avez pas encore de produits. Ajoutez votre premier produit !</p>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="background:var(--bd-lt);">
                        <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;white-space:nowrap;">Produit</th>
                        <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);white-space:nowrap;">Catégorie</th>
                        <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);white-space:nowrap;">Prix</th>
                        <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);white-space:nowrap;">Stock</th>
                        <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);white-space:nowrap;">Statut</th>
                        <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);white-space:nowrap;text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $p):
                        $badge = match($p['statut']) {
                            'actif'      => ['success','Actif'],
                            'inactif'    => ['muted','Inactif'],
                            'en_revision'=> ['warning','En révision'],
                            'rejete'     => ['danger','Rejeté'],
                            default      => ['muted',$p['statut']],
                        };
                    ?>
                    <tr style="border-bottom:1px solid var(--bd-lt);">
                        <td style="padding:.75rem 1rem;">
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <img src="<?= UPLOAD_DIR . htmlspecialchars($p['image']) ?>"
                                     style="width:40px;height:40px;object-fit:cover;border-radius:var(--radius-sm);flex-shrink:0;"
                                     onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                                <span style="font-weight:600;font-size:.82rem;color:var(--tx1);"><?= htmlspecialchars(mb_substr($p['nom'],0,30)) ?></span>
                            </div>
                        </td>
                        <td style="padding:.75rem 1rem;font-size:.78rem;color:var(--tx3);">
                            <?= htmlspecialchars($p['cat_nom'] ?? '—') ?>
                        </td>
                        <td style="padding:.75rem 1rem;white-space:nowrap;font-weight:700;font-size:.85rem;color:var(--tx1);">
                            <?= number_format($p['prix'],0,',',' ') ?> FCFA
                            <?php if ($p['prix_promo']): ?>
                            <br><span style="font-size:.72rem;color:var(--green);font-weight:600;">Promo : <?= number_format($p['prix_promo'],0,',',' ') ?> F</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:.75rem 1rem;white-space:nowrap;">
                            <?php if ($p['stock']==0): ?>
                            <span class="badge badge-danger">Rupture</span>
                            <?php elseif ($p['stock']<=5): ?>
                            <span class="badge badge-warning"><?= $p['stock'] ?> unités</span>
                            <?php else: ?>
                            <span class="badge badge-success"><?= $p['stock'] ?> unités</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:.75rem 1rem;">
                            <span class="badge badge-<?= $badge[0] ?>"><?= $badge[1] ?></span>
                        </td>
                        <td style="padding:.75rem 1rem;text-align:center;">
                            <div style="display:inline-flex;gap:.35rem;">
                                <a href="produits.php?id_edit=<?= $p['id'] ?>" class="btn btn-secondary btn-sm" title="Modifier">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <a href="produits.php?action=supprimer&id=<?= $p['id'] ?>"
                                   class="btn btn-secondary btn-sm" style="color:var(--red);" title="Supprimer"
                                   onclick="return confirm('Supprimer ce produit ?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>
<?php include '../includes/footer.php'; ?>