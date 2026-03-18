<?php
// =============================================
// confirmation.php — Facture premium ShopExpress
// =============================================
require_once 'includes/config.php';

if (!isset($_GET['commande'])) {
    redirect('index.php');
}

$commande_id = (int)$_GET['commande'];

$stmt = $pdo->prepare("
    SELECT c.*, u.nom, u.telephone, u.email
    FROM commandes c
    LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id
    WHERE c.id = ?
");
$stmt->execute([$commande_id]);
$commande = $stmt->fetch();

if (!$commande) { redirect('index.php'); }

// Contrôle d'acces
$acces_autorise = false;
if (is_logged_in()) {
    if (is_admin())                                                              $acces_autorise = true;
    elseif (is_livreur() && $commande['livreur_id'] == $_SESSION['user']['id']) $acces_autorise = true;
    elseif ($commande['utilisateur_id'] == $_SESSION['user']['id'])             $acces_autorise = true;
} else {
    $acces_autorise = true;
}

if (!$acces_autorise) {
    set_flash_message("Vous n'avez pas acces a cette commande.", "danger");
    redirect('index.php');
}

$stmt = $pdo->prepare("
    SELECT dc.*, p.nom as produit_nom, p.image
    FROM details_commande dc
    LEFT JOIN produits p ON dc.produit_id = p.id
    WHERE dc.commande_id = ?
");
$stmt->execute([$commande_id]);
$details = $stmt->fetchAll();

$invoice_no   = 'INV-' . date('Y') . '-' . str_pad($commande_id, 5, '0', STR_PAD_LEFT);
$invoice_date = date('d F Y', strtotime($commande['date_commande']));
$invoice_time = date('H:i', strtotime($commande['date_commande']));

$statut_colors = [
    'en_attente'   => '#d97706',
    'confirmee'    => '#3b82f6',
    'en_livraison' => '#7c3aed',
    'livree'       => '#059669',
    'annulee'      => '#dc2626',
];
$dot_color = $statut_colors[$commande['statut']] ?? '#6b7280';

$subtotal = 0;
foreach ($details as $d) { $subtotal += $d['prix_unitaire'] * $d['quantite']; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Facture <?= $invoice_no ?> &mdash; <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
  --ink:       #0f0e17;
  --ink-mid:   #3d3a50;
  --ink-light: #7c7a8e;
  --page:      #faf9f6;
  --white:     #ffffff;
  --brand:     #1e1b4b;
  --brand-mid: #312e81;
  --brand-lt:  #4f46e5;
  --gold:      #b8860b;
  --gold-lt:   #d4a017;
  --gold-pale: #fdf8ec;
  --rule:      #e8e4db;
  --serif:     'Cormorant Garamond', Georgia, serif;
  --sans:      'Outfit', system-ui, sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 15px; -webkit-font-smoothing: antialiased; }

body {
  font-family: var(--sans);
  color: var(--ink);
  background: #e7e3d8;
  min-height: 100vh;
  padding: 2rem 1rem 3rem;
  display: flex;
  flex-direction: column;
  align-items: center;
}

/* Action bar */
.action-bar {
  width: 100%; max-width: 860px;
  display: flex; gap: .6rem; flex-wrap: wrap;
  justify-content: flex-end;
  margin-bottom: 1.25rem;
}

.action-bar a,
.action-bar button {
  display: inline-flex; align-items: center; gap: .4rem;
  padding: .5rem 1.1rem;
  border-radius: 8px;
  font-family: var(--sans); font-size: .875rem; font-weight: 600;
  cursor: pointer; border: none; text-decoration: none;
  transition: all .2s;
}

.btn-print {
  background: var(--brand); color: #fff;
  box-shadow: 0 4px 14px rgba(30,27,75,.3);
}
.btn-print:hover { background: var(--brand-mid); transform: translateY(-1px); }

.btn-ghost {
  background: rgba(255,255,255,.75); color: var(--ink-mid);
  border: 1.5px solid var(--rule);
}
.btn-ghost:hover { background: #fff; color: var(--ink); }

/* Invoice wrapper */
.invoice {
  width: 100%; max-width: 860px;
  background: var(--white);
  border-radius: 18px;
  overflow: hidden;
  box-shadow:
    0 1px 2px rgba(0,0,0,.04),
    0 4px 16px rgba(0,0,0,.07),
    0 20px 56px rgba(0,0,0,.12);
}

/* ── Header ── */
.inv-head {
  background: var(--brand);
  padding: 3rem 3.5rem 2.5rem;
  position: relative; overflow: hidden;
}
.inv-head::before {
  content:''; position:absolute; top:-90px; right:-90px;
  width:300px; height:300px; border-radius:50%;
  background:rgba(255,255,255,.04); pointer-events:none;
}
.inv-head::after {
  content:''; position:absolute; bottom:-60px; left:45%;
  width:220px; height:220px; border-radius:50%;
  background:rgba(79,70,229,.14); pointer-events:none;
}

.inv-head-inner {
  position:relative; z-index:1;
  display:grid; grid-template-columns:1fr auto;
  gap:2rem; align-items:flex-start;
}

.brand-mark {
  display:flex; align-items:center; gap:.75rem; margin-bottom:1.25rem;
}
.brand-icon {
  width:46px; height:46px;
  background:rgba(255,255,255,.1);
  border:1px solid rgba(255,255,255,.18);
  border-radius:12px;
  display:flex; align-items:center; justify-content:center;
  color:#fbbf24; font-size:1.25rem; flex-shrink:0;
}
.brand-name {
  font-family: var(--serif);
  font-size:1.625rem; font-weight:600;
  color:#fff; letter-spacing:.01em; line-height:1.1;
}
.brand-tagline {
  display:block; margin-top:.15rem;
  font-family: var(--sans);
  font-size:.7rem; font-weight:400;
  color:rgba(255,255,255,.45);
  text-transform:uppercase; letter-spacing:.1em;
}
.co-details { display:flex; flex-direction:column; gap:.4rem; }
.co-details span {
  font-size:.8125rem; color:rgba(255,255,255,.55);
  display:flex; align-items:center; gap:.4rem;
}
.co-details i { width:14px; color:rgba(255,255,255,.3); font-size:.75rem; }

/* Right meta */
.inv-meta { text-align:right; }
.inv-label {
  font-family: var(--serif);
  font-size:3rem; font-weight:700;
  color:rgba(255,255,255,.1);
  text-transform:uppercase; letter-spacing:.05em;
  line-height:1; margin-bottom:.4rem;
}
.inv-number {
  font-size:.9375rem; font-weight:700;
  color:#fbbf24; letter-spacing:.05em; margin-bottom:.85rem;
}
.inv-date-block { display:flex; flex-direction:column; gap:.15rem; align-items:flex-end; }
.inv-date-block .d-lbl { font-size:.75rem; color:rgba(255,255,255,.4); }
.inv-date-block .d-val { font-size:.8125rem; font-weight:600; color:rgba(255,255,255,.8); }

.status-pill {
  display:inline-flex; align-items:center; gap:.4rem;
  padding:.3rem .85rem;
  border-radius:999px; margin-top:.75rem;
  font-size:.7rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.06em;
  background:rgba(255,255,255,.08);
  color:rgba(255,255,255,.85);
  border:1px solid rgba(255,255,255,.15);
}
.s-dot { width:7px; height:7px; border-radius:50%; flex-shrink:0; }

/* Gold accent strip */
.inv-stripe {
  height:4px;
  background:linear-gradient(90deg, var(--gold) 0%, var(--gold-lt) 40%, #fde68a 60%, var(--gold) 100%);
}

/* ── Body ── */
.inv-body { padding:3rem 3.5rem; }

/* Info grid */
.info-grid {
  display:grid; grid-template-columns:1fr 1fr;
  gap:1.5rem; margin-bottom:2.75rem;
}
.info-block {
  background:var(--page); border:1px solid var(--rule);
  border-radius:12px; padding:1.4rem 1.6rem;
}
.blk-title {
  font-size:.6875rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.1em;
  color:var(--ink-light);
  display:flex; align-items:center; gap:.4rem;
  margin-bottom:.9rem;
}
.blk-title i { font-size:.75rem; color:var(--brand-lt); }

.irow { display:flex; gap:.75rem; margin-bottom:.55rem; font-size:.875rem; line-height:1.5; }
.irow:last-child { margin-bottom:0; }
.irow .lbl { min-width:88px; color:var(--ink-light); font-weight:500; flex-shrink:0; }
.irow .val { color:var(--ink); font-weight:500; }

/* Section divider */
.sec-head {
  display:flex; align-items:center; gap:.75rem; margin-bottom:1rem;
}
.sec-head-lbl {
  font-size:.6875rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.1em;
  color:var(--ink-light); white-space:nowrap;
  display:flex; align-items:center; gap:.4rem;
}
.sec-head-lbl i { color:var(--brand-lt); font-size:.75rem; }
.sec-line { flex:1; height:1px; background:var(--rule); }

/* Products table */
.products-wrap { margin-bottom:2.5rem; }

.products-table { width:100%; border-collapse:collapse; }
.products-table thead tr { border-bottom:2px solid var(--ink); }
.products-table th {
  padding:.75rem 1rem; text-align:left;
  font-size:.6875rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.08em;
  color:var(--ink-mid);
}
.products-table th:not(:first-child) { text-align:right; }
.products-table tbody tr { border-bottom:1px solid var(--rule); transition:background .15s; }
.products-table tbody tr:last-child { border-bottom:none; }
.products-table tbody tr:hover { background:var(--page); }
.products-table td { padding:1rem 1rem; vertical-align:middle; }

.prod-name {
  font-weight:600; font-size:.9375rem; color:var(--ink);
  display:flex; align-items:center; gap:.6rem;
}
.prod-ico {
  width:30px; height:30px; border-radius:7px;
  background:linear-gradient(135deg, var(--brand) 0%, var(--brand-lt) 100%);
  display:flex; align-items:center; justify-content:center;
  color:rgba(255,255,255,.7); font-size:.7rem; flex-shrink:0;
}
.t-right { text-align:right; font-size:.9rem; color:var(--ink-mid); font-weight:400; }
.t-bold  { text-align:right; font-weight:700; font-size:.9375rem; color:var(--ink); }

.qty-badge {
  display:inline-flex; align-items:center; justify-content:center;
  width:26px; height:26px;
  background:var(--page); border:1px solid var(--rule);
  border-radius:6px;
  font-weight:700; font-size:.8125rem; color:var(--ink);
}

/* Totals area */
.totals-area {
  display:grid; grid-template-columns:1fr auto;
  gap:1.5rem; margin-bottom:2.5rem; align-items:start;
}

/* Payment */
.payment-block {
  background:var(--gold-pale); border:1px solid #e9d58a;
  border-radius:12px; padding:1.4rem 1.6rem;
}
.payment-note {
  margin-top:.75rem; padding-top:.75rem;
  border-top:1px solid #e9d58a;
  font-size:.8rem; color:#92400e; line-height:1.55;
}

/* Total box */
.total-box {
  background:var(--brand); border-radius:12px;
  padding:1.75rem 2rem; min-width:270px;
  text-align:right; position:relative; overflow:hidden;
}
.total-box::before {
  content:''; position:absolute; bottom:-25px; left:-25px;
  width:100px; height:100px; border-radius:50%;
  background:rgba(255,255,255,.04); pointer-events:none;
}
.tb-label {
  font-size:.6875rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.12em;
  color:rgba(255,255,255,.4); margin-bottom:.5rem;
}
.tb-line {
  display:flex; justify-content:space-between;
  font-size:.875rem; color:rgba(255,255,255,.5); margin-bottom:.35rem;
}
.tb-divider { border:none; border-top:1px solid rgba(255,255,255,.15); margin:.75rem 0; }
.tb-main { display:flex; justify-content:space-between; align-items:baseline; }
.tb-main .tl { font-family:var(--serif); font-size:1.125rem; font-weight:600; color:rgba(255,255,255,.65); }
.tb-main .tv { font-family:var(--serif); font-size:1.875rem; font-weight:700; color:#fbbf24; letter-spacing:-.01em; }

/* Guarantees */
.guarantees {
  display:grid; grid-template-columns:repeat(4,1fr);
  gap:1rem; margin-bottom:2.5rem;
}
.g-item {
  display:flex; flex-direction:column; align-items:center; gap:.35rem; text-align:center;
}
.g-item i { font-size:1.0625rem; color:var(--brand-lt); }
.g-item span { font-size:.75rem; color:var(--ink-light); font-weight:500; }

/* Thank you */
.thankyou {
  background:linear-gradient(135deg,#f0fdf4 0%,#ecfdf5 100%);
  border:1px solid #a7f3d0; border-radius:12px;
  padding:2rem 2.5rem; text-align:center; margin-bottom:2.5rem;
}
.ty-ico {
  width:50px; height:50px;
  background:linear-gradient(135deg,#059669 0%,#047857 100%);
  border-radius:50%;
  display:inline-flex; align-items:center; justify-content:center;
  color:#fff; font-size:1.25rem; margin-bottom:.875rem;
  box-shadow:0 6px 18px rgba(5,150,105,.25);
}
.thankyou h2 { font-family:var(--serif); font-size:1.75rem; font-weight:600; color:#065f46; margin-bottom:.5rem; }
.thankyou p { color:#047857; font-size:.9375rem; line-height:1.7; }

/* Footer */
.inv-foot {
  background:var(--page); border-top:1px solid var(--rule);
  padding:1.4rem 3.5rem;
  display:flex; justify-content:space-between; align-items:center; gap:1rem;
}
.inv-foot-brand { font-family:var(--serif); font-size:1rem; font-weight:600; color:var(--brand); }
.inv-foot-meta { font-size:.75rem; color:var(--ink-light); text-align:right; line-height:1.6; }

/* ── Print ── */
@media print {
  @page { margin:0; size:A4; }
  body { background:white; padding:0; }
  .action-bar { display:none !important; }
  .invoice { border-radius:0; box-shadow:none; max-width:100%; }
  .inv-head, .total-box, .prod-ico {
    -webkit-print-color-adjust:exact; print-color-adjust:exact;
  }
  .inv-stripe { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  .thankyou  { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
}

/* ── Mobile ── */
@media (max-width:680px) {
  .inv-head { padding:2rem 1.5rem; }
  .inv-head-inner { grid-template-columns:1fr; }
  .inv-meta { text-align:left; }
  .inv-date-block { align-items:flex-start; }
  .inv-label { font-size:2.25rem; }
  .inv-body { padding:2rem 1.5rem; }
  .info-grid { grid-template-columns:1fr; }
  .totals-area { grid-template-columns:1fr; }
  .total-box { min-width:auto; }
  .guarantees { grid-template-columns:repeat(2,1fr); }
  .inv-foot { flex-direction:column; align-items:flex-start; }
  .inv-foot-meta { text-align:left; }
}
</style>
</head>
<body>

<!-- Action bar -->
<div class="action-bar">
    <?php if (is_logged_in()): ?>
        <?php if (is_admin()): ?>
            <a href="admin/commandes.php" class="btn-ghost"><i class="fas fa-cog"></i> Commandes</a>
        <?php elseif (is_livreur()): ?>
            <a href="livreur/livraisons.php" class="btn-ghost"><i class="fas fa-truck"></i> Livraisons</a>
        <?php else: ?>
            <a href="profiluser.php" class="btn-ghost"><i class="fas fa-user"></i> Mon profil</a>
        <?php endif; ?>
    <?php endif; ?>
    <a href="produits.php" class="btn-ghost"><i class="fas fa-shopping-bag"></i> Boutique</a>
    <button onclick="window.print()" class="btn-print"><i class="fas fa-print"></i> Imprimer / PDF</button>
</div>

<!-- Invoice -->
<div class="invoice">

    <!-- Header -->
    <div class="inv-head">
        <div class="inv-head-inner">

            <!-- Company -->
            <div>
                <div class="brand-mark">
                    <div class="brand-icon"><i class="fas fa-shopping-bag"></i></div>
                    <div>
                        <div class="brand-name">
                            <?= SITE_NAME ?>
                            <span class="brand-tagline">E-commerce &middot; Gabon</span>
                        </div>
                    </div>
                </div>
                <div class="co-details">
                    <span><i class="fas fa-map-marker-alt"></i> Libreville, Gabon</span>
                    <span><i class="fas fa-phone"></i> +241 07 00 00 00</span>
                    <span><i class="fas fa-envelope"></i> contact@shopexpress.ga</span>
                    <span><i class="fas fa-globe"></i> www.shopexpress.ga</span>
                </div>
            </div>

            <!-- Invoice meta -->
            <div class="inv-meta">
                <div class="inv-label">Facture</div>
                <div class="inv-number"><?= $invoice_no ?></div>
                <div class="inv-date-block">
                    <span class="d-lbl">Date d&rsquo;&eacute;mission</span>
                    <span class="d-val"><?= $invoice_date ?></span>
                    <span class="d-lbl" style="margin-top:.2rem;">Heure</span>
                    <span class="d-val"><?= $invoice_time ?></span>
                </div>
                <div class="status-pill">
                    <span class="s-dot" style="background:<?= $dot_color ?>;"></span>
                    <?= get_status_label($commande['statut']) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Accent stripe -->
    <div class="inv-stripe"></div>

    <!-- Body -->
    <div class="inv-body">

        <!-- Client + livraison -->
        <div class="info-grid">
            <div class="info-block">
                <div class="blk-title"><i class="fas fa-user-circle"></i> Client</div>
                <div class="irow"><span class="lbl">Nom</span><span class="val"><?= htmlspecialchars($commande['nom_client']) ?></span></div>
                <div class="irow"><span class="lbl">T&eacute;l&eacute;phone</span><span class="val"><?= htmlspecialchars($commande['telephone']) ?></span></div>
                <?php if ($commande['email']): ?>
                <div class="irow"><span class="lbl">Email</span><span class="val"><?= htmlspecialchars($commande['email']) ?></span></div>
                <?php endif; ?>
            </div>

            <div class="info-block">
                <div class="blk-title"><i class="fas fa-map-pin"></i> Livraison</div>
                <div class="irow"><span class="lbl">Ville</span><span class="val"><?= htmlspecialchars($commande['ville']) ?></span></div>
                <?php if ($commande['quartier']): ?>
                <div class="irow"><span class="lbl">Quartier</span><span class="val"><?= htmlspecialchars($commande['quartier']) ?></span></div>
                <?php endif; ?>
                <div class="irow"><span class="lbl">Adresse</span><span class="val"><?= htmlspecialchars($commande['adresse_livraison']) ?></span></div>
                <div class="irow">
                    <span class="lbl">Statut</span>
                    <span class="val" style="font-weight:700; color:<?= $dot_color ?>;"><?= get_status_label($commande['statut']) ?></span>
                </div>
            </div>
        </div>

        <!-- Articles -->
        <div class="products-wrap">
            <div class="sec-head">
                <div class="sec-head-lbl"><i class="fas fa-boxes"></i> D&eacute;tail des articles</div>
                <div class="sec-line"></div>
            </div>
            <table class="products-table">
                <thead>
                    <tr>
                        <th style="width:52%">Produit</th>
                        <th>Prix unit.</th>
                        <th>Qte</th>
                        <th>Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                    <tr>
                        <td>
                            <div class="prod-name">
                                <div class="prod-ico"><i class="fas fa-box"></i></div>
                                <?= htmlspecialchars($d['produit_nom']) ?>
                            </div>
                        </td>
                        <td class="t-right"><?= number_format($d['prix_unitaire'], 0, ',', ' ') ?> FCFA</td>
                        <td class="t-right"><span class="qty-badge"><?= $d['quantite'] ?></span></td>
                        <td class="t-bold"><?= number_format($d['prix_unitaire'] * $d['quantite'], 0, ',', ' ') ?> FCFA</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paiement + Total -->
        <div class="totals-area">

            <div class="payment-block">
                <div class="blk-title"><i class="fas fa-credit-card"></i> Mode de paiement</div>
                <div class="irow">
                    <span class="lbl">M&eacute;thode</span>
                    <span class="val" style="font-weight:700;"><?= htmlspecialchars(get_mode_paiement_label($commande['mode_paiement'])) ?></span>
                </div>
                <?php if ($commande['numero_paiement']): ?>
                <div class="irow">
                    <span class="lbl">R&eacute;f&eacute;rence</span>
                    <span class="val"><?= htmlspecialchars($commande['numero_paiement']) ?></span>
                </div>
                <?php endif; ?>
                <div class="payment-note">
                    <i class="fas fa-info-circle"></i>
                    <?= $commande['mode_paiement'] === 'cod'
                        ? 'R&egrave;glement &agrave; la r&eacute;ception de la commande.'
                        : 'Un agent vous contactera pour confirmer la transaction.' ?>
                </div>
            </div>

            <div class="total-box">
                <div class="tb-label">R&eacute;capitulatif</div>
                <div class="tb-line"><span>Sous-total</span><span><?= number_format($subtotal, 0, ',', ' ') ?> FCFA</span></div>
                <div class="tb-line"><span>Livraison</span><span style="color:rgba(255,255,255,.65);">Incluse</span></div>
                <div class="tb-line"><span>Taxes</span><span style="color:rgba(255,255,255,.65);">Incluses</span></div>
                <hr class="tb-divider">
                <div class="tb-main">
                    <span class="tl">Total</span>
                    <span class="tv"><?= number_format($commande['montant_total'], 0, ',', ' ') ?>&nbsp;FCFA</span>
                </div>
            </div>

        </div>

        <!-- Garanties -->
        <div class="guarantees">
            <div class="g-item"><i class="fas fa-shield-alt"></i><span>Paiement s&eacute;curis&eacute;</span></div>
            <div class="g-item"><i class="fas fa-truck"></i><span>Livraison rapide</span></div>
            <div class="g-item"><i class="fas fa-undo"></i><span>Retour 7 jours</span></div>
            <div class="g-item"><i class="fas fa-headset"></i><span>Support 24/7</span></div>
        </div>

        <!-- Merci -->
        <div class="thankyou">
            <div class="ty-ico"><i class="fas fa-check"></i></div>
            <h2>Merci pour votre commande&nbsp;!</h2>
            <p>
                Nous avons bien re&ccedil;u votre commande et la traitons avec soin.<br>
                Pour toute question&nbsp;: <strong>contact@shopexpress.ga</strong> &mdash; <strong>+241 07 00 00 00</strong>
            </p>
        </div>

    </div><!-- /inv-body -->

    <!-- Footer -->
    <div class="inv-foot">
        <div class="inv-foot-brand"><?= SITE_NAME ?></div>
        <div class="inv-foot-meta">
            Document g&eacute;n&eacute;r&eacute; le <?= date('d/m/Y \&agrave; H:i') ?><br>
            R&eacute;f.&nbsp;commande&nbsp;: <strong>#<?= str_pad($commande_id, 5, '0', STR_PAD_LEFT) ?></strong>
            &nbsp;&middot;&nbsp;
            Facture&nbsp;: <strong><?= $invoice_no ?></strong>
        </div>
    </div>

</div><!-- /.invoice -->

</body>
</html>