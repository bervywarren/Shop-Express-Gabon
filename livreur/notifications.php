<?php
// =============================================
// livreur/notifications.php — VERSION AMÉLIORÉE
// =============================================

define('AUTH_CHECKED', true);
require_once 'includes/auth_check.php';

// Marquer une notification comme lue
if (isset($_GET['action'], $_GET['id'])) {
    $notif_id = (int)$_GET['id'];

    try {
        if ($_GET['action'] === 'marquer_lu') {
            $pdo->prepare("UPDATE notifications SET lu = TRUE WHERE id = ? AND utilisateur_id = ?")->execute([$notif_id, $livreur_id]);
            set_flash_message("✓ Notification marquée comme lue.", "success");

        } elseif ($_GET['action'] === 'supprimer') {
            $pdo->prepare("DELETE FROM notifications WHERE id = ? AND utilisateur_id = ?")->execute([$notif_id, $livreur_id]);
            set_flash_message(" Notification supprimée.", "success");
        }
    } catch (Exception $e) {
        set_flash_message("Erreur : " . $e->getMessage(), "danger");
    }

    redirect('notifications.php');
    exit;
}

// Marquer toutes comme lues
if (isset($_GET['action']) && $_GET['action'] === 'marquer_toutes_lues') {
    try {
        $pdo->prepare("UPDATE notifications SET lu = TRUE WHERE utilisateur_id = ?")->execute([$livreur_id]);
        set_flash_message(" Toutes les notifications ont été marquées comme lues.", "success");
    } catch (Exception $e) {
        set_flash_message("Erreur : " . $e->getMessage(), "danger");
    }
    redirect('notifications.php');
    exit;
}

// Récupérer les notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE utilisateur_id = ? ORDER BY lu ASC, date_creation DESC");
$stmt->execute([$livreur_id]);
$notifications = $stmt->fetchAll();

$nb_non_lues = count(array_filter($notifications, fn($n) => !$n['lu']));

$notif_icons = [
    'nouvelle_livraison' => '',
    'livraison_urgent'   => '',
    'livraison_annulee'  => '',
    'message_admin'      => '',
];

include 'includes/header.php';
?>

<div class="content">

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.75rem;flex-wrap:wrap;gap:1rem;">
        <h2 class="section-heading" style="font-size:1.5rem;margin:0;">
             Notifications
            <?php if ($nb_non_lues > 0): ?>
                <span class="count-pill"><?= $nb_non_lues ?> non lue<?= $nb_non_lues > 1 ? 's' : '' ?></span>
            <?php endif; ?>
        </h2>
        <?php if ($nb_non_lues > 0): ?>
        <a href="notifications.php?action=marquer_toutes_lues" class="btn btn-secondary btn-sm">
            ✓ Tout marquer comme lu
        </a>
        <?php endif; ?>
    </div>

    <?php display_message(); ?>

    <?php if (empty($notifications)): ?>
        <div class="empty-state">
            <div class="empty-icon">🔕</div>
            <h3>Aucune notification</h3>
            <p>Vous serez notifié lorsqu'une nouvelle livraison vous sera assignée.</p>
        </div>
    <?php else: ?>
        <div style="display:grid;gap:.75rem;">
            <?php foreach ($notifications as $notif): ?>
            <div class="notif-card <?= !$notif['lu'] ? 'unread' : '' ?>">
                <div class="notif-icon">
                    <?= $notif_icons[$notif['type']] ?? '🔔' ?>
                </div>
                <div class="notif-body">
                    <div class="notif-title"><?= htmlspecialchars($notif['titre']) ?></div>
                    <div class="notif-time"> <?= date('d/m/Y à H:i', strtotime($notif['date_creation'])) ?></div>
                    <div class="notif-message"><?= nl2br(htmlspecialchars($notif['message'])) ?></div>
                </div>
                <div class="notif-actions">
                    <?php if (!$notif['lu']): ?>
                        <a href="notifications.php?action=marquer_lu&id=<?= $notif['id'] ?>"
                           class="btn btn-secondary btn-sm" title="Marquer comme lu">✓</a>
                    <?php endif; ?>
                    <?php if ($notif['lien']): ?>
                        <a href="<?= htmlspecialchars($notif['lien']) ?>"
                           class="btn btn-primary btn-sm"> Voir</a>
                    <?php endif; ?>
                    <a href="notifications.php?action=supprimer&id=<?= $notif['id'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Supprimer cette notification ?')"
                       title="Supprimer">Supprimer</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Info -->
    <div style="margin-top:2.5rem;padding:1.25rem 1.5rem;background:var(--blue-light);border-left:4px solid var(--blue);border-radius:var(--radius);">
        <h4 style="margin:0 0 .5rem;color:#1e40af;font-family:var(--font-display);">ℹ À propos des notifications</h4>
        <p style="margin:0;color:#1e40af;font-size:.875rem;line-height:1.8;">
            Vous recevez une notification à chaque nouvelle livraison assignée.
            Les notifications urgentes sont signalées avec une icône spéciale.
            Elles sont conservées pendant 30 jours.
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>