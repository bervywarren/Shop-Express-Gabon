<?php
// =============================================
// marketplace/devenir-vendeur.php
// Formulaire complet d'ouverture de boutique
// =============================================
require_once 'includes/config.php';
$page_title = 'Ouvrir une boutique';

// ── Migration automatique des colonnes ───────────────────────────
try {
    $cols_existants = array_column($pdo->query("SHOW COLUMNS FROM demandes_vendeur")->fetchAll(), 'Field');
    $cols_a_ajouter = [
        'type_boutique'       => "ENUM('en_ligne','physique','les_deux') DEFAULT 'en_ligne'",
        'adresse_physique'    => "VARCHAR(255) DEFAULT NULL",
        'site_web'            => "VARCHAR(255) DEFAULT NULL",
        'facebook'            => "VARCHAR(255) DEFAULT NULL",
        'instagram'           => "VARCHAR(255) DEFAULT NULL",
        'whatsapp'            => "VARCHAR(30) DEFAULT NULL",
        'nb_produits_estim'   => "INT DEFAULT NULL",
        'document_identite'   => "VARCHAR(255) DEFAULT NULL",
        'logo_preliminaire'   => "VARCHAR(255) DEFAULT NULL",
        'experience_vente'    => "TEXT DEFAULT NULL",
        'conditions_ok'       => "TINYINT(1) DEFAULT 0",
        'est_2eme_boutique'   => "TINYINT(1) DEFAULT 0",
        'motif_2eme_boutique' => "TEXT DEFAULT NULL",
    ];
    foreach ($cols_a_ajouter as $col => $def) {
        if (!in_array($col, $cols_existants)) {
            $pdo->exec("ALTER TABLE demandes_vendeur ADD COLUMN $col $def");
        }
    }
} catch (Exception $e) {}

// ── Redirections selon état ──────────────────────────────────────
$boutique_active = null;
if (is_vendeur()) {
    $boutique_active = get_boutique_by_vendeur($pdo, get_user_id());
}

// Vérifier statut demandes existantes
$dem_existante = null;
if (is_logged_in()) {
    $stmt = $pdo->prepare("SELECT * FROM demandes_vendeur WHERE utilisateur_id=? ORDER BY date_demande DESC LIMIT 1");
    $stmt->execute([get_user_id()]);
    $dem_existante = $stmt->fetch();
}

$message     = '';
$etape_courante = (int)($_GET['etape'] ?? 1);

