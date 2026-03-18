<?php
// =============================================
// admin/notifications.php - Modernisé
// =============================================
require_once '../includes/config.php';

check_admin_access();

// Actions GET
if (isset($_GET['action'])) {
    try {
        $action = $_GET['action'];
        $uid = $_SESSION['user']['id'];

        if ($action === 'marquer_lu' && isset($_GET['id'])) {
            $nid = (int)$_GET['id'];
            $pdo->prepare("UPDATE notifications SET lu=TRUE WHERE id=?")->execute([$nid]);
            $stmt = $pdo->prepare("SELECT lien FROM notifications WHERE id=?");
            $stmt->execute([$nid]);
            $n = $stmt->fetch();
            if ($n && !empty($n['lien'])) {
                $lien = ltrim($n['lien'], '../');
                redirect($lien);
            }
            redirect('notifications.php');
        } elseif ($action === 'marquer_toutes_lues') {
            $pdo->query("UPDATE notifications SET lu=TRUE WHERE utilisateur_id IS NULL OR utilisateur_id=$uid");
            set_flash_message("Toutes les notifications marquées comme lues.", "success");
            redirect('notifications.php');
        } elseif ($action === 'supprimer' && isset($_GET['id'])) {
            $pdo->prepare("DELETE FROM notifications WHERE id=?")->execute([(int)$_GET['id']]);
            set_flash_message("Notification supprimée.", "success");
            redirect('notifications.php');
        } elseif ($action === 'supprimer_lues') {
            $pdo->query("DELETE FROM notifications WHERE lu=TRUE");
            set_flash_message("Notifications lues supprimées.", "success");
            redirect('notifications.php');
        } elseif ($action === 'supprimer_toutes') {
            $pdo->query("DELETE FROM notifications");
            set_flash_message("Toutes les notifications supprimées.", "success");
            redirect('notifications.php');
        }
    } catch (Exception $e) {
        set_flash_message("Erreur lors de l'opération.", "danger");
        redirect('notifications.php');
    }
    exit;
}

$filtre = $_GET['filtre'] ?? 'toutes';
$uid    = $_SESSION['user']['id'];

$sql = "SELECT * FROM notifications WHERE (utilisateur_id IS NULL OR utilisateur_id=?)";
$params = [$uid];
if ($filtre === 'non_lues') { $sql .= " AND lu=FALSE"; }
if ($filtre === 'lues')     { $sql .= " AND lu=TRUE"; }
$sql .= " ORDER BY lu ASC, date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

$nb_total   = count($notifications);
$nb_non_lues = count(array_filter($notifications, fn($n) => !$n['lu']));
$nb_lues    = $nb_total - $nb_non_lues;

// Config types
$type_config = [
    'nouvelle_commande'  => ['icon' => 'fa-cart-shopping',     'color' => '#3b82f6', 'bg' => '#dbeafe'],
    'commande_livree'    => ['icon' => 'fa-circle-check',      'color' => '#10b981', 'bg' => '#d1fae5'],
    'stock_bas'          => ['icon' => 'fa-triangle-exclamation','color'=> '#f59e0b', 'bg' => '#fef3c7'],
    'nouveau_utilisateur'=> ['icon' => 'fa-user-plus',         'color' => '#6366f1', 'bg' => '#e0e7ff'],
    'default'            => ['icon' => 'fa-bell',              'color' => '#64748b', 'bg' => '#f1f5f9'],
];

include 'includes/header.php';
?>

<div class="flex items-center justify-between mb-3" style="flex-wrap:wrap;gap:1rem;">
    <h1 class="page-title" style="margin-bottom:0;">
        <i class="fas fa-bell"></i> Centre de Notifications
    </h1>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <?php if ($nb_non_lues > 0): ?>
        <a href="notifications.php?action=marquer_toutes_lues" class="btn btn-secondary btn-sm">
            <i class="fas fa-check-double"></i> Tout marquer lu
        </a>
        <?php endif; ?>
        <?php if ($nb_lues > 0): ?>
        <a href="notifications.php?action=supprimer_lues" class="btn btn-danger btn-sm"
           onclick="return confirm('Supprimer toutes les notifications lues ?')">
            <i class="fas fa-trash"></i> Supprimer les lues
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.75rem;">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-bell"></i></div>
        <div class="stat-label">Total</div>
        <div class="stat-value"><?= $nb_total ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-envelope"></i></div>
        <div class="stat-label">Non lues</div>
        <div class="stat-value"><?= $nb_non_lues ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-envelope-open"></i></div>
        <div class="stat-label">Lues</div>
        <div class="stat-value"><?= $nb_lues ?></div>
    </div>
