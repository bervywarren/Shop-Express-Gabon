<?php
// livreur/includes/header.php
$nb_notifications = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE utilisateur_id = ? AND lu = FALSE");
    $stmt->execute([$livreur_id]);
    $nb_notifications = $stmt->fetchColumn();
} catch (Exception $e) {}

$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> — Espace Livreur</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/livreur.css">
</head>
<body>
<nav class="livreur-navbar">
    <div class="container">
        <div class="logo">
            <a href="index.php">
                <i class="fas fa-motorcycle" style="color:var(--amber);font-size:1.1rem;"></i>
                <?= SITE_NAME ?> <span style="color:rgba(255,255,255,.35);font-weight:400;font-size:.85rem;margin-left:.2rem;">/ Livreur</span>
            </a>
        </div>
        <ul class="nav-menu">
            <li class="<?= $current_page==='index'?'active':'' ?>"><a href="index.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li class="<?= $current_page==='livraisons'?'active':'' ?>"><a href="livraisons.php"><i class="fas fa-boxes"></i> Livraisons</a></li>
            <li class="<?= $current_page==='notifications'?'active':'' ?>" style="position:relative;">
                <a href="notifications.php">
                    <i class="fas fa-bell"></i> Notifications
                    <?php if ($nb_notifications > 0): ?>
                        <span class="badge-notif"><?= $nb_notifications ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="<?= $current_page==='profil'?'active':'' ?>"><a href="profil.php"><i class="fas fa-user-circle"></i> <?= htmlspecialchars(explode(' ', $livreur_nom)[0]) ?></a></li>
            <li><a href="../index.php" class="btn-site"><i class="fas fa-store"></i> Site</a></li>
            <li><a href="../logout.php" class="btn-logout" onclick="return confirm('Se déconnecter ?')"><i class="fas fa-sign-out-alt"></i> Quitter</a></li>
        </ul>
    </div>
</nav>
<main class="main-content">
    <div class="container">