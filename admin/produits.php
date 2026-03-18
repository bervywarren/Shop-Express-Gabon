<?php
// =============================================
// admin/produits.php — Gestion des produits
// =============================================
require_once '../includes/config.php';
check_admin_access();

$message  = '';
$prod_edit = ['id'=>0,'nom'=>'','description'=>'','prix'=>'','stock'=>0,'categorie_id'=>'','image'=>'default.jpg'];

// ── Suppression ──────────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action']==='supprimer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        // Supprimer l'image si ce n'est pas default.jpg
        $row = $pdo->prepare("SELECT image FROM produits WHERE id=?");
        $row->execute([$id]);
        $img = $row->fetchColumn();
        if ($img && $img !== 'default.jpg' && file_exists(UPLOAD_PATH.$img)) {
            @unlink(UPLOAD_PATH.$img);
        }
        $pdo->prepare("DELETE FROM produits WHERE id=?")->execute([$id]);
        log_activity($pdo,'Suppression produit','produits',$id);
        set_flash_message("Produit supprimé avec succès.", "success");
    } catch (PDOException $e) {
        set_flash_message("Erreur : ".$e->getMessage(), "danger");
    }
    header('Location: produits.php'); exit;
}

// ── Ajout / Modification ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $nom         = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix        = (float)($_POST['prix'] ?? 0);
    $stock       = (int)($_POST['stock'] ?? 0);
    $cat_id      = (int)($_POST['categorie_id'] ?? 0) ?: null;
    $image       = $_POST['image_actuelle'] ?? 'default.jpg';
    $upload_error = '';

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $formats_acceptes = ['jpg','jpeg','png','webp','gif','bmp','tiff','tif','avif','svg','ico','heic','heif'];
        if (!in_array($ext, $formats_acceptes)) {
            $upload_error = "Format non autorisé. Formats acceptés : JPG, PNG, WEBP, GIF, BMP, TIFF, AVIF, SVG, HEIC.";
        } elseif ($_FILES['image']['size'] > 10 * 1024 * 1024) {
            $upload_error = "Image trop grande (max 10 Mo).";
        } else {
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
            $new_name = 'prod_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH.$new_name)) {
                $image = $new_name;
            } else {
                $upload_error = "Impossible de sauvegarder l'image. Vérifiez les permissions du dossier uploads/.";
            }
        }
    } elseif (!empty($_FILES['image']['name']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_error = "Erreur lors de l'upload (code ".$_FILES['image']['error'].").";
    }

    if ($upload_error) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> '.htmlspecialchars($upload_error).'</div>';
    } elseif (empty($nom) || $prix <= 0) {
        $message = '<div class="alert alert-danger">Le nom et un prix valide sont requis.</div>';
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare("UPDATE produits SET nom=?,description=?,prix=?,stock=?,categorie_id=?,image=? WHERE id=?")
                    ->execute([$nom,$description,$prix,$stock,$cat_id,$image,$id]);
                log_activity($pdo,'Modification produit','produits',$id,$nom);
                set_flash_message("Produit \"$nom\" modifié.", "success");
            } else {
                $pdo->prepare("INSERT INTO produits (nom,description,prix,stock,categorie_id,image) VALUES (?,?,?,?,?,?)")
                    ->execute([$nom,$description,$prix,$stock,$cat_id,$image]);
                log_activity($pdo,'Ajout produit','produits',$pdo->lastInsertId(),$nom);
                set_flash_message("Produit \"$nom\" ajouté.", "success");
            }
            header('Location: produits.php'); exit;
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur : '.htmlspecialchars($e->getMessage()).'</div>';
        }
    }
}

