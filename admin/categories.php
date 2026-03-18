<?php
// =============================================
// admin/categories.php - Modernisé
// =============================================
require_once '../includes/config.php';

if (!is_logged_in() || !is_admin()) {
    set_flash_message("Accès refusé.", "danger");
    redirect('../login.php');
}

$message = '';
$cat_edit = ['id' => 0, 'nom' => '', 'description' => ''];

// Suppression
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $nb = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE categorie_id=?");
        $nb->execute([$id]);
        if ($nb->fetchColumn() > 0) {
            set_flash_message("Impossible de supprimer : cette catégorie contient des produits.", "danger");
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
            set_flash_message("Catégorie supprimée.", "success");
        }
    } catch (PDOException $e) {
        set_flash_message("Erreur : " . $e->getMessage(), "danger");
    }
    header('Location: categories.php'); exit();
}

// POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom  = trim($_POST['nom'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $id   = (int)($_POST['id'] ?? 0);
    if (empty($nom)) {
        $message = '<div class="alert alert-danger"><i class="fas fa-circle-exclamation"></i> Le nom est requis.</div>';
    } else {
        try {
            if ($id > 0) {
                $pdo->prepare("UPDATE categories SET nom=?,description=? WHERE id=?")->execute([$nom,$desc,$id]);
                set_flash_message("Catégorie modifiée.", "success");
            } else {
                $pdo->prepare("INSERT INTO categories (nom,description) VALUES (?,?)")->execute([$nom,$desc]);
                set_flash_message("Catégorie ajoutée.", "success");
            }
            header('Location: categories.php'); exit();
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur : '.htmlspecialchars($e->getMessage()).'</div>';
        }
    }
}

// Mode édition
if (isset($_GET['id_edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([(int)$_GET['id_edit']]);
    $row = $stmt->fetch();
    if ($row) $cat_edit = $row;
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) as nb_produits
    FROM categories c LEFT JOIN produits p ON c.id = p.categorie_id
    GROUP BY c.id ORDER BY c.id DESC
")->fetchAll();

$total_produits = array_sum(array_column($categories, 'nb_produits'));
$top_cat = !empty($categories) ? array_reduce($categories, fn($c, $i) => (!$c || $i['nb_produits'] > $c['nb_produits']) ? $i : $c) : null;

include 'includes/header.php';
?>

<h1 class="page-title"><i class="fas fa-tags"></i> Gestion des Catégories</h1>

<?= $message ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-tags"></i></div>
        <div class="stat-label">Catégories</div>
        <div class="stat-value"><?= count($categories) ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-box"></i></div>
        <div class="stat-label">Produits au total</div>
        <div class="stat-value"><?= $total_produits ?></div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon"><i class="fas fa-trophy"></i></div>
        <div class="stat-label">Catégorie la plus fournie</div>
        <div class="stat-value" style="font-size:1.1rem;line-height:1.3;">
            <?= $top_cat ? htmlspecialchars($top_cat['nom']) : '—' ?>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;align-items:start;">

    <!-- Formulaire -->
    <div class="card" id="formCard">
        <h3>
            <i class="fas fa-<?= $cat_edit['id'] > 0 ? 'pen' : 'plus' ?>"></i>
            <?= $cat_edit['id'] > 0 ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?>
        </h3>

        <form method="POST">
            <input type="hidden" name="id" value="<?= $cat_edit['id'] ?>">

            <div class="form-group">
                <label>Nom <span class="required">*</span></label>
                <input type="text" name="nom" required class="form-control"
                       value="<?= htmlspecialchars($cat_edit['nom']) ?>"
                       placeholder="Ex: Parfums, Vêtements…">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3"
                          placeholder="Description optionnelle…"><?= htmlspecialchars($cat_edit['description']) ?></textarea>
            </div>

            <div style="display:flex;gap:.5rem;margin-top:1.25rem;">
                <button type="submit" class="btn btn-primary" style="flex:1;">
                    <i class="fas fa-<?= $cat_edit['id'] > 0 ? 'save' : 'plus' ?>"></i>
                    <?= $cat_edit['id'] > 0 ? 'Enregistrer' : 'Ajouter' ?>
                </button>
                <?php if ($cat_edit['id'] > 0): ?>
                <a href="categories.php" class="btn btn-ghost">
                    <i class="fas fa-xmark"></i>
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Liste -->
    <div class="table-container">
        <div class="table-header">
            <span class="table-title">Toutes les catégories</span>
            <span class="badge badge-secondary"><?= count($categories) ?></span>
        </div>
        <?php if (empty($categories)): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-tags"></i></div>
            <h3>Aucune catégorie</h3>
            <p>Créez votre première catégorie.</p>
        </div>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th>Produits</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($cat['nom']) ?></strong></td>
                    <td class="text-muted text-sm">
                        <?= $cat['description'] ? htmlspecialchars(substr($cat['description'], 0, 60)).( strlen($cat['description'])>60?'…':'') : '—' ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $cat['nb_produits'] > 0 ? 'success' : 'secondary' ?>">
                            <?= $cat['nb_produits'] ?> produit<?= $cat['nb_produits'] != 1 ? 's' : '' ?>
                        </span>
                    </td>
                    <td>
                        <div class="actions-col">
                            <a href="categories.php?id_edit=<?= $cat['id'] ?>"
                               class="btn btn-secondary btn-sm" data-tooltip="Modifier">
                                <i class="fas fa-pen"></i>
                            </a>
                            <?php if ($cat['nb_produits'] == 0): ?>
                            <a href="categories.php?action=supprimer&id=<?= $cat['id'] ?>"
                               class="btn btn-danger btn-sm"
                               data-tooltip="Supprimer"
                               onclick="return confirm('Supprimer «<?= htmlspecialchars($cat['nom']) ?>» ?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php else: ?>
                            <button class="btn btn-ghost btn-sm" disabled
                                    data-tooltip="Contient des produits">
                                <i class="fas fa-lock"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>

<?php include '../includes/footer.php'; ?>