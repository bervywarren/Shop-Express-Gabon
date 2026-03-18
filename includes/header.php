<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title).' — '.MP_NAME : MP_NAME.' · Place de marché gabonaise' ?></title>

    <!-- Fonts Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- CSS Marketplace — MP_BASE calculé dans config.php -->
    <link rel="stylesheet" href="<?= MP_BASE ?>css/mp_style.css">

    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>

<!-- ── Barre inter-plateformes ──────────────────────────────────── -->
<div style="
    background: #1e1b4b;
    border-bottom: 2px solid #d97706;
    font-family: 'Inter', sans-serif;
    font-size: .75rem;
    font-weight: 500;
    color: rgba(255,255,255,.65);
    padding: .35rem 0;
    position: sticky;
    top: 0;
    z-index: 2000;
">
    <div style="max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:1rem;">
            <span>🛍️ <strong style="color:#fff;"><?= MP_NAME ?></strong> — Place de marché</span>
            <span style="opacity:.3;">|</span>
            <a href="<?= SHOP_URL ?>" style="color:rgba(255,255,255,.6);text-decoration:none;display:flex;align-items:center;gap:.35rem;" target="_blank">
                <i class="fas fa-store" style="font-size:.7rem;color:#d97706;"></i>
                Boutique officielle ShopExpress
            </a>
        </div>
        <div style="display:flex;align-items:center;gap:1rem;">
            <?php if (is_logged_in()): ?>
                <span style="color:rgba(255,255,255,.5);">
                    <i class="fas fa-user-circle" style="font-size:.7rem;"></i>
                    <?= htmlspecialchars($_SESSION['user']['nom']) ?>
                </span>
                <?php if (is_vendeur()): ?>
                <a href="<?= MP_BASE ?>vendor/index.php" style="color:#fbbf24;text-decoration:none;font-weight:700;display:flex;align-items:center;gap:.3rem;">
                    <i class="fas fa-store" style="font-size:.7rem;"></i> Ma boutique
                </a>
                <?php elseif (is_admin() || is_super_admin()): ?>
                <a href="<?= SHOP_URL ?>/admin/index.php" style="color:#fbbf24;text-decoration:none;font-weight:700;">
                    <i class="fas fa-shield-halved" style="font-size:.7rem;"></i> Admin
                </a>
                <?php endif; ?>
                <a href="<?= MP_BASE ?>logout.php" style="color:rgba(255,255,255,.4);text-decoration:none;">Déconnexion</a>
            <?php else: ?>
                <a href="<?= MP_BASE ?>login.php" style="color:rgba(255,255,255,.65);text-decoration:none;">Connexion</a>
                <a href="<?= MP_BASE ?>register.php" style="color:#fbbf24;text-decoration:none;font-weight:700;">S'inscrire</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ── Header principal ─────────────────────────────────────────── -->
