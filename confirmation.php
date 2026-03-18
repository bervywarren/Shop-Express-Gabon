<?php
require_once 'includes/config.php';
if (!is_logged_in()) redirect('login.php');
$cmd_id = (int)($_GET['commande'] ?? 0);
if (!$cmd_id) redirect('index.php');

$stmt = $pdo->prepare("SELECT * FROM commandes_mp WHERE id=? AND client_id=?");
$stmt->execute([$cmd_id, get_user_id()]);
$cmd = $stmt->fetch();
if (!$cmd) redirect('index.php');

$details = $pdo->prepare("SELECT d.*, p.nom, p.image, b.nom AS boutique_nom FROM details_commande_mp d JOIN produits_mp p ON p.id=d.produit_id JOIN boutiques b ON b.id=d.boutique_id WHERE d.commande_id=?");
$details->execute([$cmd_id]);
$details = $details->fetchAll();

$page_title = 'Commande confirmée';
include 'includes/header.php';
?>
<div class="mp-container" style="max-width:700px;padding-top:3rem;padding-bottom:3rem;text-align:center;">
    <div style="width:80px;height:80px;border-radius:50%;background:var(--green-bg);display:flex;align-items:center;justify-content:center;font-size:2.5rem;margin:0 auto 1.5rem;"></div>
    <h1 style="font-size:1.75rem;font-weight:900;margin-bottom:.75rem;">Commande confirmée !</h1>
    <p style="color:var(--tx3);font-size:1rem;margin-bottom:2rem;">
        Votre commande <strong>#<?= str_pad($cmd_id,5,'0',STR_PAD_LEFT) ?></strong> a été reçue.<br>
        Vous serez contacté par notre livreur sous 24-48h.
    </p>

    <!-- Résumé -->
    <div class="mp-card" style="text-align:left;margin-bottom:2rem;">
        <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-box"></i> Détail de votre commande</div></div>
        <?php foreach ($details as $d): ?>
        <div style="display:flex;align-items:center;gap:1rem;padding:.875rem 1.25rem;border-bottom:1px solid var(--bd-lt);">
            <img src="<?= UPLOAD_DIR . htmlspecialchars($d['image']) ?>" style="width:50px;height:50px;object-fit:cover;border-radius:var(--radius-sm);flex-shrink:0;" onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
            <div style="flex:1;">
                <div style="font-weight:600;font-size:.875rem;color:var(--tx1);"><?= htmlspecialchars($d['nom']) ?></div>
                <div style="font-size:.75rem;color:var(--tx3);">Boutique <?= htmlspecialchars($d['boutique_nom']) ?> · x<?= $d['quantite'] ?></div>
            </div>
            <div style="font-weight:700;white-space:nowrap;"><?= number_format($d['prix_unitaire']*$d['quantite'],0,',',' ') ?> FCFA</div>
        </div>
        <?php endforeach; ?>
        <div class="mp-card-body" style="padding-top:.875rem;">
            <div style="display:flex;justify-content:space-between;margin-bottom:.4rem;font-size:.875rem;">
                <span style="color:var(--tx3);">Livraison à</span>
                <span><?= htmlspecialchars($cmd['adresse_livraison']) ?>, <?= htmlspecialchars($cmd['ville']) ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;margin-bottom:.4rem;font-size:.875rem;">
                <span style="color:var(--tx3);">Paiement</span>
                <span><?= ['cod'=>'Cash à la livraison','airtel'=>'Airtel Money','moov'=>'Moov Money'][$cmd['mode_paiement']] ?? $cmd['mode_paiement'] ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;padding-top:.875rem;border-top:1px solid var(--bd);">
                <span style="font-family:'Montserrat',sans-serif;font-weight:700;">Total</span>
                <span style="font-family:'Montserrat',sans-serif;font-size:1.1rem;font-weight:900;"><?= format_prix($cmd['montant_total']) ?></span>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
        <a href="mes-commandes.php" class="btn btn-primary btn-lg"><i class="fas fa-box"></i> Mes commandes</a>
        <a href="index.php" class="btn btn-secondary btn-lg"><i class="fas fa-store"></i> Continuer mes achats</a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>