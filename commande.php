<?php
require_once 'includes/config.php';
if (!is_logged_in()) { set_flash_message("Connectez-vous pour commander.", "danger"); redirect('login.php?redirect=commande.php'); }

$client_id = get_user_id();

// Récupérer le panier
$stmt = $pdo->prepare("
    SELECT pm.quantite, p.*, b.nom AS boutique_nom, b.slug AS boutique_slug, b.vendeur_id, c.id AS cat_id
    FROM panier_mp pm
    JOIN produits_mp p ON p.id=pm.produit_id AND p.statut='actif' AND p.stock>0
    JOIN boutiques b ON b.id=p.boutique_id AND b.statut='active'
    LEFT JOIN categories c ON c.id=p.categorie_id
    WHERE pm.client_id=?
");
$stmt->execute([$client_id]);
$items = $stmt->fetchAll();

if (empty($items)) { set_flash_message("Votre panier est vide.", "warning"); redirect('panier.php'); }

// Calcul totaux
$total_brut = 0;
$total_commission = 0;
$items_calc = [];
foreach ($items as $item) {
    $taux  = get_taux_commission($pdo, $item['cat_id']);
    $calc  = calculer_commission($item['prix'], $item['quantite'], $taux);
    $items_calc[] = array_merge($item, $calc);
    $total_brut += $calc['sous_total'];
    $total_commission += $calc['commission'];
}
$total_vendeurs = $total_brut - $total_commission;

// ── POST : passer la commande ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = trim($_POST['nom_client'] ?? '');
    $tel      = trim($_POST['telephone'] ?? '');
    $adresse  = trim($_POST['adresse_livraison'] ?? '');
    $ville    = trim($_POST['ville'] ?? 'Libreville');
    $quartier = trim($_POST['quartier'] ?? '');
    $paiement = $_POST['mode_paiement'] ?? 'cod';
    $num_paie = trim($_POST['numero_paiement'] ?? '');
    $notes    = trim($_POST['notes'] ?? '');

    if (!$nom || !$tel || !$adresse) {
        $error = "Nom, téléphone et adresse sont requis.";
    } else {
        $pdo->beginTransaction();
        try {
            // Créer la commande
            $pdo->prepare("
                INSERT INTO commandes_mp (client_id,nom_client,telephone,adresse_livraison,ville,quartier,montant_total,montant_commission,montant_vendeurs,mode_paiement,numero_paiement,notes)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([$client_id,$nom,$tel,$adresse,$ville,$quartier,$total_brut,$total_commission,$total_vendeurs,$paiement,$num_paie,$notes]);
            $cmd_id = $pdo->lastInsertId();

            // Insérer les détails + décrémenter stock
            foreach ($items_calc as $item) {
                $pdo->prepare("
                    INSERT INTO details_commande_mp (commande_id,produit_id,vendeur_id,boutique_id,quantite,prix_unitaire,taux_commission,montant_commission,montant_vendeur)
                    VALUES (?,?,?,?,?,?,?,?,?)
                ")->execute([$cmd_id,$item['id'],$item['vendeur_id'],$item['boutique_id'],$item['quantite'],$item['prix'],$item['taux'],$item['commission'],$item['vendeur']]);
                $pdo->prepare("UPDATE produits_mp SET stock=GREATEST(0,stock-?) WHERE id=?")->execute([$item['quantite'],$item['id']]);
            }

            // Vider le panier
            $pdo->prepare("DELETE FROM panier_mp WHERE client_id=?")->execute([$client_id]);

            // Notifier les vendeurs concernés
            $vendeurs_notifies = [];
            foreach ($items_calc as $item) {
                if (!in_array($item['vendeur_id'], $vendeurs_notifies)) {
                    envoyer_notification($pdo, $item['vendeur_id'], 'nouvelle_vente',
                        '🛍️ Nouvelle commande reçue !',
                        'Commande #'.str_pad($cmd_id,5,'0',STR_PAD_LEFT).' de '.$nom.' — '.format_prix($total_brut),
                        MP_URL.'/vendor/commandes.php?id='.$cmd_id
                    );
                    $vendeurs_notifies[] = $item['vendeur_id'];
                }
            }

            $pdo->commit();
            log_activity($pdo, 'Commande marketplace passée', 'commandes_mp', $cmd_id, format_prix($total_brut));
            redirect('confirmation.php?commande='.$cmd_id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de la commande : ".$e->getMessage();
        }
    }
}

$user = get_user();
$page_title = 'Finaliser la commande';
include 'includes/header.php';
?>
<div class="mp-container" style="padding-top:1.5rem;max-width:1100px;">
    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <a href="<?= MP_BASE ?>panier.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;text-decoration:none;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-arrow-left"></i> Retour au panier
        </a>
        <!-- Étapes commande -->
        <div style="display:flex;align-items:center;gap:.5rem;margin-left:auto;font-size:.78rem;flex-wrap:wrap;">
            <span style="display:flex;align-items:center;gap:.3rem;color:var(--tx3);">
                <span style="width:20px;height:20px;border-radius:50%;background:var(--green);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.6rem;font-weight:800;"><i class="fas fa-check"></i></span>
                Panier
            </span>
            <i class="fas fa-chevron-right" style="font-size:.6rem;color:var(--tx4);"></i>
            <span style="display:flex;align-items:center;gap:.3rem;color:var(--gold);font-weight:700;">
                <span style="width:20px;height:20px;border-radius:50%;background:var(--gold);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:800;">2</span>
                Livraison
            </span>
            <i class="fas fa-chevron-right" style="font-size:.6rem;color:var(--tx4);"></i>
            <span style="display:flex;align-items:center;gap:.3rem;color:var(--tx4);">
                <span style="width:20px;height:20px;border-radius:50%;background:var(--bd);color:var(--tx3);display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:800;">3</span>
                Confirmation
            </span>
        </div>
    </div>
    <h1 style="font-size:1.4rem;font-weight:800;margin-bottom:2rem;"><i class="fas fa-lock" style="color:var(--gold);"></i> Finaliser la commande</h1>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 380px;gap:2rem;align-items:start;">
        <!-- Formulaire -->
        <form method="POST">
            <!-- Livraison -->
            <div class="mp-card" style="margin-bottom:1.5rem;">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-map-marker-alt"></i> Informations de livraison</div></div>
                <div class="mp-card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem;">
                        <div class="form-group">
                            <label class="form-label">Nom complet *</label>
                            <input type="text" name="nom_client" required class="form-control" value="<?= htmlspecialchars($user['nom'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone *</label>
                            <input type="tel" name="telephone" required class="form-control" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="grid-column:span 2;">
                            <label class="form-label">Adresse de livraison *</label>
                            <input type="text" name="adresse_livraison" required class="form-control" placeholder="Numéro, rue, quartier…">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ville</label>
                            <select name="ville" class="form-control">
                                <?php foreach (['Libreville','Port-Gentil','Franceville','Oyem','Mouila','Lambaréné'] as $v): ?>
                                <option value="<?= $v ?>"><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Quartier</label>
                            <input type="text" name="quartier" class="form-control" placeholder="Ex: Louis, Akanda…">
                        </div>
                        <div class="form-group" style="grid-column:span 2;">
                            <label class="form-label">Instructions pour le livreur</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Précisions, point de repère…"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paiement -->
            <div class="mp-card" style="margin-bottom:1.5rem;">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-credit-card"></i> Mode de paiement</div></div>
                <div class="mp-card-body">
                    <div style="display:flex;flex-direction:column;gap:.75rem;">
                        <?php foreach ([
                            ['cod',    '', 'Cash à la livraison',  'Payez en espèces à la réception de votre commande'],
                            ['airtel', '', 'Airtel Money',          'Paiement mobile via Airtel Money'],
                            ['moov',   '', 'Moov Money',            'Paiement mobile via Moov Money'],
                        ] as [$val,$emoji,$label,$desc]): ?>
                        <label style="display:flex;align-items:center;gap:1rem;padding:.875rem 1rem;border:2px solid var(--bd);border-radius:var(--radius);cursor:pointer;transition:border-color .15s;" onclick="this.style.borderColor='var(--gold)';">
                            <input type="radio" name="mode_paiement" value="<?= $val ?>" <?= $val==='cod'?'checked':'' ?> style="accent-color:var(--gold);">
                            <span style="font-size:1.25rem;"><?= $emoji ?></span>
                            <div>
                                <div style="font-weight:600;font-size:.875rem;color:var(--tx1);"><?= $label ?></div>
                                <div style="font-size:.75rem;color:var(--tx3);"><?= $desc ?></div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-group" style="margin-top:1rem;margin-bottom:0;">
                        <label class="form-label">Numéro de paiement mobile (si applicable)</label>
                        <input type="tel" name="numero_paiement" class="form-control" placeholder="+241 07…">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg">
                <i class="fas fa-check-circle"></i> Confirmer la commande — <?= format_prix($total_brut) ?>
            </button>
        </form>

        <!-- Récap -->
        <div class="mp-card" style="position:sticky;top:140px;">
            <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-receipt"></i> Récapitulatif</div></div>
            <div style="max-height:300px;overflow-y:auto;border-bottom:1px solid var(--bd);">
                <?php foreach ($items_calc as $item): ?>
                <div style="display:flex;align-items:center;gap:.75rem;padding:.75rem 1.25rem;border-bottom:1px solid var(--bd-lt);">
                    <img src="<?= UPLOAD_DIR . htmlspecialchars($item['image']) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:var(--radius-sm);flex-shrink:0;" onerror="this.src='<?= UPLOAD_DIR ?>default.jpg'">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.82rem;font-weight:600;color:var(--tx1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($item['nom']) ?></div>
                        <div style="font-size:.72rem;color:var(--tx3);"><?= htmlspecialchars($item['boutique_nom']) ?> · x<?= $item['quantite'] ?></div>
                    </div>
                    <div style="font-weight:700;font-size:.85rem;white-space:nowrap;"><?= number_format($item['sous_total'],0,',',' ') ?> F</div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mp-card-body">
                <div style="display:flex;flex-direction:column;gap:.5rem;margin-bottom:1rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;">
                        <span style="color:var(--tx3);">Sous-total</span>
                        <span><?= format_prix($total_brut) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:.875rem;">
                        <span style="color:var(--tx3);">Livraison</span>
                        <span style="color:var(--green);font-weight:600;">À confirmer</span>
                    </div>
                </div>
                <div style="border-top:2px solid var(--bd);padding-top:1rem;display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-family:'Montserrat',sans-serif;font-weight:700;">Total</span>
                    <span style="font-family:'Montserrat',sans-serif;font-size:1.3rem;font-weight:900;"><?= format_prix($total_brut) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>