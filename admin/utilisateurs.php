<?php
// =============================================
// admin/utilisateurs.php - Modernisé
// =============================================
include 'includes/header.php';

$roles_disponibles = ['client', 'livreur', 'admin'];
$message = '';

// POST — modifier rôle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'modifier_role' && $id > 0) {
        $nouveau_role = $_POST['role'] ?? '';
        if (!in_array($nouveau_role, $roles_disponibles)) {
            $message = '<div class="alert alert-danger">Rôle invalide.</div>';
        } else {
            try {
                $pdo->prepare("UPDATE utilisateurs SET role=? WHERE id=?")->execute([$nouveau_role, $id]);
                set_flash_message("Rôle mis à jour.", "success");
                redirect('utilisateurs.php');
            } catch (Exception $e) {
                $message = '<div class="alert alert-danger">Erreur : '.$e->getMessage().'</div>';
            }
        }
    }
}

// GET — supprimer
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id === $_SESSION['user']['id'] || $id === 1) {
        set_flash_message("Impossible de supprimer cet utilisateur.", "danger");
        redirect('utilisateurs.php');
    }
    try {
        $pdo->prepare("DELETE FROM utilisateurs WHERE id=?")->execute([$id]);
        set_flash_message("Utilisateur supprimé.", "success");
        redirect('utilisateurs.php');
    } catch (Exception $e) {
        set_flash_message("Erreur : ".$e->getMessage(), "danger");
        redirect('utilisateurs.php');
    }
}

// Filtres
$filter_role = $_GET['role'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT id, nom, email, telephone, role, statut, date_creation FROM utilisateurs WHERE 1=1";
$params = [];
if ($filter_role) { $sql .= " AND role=?";     $params[] = $filter_role; }
if ($search)      { $sql .= " AND (nom LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " ORDER BY role, nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll();

// Comptages
$counts = [];
foreach (['client','livreur','admin'] as $r) {
    $counts[$r] = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role=?");
    $counts[$r]->execute([$r]);
    $counts[$r] = $counts[$r]->fetchColumn();
}
$counts['total'] = array_sum($counts);
?>

<h1 class="page-title"><i class="fas fa-users"></i> Gestion des Utilisateurs</h1>

<?= $message ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-label">Total</div>
        <div class="stat-value"><?= $counts['total'] ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-user"></i></div>
        <div class="stat-label">Clients</div>
        <div class="stat-value"><?= $counts['client'] ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-truck"></i></div>
        <div class="stat-label">Livreurs</div>
        <div class="stat-value"><?= $counts['livreur'] ?></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon"><i class="fas fa-shield-halved"></i></div>
        <div class="stat-label">Admins</div>
        <div class="stat-value"><?= $counts['admin'] ?></div>
    </div>
</div>

<!-- Filtres -->
<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap;">

    <div class="filter-tabs">
        <a href="utilisateurs.php" class="filter-tab <?= !$filter_role?'active':'' ?>">
            Tous <span class="tab-count"><?= $counts['total'] ?></span>
        </a>
        <a href="utilisateurs.php?role=client" class="filter-tab <?= $filter_role==='client'?'active':'' ?>">
            Clients <span class="tab-count"><?= $counts['client'] ?></span>
        </a>
        <a href="utilisateurs.php?role=livreur" class="filter-tab <?= $filter_role==='livreur'?'active':'' ?>">
            Livreurs <span class="tab-count"><?= $counts['livreur'] ?></span>
        </a>
        <a href="utilisateurs.php?role=admin" class="filter-tab <?= $filter_role==='admin'?'active':'' ?>">
            Admins <span class="tab-count"><?= $counts['admin'] ?></span>
        </a>
    </div>

    <form method="GET" style="display:flex;gap:.5rem;margin-left:auto;">
        <?php if ($filter_role): ?><input type="hidden" name="role" value="<?= $filter_role ?>"> <?php endif; ?>
        <div class="table-search">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" name="q" placeholder="Nom ou email…" value="<?= htmlspecialchars($search) ?>" style="width:200px;">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Chercher</button>
        <?php if ($search): ?><a href="utilisateurs.php<?= $filter_role?"?role=$filter_role":'' ?>" class="btn btn-ghost btn-sm"><i class="fas fa-xmark"></i></a><?php endif; ?>
    </form>
</div>

<!-- Tableau -->
<div class="table-container">
    <div class="table-header">
        <span class="table-title">
            <?= $filter_role ? ucfirst($filter_role).'s' : 'Tous les comptes' ?>
        </span>
        <span class="badge badge-secondary"><?= count($utilisateurs) ?></span>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Utilisateur</th>
                <th>Téléphone</th>
                <th>Rôle actuel</th>
                <th>Inscription</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($utilisateurs)): ?>
            <tr><td colspan="5">
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-users-slash"></i></div>
                    <h3>Aucun utilisateur trouvé</h3>
                </div>
            </td></tr>
            <?php else: ?>
            <?php foreach ($utilisateurs as $user): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <div style="width:38px;height:38px;border-radius:50%;background:var(--p-100);color:var(--p-600);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.875rem;flex-shrink:0;">
                            <?= strtoupper(mb_substr($user['nom'],0,1)) ?>
                        </div>
                        <div>
                            <strong style="font-size:.875rem;"><?= htmlspecialchars($user['nom']) ?></strong>
                            <?php if ($user['id'] === $_SESSION['user']['id']): ?>
                                <span class="badge badge-primary" style="margin-left:.4rem;">Moi</span>
                            <?php endif; ?>
                            <p class="text-muted text-xs"><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                    </div>
                </td>
                <td class="text-muted text-sm"><?= htmlspecialchars($user['telephone'] ?? '—') ?></td>
                <td>
                    <span class="status-badge status-<?= $user['role'] ?>">
                        <?= ucfirst($user['role']) ?>
                    </span>
                </td>
                <td class="text-muted text-sm"><?= date('d/m/Y', strtotime($user['date_creation'])) ?></td>
                <td>
                    <div class="actions-col">
                        <!-- Modifier rôle -->
                        <form method="POST" style="display:flex;gap:.35rem;align-items:center;">
                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                            <input type="hidden" name="action" value="modifier_role">
                            <select name="role" class="form-control" style="width:110px;padding:.35rem .6rem;font-size:.8rem;">
                                <?php foreach ($roles_disponibles as $role): ?>
                                <option value="<?= $role ?>" <?= $user['role']===$role?'selected':'' ?>><?= ucfirst($role) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-secondary btn-sm">OK</button>
                        </form>

                        <?php if ($user['id'] !== $_SESSION['user']['id'] && $user['id'] !== 1): ?>
                        <a href="utilisateurs.php?action=supprimer&id=<?= $user['id'] ?>"
                           class="btn btn-danger btn-sm"
                           data-tooltip="Supprimer"
                           onclick="return confirm('Supprimer «<?= htmlspecialchars($user['nom']) ?>» ?')">
                            <i class="fas fa-trash"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>