// ── Mode édition ─────────────────────────────────────────────────
$form_open = false; // Le formulaire s'ouvre automatiquement si on édite
if (isset($_GET['id_edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id=?");
    $stmt->execute([(int)$_GET['id_edit']]);
    $row = $stmt->fetch();
    if ($row) { $prod_edit = $row; $form_open = true; }
}
if ($message) $form_open = true; // Rouvrir si erreur

// ── Filtres ──────────────────────────────────────────────────────
$search     = trim($_GET['q'] ?? '');
$cat_filtre = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

$sql    = "SELECT p.*, c.nom AS cat_nom FROM produits p LEFT JOIN categories c ON p.categorie_id=c.id WHERE 1=1";
$params = [];
if ($search)     { $sql .= " AND p.nom LIKE ?";         $params[] = "%$search%"; }
if ($cat_filtre) { $sql .= " AND p.categorie_id=?";     $params[] = $cat_filtre; }
$sql .= " ORDER BY p.date_ajout DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$produits = $stmt->fetchAll();

$categories   = $pdo->query("SELECT * FROM categories ORDER BY nom")->fetchAll();
$nb_total     = $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn();
$nb_stock     = $pdo->query("SELECT COUNT(*) FROM produits WHERE stock>0")->fetchColumn();
$nb_bas       = $pdo->query("SELECT COUNT(*) FROM produits WHERE stock>0 AND stock<=5")->fetchColumn();
$nb_rupture   = $pdo->query("SELECT COUNT(*) FROM produits WHERE stock=0")->fetchColumn();

include 'includes/header.php';
?>

<style>
/* ── Styles spécifiques page produits ──────────────────── */

/* Formulaire collapsable */
.form-panel {
    background: #fff;
    border: 1px solid var(--slate-200);
    border-radius: var(--radius-lg);
    margin-bottom: 1.75rem;
    overflow: hidden;
    box-shadow: var(--shadow-subtle);
}
.form-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
    cursor: pointer;
    user-select: none;
    background: var(--slate-50);
    border-bottom: 1px solid var(--slate-100);
}
.form-panel-header:hover { background: var(--slate-100); }
.form-panel-title {
    display: flex;
    align-items: center;
    gap: .6rem;
    font-weight: 700;
    font-size: .95rem;
    color: var(--slate-800);
}
.form-panel-body {
    padding: 1.5rem;
    display: none; /* masqué par défaut */
}
.form-panel-body.open { display: block; }
.toggle-icon { transition: transform .2s; }
.form-panel-body.open + * .toggle-icon,
.toggle-icon.rotated { transform: rotate(180deg); }

/* Grille formulaire 3 colonnes */
.form-grid-3 {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: .875rem;
}
.form-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .875rem;
}
@media (max-width: 768px) {
    .form-grid-3, .form-grid-2 { grid-template-columns: 1fr; }
}

/* Catalogue full-width */
.catalogue-container {
    background: #fff;
    border-radius: var(--radius-lg);
    border: 1px solid var(--slate-200);
    overflow: hidden;
    box-shadow: var(--shadow-subtle);
}

/* Tableau propre */
.prod-table {
    width: 100%;
    border-collapse: collapse;
}
.prod-table thead tr {
    background: var(--slate-800);
}
.prod-table thead th {
    padding: .7rem 1rem;
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: rgba(255,255,255,.7);
    white-space: nowrap;
    text-align: left;
}
.prod-table thead th:first-child { padding-left: 1.25rem; }
.prod-table thead th:last-child  { padding-right: 1.25rem; text-align: center; }

