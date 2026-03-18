<?php
require_once '../includes/config.php';
check_vendor_access();
$vendeur_id = get_user_id();
$boutique   = get_boutique_by_vendeur($pdo, $vendeur_id);
if (!$boutique || $boutique['statut'] !== 'active') redirect('index.php');

// Demande de virement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'demande_virement') {
    $montant  = (float)($_POST['montant'] ?? 0);
    $methode  = trim($_POST['methode'] ?? 'Airtel Money');
    $numero   = trim($_POST['numero_compte'] ?? '');
    if ($montant < 1000) {
        set_flash_message("Montant minimum de virement : 1 000 FCFA.", "danger");
    } elseif ($montant > $boutique['solde']) {
        set_flash_message("Montant supérieur à votre solde disponible.", "danger");
    } elseif (!$numero) {
        set_flash_message("Numéro de compte requis.", "danger");
    } else {
        $pdo->prepare("INSERT INTO virements (vendeur_id,boutique_id,montant,methode,numero_compte) VALUES (?,?,?,?,?)")
            ->execute([$vendeur_id,$boutique['id'],$montant,$methode,$numero]);
        log_activity($pdo, 'Demande virement', 'virements', $pdo->lastInsertId(), format_prix($montant));
        set_flash_message("Demande de virement de ".format_prix($montant)." envoyée. Traitement sous 24-48h.", "success");
        redirect('revenus.php');
    }
}