// ── Traitement POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sous_action = $_POST['sous_action'] ?? '';

    // ── Étape 1 : Créer compte ────────────────────────────────
    if ($sous_action === 'creer_compte') {
        $nom  = trim($_POST['nom']   ?? '');
        $mail = trim($_POST['email'] ?? '');
        $tel  = trim($_POST['telephone'] ?? '');
        $mdp  = $_POST['mot_de_passe']   ?? '';
        $mdp2 = $_POST['mot_de_passe2']  ?? '';

        if (!$nom || !filter_var($mail, FILTER_VALIDATE_EMAIL) || !$tel || strlen($mdp) < 6) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Tous les champs sont requis. Mot de passe min. 6 caractères.</div>';
        } elseif ($mdp !== $mdp2) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Les mots de passe ne correspondent pas.</div>';
        } else {
            $chk = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=?");
            $chk->execute([$mail]);
            if ($chk->fetch()) {
                $message = '<div class="alert alert-warning"><i class="fas fa-info-circle"></i> Cet email existe déjà. <a href="'.MP_BASE.'login.php?redirect=devenir-vendeur.php" style="color:var(--gold);font-weight:700;">Connectez-vous</a>.</div>';
            } else {
                $pdo->prepare("INSERT INTO utilisateurs (nom,email,telephone,mot_de_passe,role) VALUES (?,?,?,?,?)")
                    ->execute([$nom, $mail, $tel, hash_password($mdp), 'client']);
                $new_id = $pdo->lastInsertId();
                $_SESSION['user'] = ['id'=>$new_id,'nom'=>$nom,'email'=>$mail,'telephone'=>$tel,'role'=>'client'];
                redirect(MP_BASE.'devenir-vendeur.php?etape=2');
                exit;
            }
        }
    }

    // ── Étape 2 : Infos boutique ──────────────────────────────
    if ($sous_action === 'infos_boutique' && is_logged_in()) {
        $_SESSION['dv_step2'] = $_POST;
        redirect(MP_BASE.'devenir-vendeur.php?etape=3');
        exit;
    }

    // ── Étape 3 : Documents + soumission finale ───────────────
    if ($sous_action === 'soumettre_demande' && is_logged_in()) {
        $s2 = $_SESSION['dv_step2'] ?? [];

        $nom_boutique       = trim($s2['nom_boutique']   ?? '');
        $description        = trim($s2['description']    ?? '');
        $telephone          = trim($s2['telephone']      ?? '');
        $ville              = trim($s2['ville']          ?? 'Libreville');
        $categorie          = (int)($s2['categorie_principale'] ?? 0) ?: null;
        $type_boutique      = $s2['type_boutique']       ?? 'en_ligne';
        $adresse_physique   = trim($s2['adresse_physique'] ?? '');
        $site_web           = trim($s2['site_web']       ?? '');
        $facebook           = trim($s2['facebook']       ?? '');
        $instagram          = trim($s2['instagram']      ?? '');
        $whatsapp           = trim($s2['whatsapp']       ?? '');
        $nb_produits        = (int)($s2['nb_produits_estim'] ?? 0) ?: null;
        $experience         = trim($s2['experience_vente'] ?? '');
        $est_2eme           = (int)($s2['est_2eme_boutique'] ?? 0);
        $motif_2eme         = trim($s2['motif_2eme_boutique'] ?? '');
        $conditions_ok      = (int)($_POST['conditions_ok'] ?? 0);

        // Validations
        if (!$nom_boutique || !$telephone) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Informations incomplètes. <a href="'.MP_BASE.'devenir-vendeur.php?etape=2">Retour à l\'étape 2</a></div>';
            $etape_courante = 3;
        } elseif (!$conditions_ok) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Vous devez accepter les conditions d\'utilisation.</div>';
            $etape_courante = 3;
        } elseif ($est_2eme && strlen($motif_2eme) < 30) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Motif 2ème boutique : minimum 30 caractères requis.</div>';
            $etape_courante = 3;
        } else {
            // Upload document identité
            $doc_identite = null;
            if (!empty($_FILES['document_identite']['name']) && $_FILES['document_identite']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['document_identite']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','pdf','webp'])) {
                    if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
                    $doc_identite = 'doc_id_'.get_user_id().'_'.uniqid().'.'.$ext;
                    if (!move_uploaded_file($_FILES['document_identite']['tmp_name'], UPLOAD_PATH.$doc_identite)) {
                        $doc_identite = null;
                    }
                }
            }

            // Upload logo préliminaire
            $logo_prelim = null;
            if (!empty($_FILES['logo_preliminaire']['name']) && $_FILES['logo_preliminaire']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['logo_preliminaire']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
                    if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
                    $logo_prelim = 'logo_prelim_'.get_user_id().'_'.uniqid().'.'.$ext;
                    if (!move_uploaded_file($_FILES['logo_preliminaire']['tmp_name'], UPLOAD_PATH.$logo_prelim)) {
                        $logo_prelim = null;
                    }
                }
            }

            // Vérifier doublon demande en attente
            $chk = $pdo->prepare("SELECT id FROM demandes_vendeur WHERE utilisateur_id=? AND statut='en_attente'");
            $chk->execute([get_user_id()]);
            if ($chk->fetch()) {
                $message = '<div class="alert alert-warning"><i class="fas fa-clock"></i> Une demande est déjà en cours. Attendez sa validation.</div>';
                $etape_courante = 3;
            } else {
                $pdo->prepare("
                    INSERT INTO demandes_vendeur
                        (utilisateur_id, nom_boutique, description, telephone, ville,
                         categorie_principale, type_boutique, adresse_physique, site_web,
                         facebook, instagram, whatsapp, nb_produits_estim,
                         document_identite, logo_preliminaire, experience_vente,
                         conditions_ok, est_2eme_boutique, motif_2eme_boutique)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ")->execute([
                    get_user_id(), $nom_boutique, $description, $telephone, $ville,
                    $categorie, $type_boutique, $adresse_physique ?: null, $site_web ?: null,
                    $facebook ?: null, $instagram ?: null, $whatsapp ?: null, $nb_produits,
                    $doc_identite, $logo_prelim, $experience ?: null,
                    1, $est_2eme, $est_2eme ? $motif_2eme : null
                ]);
                $dem_id = $pdo->lastInsertId();

                // Notifier admins + super admin
                $admins = $pdo->query("SELECT id FROM utilisateurs WHERE role IN ('admin','super_admin')")->fetchAll();
                $titre = $est_2eme ? ' Demande 2ème boutique — examen requis' : ' Nouvelle demande de boutique';
                $msg   = htmlspecialchars($_SESSION['user']['nom']).' souhaite ouvrir «'.$nom_boutique.'»'.($est_2eme?' (2ème boutique — motif fourni)':'');
                foreach ($admins as $adm) {
                    envoyer_notification($pdo, $adm['id'], 'demande_vendeur', $titre, $msg, MP_URL.'/admin/vendeurs.php?vue=detail&id='.$dem_id);
                }

                unset($_SESSION['dv_step2']);
                log_activity($pdo, 'Soumission demande boutique', 'demandes_vendeur', $dem_id, $nom_boutique);
                set_flash_message("✔ Demande envoyée avec succès ! Notre équipe l'examine sous 24-48h. Vous serez notifié par email.", "success");
                redirect(MP_BASE.'devenir-vendeur.php?soumis=1');
                exit;
            }
        }
    }
}

