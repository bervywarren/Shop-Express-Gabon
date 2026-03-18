<?php
// =============================================
// livreur/livraisons.php — VERSION AMÉLIORÉE
// =============================================

define('AUTH_CHECKED', true);
require_once 'includes/auth_check.php';

// ─── Traitement des actions ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $commande_id = (int)($_POST['commande_id'] ?? 0);
    $action = $_POST['action'];

    $stmt = $pdo->prepare("SELECT id, statut FROM commandes WHERE id = ? AND livreur_id = ?");
    $stmt->execute([$commande_id, $livreur_id]);
    $commande = $stmt->fetch();

    if ($commande) {
        try {
            $pdo->beginTransaction();

            if ($action === 'commencer' && $commande['statut'] === 'confirmee') {
                $pdo->prepare("UPDATE commandes SET statut = 'en_livraison' WHERE id = ?")->execute([$commande_id]);
                $pdo->prepare("UPDATE utilisateurs SET statut = 'en_course' WHERE id = ?")->execute([$livreur_id]);
                $pdo->commit();
                set_flash_message(" Livraison démarrée !", "success");

            } elseif ($action === 'livrer' && $commande['statut'] === 'en_livraison') {
                $pdo->prepare("UPDATE commandes SET statut = 'livree', date_livraison = NOW() WHERE id = ?")->execute([$commande_id]);

                $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id = ? AND statut IN ('confirmee','en_livraison')");
                $stmt2->execute([$livreur_id]);
                if ($stmt2->fetchColumn() == 0) {
                    $pdo->prepare("UPDATE utilisateurs SET statut = 'disponible' WHERE id = ?")->execute([$livreur_id]);
                }
                $pdo->commit();
                set_flash_message(" Livraison confirmée ! Merci pour votre travail.", "success");

            } else {
                $pdo->rollBack();
                set_flash_message(" Action impossible : statut incompatible.", "warning");
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash_message(" Erreur : " . $e->getMessage(), "danger");
        }
    } else {
        set_flash_message(" Cette commande ne vous est pas assignée.", "danger");
    }

    redirect('livraisons.php');
    exit;
}

// Filtres 
$filtre_statut = $_GET['statut'] ?? '';

$sql = "
    SELECT c.*, u.nom as client_nom, u.email as client_email
    FROM commandes c
    LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id
    WHERE c.livreur_id = ?
";
$params = [$livreur_id];

if ($filtre_statut) {
    $sql .= " AND c.statut = ?";
    $params[] = $filtre_statut;
}

$sql .= " ORDER BY
    CASE c.statut
        WHEN 'en_livraison' THEN 1
        WHEN 'confirmee'    THEN 2
        WHEN 'livree'       THEN 3
        WHEN 'annulee'      THEN 4
    END,
    c.date_commande DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mes_livraisons = $stmt->fetchAll();

// Compteurs pour les filtres
$counts = [];
foreach (['confirmee', 'en_livraison', 'livree', 'annulee'] as $s) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id = ? AND statut = ?");
    $st->execute([$livreur_id, $s]);
    $counts[$s] = $st->fetchColumn();
}

include 'includes/header.php';
?>