// Revenus par mois (12 derniers mois)
$rev_mois = $pdo->prepare("
    SELECT DATE_FORMAT(cm.date_commande,'%Y-%m') AS mois,
           SUM(d.montant_vendeur)    AS gains,
           SUM(d.montant_commission) AS commissions,
           COUNT(DISTINCT cm.id)     AS nb_cmd
    FROM details_commande_mp d
    JOIN commandes_mp cm ON cm.id=d.commande_id AND cm.statut='livree'
    WHERE d.vendeur_id=? AND cm.date_commande >= DATE_SUB(CURRENT_DATE, INTERVAL 12 MONTH)
    GROUP BY mois ORDER BY mois ASC
");
$rev_mois->execute([$vendeur_id]);
$rev_mois = $rev_mois->fetchAll();

// Virements
$virements = $pdo->prepare("SELECT * FROM virements WHERE vendeur_id=? ORDER BY date_demande DESC LIMIT 20");
$virements->execute([$vendeur_id]);
$virements = $virements->fetchAll();

$flash = get_flash_message();
$page_title = 'Mes revenus';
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

    <h1 style="font-size:1.3rem;font-weight:800;margin-bottom:1.75rem;">Mes revenus</h1>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>" style="margin-bottom:1.5rem;"><i class="fas fa-info-circle"></i> <?= htmlspecialchars($flash['content']) ?></div>
    <?php endif; ?>

    <!-- KPI solde -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
        <div style="background:linear-gradient(135deg,var(--gold),#b45309);border-radius:var(--radius-xl);padding:1.5rem;color:white;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;opacity:.75;margin-bottom:.5rem;">Solde disponible</div>
            <div style="font-family:'Montserrat',sans-serif;font-size:1.75rem;font-weight:900;line-height:1;"><?= format_prix($boutique['solde']) ?></div>
            <div style="font-size:.75rem;opacity:.7;margin-top:.35rem;">Prêt à être viré</div>
        </div>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-xl);padding:1.5rem;border-top:3px solid var(--green);">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--tx4);margin-bottom:.5rem;">Gains totaux</div>
            <div style="font-family:'Montserrat',sans-serif;font-size:1.5rem;font-weight:900;color:var(--tx1);"><?= format_prix($boutique['total_vendu']) ?></div>
        </div>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-xl);padding:1.5rem;border-top:3px solid var(--red);">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--tx4);margin-bottom:.5rem;">Commissions versées</div>
            <div style="font-family:'Montserrat',sans-serif;font-size:1.5rem;font-weight:900;color:var(--tx1);"><?= format_prix($boutique['total_commissions']) ?></div>
        </div>
    </div>

    <!-- Graphique + Demande virement -->
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;margin-bottom:2rem;align-items:start;">
        <!-- Graphique -->
        <div class="mp-card">
            <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-chart-bar"></i> Gains nets — 12 derniers mois</div></div>
            <div class="mp-card-body"><canvas id="revenusChart" height="220"></canvas></div>
        </div>

        <!-- Demande virement -->
        <div class="mp-card">
            <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-paper-plane"></i> Demander un virement</div></div>
            <div class="mp-card-body">
                <?php if ($boutique['solde'] > 0): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="demande_virement">
                    <div class="form-group">
                        <label class="form-label">Montant (FCFA) *</label>
                        <input type="number" name="montant" required class="form-control" min="1000" max="<?= $boutique['solde'] ?>" step="500" placeholder="Min. 1 000 FCFA">
                        <div style="font-size:.72rem;color:var(--tx3);margin-top:.25rem;">Disponible : <strong style="color:var(--green);"><?= format_prix($boutique['solde']) ?></strong></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Méthode</label>
                        <select name="methode" class="form-control">
                            <option>Airtel Money</option>
                            <option>Moov Money</option>
                            <option>Virement bancaire</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Numéro de compte *</label>
                        <input type="text" name="numero_compte" required class="form-control" placeholder="+241 07…">
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="fas fa-paper-plane"></i> Demander le virement
                    </button>
                </form>
                <?php else: ?>
                <div style="text-align:center;padding:1.5rem;color:var(--tx4);">
                    <div style="font-size:2rem;margin-bottom:.5rem;">💰</div>
                    <p style="font-size:.85rem;">Votre solde est de 0 FCFA pour l'instant.<br>Les gains apparaissent après chaque livraison confirmée.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Historique virements -->
    <div class="mp-card">
        <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-history"></i> Historique des virements</div></div>
        <?php if (empty($virements)): ?>
        <div style="padding:2rem;text-align:center;color:var(--tx4);font-size:.875rem;">Aucune demande de virement</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr style="background:var(--bd-lt);">
                    <?php foreach (['Date','Montant','Méthode','Compte','Statut'] as $th): ?>
                    <th style="padding:.6rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($virements as $v):
                    $badge = match($v['statut']) { 'effectue'=>['success','Effectué'], 'rejete'=>['danger','Rejeté'], default=>['warning','En attente'] };
                ?>
                <tr style="border-bottom:1px solid var(--bd-lt);">
                    <td style="padding:.75rem 1rem;font-size:.78rem;color:var(--tx3);white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($v['date_demande'])) ?></td>
                    <td style="padding:.75rem 1rem;font-family:'Montserrat',sans-serif;font-weight:700;color:var(--green);white-space:nowrap;"><?= format_prix($v['montant']) ?></td>
                    <td style="padding:.75rem 1rem;font-size:.82rem;color:var(--tx2);"><?= htmlspecialchars($v['methode']) ?></td>
                    <td style="padding:.75rem 1rem;font-size:.82rem;color:var(--tx2);"><?= htmlspecialchars($v['numero_compte'] ?? '—') ?></td>
                    <td style="padding:.75rem 1rem;"><span class="badge badge-<?= $badge[0] ?>"><?= $badge[1] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('revenusChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($rev_mois,'mois')) ?>,
        datasets: [{
            label: 'Gains nets', data: <?= json_encode(array_map(fn($r)=>(float)$r['gains'], $rev_mois)) ?>,
            backgroundColor:'rgba(217,119,6,.7)',borderColor:'#d97706',borderRadius:6,
        },{
            label: 'Commissions', data: <?= json_encode(array_map(fn($r)=>(float)$r['commissions'], $rev_mois)) ?>,
            backgroundColor:'rgba(220,38,38,.4)',borderColor:'#dc2626',borderRadius:6,
        }]
    },
    options: { responsive:true, plugins:{legend:{labels:{font:{size:11}}}},
        scales:{ x:{ticks:{color:'#6b7280',font:{size:10}},grid:{display:false}},
                 y:{ticks:{color:'#6b7280',font:{size:10},callback:v=>new Intl.NumberFormat('fr-FR',{notation:'compact'}).format(v)+' F'},grid:{color:'rgba(0,0,0,.05)'}}}}
});
</script>
<?php include '../includes/footer.php'; ?>