<header class="mp-header">
    <div class="mp-container">
        <div class="mp-navbar">

            <!-- Logo -->
            <a href="<?= MP_BASE ?>index.php" class="mp-logo">
                <div class="mp-logo-icon">
                    <i class="fas fa-store-alt"></i>
                </div>
                <div>
                    <div class="mp-logo-name"><?= MP_NAME ?></div>
                    <div class="mp-logo-sub">Place de marché</div>
                </div>
            </a>

            <!-- Barre de recherche -->
            <form action="<?= MP_BASE ?>produits.php" method="GET" class="mp-search-bar">
                <select name="cat" class="mp-search-cat">
                    <option value="">Toutes catégories</option>
                    <?php
                    try {
                        $cats_hdr = $pdo->query("SELECT id, nom FROM categories ORDER BY nom")->fetchAll();
                        foreach ($cats_hdr as $cat_hdr) {
                            $sel = (isset($_GET['cat']) && $_GET['cat'] == $cat_hdr['id']) ? 'selected' : '';
                            echo '<option value="'.$cat_hdr['id'].'" '.$sel.'>'.htmlspecialchars($cat_hdr['nom']).'</option>';
                        }
                    } catch (Exception $e) {}
                    ?>
                </select>
                <input type="text" name="q"
                       placeholder="Rechercher produits, boutiques…"
                       value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                       class="mp-search-input">
                <button type="submit" class="mp-search-btn">
                    <i class="fas fa-search"></i>
                </button>
            </form>

            <!-- Actions droite -->
            <div class="mp-nav-actions">
                <?php if (is_logged_in()): ?>

                <!-- Panier -->
                <a href="<?= MP_BASE ?>panier.php" class="mp-nav-btn" style="position:relative;">
                    <i class="fas fa-shopping-cart"></i>
                    <?php
                    try {
                        $nb_cart = $pdo->prepare("SELECT IFNULL(SUM(quantite),0) FROM panier_mp WHERE client_id=?");
                        $nb_cart->execute([get_user_id()]);
                        $nb_c = (int)$nb_cart->fetchColumn();
                        if ($nb_c > 0) echo '<span class="mp-cart-badge">'.$nb_c.'</span>';
                    } catch (Exception $e) {}
                    ?>
                    <span class="mp-nav-label">Panier</span>
                </a>

                <!-- Dropdown utilisateur -->
                <div class="mp-nav-dropdown">
                    <button class="mp-nav-btn mp-user-btn">
                        <i class="fas fa-user-circle"></i>
                        <span class="mp-nav-label"><?= htmlspecialchars(explode(' ', $_SESSION['user']['nom'])[0]) ?></span>
                        <i class="fas fa-chevron-down" style="font-size:.6rem;"></i>
                    </button>
                    <div class="mp-dropdown-menu">
                        <a href="<?= MP_BASE ?>profil.php"><i class="fas fa-user"></i> Mon compte</a>
                        <a href="<?= MP_BASE ?>mes-commandes.php"><i class="fas fa-box"></i> Mes commandes</a>
                        <?php if (is_vendeur()): ?>
                        <hr style="border:none;border-top:1px solid #e5e7eb;margin:.3rem 0;">
                        <a href="<?= MP_BASE ?>vendor/index.php" style="color:#d97706;font-weight:600;">
                            <i class="fas fa-store"></i> Tableau de bord vendeur
                        </a>
                        <?php else: ?>
                        <a href="<?= MP_BASE ?>devenir-vendeur.php">
                            <i class="fas fa-plus-circle"></i> Devenir vendeur
                        </a>
                        <?php endif; ?>
                        <?php if (is_admin() || is_super_admin()): ?>
                        <hr style="border:none;border-top:1px solid #e5e7eb;margin:.3rem 0;">
                        <a href="<?= SHOP_URL ?>/admin/index.php" style="color:#6366f1;font-weight:600;">
                            <i class="fas fa-shield-halved"></i> Espace Admin
                        </a>
                        <a href="<?= MP_BASE ?>admin/vendeurs.php" style="color:#d97706;font-weight:600;">
                            <i class="fas fa-store-alt"></i> Admin Marketplace
                        </a>
                        <?php endif; ?>
                        <hr style="border:none;border-top:1px solid #e5e7eb;margin:.3rem 0;">
                        <a href="<?= MP_BASE ?>logout.php" style="color:#ef4444;">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                </div>

                <?php else: ?>
                <a href="<?= MP_BASE ?>login.php" class="mp-btn-outline">Connexion</a>
                <a href="<?= MP_BASE ?>register.php" class="mp-btn-primary">S'inscrire</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Nav catégories -->
        <nav class="mp-cat-nav">
            <a href="<?= MP_BASE ?>boutiques.php" class="<?= (strpos($_SERVER['PHP_SELF'],'boutiques')!==false)?'active':'' ?>">
                <i class="fas fa-store-alt"></i> Boutiques
            </a>
            <a href="<?= MP_BASE ?>produits.php" class="<?= (strpos($_SERVER['PHP_SELF'],'produits')!==false && !isset($_GET['cat']))?'active':'' ?>">
                <i class="fas fa-th"></i> Tous les produits
            </a>
            <?php
            try {
                $cats_nav = $pdo->query("SELECT id,nom,icone FROM categories ORDER BY nom LIMIT 8")->fetchAll();
                foreach ($cats_nav as $cn) {
                    $active = (isset($_GET['cat']) && $_GET['cat'] == $cn['id']) ? ' active' : '';
                    echo '<a href="'.MP_BASE.'produits.php?cat='.$cn['id'].'" class="'.$active.'">'
                        .'<i class="fas '.htmlspecialchars($cn['icone']).'"></i> '
                        .htmlspecialchars($cn['nom']).'</a>';
                }
            } catch (Exception $e) {}
            ?>
            <a href="<?= MP_BASE ?>devenir-vendeur.php" style="color:#d97706;font-weight:700;margin-left:auto;">
                <i class="fas fa-plus-circle"></i> Vendre ici
            </a>
        </nav>
    </div>
</header>

<!-- Messages flash -->
<?php
$_flash_hdr = get_flash_message();
if ($_flash_hdr):
    $icons = ['success'=>'check-circle','danger'=>'exclamation-circle','warning'=>'exclamation-triangle','info'=>'info-circle'];
?>
<div style="max-width:1280px;margin:.75rem auto;padding:0 1.5rem;">
    <div class="alert alert-<?= $_flash_hdr['type'] ?>">
        <i class="fas fa-<?= $icons[$_flash_hdr['type']] ?? 'info-circle' ?>"></i>
        <?= htmlspecialchars($_flash_hdr['content']) ?>
    </div>
</div>
<?php endif; ?>

<main class="mp-main">