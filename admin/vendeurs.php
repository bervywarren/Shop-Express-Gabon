<?php
// =============================================
// marketplace/admin/vendeurs.php
// Gestion des demandes vendeurs — admin complet
// =============================================
require_once '../includes/config.php';
check_admin_access();

$vue = $_GET['vue'] ?? 'liste'; // liste | detail
$dem_id_vue = (int)($_GET['id'] ?? 0);

// ── ACTIONS POST ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Approuver ────────────────────────────────────────────────
    if ($action === 'approuver') {
        $dem_id = (int)($_POST['demande_id'] ?? 0);
        $stmt   = $pdo->prepare("SELECT * FROM demandes_vendeur WHERE id=? AND statut='en_attente'");
        $stmt->execute([$dem_id]);
        $dem    = $stmt->fetch();

        if ($dem) {
            $pdo->beginTransaction();
            try {
                // Promouvoir en vendeur
                $pdo->prepare("UPDATE utilisateurs SET role='vendeur' WHERE id=?")->execute([$dem['utilisateur_id']]);

                // Générer slug unique
                $slug = generer_slug($dem['nom_boutique']);
                $n    = 1;
                while (true) {
                    $chk = $pdo->prepare("SELECT id FROM boutiques WHERE slug=?");
                    $chk->execute([$slug]);
                    if (!$chk->fetch()) break;
                    $slug = generer_slug($dem['nom_boutique']).'-'.$n++;
                }

                // Créer la boutique avec toutes les infos du formulaire
                $pdo->prepare("
                    INSERT INTO boutiques
                        (vendeur_id, nom, slug, description, telephone, adresse, ville, logo, statut, date_validation, valide_par)
                    VALUES (?,?,?,?,?,?,?,'default_boutique.jpg','active',NOW(),?)
                ")->execute([
                    $dem['utilisateur_id'],
                    $dem['nom_boutique'],
                    $slug,
                    $dem['description'],
                    $dem['telephone'],
                    $dem['adresse_physique'] ?? null,
                    $dem['ville'],
                    get_user_id()
                ]);
                $boutique_id = $pdo->lastInsertId();

                // Si logo préliminaire → l'utiliser comme logo boutique
                if (!empty($dem['logo_preliminaire'])) {
                    $pdo->prepare("UPDATE boutiques SET logo=? WHERE id=?")->execute([$dem['logo_preliminaire'], $boutique_id]);
                }

                // Marquer demande approuvée
                $notes_approbation = trim($_POST['notes_approbation'] ?? '');
                $pdo->prepare("UPDATE demandes_vendeur SET statut='approuvee',notes_admin=?,traite_par=?,date_traitement=NOW() WHERE id=?")
                    ->execute([$notes_approbation ?: null, get_user_id(), $dem_id]);

                // Notifier le vendeur
                envoyer_notification($pdo, $dem['utilisateur_id'], 'boutique_approuvee',
                    '🎉 Votre boutique «'.$dem['nom_boutique'].'» est active !',
                    'Félicitations ! Votre demande a été approuvée. Connectez-vous pour ajouter vos produits.'.($notes_approbation ? ' Note : '.$notes_approbation : ''),
                    MP_URL.'/vendor/produits.php'
                );

                $pdo->commit();
                log_activity($pdo, 'Approbation boutique marketplace', 'boutiques', $boutique_id, $dem['nom_boutique']);
                set_flash_message("✔ Boutique «{$dem['nom_boutique']}» créée et vendeur activé !", "success");
            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash_message("Erreur : ".$e->getMessage(), "danger");
            }
        }
        redirect('vendeurs.php');
        exit;
    }

    // ── Rejeter ──────────────────────────────────────────────────
    if ($action === 'rejeter') {
        $dem_id = (int)($_POST['demande_id'] ?? 0);
        $motif  = trim($_POST['motif_rejet'] ?? '');
        $stmt   = $pdo->prepare("SELECT utilisateur_id, nom_boutique FROM demandes_vendeur WHERE id=?");
        $stmt->execute([$dem_id]);
        $dem    = $stmt->fetch();
        if ($dem) {
            if (!$motif) { set_flash_message("Motif de rejet requis.", "danger"); redirect('vendeurs.php?vue=detail&id='.$dem_id); exit; }
            $pdo->prepare("UPDATE demandes_vendeur SET statut='rejetee',notes_admin=?,traite_par=?,date_traitement=NOW() WHERE id=?")
                ->execute([$motif, get_user_id(), $dem_id]);
            envoyer_notification($pdo, $dem['utilisateur_id'], 'boutique_rejetee',
                '❌ Demande rejetée — «'.$dem['nom_boutique'].'»',
                'Votre demande a été rejetée. Motif : '.$motif,
                MP_URL.'/devenir-vendeur.php'
            );
            log_activity($pdo, 'Rejet demande boutique', 'demandes_vendeur', $dem_id);
            set_flash_message("Demande rejetée.", "success");
        }
        redirect('vendeurs.php');
        exit;
    }

    // ── Suspendre/activer boutique ────────────────────────────────
    if (in_array($action, ['suspendre','activer'])) {
        $bid    = (int)($_POST['boutique_id'] ?? 0);
        $statut = $action === 'suspendre' ? 'suspendue' : 'active';
        $pdo->prepare("UPDATE boutiques SET statut=? WHERE id=?")->execute([$statut, $bid]);
        set_flash_message("Boutique ".($statut==='active'?'réactivée':'suspendue').".", "success");
        redirect('vendeurs.php');
        exit;
    }

    // ── Modifier taux commission ──────────────────────────────────
    if ($action === 'update_commissions') {
        foreach ($_POST['taux'] ?? [] as $cat_id => $taux) {
            $taux = max(0, min(50, (float)$taux));
            $pdo->prepare("INSERT INTO commissions_categories (categorie_id,taux,modifie_par) VALUES (?,?,?) ON DUPLICATE KEY UPDATE taux=?,modifie_par=?")
                ->execute([$cat_id, $taux, get_user_id(), $taux, get_user_id()]);
        }
        log_activity($pdo, 'Mise à jour commissions', 'commissions_categories');
        set_flash_message("Taux de commission mis à jour.", "success");
        redirect('vendeurs.php');
        exit;
    }
}

