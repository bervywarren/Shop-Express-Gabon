<?php
require_once '../includes/config.php';
check_vendor_access();
$vendeur_id = get_user_id();
$boutique   = get_boutique_by_vendeur($pdo, $vendeur_id);
if (!$boutique || $boutique['statut'] !== 'active') redirect('index.php');

// Commandes du vendeur
$filtre = $_GET['statut'] ?? '';
$where  = "d.vendeur_id = ?";
$params = [$vendeur_id];
if ($filtre) { $where .= " AND cm.statut = ?"; $params[] = $filtre; }

$commandes = $pdo->prepare("
    SELECT cm.*, GROUP_CONCAT(p.nom SEPARATOR ', ') AS produits_noms,
           SUM(d.montant_vendeur) AS gains_cmd,
           SUM(d.montant_commission) AS commission_cmd
    FROM commandes_mp cm
    JOIN details_commande_mp d ON d.commande_id=cm.id AND $where
    JOIN produits_mp p ON p.id=d.produit_id
    GROUP BY cm.id ORDER BY cm.date_commande DESC
");
$commandes->execute($params);
$commandes = $commandes->fetchAll();

$page_title = 'Mes commandes';
include '../includes/header.php';
?>
<style>
.vendor-layout{display:flex;gap:0;}
.vendor-sidebar{width:220px;min-width:220px;background:var(--white);border-right:1px solid var(--bd);padding:1.5rem 0;position:sticky;top:130px;height:fit-content;}
.vendor-main{flex:1;padding:2rem;min-width:0;}
.vendor-nav-item{display:flex;align-items:center;gap:.65rem;padding:.6rem 1.25rem;color:var(--tx2);font-size:.85rem;font-weight:500;text-decoration:none;transition:all .12s;border-left:3px solid transparent;}
.vendor-nav-item:hover{background:var(--bd-lt);color:var(--tx1);}
.vendor-nav-item.active{background:var(--gold-bg);color:var(--gold);border-left-color:var(--gold);font-weight:600;}
.vendor-nav-item i{width:16px;text-align:center;color:var(--tx3);font-size:.8rem;}
.vendor-nav-item.active i{color:var(--gold);}

<?php include '../includes/vendor_nav.php'; ?>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.75rem;flex-wrap:wrap;gap:.75rem;">
        <h1 style="font-size:1.3rem;font-weight:800;">Mes commandes</h1>
        <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
            <?php foreach ([''=> 'Toutes','en_attente'=>'En attente','confirmee'=>'Confirmées','en_livraison'=>'En livraison','livree'=>'Livrées','annulee'=>'Annulées'] as $k=>$v): ?>
            <a href="commandes.php?statut=<?= $k ?>" style="padding:.3rem .65rem;border-radius:20px;font-size:.75rem;font-weight:600;text-decoration:none;<?= $filtre===$k?'background:var(--gold);color:white;':'background:var(--bd-lt);color:var(--tx2);' ?>">
                <?= $v ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="mp-card">
        <?php if (empty($commandes)): ?>
        <div style="padding:3rem;text-align:center;color:var(--tx4);">
            <div style="font-size:2.5rem;margin-bottom:.75rem;">📦</div>
            <p>Aucune commande <?= $filtre ? 'avec ce statut' : 'pour l\'instant' ?></p>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr style="background:var(--bd-lt);">
                    <?php foreach (['N°','Client','Produits','Statut','Date','Vos gains','Commission'] as $th): ?>
                    <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;white-space:nowrap;"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($commandes as $cmd):
                    $badge = match($cmd['statut']) {
                        'en_attente'   => ['warning','En attente'],
                        'confirmee'    => ['info','Confirmée'],
                        'en_livraison' => ['info','En livraison'],
                        'livree'       => ['success','Livrée'],
                        'annulee'      => ['danger','Annulée'],
                        default        => ['muted',$cmd['statut']],
                    };
                ?>
                <tr style="border-bottom:1px solid var(--bd-lt);">
                    <td style="padding:.75rem 1rem;font-family:'Montserrat',sans-serif;font-weight:700;color:var(--tx1);">#<?= str_pad($cmd['id'],5,'0',STR_PAD_LEFT) ?></td>
                    <td style="padding:.75rem 1rem;font-size:.82rem;color:var(--tx1);"><?= htmlspecialchars(mb_substr($cmd['nom_client'],0,20)) ?></td>
                    <td style="padding:.75rem 1rem;font-size:.75rem;color:var(--tx3);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($cmd['produits_noms']) ?>"><?= htmlspecialchars(mb_substr($cmd['produits_noms'],0,35)) ?></td>
                    <td style="padding:.75rem 1rem;"><span class="badge badge-<?= $badge[0] ?>"><?= $badge[1] ?></span></td>
                    <td style="padding:.75rem 1rem;font-size:.75rem;color:var(--tx3);white-space:nowrap;"><?= date('d/m/Y', strtotime($cmd['date_commande'])) ?></td>
                    <td style="padding:.75rem 1rem;font-family:'Montserrat',sans-serif;font-weight:700;color:var(--green);white-space:nowrap;"><?= format_prix($cmd['gains_cmd']) ?></td>
                    <td style="padding:.75rem 1rem;font-size:.78rem;color:var(--tx3);white-space:nowrap;">−<?= format_prix($cmd['commission_cmd']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>
<?php include '../includes/footer.php'; ?>