.prod-table tbody td {
    padding: .75rem 1rem;
    border-bottom: 1px solid var(--slate-100);
    vertical-align: middle;
    font-size: .875rem;
    color: var(--slate-700);
}
.prod-table tbody td:first-child { padding-left: 1.25rem; }
.prod-table tbody td:last-child  { padding-right: 1.25rem; }
.prod-table tbody tr:last-child td { border-bottom: none; }
.prod-table tbody tr:hover { background: #fafbff; }

/* Cellule image — dimensions FIXES pour éviter tout mouvement */
.prod-img-cell {
    width: 52px;
    min-width: 52px;
    max-width: 52px;
}
.prod-img {
    width: 44px;
    height: 44px;
    min-width: 44px;
    min-height: 44px;
    max-width: 44px;
    max-height: 44px;
    object-fit: cover;
    border-radius: 8px;
    display: block;
    background: var(--slate-100);
    flex-shrink: 0;
}

/* Cellule nom */
.prod-name-cell { min-width: 180px; }
.prod-name {
    font-weight: 600;
    font-size: .875rem;
    color: var(--slate-800);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 240px;
    display: block;
}
.prod-id {
    font-size: .7rem;
    color: var(--slate-400);
    margin-top: .15rem;
}

/* Cellule prix — nowrap absolu */
.prod-price {
    white-space: nowrap;
    font-weight: 700;
    color: var(--slate-800);
    font-size: .9rem;
}
.prod-price span {
    font-weight: 400;
    font-size: .75rem;
    color: var(--slate-400);
}

/* Cellule stock */
.prod-stock { white-space: nowrap; }

/* Cellule actions */
.prod-actions {
    white-space: nowrap;
    text-align: center;
}
.prod-actions-inner {
    display: inline-flex;
    gap: .35rem;
    align-items: center;
    justify-content: center;
}

/* Barre filtres */
.filter-bar {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--slate-100);
    background: var(--slate-50);
    flex-wrap: wrap;
}

/* Empty state */
.empty-catalogue {
    padding: 4rem 2rem;
    text-align: center;
    color: var(--slate-400);
}
.empty-catalogue i { font-size: 3rem; margin-bottom: 1rem; display: block; opacity: .4; }
</style>

<h1 class="page-title"><i class="fas fa-box"></i> Gestion des Produits</h1>

<?= $message ?>

<!-- ── Stats ────────────────────────────────────────────── -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.75rem;">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-box-open"></i></div>
        <div class="stat-label">Total produits</div>
        <div class="stat-value"><?= $nb_total ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-label">En stock</div>
        <div class="stat-value"><?= $nb_stock ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-label">Stock bas (≤5)</div>
        <div class="stat-value"><?= $nb_bas ?></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-label">Rupture</div>
        <div class="stat-value"><?= $nb_rupture ?></div>
    </div>
</div>