// ── Données ───────────────────────────────────────────────────────
$flash = get_flash_message();

// ══ VUE DÉTAIL D'UNE DEMANDE ══════════════════════════════════════
if ($vue === 'detail' && $dem_id_vue) {
    $stmt = $pdo->prepare("
        SELECT d.*, u.nom AS user_nom, u.email AS user_email, u.telephone AS user_tel,
               u.date_creation AS user_inscription, c.nom AS cat_nom
        FROM demandes_vendeur d
        JOIN utilisateurs u ON u.id = d.utilisateur_id
        LEFT JOIN categories c ON c.id = d.categorie_principale
        WHERE d.id = ?
    ");
    $stmt->execute([$dem_id_vue]);
    $dem_detail = $stmt->fetch();

    if (!$dem_detail) { redirect('vendeurs.php'); exit; }

    $page_title = 'Demande #'.$dem_id_vue;
    include '../includes/header.php';
?>
<div class="mp-container" style="padding-top:1.5rem;max-width:960px;">

    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <a href="vendeurs.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.82rem;font-weight:600;text-decoration:none;transition:all .15s;"
           onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
           onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-arrow-left"></i> Retour à la liste
        </a>
        <span style="font-size:.78rem;color:var(--tx4);">
            <i class="fas fa-chevron-right" style="font-size:.6rem;"></i>
            Demande #<?= str_pad($dem_id_vue,4,'0',STR_PAD_LEFT) ?>
        </span>
        <?php if ($dem_detail['est_2eme_boutique']): ?>
        <span class="badge badge-warning" style="margin-left:.25rem;"><i class="fas fa-star"></i> 2ème boutique</span>
        <?php endif; ?>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>" style="margin-bottom:1.5rem;">
        <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($flash['content']) ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">

        <!-- Colonne gauche : infos détaillées -->
        <div style="display:flex;flex-direction:column;gap:1.25rem;">

            <!-- Identité vendeur -->
            <div class="mp-card">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-user"></i> Demandeur</div></div>
                <div class="mp-card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;">
                        <?php foreach ([
                            ['Nom complet',      $dem_detail['user_nom']],
                            ['Email',            $dem_detail['user_email']],
                            ['Téléphone compte', $dem_detail['user_tel']],
                            ['Inscrit le',       date('d/m/Y', strtotime($dem_detail['user_inscription']))],
                        ] as [$k,$v]): ?>
                        <div style="background:var(--bd-lt);border-radius:var(--radius-sm);padding:.6rem .875rem;">
                            <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx4);margin-bottom:.2rem;"><?= $k ?></div>
                            <div style="font-size:.85rem;font-weight:600;color:var(--tx1);"><?= htmlspecialchars($v ?: '—') ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Infos boutique -->
            <div class="mp-card">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-store"></i> Boutique demandée</div></div>
                <div class="mp-card-body">
                    <!-- Logo préliminaire si présent -->
                    <?php if ($dem_detail['logo_preliminaire']): ?>
                    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.25rem;padding-bottom:1.25rem;border-bottom:1px solid var(--bd);">
                        <img src="<?= UPLOAD_DIR . htmlspecialchars($dem_detail['logo_preliminaire']) ?>"
                             style="width:64px;height:64px;object-fit:cover;border-radius:var(--radius-sm);border:2px solid var(--bd);"
                             onerror="this.style.display='none'">
                        <div>
                            <div style="font-size:.75rem;color:var(--tx3);">Logo soumis</div>
                            <div style="font-size:.82rem;color:var(--tx2);">Sera utilisé comme logo de la boutique si approuvée</div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-bottom:1rem;">
                        <?php
                        $type_labels = ['en_ligne'=>'En ligne','physique'=>'Physique','les_deux'=>'En ligne + Physique'];
                        $infos_boutique = [
                            ['Nom boutique',       $dem_detail['nom_boutique']],
                            ['Ville',              $dem_detail['ville']],
                            ['Téléphone boutique', $dem_detail['telephone']],
                            ['Type activité',      $type_labels[$dem_detail['type_boutique'] ?? 'en_ligne'] ?? '—'],
                            ['Catégorie',          $dem_detail['cat_nom'] ?? '—'],
                            ['Nb produits estimés',$dem_detail['nb_produits_estim'] ?? '—'],
                        ];
                        foreach ($infos_boutique as [$k,$v]):
                        ?>
                        <div style="background:var(--bd-lt);border-radius:var(--radius-sm);padding:.6rem .875rem;">
                            <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx4);margin-bottom:.2rem;"><?= $k ?></div>
                            <div style="font-size:.85rem;font-weight:600;color:var(--tx1);"><?= htmlspecialchars($v ?: '—') ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($dem_detail['adresse_physique']): ?>
                    <div style="background:var(--bd-lt);border-radius:var(--radius-sm);padding:.6rem .875rem;margin-bottom:.6rem;">
                        <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx4);margin-bottom:.2rem;">Adresse physique</div>
                        <div style="font-size:.85rem;color:var(--tx1);"><?= htmlspecialchars($dem_detail['adresse_physique']) ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($dem_detail['description']): ?>
                    <div style="border:1px solid var(--bd);border-radius:var(--radius-sm);padding:.875rem;margin-top:.5rem;">
                        <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx4);margin-bottom:.35rem;">Description</div>
                        <div style="font-size:.85rem;color:var(--tx2);line-height:1.6;"><?= nl2br(htmlspecialchars($dem_detail['description'])) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Présence en ligne -->
            <?php if ($dem_detail['facebook'] || $dem_detail['instagram'] || $dem_detail['site_web'] || $dem_detail['whatsapp']): ?>
            <div class="mp-card">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-globe"></i> Présence en ligne</div></div>
                <div class="mp-card-body" style="display:flex;flex-direction:column;gap:.5rem;">
                    <?php foreach ([
                        ['fab fa-facebook','#1877f2','Facebook',  $dem_detail['facebook']],
                        ['fab fa-instagram','#e4405f','Instagram', $dem_detail['instagram']],
                        ['fab fa-whatsapp', '#25d366','WhatsApp',  $dem_detail['whatsapp']],
                        ['fas fa-globe',    '#2563eb','Site web',  $dem_detail['site_web']],
                    ] as [$ic,$col,$lbl,$val]): ?>
                    <?php if ($val): ?>
                    <div style="display:flex;align-items:center;gap:.75rem;padding:.5rem .75rem;background:var(--bd-lt);border-radius:var(--radius-sm);">
                        <i class="<?= $ic ?>" style="color:<?= $col ?>;width:18px;text-align:center;"></i>
                        <span style="font-size:.78rem;color:var(--tx3);"><?= $lbl ?></span>
                        <a href="<?= htmlspecialchars($val) ?>" target="_blank" style="font-size:.82rem;color:var(--elec,#2563eb);word-break:break-all;"><?= htmlspecialchars($val) ?></a>
                    </div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Expérience vente -->
            <?php if ($dem_detail['experience_vente']): ?>
            <div class="mp-card">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-briefcase"></i> Expérience commerciale</div></div>
                <div class="mp-card-body">
                    <p style="font-size:.875rem;color:var(--tx2);line-height:1.7;"><?= nl2br(htmlspecialchars($dem_detail['experience_vente'])) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Document identité -->
            <?php if ($dem_detail['document_identite']): ?>
            <div class="mp-card">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-id-card"></i> Pièce d'identité soumise</div></div>
                <div class="mp-card-body">
                    <?php
                    $ext_doc = strtolower(pathinfo($dem_detail['document_identite'], PATHINFO_EXTENSION));
                    if (in_array($ext_doc, ['jpg','jpeg','png','webp'])):
                    ?>
                    <img src="<?= UPLOAD_DIR . htmlspecialchars($dem_detail['document_identite']) ?>"
                         style="max-width:100%;border-radius:var(--radius);border:1px solid var(--bd);"
                         onerror="this.style.display='none'">
                    <?php else: ?>
                    <a href="<?= UPLOAD_DIR . htmlspecialchars($dem_detail['document_identite']) ?>" target="_blank" class="btn btn-secondary">
                        <i class="fas fa-file-pdf"></i> Voir le document PDF
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Motif 2ème boutique -->
            <?php if ($dem_detail['est_2eme_boutique'] && $dem_detail['motif_2eme_boutique']): ?>
            <div class="mp-card" style="border-color:var(--gold-border);">
                <div class="mp-card-hd" style="background:#fffbeb;">
                    <div class="mp-card-title" style="color:#92400e;"><i class="fas fa-star" style="color:var(--gold);"></i> Motif — 2ème boutique</div>
                    <span style="background:var(--amber-bg,#fef3c7);color:#92400e;font-size:.7rem;font-weight:700;padding:.2rem .6rem;border-radius:20px;">Examen Super Admin requis</span>
                </div>
                <div class="mp-card-body">
                    <p style="font-size:.875rem;color:var(--tx2);line-height:1.7;font-style:italic;">«<?= nl2br(htmlspecialchars($dem_detail['motif_2eme_boutique'])) ?>»</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Colonne droite : actions -->
        <div style="display:flex;flex-direction:column;gap:1.25rem;">

            <!-- Statut + Actions -->
            <div class="mp-card">
                <div class="mp-card-hd">
                    <div class="mp-card-title"><i class="fas fa-gavel"></i> Décision</div>
                    <?php
                    $badge_dem = match($dem_detail['statut']) {
                        'approuvee' => ['success','Approuvée'],
                        'rejetee'   => ['danger', 'Rejetée'],
                        default     => ['warning','En attente'],
                    };
                    ?>
                    <span class="badge badge-<?= $badge_dem[0] ?>"><?= $badge_dem[1] ?></span>
                </div>
                <div class="mp-card-body">
                    <div style="font-size:.78rem;color:var(--tx3);margin-bottom:1rem;">
                        Demande soumise le <?= date('d/m/Y à H:i', strtotime($dem_detail['date_demande'])) ?>
                    </div>

                    <?php if ($dem_detail['statut'] === 'en_attente'): ?>

                    <!-- Formulaire approbation -->
                    <form method="POST" onsubmit="return confirm('Approuver cette demande et créer la boutique ?')">
                        <input type="hidden" name="action" value="approuver">
                        <input type="hidden" name="demande_id" value="<?= $dem_detail['id'] ?>">
                        <div class="form-group">
                            <label class="form-label">Note pour le vendeur <small style="color:var(--tx4)">(optionnel)</small></label>
                            <textarea name="notes_approbation" class="form-control" rows="2" placeholder="Message de bienvenue, consignes particulières…"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-full" style="margin-bottom:.75rem;">
                            <i class="fas fa-check-circle"></i> Approuver — Créer la boutique
                        </button>
                    </form>

                    <hr style="border:none;border-top:1px solid var(--bd);margin:.75rem 0;">

                    <!-- Formulaire rejet -->
                    <form method="POST" onsubmit="return confirm('Rejeter cette demande ?')">
                        <input type="hidden" name="action" value="rejeter">
                        <input type="hidden" name="demande_id" value="<?= $dem_detail['id'] ?>">
                        <div class="form-group">
                            <label class="form-label" style="color:var(--red);">Motif du rejet *</label>
                            <textarea name="motif_rejet" required class="form-control" rows="3"
                                      placeholder="Expliquez la raison du rejet. Ce message sera transmis au demandeur."></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger btn-full">
                            <i class="fas fa-times-circle"></i> Rejeter la demande
                        </button>
                    </form>

                    <?php elseif ($dem_detail['statut'] === 'approuvee'): ?>
                    <div style="background:var(--green-bg);border:1px solid #a7f3d0;border-radius:var(--radius);padding:.875rem;font-size:.82rem;color:var(--green);">
                        <i class="fas fa-check-circle"></i>
                        Approuvée le <?= date('d/m/Y', strtotime($dem_detail['date_traitement'])) ?>
                        <?php if ($dem_detail['notes_admin']): ?>
                        <div style="margin-top:.4rem;color:#065f46;font-style:italic;"><?= htmlspecialchars($dem_detail['notes_admin']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div style="background:var(--red-bg);border:1px solid #fecaca;border-radius:var(--radius);padding:.875rem;font-size:.82rem;color:var(--red);">
                        <i class="fas fa-times-circle"></i>
                        Rejetée le <?= date('d/m/Y', strtotime($dem_detail['date_traitement'])) ?>
                        <?php if ($dem_detail['notes_admin']): ?>
                        <div style="margin-top:.4rem;color:#991b1b;font-style:italic;"><?= htmlspecialchars($dem_detail['notes_admin']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Checklist de vérification -->
            <?php if ($dem_detail['statut'] === 'en_attente'): ?>
            <div class="mp-card">
                <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-clipboard-list"></i> Checklist</div></div>
                <div class="mp-card-body" style="display:flex;flex-direction:column;gap:.5rem;">
                    <?php
                    $checks = [
                        [$dem_detail['nom_boutique'],            'Nom de boutique rempli'],
                        [$dem_detail['description'],             'Description fournie'],
                        [$dem_detail['telephone'],               'Téléphone boutique'],
                        [$dem_detail['document_identite'],       'Pièce d\'identité jointe'],
                        [$dem_detail['facebook'] || $dem_detail['instagram'] || $dem_detail['site_web'], 'Présence en ligne'],
                        [$dem_detail['conditions_ok'],           'Conditions acceptées'],
                        [!$dem_detail['est_2eme_boutique'] || $dem_detail['motif_2eme_boutique'], '2ème boutique : motif fourni'],
                    ];
                    foreach ($checks as [$ok, $lbl]):
                    ?>
                    <div style="display:flex;align-items:center;gap:.6rem;font-size:.8rem;">
                        <?php if ($ok): ?>
                        <i class="fas fa-check-circle" style="color:var(--green);flex-shrink:0;"></i>
                        <span style="color:var(--tx2);"><?= $lbl ?></span>
                        <?php else: ?>
                        <i class="fas fa-times-circle" style="color:var(--red);flex-shrink:0;"></i>
                        <span style="color:var(--tx3);text-decoration:line-through;"><?= $lbl ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; return; ?>
<?php } // fin vue detail ?>

<?php
// ══ VUE LISTE (par défaut) ════════════════════════════════════════
$demandes_attente = $pdo->query("
    SELECT d.*, u.nom AS user_nom, u.email AS user_email, c.nom AS cat_nom
    FROM demandes_vendeur d
    JOIN utilisateurs u ON d.utilisateur_id=u.id
    LEFT JOIN categories c ON d.categorie_principale=c.id
    WHERE d.statut='en_attente'
    ORDER BY d.est_2eme_boutique DESC, d.date_demande ASC
")->fetchAll();

$boutiques = $pdo->query("
    SELECT b.*, u.nom AS vendeur_nom, u.email,
           COUNT(p.id) AS nb_produits,
           SUM(CASE WHEN p.statut='en_revision' THEN 1 ELSE 0 END) AS nb_revision
    FROM boutiques b
    JOIN utilisateurs u ON b.vendeur_id=u.id
    LEFT JOIN produits_mp p ON p.boutique_id=b.id
    GROUP BY b.id ORDER BY b.statut='suspendue', b.date_creation DESC
")->fetchAll();

$commissions = $pdo->query("
    SELECT c.id, c.nom, IFNULL(cc.taux, 10.00) AS taux
    FROM categories c LEFT JOIN commissions_categories cc ON cc.categorie_id=c.id
    ORDER BY c.nom
")->fetchAll();

$kpi = [
    'vendeurs'   => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='vendeur'")->fetchColumn(),
    'boutiques'  => $pdo->query("SELECT COUNT(*) FROM boutiques WHERE statut='active'")->fetchColumn(),
    'demandes'   => count($demandes_attente),
    'ca_mp'      => $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes_mp WHERE statut='livree'")->fetchColumn(),
    'commissions'=> $pdo->query("SELECT IFNULL(SUM(montant_commission),0) FROM commandes_mp WHERE statut='livree'")->fetchColumn(),
];

$page_title = 'Gestion Vendeurs Marketplace';
include '../includes/header.php';
?>

<div class="mp-container" style="padding-top:1.5rem;">

    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <a href="<?= SHOP_URL ?>/admin/index.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.82rem;font-weight:600;text-decoration:none;transition:all .15s;"
           onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
           onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-arrow-left"></i> Retour Admin ShopExpress
        </a>
        <a href="<?= MP_BASE ?>index.php" target="_blank" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.82rem;font-weight:600;text-decoration:none;transition:all .15s;"
           onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
           onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-external-link-alt"></i> Voir la marketplace
        </a>
    </div>

    <h1 style="font-size:1.4rem;font-weight:800;margin-bottom:2rem;">
        <i class="fas fa-store-alt" style="color:var(--gold);"></i> Gestion des vendeurs
        <?php if ($kpi['demandes'] > 0): ?>
        <span style="background:var(--red);color:#fff;font-size:.7rem;font-weight:800;padding:.2rem .6rem;border-radius:20px;margin-left:.5rem;"><?= $kpi['demandes'] ?> en attente</span>
        <?php endif; ?>
    </h1>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>" style="margin-bottom:1.5rem;">
        <i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($flash['content']) ?>
    </div>
    <?php endif; ?>

    <!-- KPI -->
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:1rem;margin-bottom:2rem;">
        <?php foreach ([
            ['Vendeurs',          $kpi['vendeurs'],   'fa-users',      '--gold'],
            ['Boutiques actives', $kpi['boutiques'],  'fa-store',      '--green'],
            ['Demandes',          $kpi['demandes'],   'fa-clock',      '--red'],
            ['CA Marketplace',    number_format($kpi['ca_mp'],0,',',' ').' F','fa-coins','--blue'],
            ['Commissions',       number_format($kpi['commissions'],0,',',' ').' F','fa-percentage','--gold'],
        ] as [$lbl,$val,$ic,$col]): ?>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1rem;border-top:3px solid var(<?= $col ?>);">
            <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx4);margin-bottom:.4rem;display:flex;align-items:center;gap:.4rem;">
                <i class="fas <?= $ic ?>" style="color:var(<?= $col ?>);"></i> <?= $lbl ?>
            </div>
            <div style="font-family:'Montserrat',sans-serif;font-size:1.2rem;font-weight:800;color:var(--tx1);"><?= $val ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Demandes en attente -->
    <?php if (!empty($demandes_attente)): ?>
    <div class="mp-card" style="margin-bottom:2rem;border-top:3px solid var(--red);">
        <div class="mp-card-hd" style="background:#fef2f2;">
            <div class="mp-card-title" style="color:var(--red);"><i class="fas fa-clock"></i> Demandes en attente de validation (<?= count($demandes_attente) ?>)</div>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr style="background:var(--bd-lt);">
                    <?php foreach (['Demandeur','Boutique','Catégorie','Type','Date','Docs','Action'] as $th): ?>
                    <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;white-space:nowrap;"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php foreach ($demandes_attente as $d): ?>
                    <tr style="border-bottom:1px solid var(--bd-lt);">
                        <td style="padding:.8rem 1rem;">
                            <div style="font-weight:700;font-size:.85rem;color:var(--tx1);"><?= htmlspecialchars($d['user_nom']) ?></div>
                            <div style="font-size:.72rem;color:var(--tx3);"><?= htmlspecialchars($d['user_email']) ?></div>
                        </td>
                        <td style="padding:.8rem 1rem;">
                            <div style="font-weight:700;font-size:.85rem;color:var(--tx1);">
                                <?= htmlspecialchars(mb_substr($d['nom_boutique'],0,25)) ?>
                                <?php if ($d['est_2eme_boutique']): ?>
                                <span style="background:#fef3c7;color:#92400e;font-size:.62rem;font-weight:700;padding:.1rem .4rem;border-radius:4px;margin-left:.3rem;">2ème</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:.72rem;color:var(--tx3);"><?= htmlspecialchars($d['ville']) ?></div>
                        </td>
                        <td style="padding:.8rem 1rem;font-size:.78rem;color:var(--tx2);"><?= htmlspecialchars($d['cat_nom'] ?? '—') ?></td>
                        <td style="padding:.8rem 1rem;">
                            <span class="badge badge-<?= $d['type_boutique']==='en_ligne'?'info':($d['type_boutique']==='physique'?'warning':'success') ?>" style="font-size:.68rem;">
                                <?= ['en_ligne'=>'En ligne','physique'=>'Physique','les_deux'=>'Les deux'][$d['type_boutique'] ?? 'en_ligne'] ?>
                            </span>
                        </td>
                        <td style="padding:.8rem 1rem;font-size:.75rem;color:var(--tx3);white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($d['date_demande'])) ?></td>
                        <td style="padding:.8rem 1rem;text-align:center;">
                            <?php if ($d['document_identite']): ?>
                            <i class="fas fa-check-circle" style="color:var(--green);" title="Pièce d'identité soumise"></i>
                            <?php else: ?>
                            <i class="fas fa-times-circle" style="color:var(--tx4);" title="Pas de pièce d'identité"></i>
                            <?php endif; ?>
                        </td>
                        <td style="padding:.8rem 1rem;">
                            <a href="vendeurs.php?vue=detail&id=<?= $d['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> Examiner
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Boutiques actives -->
    <div class="mp-card" style="margin-bottom:2rem;">
        <div class="mp-card-hd">
            <div class="mp-card-title"><i class="fas fa-store"></i> Toutes les boutiques</div>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr style="background:var(--bd-lt);">
                    <?php foreach (['Boutique','Vendeur','Produits','Ventes','Solde','Statut','Actions'] as $th): ?>
                    <th style="padding:.65rem 1rem;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--tx3);text-align:left;"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php if (empty($boutiques)): ?>
                    <tr><td colspan="7" style="padding:2rem;text-align:center;color:var(--tx4);">Aucune boutique</td></tr>
                    <?php else: ?>
                    <?php foreach ($boutiques as $b): ?>
                    <tr style="border-bottom:1px solid var(--bd-lt);">
                        <td style="padding:.75rem 1rem;">
                            <div style="font-weight:700;font-size:.85rem;color:var(--tx1);"><?= htmlspecialchars($b['nom']) ?></div>
                            <div style="font-size:.7rem;color:var(--tx3);"><?= htmlspecialchars($b['ville']) ?></div>
                        </td>
                        <td style="padding:.75rem 1rem;">
                            <div style="font-size:.82rem;color:var(--tx1);"><?= htmlspecialchars($b['vendeur_nom']) ?></div>
                            <div style="font-size:.7rem;color:var(--tx3);"><?= htmlspecialchars($b['email']) ?></div>
                        </td>
                        <td style="padding:.75rem 1rem;text-align:center;">
                            <span style="font-weight:700;"><?= $b['nb_produits'] ?></span>
                            <?php if ($b['nb_revision'] > 0): ?>
                            <span class="badge badge-warning" style="font-size:.62rem;margin-left:.25rem;"><?= $b['nb_revision'] ?> à valider</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:.75rem 1rem;text-align:center;font-weight:600;"><?= $b['nb_ventes'] ?></td>
                        <td style="padding:.75rem 1rem;white-space:nowrap;font-weight:700;color:var(--green);font-size:.82rem;"><?= number_format($b['solde'],0,',',' ') ?> FCFA</td>
                        <td style="padding:.75rem 1rem;">
                            <?php if ($b['statut']==='active'): ?>
                            <span class="badge badge-success">Active</span>
                            <?php elseif ($b['statut']==='suspendue'): ?>
                            <span class="badge badge-danger">Suspendue</span>
                            <?php else: ?>
                            <span class="badge badge-warning">En attente</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:.75rem 1rem;">
                            <div style="display:inline-flex;gap:.3rem;">
                                <a href="<?= MP_BASE ?>boutique.php?slug=<?= urlencode($b['slug']) ?>" target="_blank" class="btn btn-secondary btn-sm" title="Voir la boutique">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Confirmer ?')">
                                    <input type="hidden" name="boutique_id" value="<?= $b['id'] ?>">
                                    <?php if ($b['statut']==='active'): ?>
                                    <input type="hidden" name="action" value="suspendre">
                                    <button type="submit" class="btn btn-secondary btn-sm" style="color:var(--red);" title="Suspendre"><i class="fas fa-ban"></i></button>
                                    <?php else: ?>
                                    <input type="hidden" name="action" value="activer">
                                    <button type="submit" class="btn btn-secondary btn-sm" style="color:var(--green);" title="Activer"><i class="fas fa-check"></i></button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Taux de commission -->
    <div class="mp-card">
        <div class="mp-card-hd">
            <div class="mp-card-title"><i class="fas fa-percentage"></i> Taux de commission par catégorie</div>
        </div>
        <div class="mp-card-body">
            <form method="POST">
                <input type="hidden" name="action" value="update_commissions">
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.75rem;margin-bottom:1.25rem;">
                    <?php foreach ($commissions as $cc): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:.6rem .875rem;background:var(--bd-lt);border-radius:var(--radius-sm);">
                        <label style="font-size:.82rem;font-weight:500;color:var(--tx2);"><?= htmlspecialchars($cc['nom']) ?></label>
                        <div style="display:flex;align-items:center;gap:.3rem;">
                            <input type="number" name="taux[<?= $cc['id'] ?>]" value="<?= $cc['taux'] ?>"
                                   min="0" max="50" step="0.5"
                                   style="width:58px;padding:.3rem .5rem;border:1px solid var(--bd);border-radius:var(--radius-sm);font-size:.82rem;font-family:'Inter',sans-serif;text-align:center;">
                            <span style="font-size:.8rem;font-weight:700;color:var(--gold);">%</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer les taux</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>