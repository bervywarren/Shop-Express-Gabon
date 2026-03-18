<?php
// =============================================
// livreur/index.php — Dashboard Livreur
// =============================================
define('AUTH_CHECKED', true);
require_once 'includes/auth_check.php';

// ── Actions POST ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['commande_id'])) {
    $commande_id = (int)$_POST['commande_id'];
    $action      = $_POST['action'];

    $stmt = $pdo->prepare("SELECT id FROM commandes WHERE id = ? AND livreur_id = ?");
    $stmt->execute([$commande_id, $livreur_id]);

    if ($stmt->fetch()) {
        try {
            if ($action === 'commencer') {
                $pdo->prepare("UPDATE commandes SET statut='en_livraison', date_livraison=NOW() WHERE id=?")->execute([$commande_id]);
                $pdo->prepare("UPDATE utilisateurs SET statut='en_course' WHERE id=?")->execute([$livreur_id]);
                set_flash_message("Livraison démarrée !", "success");
            } elseif ($action === 'livrer') {
                $pdo->prepare("UPDATE commandes SET statut='livree', date_livraison=NOW() WHERE id=?")->execute([$commande_id]);
                $st2 = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id=? AND statut IN ('confirmee','en_livraison')");
                $st2->execute([$livreur_id]);
                if ($st2->fetchColumn() == 0) {
                    $pdo->prepare("UPDATE utilisateurs SET statut='disponible' WHERE id=?")->execute([$livreur_id]);
                }
                set_flash_message("Livraison confirmée ! Merci.", "success");
            }
        } catch (Exception $e) {
            set_flash_message("Erreur : " . $e->getMessage(), "danger");
        }
    } else {
        set_flash_message("Commande non trouvée ou non autorisée.", "danger");
    }
    redirect('index.php');
    exit;
}

// ── Statistiques ─────────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id=?");
$stmt->execute([$livreur_id]);
$nb_total = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id=? AND statut IN ('confirmee','en_livraison')");
$stmt->execute([$livreur_id]);
$nb_en_cours = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id=? AND statut='livree'");
$stmt->execute([$livreur_id]);
$nb_livrees = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT IFNULL(SUM(montant_total),0) FROM commandes WHERE livreur_id=? AND statut='livree'");
$stmt->execute([$livreur_id]);
$gains = $stmt->fetchColumn();