</div>

<!-- Filtres -->
<div class="filter-tabs" style="margin-bottom:1.75rem;">
    <a href="notifications.php?filtre=toutes"    class="filter-tab <?= $filtre==='toutes'   ?'active':'' ?>">
        <i class="fas fa-list"></i> Toutes <span class="tab-count"><?= $nb_total ?></span>
    </a>
    <a href="notifications.php?filtre=non_lues"  class="filter-tab <?= $filtre==='non_lues' ?'active':'' ?>">
        <i class="fas fa-envelope"></i> Non lues <span class="tab-count"><?= $nb_non_lues ?></span>
    </a>
    <a href="notifications.php?filtre=lues"      class="filter-tab <?= $filtre==='lues'     ?'active':'' ?>">
        <i class="fas fa-envelope-open"></i> Lues <span class="tab-count"><?= $nb_lues ?></span>
    </a>
</div>

<!-- Liste -->
<?php if (empty($notifications)): ?>
<div class="empty-state">
    <div class="empty-icon"><i class="fas fa-bell-slash"></i></div>
    <h3>Aucune notification</h3>
    <p><?= $filtre==='non_lues' ? 'Toutes vos notifications sont lues !' : 'Les notifications apparaîtront ici.' ?></p>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:.75rem;">
    <?php foreach ($notifications as $notif):
        $cfg = $type_config[$notif['type']] ?? $type_config['default'];
    ?>
    <div style="background:white;border-radius:var(--radius-lg);padding:1.25rem 1.5rem;display:flex;align-items:flex-start;gap:1.25rem;box-shadow:var(--shadow-subtle);border:1px solid var(--slate-100);border-left:4px solid <?= $notif['lu'] ? 'var(--slate-200)' : $cfg['color'] ?>;"
>

        <!-- Icône -->
        <div style="width:44px;height:44px;border-radius:50%;background:<?= $cfg['bg'] ?>;color:<?= $cfg['color'] ?>;display:flex;align-items:center;justify-content:center;font-size:1.125rem;flex-shrink:0;">
            <i class="fas <?= $cfg['icon'] ?>"></i>
        </div>

        <!-- Contenu -->
        <div style="flex:1;min-width:0;">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
                <div>
                    <p style="font-weight:700;font-size:.9rem;color:var(--slate-800);margin-bottom:.2rem;">
                        <?= htmlspecialchars($notif['titre']) ?>
                        <?php if (!$notif['lu']): ?>
                        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:<?= $cfg['color'] ?>;margin-left:.4rem;vertical-align:middle;"></span>
                        <?php endif; ?>
                    </p>
                    <p style="font-size:.82rem;color:var(--slate-500);line-height:1.5;margin-bottom:.5rem;">
                        <?= nl2br(htmlspecialchars($notif['message'])) ?>
                    </p>
                    <p style="font-size:.75rem;color:var(--slate-400);">
                        <i class="far fa-clock"></i> <?= date('d/m/Y à H:i', strtotime($notif['date_creation'])) ?>
                    </p>
                </div>

                <!-- Actions -->
                <div style="display:flex;gap:.4rem;flex-shrink:0;flex-wrap:wrap;">
                    <?php if (!$notif['lu']): ?>
                    <a href="notifications.php?action=marquer_lu&id=<?= $notif['id'] ?>"
                       class="btn btn-success btn-sm" data-tooltip="Marquer comme lu">
                        <i class="fas fa-check"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($notif['lien']): ?>
                    <a href="<?= htmlspecialchars($notif['lien']) ?>"
                       class="btn btn-secondary btn-sm" data-tooltip="Voir">
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <?php endif; ?>
                    <a href="notifications.php?action=supprimer&id=<?= $notif['id'] ?>"
                       class="btn btn-ghost btn-sm"
                       data-tooltip="Supprimer"
                       onclick="return confirm('Supprimer cette notification ?')"
                       style="color:var(--danger);">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>