<?php
// =============================================
// includes/header.php — Navigation principale (site public)
// =============================================

$is_admin_page   = strpos($_SERVER['PHP_SELF'], '/admin/')   !== false;
$is_livreur_page = strpos($_SERVER['PHP_SELF'], '/livreur/') !== false;
$path_prefix     = ($is_admin_page || $is_livreur_page) ? '../' : '';
$role = $_SESSION['user']['role'] ?? '';

$nb_notifications     = 0;
$nb_commandes_attente = 0;

if (is_logged_in() && in_array($role, ['admin','super_admin','livreur'])) {
    try {
        if (in_array($role, ['admin','super_admin'])) {
            $nb_notifications     = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=FALSE")->fetchColumn();
            $nb_commandes_attente = (int)$pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='en_attente'")->fetchColumn();
        } else {
            $st = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE utilisateur_id=? AND lu=FALSE");
            $st->execute([$_SESSION['user']['id']]);
            $nb_notifications = (int)$st->fetchColumn();
        }
    } catch (Exception $e) {}
}

$user_menu = [];
if (is_logged_in()) {
    if (in_array($role, ['admin','super_admin'])) {
        if ($role === 'super_admin') {
            $user_menu[] = ['icon'=>'crown','label'=>'Super Admin','href'=>$path_prefix.'admin/superadmin.php'];
        }
        $user_menu[] = ['icon'=>'chart-line',  'label'=>'Tableau de bord','href'=>$path_prefix.'admin/index.php'];
        $user_menu[] = ['icon'=>'sign-out-alt','label'=>'Déconnexion',    'href'=>$path_prefix.'logout.php'];
    } elseif ($role === 'livreur') {
        $user_menu = [
            ['icon'=>'motorcycle', 'label'=>'Mes livraisons','href'=>$path_prefix.'livreur/index.php'],
            ['icon'=>'sign-out-alt','label'=>'Déconnexion',  'href'=>$path_prefix.'logout.php'],
        ];
    } else {
        $user_menu = [
            ['icon'=>'user-circle','label'=>'Mon profil',   'href'=>$path_prefix.'profiluser.php'],
            ['icon'=>'receipt',    'label'=>'Mes commandes','href'=>$path_prefix.'profiluser.php'],
            ['icon'=>'sign-out-alt','label'=>'Déconnexion', 'href'=>$path_prefix.'logout.php'],
        ];
        // Si l'utilisateur est vendeur → ajouter lien vers sa boutique marketplace
        if ($role === 'vendeur') {
            try {
                $stmt_bq = $pdo->prepare("SELECT slug, nom FROM boutiques WHERE vendeur_id=? AND statut='active' LIMIT 1");
                $stmt_bq->execute([$_SESSION['user']['id']]);
                $ma_boutique_shop = $stmt_bq->fetch();
                if ($ma_boutique_shop) {
                    array_splice($user_menu, 2, 0, [[
                        'icon'  => 'store-alt',
                        'label' => '🛍️ Ma boutique GabonMarket',
                        'href'  => 'http://localhost/marketplace/vendor/index.php',
                    ]]);
                    array_splice($user_menu, 3, 0, [[
                        'icon'  => 'eye',
                        'label' => 'Voir ma boutique publique',
                        'href'  => 'http://localhost/marketplace/boutique.php?slug='.urlencode($ma_boutique_shop['slug']),
                    ]]);
                }
            } catch (Exception $e) {}
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?>  E-commerce Gabon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $path_prefix ?>css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php
if (is_logged_in() && !$is_admin_page && !$is_livreur_page && in_array($role, ['admin','super_admin','livreur'])):
    $is_admin_role = in_array($role, ['admin','super_admin']);
    $total_badge   = $nb_notifications + $nb_commandes_attente;
?>
<div style="background:<?= $is_admin_role?'#1e1b4b':'#18181b' ?>;border-bottom:2px solid <?= $is_admin_role?'#d97706':'#f59e0b' ?>;font-family:'Inter',system-ui,sans-serif;font-size:.75rem;font-weight:500;color:rgba(255,255,255,.65);position:sticky;top:0;z-index:2000;">
    <div style="max-width:1280px;margin:0 auto;padding:0 2rem;display:flex;align-items:center;justify-content:space-between;height:36px;gap:1rem;">
        <div style="display:flex;align-items:center;gap:.6rem;">
            <i class="fas fa-<?= $is_admin_role?'user-shield':'motorcycle' ?>" style="color:<?= $is_admin_role?'#d97706':'#f59e0b' ?>;font-size:.75rem;"></i>
            <span style="color:rgba(255,255,255,.4);letter-spacing:.04em;text-transform:uppercase;font-size:.65rem;"><?= $is_admin_role?'Administrateur':'Livreur' ?></span>
            <span style="color:rgba(255,255,255,.25);">·</span>
            <span style="color:rgba(255,255,255,.75);"><?= htmlspecialchars($_SESSION['user']['nom']) ?></span>
            <?php if ($total_badge > 0): ?>
            <span style="display:inline-flex;align-items:center;justify-content:center;background:#ef4444;color:#fff;font-size:.6rem;font-weight:800;min-width:16px;height:16px;padding:0 3px;border-radius:8px;"><?= $total_badge ?></span>
            <?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;gap:.25rem;">
            <?php if ($is_admin_role): ?>
                <a href="<?= $path_prefix ?>admin/index.php" style="color:rgba(255,255,255,.6);text-decoration:none;padding:.25rem .65rem;border-radius:5px;display:flex;align-items:center;gap:.35rem;" onmouseover="this.style.background='rgba(255,255,255,.1)'" onmouseout="this.style.background=''">
                    <i class="fas fa-chart-line" style="font-size:.7rem;"></i> Dashboard
                </a>
                <?php if ($role==='super_admin'): ?>
                <a href="<?= $path_prefix ?>admin/superadmin.php" style="color:#fbbf24;text-decoration:none;padding:.25rem .65rem;border-radius:5px;display:flex;align-items:center;gap:.35rem;" onmouseover="this.style.background='rgba(251,191,36,.1)'" onmouseout="this.style.background=''">
                    <i class="fas fa-crown" style="font-size:.7rem;"></i> Super Admin
                </a>
                <?php endif; ?>
                <?php if ($nb_commandes_attente > 0): ?>
                <a href="<?= $path_prefix ?>admin/commandes.php" style="color:rgba(255,255,255,.6);text-decoration:none;padding:.25rem .65rem;border-radius:5px;display:flex;align-items:center;gap:.35rem;" onmouseover="this.style.background='rgba(255,255,255,.1)'" onmouseout="this.style.background=''">
                    <i class="fas fa-shopping-cart" style="font-size:.7rem;"></i>
                    Commandes <span style="background:#ef4444;color:#fff;font-size:.58rem;font-weight:800;padding:0 4px;border-radius:5px;"><?= $nb_commandes_attente ?></span>
                </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= $path_prefix ?>livreur/index.php" style="color:rgba(255,255,255,.6);text-decoration:none;padding:.25rem .65rem;border-radius:5px;display:flex;align-items:center;gap:.35rem;" onmouseover="this.style.background='rgba(255,255,255,.1)'" onmouseout="this.style.background=''">
                    <i class="fas fa-home" style="font-size:.7rem;"></i> Mon espace
                </a>
            <?php endif; ?>
            <span style="color:rgba(255,255,255,.15);margin:0 .25rem;">|</span>
            <a href="<?= $path_prefix ?>logout.php" style="color:#fca5a5;text-decoration:none;padding:.25rem .65rem;border-radius:5px;display:flex;align-items:center;gap:.35rem;">
                <i class="fas fa-sign-out-alt" style="font-size:.7rem;"></i> Quitter
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<header>
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <h1><a href="<?= $path_prefix ?>index.php"><i class="fas fa-shopping-bag"></i> <?= SITE_NAME ?></a></h1>
            </div>
            <ul class="nav-menu">
                <li><a href="<?= $path_prefix ?>index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="<?= $path_prefix ?>produits.php"><i class="fas fa-box-open"></i> Produits</a></li>
                <li>
                    <a href="http://localhost/marketplace" target="_blank" style="color:#d97706;font-weight:600;">
                        <i class="fas fa-store-alt"></i> Marketplace
                    </a>
                </li>
                <?php if (!in_array($role, ['admin','super_admin','livreur'])): ?>
                <li>
                    <a href="<?= $path_prefix ?>panier.php" class="panier-link">
                        <i class="fas fa-shopping-cart"></i> Panier (<?= compterArticlesPanier() ?>)
                    </a>
                </li>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                <li class="dropdown">
                    <div class="dropdown-trigger">
                        <div class="user-avatar"><?= strtoupper(substr($_SESSION['user']['nom'],0,1)) ?></div>
                        <span><?= htmlspecialchars(explode(' ',$_SESSION['user']['nom'])[0]) ?></span>
                        <i class="fas fa-chevron-down" style="font-size:.65rem;opacity:.6;"></i>
                    </div>
                    <div class="dropdown-content">
                        <div class="dropdown-header"><i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['user']['nom']) ?></div>
                        <?php foreach ($user_menu as $item): ?>
                        <a href="<?= $item['href'] ?>"><i class="fas fa-<?= $item['icon'] ?>"></i> <?= $item['label'] ?></a>
                        <?php endforeach; ?>
                    </div>
                </li>
                <?php else: ?>
                <li><a href="<?= $path_prefix ?>login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
                <li><a href="<?= $path_prefix ?>register.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>

<main class="main-content">