<div class="content">
    <h2 class="section-heading" style="font-size:1.5rem; margin-bottom:1.75rem;">
     Toutes mes livraisons
        <span class="count-pill"><?= count($mes_livraisons) ?></span>
    </h2>

    <?php display_message(); ?>

    <!-- ─── Filtres ─── -->
    <div class="filtres-bar">
        <a href="livraisons.php" class="btn-filtre <?= !$filtre_statut ? 'active' : '' ?>">
             Toutes
        </a>
        <a href="livraisons.php?statut=confirmee" class="btn-filtre <?= $filtre_statut === 'confirmee' ? 'active' : '' ?>">
             À démarrer
            <?php if ($counts['confirmee'] > 0): ?>
                <span style="background:var(--blue);color:white;font-size:.65rem;padding:.1rem .45rem;border-radius:10px;font-weight:700;"><?= $counts['confirmee'] ?></span>
            <?php endif; ?>
        </a>
        <a href="livraisons.php?statut=en_livraison" class="btn-filtre <?= $filtre_statut === 'en_livraison' ? 'active' : '' ?>">
             En cours
            <?php if ($counts['en_livraison'] > 0): ?>
                <span style="background:var(--amber);color:var(--charcoal);font-size:.65rem;padding:.1rem .45rem;border-radius:10px;font-weight:700;"><?= $counts['en_livraison'] ?></span>
            <?php endif; ?>
        </a>
        <a href="livraisons.php?statut=livree" class="btn-filtre <?= $filtre_statut === 'livree' ? 'active' : '' ?>">
             Livrées
        </a>
        <a href="livraisons.php?statut=annulee" class="btn-filtre <?= $filtre_statut === 'annulee' ? 'active' : '' ?>">
             Annulées
        </a>
    </div>

    <!-- ─── Liste ─── -->
    <?php if (empty($mes_livraisons)): ?>
        <div class="empty-state">
            <div class="empty-icon"></div>
            <h3>Aucune livraison <?= $filtre_statut ? 'avec ce statut' : '' ?></h3>
            <p><?= $filtre_statut ? 'Essayez un autre filtre.' : 'Les livraisons assignées apparaîtront ici.' ?></p>
        </div>
    <?php else: ?>
        <?php foreach ($mes_livraisons as $c): ?>
        <div class="livraison-card <?php
            if ($c['statut'] === 'en_livraison') echo 'en-cours active';
            elseif ($c['statut'] === 'livree') echo 'terminee';
            elseif ($c['statut'] === 'annulee') echo 'annulee';
        ?>">

            <!-- Header -->
            <div class="card-header-row">
                <div class="commande-numero">
                    #<?= str_pad($c['id'], 5, '0', STR_PAD_LEFT) ?>
                    <small>Commandé le <?= date('d/m/Y à H:i', strtotime($c['date_commande'])) ?></small>
                </div>
                <span class="status-badge status-<?= $c['statut'] ?>"><?= get_status_label($c['statut']) ?></span>
            </div>

            <div class="card-grid">
                <!-- Client -->
                <div class="info-block">
                    <div class="block-title"> Client</div>
                    <div class="info-row">
                        <span class="info-label">Nom</span>
                        <span class="info-value"><?= htmlspecialchars($c['nom_client'] ?? $c['client_nom'] ?? '—') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"> Téléphone</span>
                        <span class="info-value">
                            <a href="tel:<?= htmlspecialchars($c['telephone']) ?>"><?= htmlspecialchars($c['telephone']) ?></a>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"> Adresse</span>
                        <span class="info-value"><?= htmlspecialchars($c['adresse_livraison']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Ville</span>
                        <span class="info-value">
                            <?= htmlspecialchars($c['ville']) ?>
                            <?= $c['quartier'] ? ' — ' . htmlspecialchars($c['quartier']) : '' ?>
                        </span>
                    </div>
                </div>

                <!-- Paiement + Dates -->
                <div style="display:flex;flex-direction:column;gap:1rem;">
                    <div class="montant-block">
                        <div class="montant-label">Montant à encaisser</div>
                        <div class="montant-value"><?= number_format($c['montant_total'], 0, ',', ' ') ?> FCFA</div>
                        <div class="mode-paiement"><?= get_mode_paiement_label($c['mode_paiement']) ?></div>
                        <?php if ($c['numero_paiement']): ?>
                            <div style="font-size:.8rem;opacity:.75;margin-top:.4rem;">N° <?= htmlspecialchars($c['numero_paiement']) ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if ($c['date_livraison']): ?>
                    <div class="info-block" style="text-align:center;">
                        <div class="block-title" style="justify-content:center;"> Livrée le</div>
                        <div style="font-weight:700;color:var(--success);font-size:.95rem;">
                            <?= date('d/m/Y à H:i', strtotime($c['date_livraison'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <?php if ($c['statut'] === 'confirmee'): ?>
                <div class="action-row">
                    <form method="POST" action="livraisons.php" style="flex:1;max-width:260px;">
                        <input type="hidden" name="action" value="commencer">
                        <input type="hidden" name="commande_id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-primary btn-full"
                                onclick="return confirm('Commencer cette livraison ?')">
                             Commencer la livraison
                        </button>
                    </form>
                    <a href="../confirmation.php?commande=<?= $c['id'] ?>" class="btn btn-secondary" target="_blank">📄 Détails</a>
                </div>

            <?php elseif ($c['statut'] === 'en_livraison'): ?>
                <div class="action-row">
                    <form method="POST" action="livraisons.php" style="flex:1;max-width:260px;">
                        <input type="hidden" name="action" value="livrer">
                        <input type="hidden" name="commande_id" value="<?= $c['id'] ?>">
                        <button type="submit" class="btn btn-success btn-full"
                                onclick="return confirm('Confirmer que cette commande a été livrée ?')">
                             Marquer comme livrée
                        </button>
                    </form>
                    <a href="../confirmation.php?commande=<?= $c['id'] ?>" class="btn btn-secondary" target="_blank">📄 Détails</a>
                </div>

            <?php elseif ($c['statut'] === 'livree'): ?>
                <div class="livraison-done">
                    <span class="done-icon"></span>
                    <span>Livraison terminée avec succès !</span>
                </div>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>