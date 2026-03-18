<?php
/**
 * marketplace/includes/vendor_nav.php
 * Sidebar vendeur réutilisable — inclure après check_vendor_access()
 * Variables requises : $boutique, $nb_en_cours (optionnel)
 */

// Détecter la page active
$current_page = basename($_SERVER['PHP_SELF']);
$nb_cmd_badge = $nb_en_cours ?? 0;

// Récupérer nb commandes en attente si pas défini
if (!isset($nb_en_cours)) {
    try {
        $stmt_b = $pdo->prepare("SELECT COUNT(DISTINCT cm.id) FROM commandes_mp cm JOIN details_commande_mp d ON d.commande_id=cm.id WHERE d.vendeur_id=? AND cm.statut IN ('en_attente','confirmee','en_livraison')");
        $stmt_b->execute([get_user_id()]);
        $nb_cmd_badge = (int)$stmt_b->fetchColumn();
    } catch (Exception $e) { $nb_cmd_badge = 0; }
}
?>
<style>
.vendor-layout  { display:flex; gap:0; min-height:calc(100vh - 175px); }
.vendor-sidebar {
    width:230px; min-width:230px;
    background:var(--white);
    border-right:1px solid var(--bd);
    display:flex; flex-direction:column;
    position:sticky; top:175px; height:fit-content;
}
.vendor-main { flex:1; padding:2rem; min-width:0; overflow-x:hidden; }

/* Brand */
.vs-brand {
    padding:1.1rem 1.25rem 1rem;
    border-bottom:1px solid var(--bd);
    display:flex; align-items:center; gap:.75rem;
}
.vs-logo {
    width:42px; height:42px; border-radius:var(--radius-sm);
    background:var(--gold); color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-family:'Montserrat',sans-serif; font-weight:800; font-size:1.1rem;
    overflow:hidden; flex-shrink:0;
}
.vs-logo img { width:100%; height:100%; object-fit:cover; }
.vs-name { font-family:'Montserrat',sans-serif; font-weight:700; font-size:.82rem; color:var(--tx1); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:130px; }
.vs-status { font-size:.68rem; color:var(--green); display:flex; align-items:center; gap:.25rem; }
.vs-status::before { content:''; width:6px; height:6px; border-radius:50%; background:var(--green); display:inline-block; }

