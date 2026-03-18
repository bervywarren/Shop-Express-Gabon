<?php
// =============================================
// admin/includes/header.php - En-tête admin (Super Admin compatible)
// =============================================
require_once '../includes/config.php';

if (!is_logged_in()) {
    set_flash_message("Vous devez être connecté pour accéder à l'administration.", "danger");
    redirect('../login.php');
}

if (!is_admin_or_super()) {
    set_flash_message("Accès refusé. Zone réservée aux administrateurs.", "danger");
    if (is_livreur()) redirect('../livreur/index.php');
    else redirect('../index.php');
}

$current_page    = basename($_SERVER['PHP_SELF']);
$admin_nom       = $_SESSION['user']['nom'];
$admin_role      = $_SESSION['user']['role'];
$admin_initiale  = strtoupper(mb_substr($admin_nom, 0, 1));
$is_super        = ($admin_role === 'super_admin');

$nb_notifications     = 0;
$nb_commandes_attente = 0;
try {
    $nb_notifications     = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu = FALSE")->fetchColumn();
    $nb_commandes_attente = (int)$pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'")->fetchColumn();
} catch (Exception $e) {}

$nav_items = [
    ['file' => 'index.php',         'icon' => 'fa-gauge-high',    'label' => 'Dashboard'],
    ['file' => 'commandes.php',     'icon' => 'fa-cart-shopping', 'label' => 'Commandes',     'badge' => $nb_commandes_attente],
    ['file' => 'produits.php',      'icon' => 'fa-box',           'label' => 'Produits'],
    ['file' => 'categories.php',    'icon' => 'fa-tags',          'label' => 'Catégories'],
    ['file' => 'utilisateurs.php',  'icon' => 'fa-users',         'label' => 'Utilisateurs'],
    ['file' => 'evaluations.php',   'icon' => 'fa-star',          'label' => 'Évaluations'],
    ['file' => 'notifications.php', 'icon' => 'fa-bell',          'label' => 'Notifications', 'badge' => $nb_notifications],
    // Profil : super_admin va vers son propre espace, admin vers profil.php standard
    ['file' => $is_super ? 'superadmin.php?tab=profil' : 'profil.php', 'icon' => 'fa-user-gear', 'label' => 'Mon Profil'],
];
if ($is_super) {
    array_splice($nav_items, 0, 0, [[
        'file' => 'superadmin.php', 'icon' => 'fa-crown', 'label' => 'Super Admin'
    ]]);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="admin-sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="fas <?= $is_super ? 'fa-crown' : 'fa-shield-halved' ?>"></i>
        </div>
        <span class="logo-text"><?= SITE_NAME ?></span>
        <span class="logo-badge"><?= $is_super ? 'Super' : 'Admin' ?></span>
    </div>

    <nav class="sidebar-section">
        <div class="sidebar-section-label">Navigation</div>
        <?php foreach ($nav_items as $item): ?>
        <a href="<?= $item['file'] ?>"
           class="sidebar-nav-item <?= $current_page === $item['file'] ? 'active' : '' ?>
                  <?= ($item['file'] === 'superadmin.php') ? 'super-item' : '' ?>">
            <span class="nav-icon"><i class="fas <?= $item['icon'] ?>"></i></span>
            <?= $item['label'] ?>
            <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                <span class="nav-badge"><?= $item['badge'] ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-section" style="margin-top:auto;padding-top:0;">
        <div class="sidebar-section-label">Accès rapide</div>
        <a href="../index.php" class="sidebar-nav-item">
            <span class="nav-icon"><i class="fas fa-globe"></i></span> Voir le site
        </a>
        <a href="../logout.php" class="sidebar-nav-item" style="color:#fca5a5;">
            <span class="nav-icon" style="background:rgba(239,68,68,.15);color:#f87171;">
                <i class="fas fa-right-from-bracket"></i>
            </span>
            Déconnexion
        </a>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="avatar" style="<?= $is_super ? 'background:linear-gradient(135deg,#d97706,#92400e);' : '' ?>">
                <?= $admin_initiale ?>
            </div>
            <div class="user-info">
                <div class="user-name"><?= htmlspecialchars($admin_nom) ?></div>
                <div class="user-role"><?= $is_super ? '👑 Super Admin' : 'Administrateur' ?></div>
            </div>
        </div>
    </div>
</aside>

<!-- ── MAIN WRAPPER ── -->
<div class="admin-main">
    <header class="admin-topbar">
        <button class="topbar-btn" id="sidebarToggle" onclick="document.getElementById('sidebar').classList.toggle('open')">
            <i class="fas fa-bars"></i>
        </button>
        <div class="topbar-search">
            <i class="fas fa-magnifying-glass search-icon"></i>
            <input type="text" placeholder="Rechercher…" id="globalSearch">
        </div>
        <div class="topbar-actions">
            <a href="notifications.php" class="topbar-btn" data-tooltip="Notifications">
                <i class="fas fa-bell"></i>
                <?php if ($nb_notifications > 0): ?><span class="notif-dot"></span><?php endif; ?>
            </a>
            <a href="../index.php" class="topbar-btn" data-tooltip="Voir le site">
                <i class="fas fa-globe"></i>
            </a>
            <?php if ($is_super): ?>
            <a href="superadmin.php" class="topbar-btn" data-tooltip="Panneau Super Admin" style="color:#d97706;">
                <i class="fas fa-crown"></i>
            </a>
            <?php endif; ?>
            <a href="<?= $is_super ? 'superadmin.php?tab=profil' : 'profil.php' ?>" class="topbar-btn" data-tooltip="Mon profil">
                <i class="fas fa-user"></i>
            </a>
        </div>
    </header>

    <div class="admin-content">
        <?php
        $flash = get_flash_message();
        if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" id="flashAlert">
            <i class="fas fa-<?= $flash['type'] === 'success' ? 'circle-check' : 'circle-exclamation' ?>"></i>
            <?= htmlspecialchars($flash['content']) ?>
            <button class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <?php endif; ?>