<!-- ── Formulaire collapsable ──────────────────────────── -->
<div class="form-panel" id="formPanel">
    <div class="form-panel-header" onclick="toggleForm()">
        <div class="form-panel-title">
            <i class="fas fa-<?= $prod_edit['id']>0 ? 'pen' : 'plus-circle' ?>" style="color:var(--p-500);"></i>
            <?= $prod_edit['id']>0 ? 'Modifier le produit : '.htmlspecialchars($prod_edit['nom']) : 'Ajouter un nouveau produit' ?>
        </div>
        <div style="display:flex;align-items:center;gap:.75rem;">
            <?php if ($prod_edit['id']>0): ?>
            <a href="produits.php" class="btn btn-ghost btn-sm" onclick="event.stopPropagation();">
                <i class="fas fa-xmark"></i> Annuler
            </a>
            <?php endif; ?>
            <i class="fas fa-chevron-down toggle-icon" id="toggleIcon" style="color:var(--slate-400);font-size:.85rem;"></i>
        </div>
    </div>

    <div class="form-panel-body <?= $form_open ? 'open' : '' ?>" id="formBody">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $prod_edit['id'] ?>">
            <input type="hidden" name="image_actuelle" value="<?= htmlspecialchars($prod_edit['image']) ?>">

            <!-- Ligne 1 : Nom seul sur toute la largeur -->
            <div class="form-group" style="margin-bottom:.875rem;">
                <label>Nom du produit <span class="required">*</span></label>
                <input type="text" name="nom" required class="form-control"
                       placeholder="Ex: Parfum Chanel N°5 Femme"
                       value="<?= htmlspecialchars($prod_edit['nom']) ?>">
            </div>

            <!-- Ligne 2 : Description -->
            <div class="form-group" style="margin-bottom:.875rem;">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="2"
                          placeholder="Description courte du produit…"><?= htmlspecialchars($prod_edit['description']) ?></textarea>
            </div>

            <!-- Ligne 3 : Prix, Stock, Catégorie, Image -->
            <div class="form-grid-3" style="margin-bottom:.875rem;">
                <div class="form-group" style="margin:0;">
                    <label>Prix (FCFA) <span class="required">*</span></label>
                    <input type="number" name="prix" required class="form-control"
                           min="0" step="100" placeholder="Ex: 15000"
                           value="<?= $prod_edit['prix'] ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Stock</label>
                    <input type="number" name="stock" class="form-control"
                           min="0" placeholder="0"
                           value="<?= $prod_edit['stock'] ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label>Catégorie</label>
                    <select name="categorie_id" class="form-control">
                        <option value="">— Sans catégorie —</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $prod_edit['categorie_id']==$c['id']?'selected':'' ?>>
                            <?= htmlspecialchars($c['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Ligne 4 : Image -->
            <div class="form-group" style="margin-bottom:1.25rem;">
                <label>Image du produit</label>
                <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                    <?php if (!empty($prod_edit['image']) && $prod_edit['image']!=='default.jpg'): ?>
                    <img src="<?= UPLOAD_DIR . htmlspecialchars($prod_edit['image']) ?>"
                         style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:2px solid var(--slate-200);flex-shrink:0;"
                         onerror="this.style.display='none'">
                    <?php endif; ?>
                    <input type="file" name="image" class="form-control" accept="image/*" style="flex:1;min-width:200px;">
                    <small class="form-hint" style="width:100%;margin-top:.25rem;">
                        Tous formats acceptés (JPG, PNG, WEBP, GIF, AVIF, BMP, SVG…) — max 10 Mo
                    </small>
                </div>
            </div>

            <!-- Bouton submit -->
            <div style="display:flex;gap:.75rem;align-items:center;">
                <button type="submit" class="btn btn-primary" style="min-width:160px;">
                    <i class="fas fa-<?= $prod_edit['id']>0 ? 'save' : 'plus' ?>"></i>
                    <?= $prod_edit['id']>0 ? 'Enregistrer les modifications' : 'Ajouter le produit' ?>
                </button>
                <?php if ($prod_edit['id']>0): ?>
                <a href="produits.php" class="btn btn-ghost">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ── Catalogue pleine largeur ───────────────────────── -->
<div class="catalogue-container">

    <!-- Barre filtres -->
    <div class="filter-bar">
        <span class="table-title" style="margin-right:.5rem;">
            <i class="fas fa-list" style="color:var(--p-500);"></i> Catalogue
        </span>
        <span class="badge badge-secondary"><?= count($produits) ?> produit<?= count($produits)>1?'s':'' ?></span>

        <div style="flex:1;"></div><!-- spacer -->

        <form method="GET" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            <!-- Filtre catégorie -->
            <select name="cat" class="form-control" style="width:170px;padding:.4rem .75rem;font-size:.85rem;" onchange="this.form.submit()">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $cat_filtre==$c['id']?'selected':'' ?>>
                    <?= htmlspecialchars($c['nom']) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <!-- Recherche -->
            <div class="table-search" style="min-width:200px;">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" name="q" placeholder="Rechercher un produit…"
                       value="<?= htmlspecialchars($search) ?>" style="width:100%;">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i> Filtrer
            </button>
            <?php if ($search || $cat_filtre): ?>
            <a href="produits.php" class="btn btn-ghost btn-sm" title="Effacer les filtres">
                <i class="fas fa-xmark"></i> Effacer
            </a>
            <?php endif; ?>
        </form>

        <!-- Bouton ajouter rapide -->
        <button class="btn btn-primary btn-sm" onclick="openForm()" style="white-space:nowrap;">
            <i class="fas fa-plus"></i> Ajouter
        </button>
    </div>

    <!-- Tableau -->
    <?php if (empty($produits)): ?>
    <div class="empty-catalogue">
        <i class="fas fa-box-open"></i>
        <p style="font-size:1.1rem;font-weight:600;color:var(--slate-600);margin-bottom:.5rem;">Aucun produit trouvé</p>
        <p style="font-size:.875rem;">
            <?= ($search||$cat_filtre) ? 'Essayez de modifier vos filtres.' : 'Cliquez sur "Ajouter" pour créer votre premier produit.' ?>
        </p>
    </div>

    <?php else: ?>
    <div style="overflow-x:auto;">
        <table class="prod-table">
            <thead>
                <tr>
                    <th style="width:52px;"></th>      <!-- Image -->
                    <th>Produit</th>                    <!-- Nom + ID -->
                    <th style="width:160px;">Catégorie</th>
                    <th style="width:140px;">Prix</th>
                    <th style="width:120px;">Stock</th>
                    <th style="width:100px;text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                <tr>
                    <!-- Image  -->
                    <td class="prod-img-cell" style="padding-right:0;">
                        <img class="prod-img"
                             src="<?= UPLOAD_DIR . htmlspecialchars($p['image']) ?>"
                             alt=""
                             onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                    </td>

                    <!-- Nom -->
                    <td class="prod-name-cell">
                        <span class="prod-name" title="<?= htmlspecialchars($p['nom']) ?>">
                            <?= htmlspecialchars($p['nom']) ?>
                        </span>
                        <span class="prod-id">#<?= $p['id'] ?></span>
                    </td>

                    <!-- Catégorie -->
                    <td>
                        <span class="badge badge-secondary" style="font-size:.75rem;white-space:nowrap;">
                            <?= htmlspecialchars($p['cat_nom'] ?? '—') ?>
                        </span>
                    </td>

                    <!-- Prix -->
                    <td class="prod-price">
                        <?= number_format($p['prix'],0,',',' ') ?> <span>FCFA</span>
                    </td>

                    <!-- Stock -->
                    <td class="prod-stock">
                        <?php if ($p['stock'] === 0): ?>
                            <span class="badge badge-danger">Rupture</span>
                        <?php elseif ($p['stock'] <= 5): ?>
                            <span class="badge badge-warning"><?= $p['stock'] ?> unités</span>
                        <?php else: ?>
                            <span class="badge badge-success"><?= $p['stock'] ?> unités</span>
                        <?php endif; ?>
                    </td>

                    <!-- Actions -->
                    <td class="prod-actions">
                        <div class="prod-actions-inner">
                            <a href="produits.php?id_edit=<?= $p['id'] ?>"
                               class="btn btn-secondary btn-sm" title="Modifier ce produit">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="produits.php?action=supprimer&id=<?= $p['id'] ?>"
                               class="btn btn-danger btn-sm" title="Supprimer ce produit"
                               onclick="return confirm('Supprimer «<?= htmlspecialchars(addslashes($p['nom'])) ?>» ?\n\nCette action est irréversible.')">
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

<script>
//  Formulaire accordéon 
function toggleForm() {
    const body = document.getElementById('formBody');
    const icon = document.getElementById('toggleIcon');
    const isOpen = body.classList.contains('open');
    body.classList.toggle('open', !isOpen);
    icon.style.transform = isOpen ? '' : 'rotate(180deg)';
}

function openForm() {
    const body = document.getElementById('formBody');
    const icon = document.getElementById('toggleIcon');
    body.classList.add('open');
    icon.style.transform = 'rotate(180deg)';
    // Scroll vers le formulaire
    document.getElementById('formPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
    // Focus sur le champ nom
    setTimeout(() => document.querySelector('[name="nom"]')?.focus(), 400);
}

// Ouvrir automatiquement si en mode édition ou erreur
<?php if ($form_open): ?>
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('toggleIcon').style.transform = 'rotate(180deg)';
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>