/* Navigation */
.vs-nav { padding:.75rem 0; flex:1; }
.vs-section { font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:.12em; color:var(--tx4); padding:.6rem 1.25rem .3rem; }
.vs-item {
    display:flex; align-items:center; gap:.65rem;
    padding:.6rem 1.25rem;
    color:var(--tx2); font-size:.84rem; font-weight:500;
    text-decoration:none; transition:all .12s;
    border-left:3px solid transparent;
    position:relative;
}
.vs-item:hover { background:var(--bd-lt); color:var(--tx1); }
.vs-item.active { background:var(--gold-bg); color:var(--gold); border-left-color:var(--gold); font-weight:700; }
.vs-item.active .vs-ic { color:var(--gold); }
.vs-item.danger { color:var(--red); }
.vs-item.danger:hover { background:var(--red-bg); }
.vs-ic { width:16px; text-align:center; font-size:.8rem; color:var(--tx4); flex-shrink:0; }
.vs-badge {
    margin-left:auto; background:var(--red); color:#fff;
    font-size:.6rem; font-weight:800; min-width:18px; height:18px;
    border-radius:9px; display:inline-flex; align-items:center; justify-content:center; padding:0 4px;
}
.vs-badge.warn { background:var(--amber-color,#d97706); color:#fff; }

/* Footer sidebar */
.vs-footer { padding:.75rem 1.25rem; border-top:1px solid var(--bd); }
.vs-solde { font-size:.7rem; color:var(--tx3); margin-bottom:.2rem; }
.vs-solde-val { font-family:'Montserrat',sans-serif; font-weight:800; font-size:.95rem; color:var(--green); }

/* Boutons navigation page */
.nav-actions-bar {
    display:flex; align-items:center; gap:.75rem;
    margin-bottom:1.75rem; flex-wrap:wrap;
}
.btn-nav {
    display:inline-flex; align-items:center; gap:.4rem;
    padding:.45rem 1rem; border-radius:var(--radius-sm);
    font-size:.82rem; font-weight:600; text-decoration:none;
    border:1px solid var(--bd); background:var(--white);
    color:var(--tx2); cursor:pointer; font-family:'Inter',sans-serif;
    transition:all .15s;
}
.btn-nav:hover { border-color:var(--gold); color:var(--gold); background:var(--gold-bg); }
.btn-nav.primary { background:var(--gold); color:#fff; border-color:var(--gold); }
.btn-nav.primary:hover { background:#b45309; border-color:#b45309; }

@media (max-width:900px) {
    .vendor-layout  { flex-direction:column; }
    .vendor-sidebar { width:100%; position:static; flex-direction:row; flex-wrap:wrap; }
    .vs-nav         { display:flex; flex-wrap:wrap; padding:.4rem; }
    .vs-item        { border-left:none; border-bottom:3px solid transparent; padding:.45rem .75rem; font-size:.78rem; }
    .vs-item.active { border-bottom-color:var(--gold); border-left:none; }
    .vs-section     { display:none; }
    .vendor-main    { padding:1.25rem; }
}
</style>

<div class="vendor-layout">
<aside class="vendor-sidebar">

    <!-- Brand -->
    <div class="vs-brand">
        <div class="vs-logo">
            <?php if (!empty($boutique['logo']) && $boutique['logo'] !== 'default_boutique.jpg'): ?>
            <img src="<?= UPLOAD_DIR . htmlspecialchars($boutique['logo']) ?>" alt="" onerror="this.style.display='none'">
            <?php else: ?>
            <?= strtoupper(mb_substr($boutique['nom'],0,1)) ?>
            <?php endif; ?>
        </div>
        <div style="min-width:0;">
            <div class="vs-name" title="<?= htmlspecialchars($boutique['nom']) ?>"><?= htmlspecialchars(mb_substr($boutique['nom'],0,18)) ?></div>
            <div class="vs-status">Boutique active</div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="vs-nav">
        <div class="vs-section">Tableau de bord</div>
        <a href="<?= MP_BASE ?>vendor/index.php" class="vs-item <?= $current_page==='index.php'?'active':'' ?>">
            <i class="fas fa-gauge-high vs-ic"></i> Vue d'ensemble
        </a>
        <a href="<?= MP_BASE ?>vendor/commandes.php" class="vs-item <?= $current_page==='commandes.php'?'active':'' ?>">
            <i class="fas fa-box vs-ic"></i> Commandes
            <?php if ($nb_cmd_badge > 0): ?>
            <span class="vs-badge"><?= $nb_cmd_badge ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= MP_BASE ?>vendor/revenus.php" class="vs-item <?= $current_page==='revenus.php'?'active':'' ?>">
            <i class="fas fa-chart-line vs-ic"></i> Revenus
        </a>

        <div class="vs-section">Boutique</div>
        <a href="<?= MP_BASE ?>vendor/produits.php" class="vs-item <?= $current_page==='produits.php'?'active':'' ?>">
            <i class="fas fa-shopping-bag vs-ic"></i> Mes produits
        </a>
        <a href="<?= MP_BASE ?>vendor/boutique.php" class="vs-item <?= $current_page==='boutique.php'?'active':'' ?>">
            <i class="fas fa-store vs-ic"></i> Ma boutique
        </a>
        <a href="<?= MP_BASE ?>boutique.php?slug=<?= urlencode($boutique['slug']) ?>" class="vs-item" target="_blank">
            <i class="fas fa-eye vs-ic"></i> Vue publique <i class="fas fa-external-link-alt" style="font-size:.55rem;color:var(--tx4);margin-left:.25rem;"></i>
        </a>

        <div class="vs-section">Compte</div>
        <a href="<?= MP_BASE ?>profil.php" class="vs-item <?= $current_page==='profil.php'?'active':'' ?>">
            <i class="fas fa-user vs-ic"></i> Mon profil
        </a>
        <a href="<?= MP_BASE ?>devenir-vendeur.php" class="vs-item">
            <i class="fas fa-plus-circle vs-ic"></i> 2ème boutique
        </a>
        <a href="<?= SHOP_URL ?>" class="vs-item" target="_blank">
            <i class="fas fa-store-alt vs-ic"></i> ShopExpress <i class="fas fa-external-link-alt" style="font-size:.55rem;color:var(--tx4);margin-left:.25rem;"></i>
        </a>

        <hr style="border:none;border-top:1px solid var(--bd);margin:.4rem 1rem;">
        <a href="<?= MP_BASE ?>logout.php" class="vs-item danger" onclick="return confirm('Se déconnecter ?')">
            <i class="fas fa-right-from-bracket vs-ic" style="color:var(--red);"></i> Déconnexion
        </a>
    </nav>

    <!-- Solde footer -->
    <div class="vs-footer">
        <div class="vs-solde">Solde disponible</div>
        <div class="vs-solde-val"><?= format_prix($boutique['solde'] ?? 0) ?></div>
        <a href="<?= MP_BASE ?>vendor/revenus.php" style="font-size:.7rem;color:var(--gold);text-decoration:none;font-weight:600;display:block;margin-top:.2rem;">Demander un virement →</a>
    </div>
</aside>

<div class="vendor-main">