// ── Livraisons assignées en attente (confirmee) ───────────────────
$stmt = $pdo->prepare("
    SELECT c.*, u.nom AS client_nom, u.telephone AS client_tel
    FROM commandes c
    LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id
    WHERE c.livreur_id = ? AND c.statut IN ('confirmee','en_livraison')
    ORDER BY FIELD(c.statut,'en_livraison','confirmee'), c.date_commande DESC
");
$stmt->execute([$livreur_id]);
$commandes_actives = $stmt->fetchAll();

// ── Salutation contextuelle ───────────────────────────────────────
$h = (int)date('H');
$salutation = $h < 12 ? 'Bonne matinée' : ($h < 18 ? 'Bon après-midi' : 'Bonne soirée');

include 'includes/header.php';
?>

<div class="content">

    <?php
    // ══ BANNIÈRE HORS-LIGNE ══════════════════════════════════════
    // Affichée si le livreur vient de se reconnecter
    // $livreur_nouvelles_livraisons = nb livraisons assignées en attente (défini dans auth_check)
    ?>

    <?php if ($livreur_nouvelles_livraisons > 0): ?>
    <div style="
        background: linear-gradient(135deg, #1e3a5f, #1e4080);
        border: 1px solid rgba(96,165,250,.3);
        border-left: 4px solid #60a5fa;
        border-radius: 12px;
        padding: 1.1rem 1.5rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    ">
        <div style="
            width: 42px; height: 42px; border-radius: 50%;
            background: rgba(96,165,250,.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; flex-shrink: 0;
        "></div>
        <div style="flex: 1;">
            <div style="font-weight: 700; color: #93c5fd; font-size: .95rem; margin-bottom: .2rem;">
                <?= $livreur_nouvelles_livraisons ?> livraison<?= $livreur_nouvelles_livraisons > 1 ? 's' : '' ?>
                vous <?= $livreur_nouvelles_livraisons > 1 ? 'ont été assignées' : 'a été assignée' ?>
                pendant votre absence
            </div>
            <div style="font-size: .82rem; color: rgba(147,197,253,.7);">
                Consultez les détails ci-dessous et démarrez dès que vous êtes prêt.
            </div>
        </div>
        <a href="livraisons.php" style="
            background: #3b82f6; color: white; text-decoration: none;
            padding: .5rem 1.1rem; border-radius: 8px; font-size: .82rem; font-weight: 600;
            display: flex; align-items: center; gap: .4rem; white-space: nowrap;
        ">
            <i class="fas fa-boxes"></i> Voir mes livraisons
        </a>
    </div>
    <?php endif; ?>

    <?php display_message(); ?>

    <!-- ── Hero Banner ───────────────────────────────────────────── -->
    <div class="livreur-hero">
        <div class="hero-inner">
            <div class="avatar">🛵</div>
            <div>
                <h1><?= htmlspecialchars($livreur_nom) ?></h1>
                <p class="subtitle">
                    <?= $salutation ?> —
                    <?php if ($nb_en_cours > 0): ?>
                        <strong><?= $nb_en_cours ?></strong> livraison(s) en cours.
                    <?php else: ?>
                        <strong>Aucune livraison en attente.</strong>
                    <?php endif; ?>
                </p>
                <div class="status-dot">
                    <?= $livreur_statut === 'en_course' ? '🟡 En course' : '🟢 Disponible' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Statistiques ─────────────────────────────────────────── -->
    <div class="livreur-stats">
        <div class="stat-livreur stat-blue">
            <div class="stat-icon"></div>
            <div class="value"><?= $nb_total ?></div>
            <div class="label">Total commandes</div>
        </div>
        <div class="stat-livreur stat-orange">
            <div class="stat-icon"></div>
            <div class="value"><?= $nb_en_cours ?></div>
            <div class="label">En cours</div>
        </div>
        <div class="stat-livreur stat-green">
            <div class="stat-icon"></div>
            <div class="value"><?= $nb_livrees ?></div>
            <div class="label">Livrées</div>
        </div>
        <div class="stat-livreur stat-gold">
            <div class="stat-icon"></div>
            <div class="value" style="font-size:1.3rem;"><?= number_format($gains, 0, ',', ' ') ?></div>
            <div class="label">Gains FCFA</div>
        </div>
    </div>

    <!-- ── Livraisons actives ────────────────────────────────────── -->
    <section>
        <h2 class="section-heading">
             Livraisons à effectuer
            <span class="count-pill"><?= count($commandes_actives) ?></span>
        </h2>

        <?php if (empty($commandes_actives)): ?>
        <div class="empty-state">
            <div class="empty-icon"></div>
            <h3>Aucune livraison en cours</h3>
            <p>Les nouvelles livraisons vous seront notifiées automatiquement.</p>
        </div>

        <?php else: ?>
        <?php foreach ($commandes_actives as $c): ?>
        <div class="livraison-card <?= $c['statut']==='en_livraison'?'en-cours active':'' ?>">

            <div class="card-header-row">
                <div class="commande-numero">
                    #<?= str_pad($c['id'],5,'0',STR_PAD_LEFT) ?>
                    <small>Commandé le <?= date('d/m/Y à H:i', strtotime($c['date_commande'])) ?></small>
                </div>
                <span class="status-badge status-<?= $c['statut'] ?>"><?= get_status_label($c['statut']) ?></span>
            </div>

            <div class="card-grid">
                <div class="info-block">
                    <div class="block-title"> Client</div>
                    <div class="info-row">
                        <span class="info-label">Nom</span>
                        <span class="info-value"><?= htmlspecialchars($c['nom_client']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"> Téléphone</span>
                        <span class="info-value">
                            <a href="tel:<?= htmlspecialchars($c['telephone']) ?>"><?= htmlspecialchars($c['telephone']) ?></a>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"> Adresse</span>
                        <span class="info-value">
                            <?= htmlspecialchars($c['adresse_livraison']) ?> — <?= htmlspecialchars($c['ville']) ?>
                            <?= $c['quartier'] ? ', '.htmlspecialchars($c['quartier']) : '' ?>
                        </span>
                    </div>
                </div>

                <div class="montant-block">
                    <div class="montant-label">Montant à encaisser</div>
                    <div class="montant-value"><?= number_format($c['montant_total'],0,',',' ') ?> FCFA</div>
                    <div class="mode-paiement">
                        <?= [
                            'cod'   => ' Cash à la livraison',
                            'airtel'=> ' Airtel Money',
                            'moov'  => ' Moov Money',
                            'carte' => ' Carte bancaire',
                        ][$c['mode_paiement']] ?? htmlspecialchars($c['mode_paiement']) ?>
                    </div>
                </div>
            </div>

            <div class="action-row">
                <form method="POST" style="flex:1;max-width:240px;">
                    <input type="hidden" name="commande_id" value="<?= $c['id'] ?>">
                    <?php if ($c['statut']==='confirmee'): ?>
                    <button type="submit" name="action" value="commencer"
                            class="btn btn-primary btn-full"
                            onclick="return confirm('Commencer cette livraison ?')">
                         Commencer
                    </button>
                    <?php elseif ($c['statut']==='en_livraison'): ?>
                    <button type="submit" name="action" value="livrer"
                            class="btn btn-success btn-full"
                            onclick="return confirm('Confirmer la livraison ?')">
                         Marquer livrée
                    </button>
                    <?php endif; ?>
                </form>
                <a href="../confirmation.php?commande=<?= $c['id'] ?>" class="btn btn-secondary" target="_blank">
                     Détails
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- ── Actions rapides ──────────────────────────────────────── -->
    <div class="quick-links" style="margin-top:2.5rem;">
        <a href="livraisons.php" class="btn btn-light"> Mes livraisons</a>
        <a href="notifications.php" class="btn btn-light"> Notifications</a>
        <a href="profil.php" class="btn btn-light"> Mon profil</a>
        <a href="../logout.php" class="btn btn-danger">↩ Déconnexion</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>