$categories = $pdo->query("SELECT id,nom FROM categories ORDER BY nom")->fetchAll();
$step2_data  = $_SESSION['dv_step2'] ?? [];

// Récupérer commissions pour affichage
try {
    $commissions = $pdo->query("
        SELECT c.nom, IFNULL(cc.taux, 10.00) AS taux
        FROM categories c LEFT JOIN commissions_categories cc ON cc.categorie_id=c.id
        ORDER BY cc.taux ASC, c.nom
    ")->fetchAll();
} catch (Exception $e) { $commissions = []; }

include 'includes/header.php';
?>

<style>
/* ── Steps indicator ─────────────────────────────────────────── */
.steps-bar {
    display: flex;
    align-items: center;
    gap: 0;
    margin-bottom: 2.5rem;
    background: var(--white);
    border: 1px solid var(--bd);
    border-radius: var(--radius-xl);
    padding: 1.25rem 2rem;
    overflow-x: auto;
}
.step-item {
    display: flex;
    align-items: center;
    gap: .6rem;
    flex-shrink: 0;
}
.step-num {
    width: 34px; height: 34px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Montserrat', sans-serif;
    font-weight: 800; font-size: .85rem;
    flex-shrink: 0;
    transition: all .2s;
}
.step-num.done     { background: var(--green);      color: #fff; }
.step-num.active   { background: var(--gold);        color: #fff; box-shadow: 0 0 0 4px rgba(217,119,6,.2); }
.step-num.pending  { background: var(--bd);          color: var(--tx4); }
.step-label        { font-size: .82rem; font-weight: 600; }
.step-label.done   { color: var(--green); }
.step-label.active { color: var(--gold); }
.step-label.pending{ color: var(--tx4); }
.step-sep {
    flex: 1; height: 2px;
    background: var(--bd);
    margin: 0 .75rem;
    min-width: 30px;
    position: relative;
}
.step-sep.done { background: var(--green); }
.step-sep.active { background: linear-gradient(90deg, var(--green), var(--bd)); }

/* ── Form card ─────────────────────────────────────────────── */
.form-section {
    background: var(--white);
    border: 1px solid var(--bd);
    border-radius: var(--radius-xl);
    overflow: hidden;
    margin-bottom: 1.5rem;
}
.form-section-hd {
    display: flex; align-items: center; gap: .75rem;
    padding: 1rem 1.5rem;
    background: var(--bd-lt);
    border-bottom: 1px solid var(--bd);
}
.form-section-hd i  { color: var(--gold); font-size: 1rem; }
.form-section-hd h3 { font-size: .9rem; font-weight: 700; color: var(--tx1); margin: 0; }
.form-section-body  { padding: 1.5rem; }

/* ── Boutons navigation étapes ─────────────────────────────── */
.step-nav {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid var(--bd);
    flex-wrap: wrap;
    gap: .75rem;
}
.btn-step-prev {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .6rem 1.25rem;
    border: 1px solid var(--bd);
    border-radius: var(--radius-sm);
    background: var(--white);
    color: var(--tx2);
    font-size: .875rem; font-weight: 600;
    cursor: pointer; text-decoration: none;
    font-family: 'Inter', sans-serif;
    transition: all .15s;
}
.btn-step-prev:hover { border-color: var(--gold); color: var(--gold); }
.btn-step-next {
    display: inline-flex; align-items: center; gap: .4rem;
    padding: .6rem 1.5rem;
    border: none;
    border-radius: var(--radius-sm);
    background: var(--gold);
    color: #fff;
    font-size: .875rem; font-weight: 700;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: all .15s;
    box-shadow: 0 2px 8px rgba(217,119,6,.3);
}
.btn-step-next:hover { background: #b45309; }

/* ── Type boutique selector ──────────────────────────────── */
.type-selector { display: grid; grid-template-columns: repeat(3,1fr); gap: .75rem; }
.type-option   { display: none; }
.type-label {
    display: flex; flex-direction: column; align-items: center;
    gap: .5rem; padding: 1rem .75rem;
    border: 2px solid var(--bd);
    border-radius: var(--radius-lg);
    cursor: pointer;
    transition: all .15s;
    text-align: center;
}
.type-label:hover { border-color: var(--gold-border); background: var(--gold-bg); }
.type-option:checked + .type-label { border-color: var(--gold); background: var(--gold-bg); }
.type-label i   { font-size: 1.5rem; color: var(--gold); }
.type-label span{ font-size: .8rem; font-weight: 700; color: var(--tx1); }
.type-label small{ font-size: .68rem; color: var(--tx3); }
</style>

<div class="mp-container" style="max-width:820px;padding-top:1.25rem;padding-bottom:3rem;">

    <!-- Bouton retour -->
    <a href="<?= MP_BASE ?>index.php" style="display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;color:var(--tx3);text-decoration:none;padding:.4rem .75rem;border-radius:var(--radius-sm);border:1px solid var(--bd);background:var(--white);transition:all .15s;margin-bottom:1.5rem;"
       onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
       onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx3)'">
        <i class="fas fa-arrow-left"></i> Retour à l'accueil
    </a>

    <?php if (isset($_GET['soumis'])): ?>
    <!-- ── Page succès ─────────────────────────────────────────── -->
    <div style="text-align:center;padding:3rem 1rem;">
        <div style="width:90px;height:90px;background:var(--green-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.5rem;margin:0 auto 1.5rem;">✔</div>
        <h1 style="font-size:1.75rem;font-weight:900;margin-bottom:.75rem;">Demande envoyée !</h1>
        <p style="color:var(--tx3);font-size:1rem;max-width:480px;margin:0 auto 2rem;line-height:1.7;">
            Votre dossier a bien été reçu. Notre équipe l'examine sous <strong>24 à 48 heures</strong>.
            Vous recevrez une notification dès qu'une décision sera prise.
        </p>
        <div style="background:var(--bd-lt);border-radius:var(--radius-lg);padding:1.25rem;max-width:420px;margin:0 auto 2rem;text-align:left;">
            <div style="font-weight:700;font-size:.875rem;color:var(--tx1);margin-bottom:.75rem;"><i class="fas fa-list-check" style="color:var(--gold);"></i> Prochaines étapes</div>
            <?php foreach ([
                ['Examen de votre dossier', 'Notre équipe vérifie vos informations', '1-2 jours'],
                ['Notification par email', 'Vous recevrez un email de décision', 'Dès validation'],
                ['Accès à votre espace', 'Connexion et ajout de vos produits', 'Après validation'],
            ] as $i => [$titre,$desc,$delai]): ?>
            <div style="display:flex;align-items:flex-start;gap:.75rem;padding:.6rem 0;<?= $i>0?'border-top:1px solid var(--bd);':'' ?>">
                <div style="width:26px;height:26px;border-radius:50%;background:var(--gold);color:#fff;display:flex;align-items:center;justify-content:center;font-family:'Montserrat',sans-serif;font-weight:800;font-size:.75rem;flex-shrink:0;"><?= $i+1 ?></div>
                <div>
                    <div style="font-weight:600;font-size:.82rem;color:var(--tx1);"><?= $titre ?></div>
                    <div style="font-size:.72rem;color:var(--tx3);"><?= $desc ?> · <em><?= $delai ?></em></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;">
            <a href="<?= MP_BASE ?>index.php" class="btn btn-secondary"><i class="fas fa-home"></i> Accueil</a>
            <a href="<?= MP_BASE ?>profil.php" class="btn btn-primary"><i class="fas fa-user"></i> Mon profil</a>
        </div>
    </div>
    <?php return; ?>
    <?php endif; ?>

    <!-- En-tête -->
    <div style="text-align:center;margin-bottom:2rem;">
        <div style="font-size:2.75rem;margin-bottom:.5rem;"><?= $boutique_active ? '🏪+' : '🏪' ?></div>
        <h1 style="font-size:1.6rem;font-weight:900;margin-bottom:.35rem;">
            <?= $boutique_active ? 'Ouvrir une 2ème boutique' : 'Créer votre boutique' ?>
        </h1>
        <p style="color:var(--tx3);font-size:.9rem;">
            <?= $boutique_active
                ? 'Vous gérez déjà «'.htmlspecialchars($boutique_active['nom']).'». Soumettez votre dossier pour une 2ème boutique.'
                : 'Rejoignez GabonMarket — commission à partir de 6% · Validation sous 24-48h' ?>
        </p>
    </div>

    <?= $message ?>

    <!-- ── Indicator d'étapes ─────────────────────────────────── -->
    <?php
    $steps = [
        ['Compte',    'fa-user'],
        ['Boutique',  'fa-store'],
        ['Documents', 'fa-file-alt'],
    ];
    ?>
    <div class="steps-bar">
        <?php foreach ($steps as $i => [$slbl, $sico]): ?>
        <?php
            $num    = $i + 1;
            $state  = $num < $etape_courante ? 'done' : ($num === $etape_courante ? 'active' : 'pending');
            $is_last = $i === count($steps) - 1;
        ?>
        <div class="step-item">
            <div class="step-num <?= $state ?>">
                <?= $state==='done' ? '<i class="fas fa-check" style="font-size:.65rem;"></i>' : $num ?>
            </div>
            <div>
                <div class="step-label <?= $state ?>"><?= $slbl ?></div>
            </div>
        </div>
        <?php if (!$is_last): ?>
        <div class="step-sep <?= $num < $etape_courante ? 'done' : ($num === $etape_courante ? 'active' : '') ?>"></div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- ══════════════ ÉTAPE 1 : Compte ══════════════ -->
    <?php if ($etape_courante === 1 && !is_logged_in()): ?>
    <div class="form-section">
        <div class="form-section-hd">
            <i class="fas fa-user"></i>
            <h3>Créer votre compte vendeur</h3>
        </div>
        <div class="form-section-body">
            <p style="font-size:.875rem;color:var(--tx3);margin-bottom:1.5rem;">
                Vous avez déjà un compte ?
                <a href="<?= MP_BASE ?>login.php?redirect=devenir-vendeur.php" style="color:var(--gold);font-weight:700;">Connectez-vous ici <i class="fas fa-arrow-right" style="font-size:.7rem;"></i></a>
            </p>
            <form method="POST">
                <input type="hidden" name="sous_action" value="creer_compte">
                <div class="form-group">
                    <label class="form-label">Nom complet *</label>
                    <input type="text" name="nom" required class="form-control" placeholder="Prénom et Nom">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem;">
                    <div class="form-group">
                        <label class="form-label">Adresse email *</label>
                        <input type="email" name="email" required class="form-control" placeholder="email@exemple.ga">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone *</label>
                        <input type="tel" name="telephone" required class="form-control" placeholder="+241 07 00 00 00">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mot de passe * <small style="color:var(--tx4)">(min. 6 car.)</small></label>
                        <input type="password" name="mot_de_passe" required class="form-control" placeholder="••••••••" minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirmer le mot de passe *</label>
                        <input type="password" name="mot_de_passe2" required class="form-control" placeholder="••••••••">
                    </div>
                </div>
                <div class="step-nav">
                    <a href="<?= MP_BASE ?>index.php" class="btn-step-prev"><i class="fas fa-arrow-left"></i> Annuler</a>
                    <button type="submit" class="btn-step-next">Étape suivante <i class="fas fa-arrow-right"></i></button>
                </div>
            </form>
        </div>
    </div>

    <?php elseif ($etape_courante === 1 && is_logged_in()): ?>
    <?php redirect(MP_BASE.'devenir-vendeur.php?etape=2'); exit; ?>

    <!-- ══════════════ ÉTAPE 2 : Infos boutique ══════════════ -->
    <?php elseif ($etape_courante === 2): ?>
    <form method="POST">
        <input type="hidden" name="sous_action" value="infos_boutique">
        <?php if ($boutique_active): ?>
        <input type="hidden" name="est_2eme_boutique" value="1">
        <?php else: ?>
        <input type="hidden" name="est_2eme_boutique" value="0">
        <?php endif; ?>

        <!-- Infos de base -->
        <div class="form-section">
            <div class="form-section-hd"><i class="fas fa-store"></i><h3>Informations de votre boutique</h3></div>
            <div class="form-section-body">
                <div class="form-group">
                    <label class="form-label">Nom de la boutique * <small style="color:var(--tx4)">(visible par tous les clients)</small></label>
                    <input type="text" name="nom_boutique" required class="form-control"
                           placeholder="Ex: Kali Beauty, Fashion Libreville, Tech Gabon…"
                           value="<?= htmlspecialchars($step2_data['nom_boutique'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Description de votre boutique *</label>
                    <textarea name="description" required class="form-control" rows="3"
                              placeholder="Décrivez vos produits, votre spécialité, ce qui vous différencie…"><?= htmlspecialchars($step2_data['description'] ?? '') ?></textarea>
                    <div style="font-size:.72rem;color:var(--tx4);margin-top:.25rem;">Min. 50 caractères recommandés</div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem;">
                    <div class="form-group">
                        <label class="form-label">Téléphone boutique *</label>
                        <input type="tel" name="telephone" required class="form-control"
                               placeholder="+241 07 00 00 00"
                               value="<?= htmlspecialchars($step2_data['telephone'] ?? $_SESSION['user']['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ville *</label>
                        <select name="ville" class="form-control">
                            <?php foreach (['Libreville','Port-Gentil','Franceville','Oyem','Mouila','Lambaréné','Moanda','Tchibanga'] as $v): ?>
                            <option value="<?= $v ?>" <?= ($step2_data['ville'] ?? 'Libreville')===$v?'selected':'' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Catégorie principale</label>
                        <select name="categorie_principale" class="form-control">
                            <option value="">— Choisir une catégorie —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($step2_data['categorie_principale'] ?? '')==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Type de boutique -->
        <div class="form-section">
            <div class="form-section-hd"><i class="fas fa-tag"></i><h3>Type de votre activité</h3></div>
            <div class="form-section-body">
                <div class="type-selector">
                    <?php foreach ([
                        ['en_ligne', 'fa-globe', 'Boutique en ligne', 'Vente uniquement via GabonMarket'],
                        ['physique', 'fa-map-marker-alt', 'Boutique physique', 'Vous avez un local commercial'],
                        ['les_deux', 'fa-store', 'Les deux', 'En ligne + local physique'],
                    ] as [$val, $ic, $lbl, $desc]): ?>
                    <div>
                        <input type="radio" name="type_boutique" value="<?= $val ?>" id="type_<?= $val ?>" class="type-option"
                               <?= ($step2_data['type_boutique'] ?? 'en_ligne')===$val?'checked':'' ?>
                               onchange="document.getElementById('adresse_physique_row').style.display=(['physique','les_deux'].includes(this.value)?'block':'none')">
                        <label for="type_<?= $val ?>" class="type-label">
                            <i class="fas <?= $ic ?>"></i>
                            <span><?= $lbl ?></span>
                            <small><?= $desc ?></small>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div id="adresse_physique_row" style="margin-top:1rem;display:<?= in_array($step2_data['type_boutique'] ?? '', ['physique','les_deux'])?'block':'none'; ?>;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Adresse du local</label>
                        <input type="text" name="adresse_physique" class="form-control"
                               placeholder="Numéro, rue, quartier…"
                               value="<?= htmlspecialchars($step2_data['adresse_physique'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Présence en ligne + estimation -->
        <div class="form-section">
            <div class="form-section-hd"><i class="fas fa-globe"></i><h3>Présence en ligne & informations commerciales</h3></div>
            <div class="form-section-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem;">
                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-facebook" style="color:#1877f2;"></i> Page Facebook</label>
                        <input type="url" name="facebook" class="form-control"
                               placeholder="https://facebook.com/maboutique"
                               value="<?= htmlspecialchars($step2_data['facebook'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-instagram" style="color:#e4405f;"></i> Compte Instagram</label>
                        <input type="text" name="instagram" class="form-control"
                               placeholder="@maboutique"
                               value="<?= htmlspecialchars($step2_data['instagram'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-whatsapp" style="color:#25d366;"></i> WhatsApp Business</label>
                        <input type="tel" name="whatsapp" class="form-control"
                               placeholder="+241 07 00 00 00"
                               value="<?= htmlspecialchars($step2_data['whatsapp'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-globe" style="color:var(--elec);"></i> Site web existant</label>
                        <input type="url" name="site_web" class="form-control"
                               placeholder="https://monsite.com (optionnel)"
                               value="<?= htmlspecialchars($step2_data['site_web'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Nombre de produits estimés à mettre en vente</label>
                        <select name="nb_produits_estim" class="form-control">
                            <option value="">— Choisir —</option>
                            <?php foreach (['1-10'=>'1 à 10','11-50'=>'11 à 50','51-100'=>'51 à 100','100+'=>'Plus de 100'] as $v=>$l): ?>
                            <option value="<?= $v ?>" <?= ($step2_data['nb_produits_estim'] ?? '')===$v?'selected':'' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Votre expérience dans la vente <small style="color:var(--tx4)">(optionnel)</small></label>
                    <textarea name="experience_vente" class="form-control" rows="2"
                              placeholder="Décrivez brièvement votre expérience : années, secteurs, plateformes précédentes…"><?= htmlspecialchars($step2_data['experience_vente'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Motif 2ème boutique si applicable -->
        <?php if ($boutique_active): ?>
        <div class="form-section" style="border-color:var(--gold-border);">
            <div class="form-section-hd" style="background:#fffbeb;border-bottom-color:var(--gold-border);">
                <i class="fas fa-star"></i><h3 style="color:#92400e;">Motif de la 2ème boutique — Obligatoire</h3>
            </div>
            <div class="form-section-body">
                <div style="background:rgba(217,119,6,.06);border-radius:var(--radius);padding:.875rem 1rem;margin-bottom:1rem;font-size:.82rem;color:#92400e;">
                    <i class="fas fa-exclamation-triangle" style="margin-right:.4rem;"></i>
                    Cette demande sera soumise au <strong>Super Administrateur</strong> pour validation.
                    Expliquez clairement pourquoi vous avez besoin d'une 2ème boutique.
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Raison de la demande * <small style="color:var(--tx4)">(min. 30 caractères)</small></label>
                    <textarea name="motif_2eme_boutique" required class="form-control" rows="4"
                              id="motifField" oninput="updateCount(this)"
                              placeholder="Ex: Ma 1ère boutique vend des parfums, je souhaite en ouvrir une 2ème spécialisée dans les vêtements pour toucher un public différent…"><?= htmlspecialchars($step2_data['motif_2eme_boutique'] ?? '') ?></textarea>
                    <div style="display:flex;justify-content:space-between;margin-top:.25rem;">
                        <span style="font-size:.72rem;color:var(--tx3);">Soyez précis et détaillé.</span>
                        <span id="charCount" style="font-size:.72rem;font-weight:600;color:var(--red);">0 / min. 30</span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="step-nav">
            <a href="<?= MP_BASE ?>devenir-vendeur.php?etape=<?= is_logged_in()?1:1 ?>" class="btn-step-prev"><i class="fas fa-arrow-left"></i> Étape précédente</a>
            <button type="submit" class="btn-step-next">Étape suivante <i class="fas fa-arrow-right"></i></button>
        </div>
    </form>

    <!-- ══════════════ ÉTAPE 3 : Documents ══════════════ -->
    <?php elseif ($etape_courante === 3): ?>
    <?php if (empty($step2_data)): ?>
    <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Session expirée. <a href="<?= MP_BASE ?>devenir-vendeur.php?etape=2" style="color:var(--gold);font-weight:700;">Retour à l'étape 2</a></div>
    <?php else: ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="sous_action" value="soumettre_demande">

        <!-- Récap étape 2 -->
        <div class="form-section">
            <div class="form-section-hd"><i class="fas fa-clipboard-check"></i><h3>Récapitulatif de votre boutique</h3></div>
            <div class="form-section-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;">
                    <?php foreach ([
                        ['Nom boutique',   $step2_data['nom_boutique'] ?? '—'],
                        ['Ville',          $step2_data['ville'] ?? '—'],
                        ['Téléphone',      $step2_data['telephone'] ?? '—'],
                        ['Type activité',  ['en_ligne'=>'En ligne','physique'=>'Physique','les_deux'=>'Les deux'][$step2_data['type_boutique'] ?? ''] ?? '—'],
                    ] as [$k,$v]): ?>
                    <div style="background:var(--bd-lt);border-radius:var(--radius-sm);padding:.6rem .875rem;display:flex;justify-content:space-between;gap:.5rem;">
                        <span style="font-size:.78rem;color:var(--tx3);"><?= $k ?></span>
                        <strong style="font-size:.78rem;color:var(--tx1);text-align:right;"><?= htmlspecialchars($v) ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
                <a href="<?= MP_BASE ?>devenir-vendeur.php?etape=2" style="font-size:.78rem;color:var(--gold);text-decoration:none;display:inline-flex;align-items:center;gap:.3rem;margin-top:.75rem;font-weight:600;">
                    <i class="fas fa-pen"></i> Modifier
                </a>
            </div>
        </div>

        <!-- Documents -->
        <div class="form-section">
            <div class="form-section-hd"><i class="fas fa-file-alt"></i><h3>Documents d'identité</h3></div>
            <div class="form-section-body">
                <div style="background:var(--blue-bg);border:1px solid #bfdbfe;border-radius:var(--radius);padding:.875rem 1rem;margin-bottom:1.25rem;font-size:.82rem;color:#1e40af;display:flex;gap:.6rem;">
                    <i class="fas fa-shield-alt" style="flex-shrink:0;margin-top:.1rem;"></i>
                    <span>Ces documents sont utilisés uniquement pour vérifier votre identité. Ils sont conservés de façon sécurisée et ne sont jamais partagés.</span>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">
                            Pièce d'identité <small style="color:var(--tx4)">(CNI, Passeport — JPG/PDF)</small>
                            <span style="background:var(--red-bg);color:var(--red);font-size:.65rem;font-weight:700;padding:.1rem .4rem;border-radius:4px;margin-left:.3rem;">Recommandé</span>
                        </label>
                        <input type="file" name="document_identite" class="form-control" accept="image/*,.pdf">
                        <div style="font-size:.7rem;color:var(--tx4);margin-top:.2rem;">JPG, PNG ou PDF — max 5 Mo</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Logo de votre boutique <small style="color:var(--tx4)">(optionnel)</small></label>
                        <input type="file" name="logo_preliminaire" class="form-control" accept="image/*">
                        <div style="font-size:.7rem;color:var(--tx4);margin-top:.2rem;">JPG, PNG, WEBP — max 5 Mo</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Conditions -->
        <div class="form-section">
            <div class="form-section-hd"><i class="fas fa-handshake"></i><h3>Conditions d'utilisation</h3></div>
            <div class="form-section-body">
                <div style="background:var(--bd-lt);border:1px solid var(--bd);border-radius:var(--radius);padding:1rem 1.25rem;max-height:160px;overflow-y:auto;font-size:.78rem;color:var(--tx2);line-height:1.7;margin-bottom:1rem;">
                    <strong>Conditions d'utilisation GabonMarket</strong><br><br>
                    En créant une boutique sur GabonMarket, vous acceptez de :<br>
                    • Ne vendre que des produits légaux et conformes à la législation gabonaise.<br>
                    • Respecter les taux de commission définis par catégorie (6% à 12%).<br>
                    • Traiter les commandes dans un délai raisonnable.<br>
                    • Fournir des descriptions de produits honnêtes et des photos réelles.<br>
                    • Respecter les droits des acheteurs (remboursement si produit non conforme).<br>
                    • Ne pas proposer de produits contrefaits ou de copies non autorisées.<br>
                    • Autoriser GabonMarket à afficher vos produits sur la plateforme.<br>
                    • Accepter que votre boutique puisse être suspendue en cas de violation des règles.<br><br>
                    GabonMarket se réserve le droit de modifier ces conditions avec un préavis de 30 jours.
                </div>
                <label style="display:flex;align-items:flex-start;gap:.75rem;cursor:pointer;padding:.75rem;background:var(--gold-bg);border:1px solid var(--gold-border);border-radius:var(--radius);">
                    <input type="checkbox" name="conditions_ok" value="1" required
                           style="width:18px;height:18px;accent-color:var(--gold);flex-shrink:0;margin-top:.1rem;">
                    <span style="font-size:.85rem;color:var(--tx1);font-weight:600;">
                        J'ai lu et j'accepte les conditions d'utilisation de GabonMarket.
                        Je certifie que les informations fournies sont exactes.
                    </span>
                </label>
            </div>
        </div>

        <!-- Taux commission résumé -->
        <div style="background:var(--bd-lt);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1rem 1.25rem;margin-bottom:1.5rem;">
            <div style="font-family:'Montserrat',sans-serif;font-weight:700;font-size:.82rem;color:var(--tx1);margin-bottom:.75rem;">
                <i class="fas fa-percentage" style="color:var(--gold);"></i> Taux de commission GabonMarket
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.4rem;">
                <?php foreach ($commissions as $cm): ?>
                <span style="background:var(--white);border:1px solid var(--bd);border-radius:20px;padding:.2rem .7rem;font-size:.72rem;color:var(--tx2);">
                    <?= htmlspecialchars($cm['nom']) ?> : <strong style="color:var(--gold);"><?= $cm['taux'] ?>%</strong>
                </span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="step-nav">
            <a href="<?= MP_BASE ?>devenir-vendeur.php?etape=2" class="btn-step-prev"><i class="fas fa-arrow-left"></i> Étape précédente</a>
            <button type="submit" class="btn-step-next" style="background:var(--green);box-shadow:0 2px 8px rgba(34,211,160,.3);">
                <i class="fas fa-paper-plane"></i> Soumettre ma demande
            </button>
        </div>
    </form>
    <?php endif; ?>

    <?php endif; ?>
</div>

<script>
// Compteur motif 2ème boutique
function updateCount(el) {
    const c = el.value.length;
    const d = document.getElementById('charCount');
    if (!d) return;
    d.textContent  = c + ' / min. 30';
    d.style.color  = c >= 30 ? 'var(--green)' : 'var(--red)';
}

// Pré-remplir compteur si valeur existante
const mf = document.getElementById('motifField');
if (mf && mf.value) updateCount(mf);

// Afficher/masquer adresse physique selon type boutique
document.querySelectorAll('input[name="type_boutique"]').forEach(r => {
    r.addEventListener('change', () => {
        const row = document.getElementById('adresse_physique_row');
        if (row) row.style.display = ['physique','les_deux'].includes(r.value) ? 'block' : 'none';
    });
});
</script>

<?php include 'includes/footer.php'; ?>