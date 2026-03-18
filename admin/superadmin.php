<?php
// =============================================
// admin/superadmin.php — Espace Super Administrateur
// Design Premium Indépendant — Noir / Or / Glass
// =============================================
require_once '../includes/config.php';
check_super_admin_access();

$super_id  = $_SESSION['user']['id'];
$super_nom = $_SESSION['user']['nom'];

// ══ ACTIONS POST ══════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'creer_compte') {
        $nom  = trim($_POST['nom'] ?? '');
        $mail = trim($_POST['email'] ?? '');
        $tel  = trim($_POST['telephone'] ?? '');
        $mdp  = $_POST['mot_de_passe'] ?? '';
        $role = in_array($_POST['role'] ?? '', ['admin','livreur','super_admin']) ? $_POST['role'] : 'admin';
        if ($nom && filter_var($mail, FILTER_VALIDATE_EMAIL) && $tel && strlen($mdp) >= 6) {
            try {
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom,email,telephone,mot_de_passe,role) VALUES (?,?,?,?,?)");
                $stmt->execute([$nom, $mail, $tel, password_hash($mdp, PASSWORD_DEFAULT), $role]);
                log_activity($pdo, "Création compte $role", 'utilisateurs', $pdo->lastInsertId(), "Par Super Admin");
                set_flash_message("Compte $role créé pour $nom.", "success");
            } catch (PDOException $e) {
                set_flash_message("Erreur : " . $e->getMessage(), "danger");
            }
        } else {
            set_flash_message("Tous les champs sont requis. Mot de passe ≥ 6 caractères.", "danger");
        }
        redirect('superadmin.php?tab=users');
    }

    if ($action === 'modifier_role') {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? '';
        if ($uid && $uid !== $super_id && in_array($role, ['client','livreur','admin','super_admin'])) {
            $pdo->prepare("UPDATE utilisateurs SET role=? WHERE id=?")->execute([$role, $uid]);
            log_activity($pdo, "Rôle modifié → $role", 'utilisateurs', $uid);
            set_flash_message("Rôle mis à jour.", "success");
        }
        redirect('superadmin.php?tab=users');
    }

    if ($action === 'reset_password') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $mdp = $_POST['nouveau_mdp'] ?? '';
        if ($uid && strlen($mdp) >= 6) {
            $pdo->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")->execute([password_hash($mdp, PASSWORD_DEFAULT), $uid]);
            log_activity($pdo, "Réinitialisation mot de passe", 'utilisateurs', $uid);
            set_flash_message("Mot de passe réinitialisé.", "success");
        } else {
            set_flash_message("Mot de passe trop court (min 6 car.).", "danger");
        }
        redirect('superadmin.php?tab=users');
    }

    if ($action === 'supprimer_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid && $uid !== $super_id) {
            $pdo->prepare("DELETE FROM utilisateurs WHERE id=?")->execute([$uid]);
            log_activity($pdo, "Suppression utilisateur #$uid", 'utilisateurs', $uid);
            set_flash_message("Utilisateur supprimé.", "success");
        }
        redirect('superadmin.php?tab=users');
    }

    if ($action === 'vider_logs') {
        $pdo->exec("DELETE FROM logs_activite");
        set_flash_message("Logs vidés.", "success");
        redirect('superadmin.php?tab=system');
    }

    if ($action === 'vider_notifications') {
        $pdo->exec("DELETE FROM notifications WHERE lu=TRUE");
        set_flash_message("Notifications lues supprimées.", "success");
        redirect('superadmin.php?tab=system');
    }

    if ($action === 'vider_paniers') {
        $pdo->exec("DELETE FROM panier");
        set_flash_message("Tous les paniers ont été vidés.", "success");
        redirect('superadmin.php?tab=system');
    }

    if ($action === 'update_profil') {
        $nom   = trim($_POST['nom']   ?? '');
        $email = trim($_POST['email'] ?? '');
        $tel   = trim($_POST['telephone'] ?? '');
        if (empty($nom) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($tel)) {
            set_flash_message("Tous les champs sont requis.", "danger");
        } else {
            $chk = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=? AND id!=?");
            $chk->execute([$email, $super_id]);
            if ($chk->fetch()) {
                set_flash_message("Cet email est déjà utilisé.", "danger");
            } else {
                $photo = $_POST['photo_actuelle'] ?? '';
                if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg','jpeg','png','webp','gif','avif'])) {
                        if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
                        $new_photo = 'avatar_sa_' . uniqid() . '.' . $ext;
                        if (move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_PATH.$new_photo)) {
                            if ($photo && strpos($photo,'avatar_sa_') !== false && file_exists(UPLOAD_PATH.$photo)) @unlink(UPLOAD_PATH.$photo);
                            $photo = $new_photo;
                        }
                    }
                }
                try {
                    $cols = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'photo_profil'")->fetchAll();
                    if (empty($cols)) $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN photo_profil VARCHAR(255) NULL AFTER telephone");
                    $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=?,photo_profil=? WHERE id=?")
                        ->execute([$nom, $email, $tel, $photo ?: null, $super_id]);
                    $_SESSION['user']['nom'] = $nom; $_SESSION['user']['email'] = $email; $_SESSION['user']['telephone'] = $tel;
                    log_activity($pdo, "Mise à jour profil Super Admin", 'utilisateurs', $super_id);
                    set_flash_message("Profil mis à jour !", "success");
                } catch (Exception $e) { set_flash_message("Erreur : ".$e->getMessage(), "danger"); }
            }
        }
        redirect('superadmin.php?tab=profil');
    }

    if ($action === 'change_password_sa') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (strlen($new) < 8)        { set_flash_message("Mot de passe trop court (min 8 car.).", "danger"); }
        elseif ($new !== $confirm)   { set_flash_message("Les mots de passe ne correspondent pas.", "danger"); }
        else {
            $row = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id=?"); $row->execute([$super_id]);
            if (!password_verify($current, $row->fetchColumn())) { set_flash_message("Mot de passe actuel incorrect.", "danger"); }
            else {
                $pdo->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $super_id]);
                log_activity($pdo, "Changement mot de passe Super Admin", 'utilisateurs', $super_id);
                set_flash_message("Mot de passe changé !", "success");
            }
        }
        redirect('superadmin.php?tab=profil');
    }
}

// ══ DONNÉES ═══════════════════════════════════════════════════════
$kpi = [
    'users'         => $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn(),
    'clients'       => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='client'")->fetchColumn(),
    'admins'        => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role IN ('admin','super_admin')")->fetchColumn(),
    'livreurs'      => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='livreur'")->fetchColumn(),
    'commandes'     => $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
    'cmd_attente'   => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='en_attente'")->fetchColumn(),
    'cmd_livree'    => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='livree'")->fetchColumn(),
    'ca_total'      => $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes WHERE statut='livree'")->fetchColumn(),
    'ca_mois'       => $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes WHERE statut='livree' AND MONTH(date_commande)=MONTH(CURRENT_DATE) AND YEAR(date_commande)=YEAR(CURRENT_DATE)")->fetchColumn(),
    'produits'      => $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn(),
    'rupture'       => $pdo->query("SELECT COUNT(*) FROM produits WHERE stock=0")->fetchColumn(),
    'stock_bas'     => $pdo->query("SELECT COUNT(*) FROM produits WHERE stock>0 AND stock<=5")->fetchColumn(),
    'notifs_nl'     => $pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=FALSE")->fetchColumn(),
    'logs'          => $pdo->query("SELECT COUNT(*) FROM logs_activite")->fetchColumn(),
    'livreurs_dispo'=> $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='livreur' AND statut='disponible'")->fetchColumn(),
    'categories'    => $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
];

// Utilisateurs enrichis
$utilisateurs = $pdo->query("
    SELECT u.*, COUNT(c.id) AS nb_commandes
    FROM utilisateurs u
    LEFT JOIN commandes c ON c.utilisateur_id = u.id
    GROUP BY u.id ORDER BY u.role, u.nom
")->fetchAll();

// CA 12 mois
$ca_12mois = $pdo->query("
    SELECT DATE_FORMAT(date_commande,'%Y-%m') AS mois,
           COUNT(*) AS nb_commandes,
           IFNULL(SUM(montant_total),0) AS ca
    FROM commandes WHERE statut='livree'
    AND date_commande >= DATE_SUB(CURRENT_DATE, INTERVAL 12 MONTH)
    GROUP BY mois ORDER BY mois ASC
")->fetchAll();

// Top livreurs
$top_livreurs = $pdo->query("
    SELECT u.id, u.nom, u.statut,
           COUNT(c.id) AS nb_livraisons,
           IFNULL(SUM(c.montant_total),0) AS valeur,
           IFNULL(AVG(e.note),0) AS note_moy,
           COUNT(e.id) AS nb_avis
    FROM utilisateurs u
    LEFT JOIN commandes c ON c.livreur_id=u.id AND c.statut='livree'
    LEFT JOIN evaluations_livreurs e ON e.livreur_id=u.id
    WHERE u.role='livreur'
    GROUP BY u.id ORDER BY nb_livraisons DESC
")->fetchAll();

// Logs récents
$logs_recents = $pdo->query("
    SELECT l.*, u.nom AS user_nom, u.role AS user_role
    FROM logs_activite l LEFT JOIN utilisateurs u ON l.utilisateur_id=u.id
    ORDER BY l.date_action DESC LIMIT 50
")->fetchAll();

// Top produits
$top_produits = $pdo->query("
    SELECT p.nom, SUM(dc.quantite) AS vendu, SUM(dc.quantite*dc.prix_unitaire) AS ca
    FROM details_commande dc JOIN produits p ON dc.produit_id=p.id
    GROUP BY p.id ORDER BY vendu DESC LIMIT 8
")->fetchAll();

// Commandes récentes
$cmds_recentes = $pdo->query("
    SELECT c.*, u.nom AS client_nom
    FROM commandes c LEFT JOIN utilisateurs u ON c.utilisateur_id=u.id
    ORDER BY c.date_commande DESC LIMIT 10
")->fetchAll();

// Alertes
$alertes = [];
if ($kpi['rupture'] > 0)         $alertes[] = ['err',  'fa-exclamation-triangle', "{$kpi['rupture']} produit(s) en rupture de stock"];
if ($kpi['cmd_attente'] > 0)     $alertes[] = ['warn', 'fa-clock',                "{$kpi['cmd_attente']} commande(s) en attente"];
if ($kpi['livreurs_dispo'] == 0) $alertes[] = ['err',  'fa-motorcycle',           "Aucun livreur disponible"];
if ($kpi['notifs_nl'] > 10)      $alertes[] = ['warn', 'fa-bell',                 "{$kpi['notifs_nl']} notifications non lues"];

// Profil
try {
    $cols = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'photo_profil'")->fetchAll();
    if (empty($cols)) $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN photo_profil VARCHAR(255) NULL AFTER telephone");
} catch (Exception $e) {}
$profil_data = $pdo->prepare("SELECT nom,email,telephone,photo_profil,date_creation FROM utilisateurs WHERE id=?");
$profil_data->execute([$super_id]);
$profil_data = $profil_data->fetch();
$sa_nb_actions = $pdo->prepare("SELECT COUNT(*) FROM logs_activite WHERE utilisateur_id=?");
$sa_nb_actions->execute([$super_id]);
$sa_nb_actions = $sa_nb_actions->fetchColumn();

$tab   = $_GET['tab'] ?? 'dashboard';
$flash = get_flash_message();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title> Super Admin — <?= SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;0,800;0,900;1,400;1,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ═══════════════════════════════════════════════════════════════
   SUPER ADMIN — DESIGN PREMIUM v3
   Palette : Noir profond · Ambre/Or · Accents Electric Blue
   Typo    : Fraunces (titres) + Inter (corps)
═══════════════════════════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    /* Fond */
    --bg-base:    #07070e;
    --bg-surface: #0d0d18;
    --bg-card:    #121221;
    --bg-hover:   #181830;
    --bg-input:   #0f0f1e;

    /* Bordures */
    --bd:         rgba(255,255,255,.07);
    --bd-strong:  rgba(255,255,255,.13);

    /* Or / Ambre */
    --gold:       #e8a020;
    --gold-lt:    #f5c842;
    --gold-bg:    rgba(232,160,32,.1);
    --gold-glow:  0 0 20px rgba(232,160,32,.25);

    /* Electric blue */
    --elec:       #4f8ef7;
    --elec-bg:    rgba(79,142,247,.1);

    /* Textes */
    --tx1:        #eeeef8;
    --tx2:        #8888aa;
    --tx3:        #44445a;

    /* États */
    --green:      #22d3a0;
    --green-bg:   rgba(34,211,160,.1);
    --red:        #f05050;
    --red-bg:     rgba(240,80,80,.1);
    --amber:      #f59e0b;
    --amber-bg:   rgba(245,158,11,.1);
    --purple:     #9b72f8;
    --purple-bg:  rgba(155,114,248,.1);

    /* Dimensions */
    --sidebar-w:  256px;
    --topbar-h:   60px;
    --radius-sm:  8px;
    --radius:     12px;
    --radius-lg:  16px;
    --radius-xl:  20px;
}

html, body {
    height: 100%;
    background: var(--bg-base);
    color: var(--tx1);
    font-family: 'Inter', system-ui, sans-serif;
    font-size: 14px;
    line-height: 1.55;
    -webkit-font-smoothing: antialiased;
}

/* Scrollbar fine */
::-webkit-scrollbar { width: 5px; height: 5px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: rgba(255,255,255,.1); border-radius: 99px; }

/* ═══ LAYOUT ══════════════════════════════════════════════════ */
.sa-shell { display: flex; min-height: 100vh; }

/* ═══ SIDEBAR ═════════════════════════════════════════════════ */
.sa-sidebar {
    width: var(--sidebar-w);
    min-width: var(--sidebar-w);
    background: var(--bg-surface);
    border-right: 1px solid var(--bd);
    display: flex;
    flex-direction: column;
    position: sticky;
    top: 0;
    height: 100vh;
    overflow-y: auto;
    overflow-x: hidden;
}

/* Logo zone */
.sa-logo {
    padding: 1.75rem 1.5rem 1.5rem;
    border-bottom: 1px solid var(--bd);
    position: relative;
}
.sa-logo-badge {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    background: linear-gradient(135deg, var(--gold), #c47a0a);
    border-radius: var(--radius-sm);
    padding: .5rem .75rem;
    margin-bottom: 1rem;
    box-shadow: var(--gold-glow);
}
.sa-logo-badge i { font-size: 1rem; color: #000; }
.sa-logo-badge span {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: .7rem;
    font-weight: 800;
    color: #000;
    text-transform: uppercase;
    letter-spacing: .1em;
}
.sa-logo-name {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--tx1);
    line-height: 1.2;
}
.sa-logo-sub {
    font-size: .72rem;
    color: var(--tx3);
    margin-top: .2rem;
    font-weight: 500;
    letter-spacing: .04em;
}

/* Navigation */
.sa-nav { padding: 1.25rem .875rem; flex: 1; }
.sa-nav-section {
    font-size: .62rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .12em;
    color: var(--tx3);
    padding: .75rem .625rem .4rem;
    margin-top: .25rem;
}

.sa-nav-item {
    display: flex;
    align-items: center;
    gap: .7rem;
    padding: .6rem .75rem;
    border-radius: var(--radius-sm);
    color: var(--tx2);
    text-decoration: none;
    font-size: .84rem;
    font-weight: 500;
    cursor: pointer;
    border: 1px solid transparent;
    background: none;
    width: 100%;
    text-align: left;
    transition: all .15s;
    margin-bottom: .1rem;
    position: relative;
}
.sa-nav-item:hover {
    background: var(--bg-hover);
    color: var(--tx1);
}
.sa-nav-item.active {
    background: var(--gold-bg);
    color: var(--gold-lt);
    border-color: rgba(232,160,32,.18);
}
.sa-nav-item.active .sa-nav-ic { color: var(--gold); }
.sa-nav-item.active::before {
    content: '';
    position: absolute;
    left: 0; top: 20%; bottom: 20%;
    width: 3px;
    background: var(--gold);
    border-radius: 0 3px 3px 0;
}

.sa-nav-ic {
    width: 22px;
    text-align: center;
    font-size: .82rem;
    color: var(--tx3);
    flex-shrink: 0;
}
.sa-nav-badge {
    margin-left: auto;
    background: var(--red);
    color: #fff;
    font-size: .6rem;
    font-weight: 800;
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
}
.sa-nav-badge.amber { background: var(--amber); color: #000; }

/* Divider sidebar */
.sa-nav-divider {
    border: none;
    border-top: 1px solid var(--bd);
    margin: .75rem 0;
}

/* User footer */
.sa-sidebar-user {
    padding: 1rem 1.25rem;
    border-top: 1px solid var(--bd);
    display: flex;
    align-items: center;
    gap: .75rem;
}
.sa-ava {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--gold), #c47a0a);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Playfair Display', Georgia, serif;
    font-weight: 800;
    font-size: .95rem;
    color: #000;
    flex-shrink: 0;
    box-shadow: 0 2px 10px rgba(232,160,32,.3);
    overflow: hidden;
}
.sa-ava img { width: 100%; height: 100%; object-fit: cover; }
.sa-ava-name {
    font-weight: 600;
    font-size: .82rem;
    color: var(--tx1);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 130px;
}
.sa-ava-role {
    font-size: .67rem;
    color: var(--gold);
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: .3rem;
}

/* ═══ MAIN ════════════════════════════════════════════════════ */
.sa-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-width: 0;
    background: var(--bg-base);
}

/* ═══ TOPBAR ══════════════════════════════════════════════════ */
.sa-topbar {
    height: var(--topbar-h);
    background: rgba(13,13,24,.85);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--bd);
    padding: 0 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    position: sticky;
    top: 0;
    z-index: 200;
}

.sa-topbar-left { display: flex; align-items: center; gap: 1rem; }
.sa-breadcrumb {
    display: flex;
    align-items: center;
    gap: .5rem;
    font-size: .78rem;
    color: var(--tx3);
}
.sa-breadcrumb span { color: var(--tx2); }
.sa-breadcrumb .cur {
    color: var(--tx1);
    font-weight: 600;
}
.sa-breadcrumb i { font-size: .6rem; }

.sa-topbar-right { display: flex; align-items: center; gap: .5rem; }

/* Clock pill */
.sa-clock {
    font-size: .75rem;
    color: var(--tx3);
    background: var(--bg-card);
    border: 1px solid var(--bd);
    border-radius: 20px;
    padding: .3rem .85rem;
    display: flex;
    align-items: center;
    gap: .4rem;
}
.sa-clock i { color: var(--gold); font-size: .7rem; }

/* Topbar button */
.sa-tbtn {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    padding: .38rem .85rem;
    border-radius: var(--radius-sm);
    font-size: .78rem;
    font-weight: 600;
    text-decoration: none;
    border: 1px solid var(--bd-strong);
    background: var(--bg-card);
    color: var(--tx2);
    cursor: pointer;
    transition: all .15s;
    font-family: 'Inter', sans-serif;
}
.sa-tbtn:hover { background: var(--bg-hover); color: var(--tx1); border-color: var(--bd-strong); }
.sa-tbtn.gold { background: var(--gold); color: #000; border-color: var(--gold); }
.sa-tbtn.gold:hover { background: var(--gold-lt); }

/* Notif badge topbar */
.sa-notif-dot {
    position: relative;
}
.sa-notif-dot::after {
    content: '';
    position: absolute;
    top: 2px; right: 2px;
    width: 7px; height: 7px;
    border-radius: 50%;
    background: var(--red);
    border: 1px solid var(--bg-base);
}

/* ═══ CONTENT ═════════════════════════════════════════════════ */
.sa-content { padding: 2rem; flex: 1; }

/* ═══ FLASH ═══════════════════════════════════════════════════ */
.sa-flash {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .85rem 1.1rem;
    border-radius: var(--radius);
    font-size: .85rem;
    font-weight: 500;
    margin-bottom: 1.5rem;
    border: 1px solid;
}
.sa-flash.success { background: var(--green-bg);  color: var(--green); border-color: rgba(34,211,160,.2); }
.sa-flash.danger  { background: var(--red-bg);    color: var(--red);   border-color: rgba(240,80,80,.2);  }
.sa-flash.info    { background: var(--elec-bg);   color: var(--elec);  border-color: rgba(79,142,247,.2); }

/* ═══ ALERTES ═════════════════════════════════════════════════ */
.sa-alerts { display: flex; flex-direction: column; gap: .5rem; margin-bottom: 1.75rem; }
.sa-alert {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .7rem 1.1rem;
    border-radius: var(--radius-sm);
    font-size: .82rem;
    font-weight: 500;
    border: 1px solid;
}
.sa-alert.err  { background: var(--red-bg);   color: var(--red);   border-color: rgba(240,80,80,.2); }
.sa-alert.warn { background: var(--amber-bg); color: var(--amber); border-color: rgba(245,158,11,.2); }

/* ═══ KPI CARDS ═══════════════════════════════════════════════ */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}
.kpi-card {
    background: var(--bg-card);
    border: 1px solid var(--bd);
    border-radius: var(--radius-lg);
    padding: 1.35rem 1.25rem;
    position: relative;
    overflow: hidden;
    transition: border-color .2s;
}
.kpi-card:hover { border-color: var(--bd-strong); }
/* Ligne de couleur en haut */
.kpi-card::after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--accent, var(--gold)), transparent);
}
/* Fond décoratif */
.kpi-card::before {
    content: '';
    position: absolute;
    right: -10px; bottom: -10px;
    width: 80px; height: 80px;
    border-radius: 50%;
    background: radial-gradient(circle, var(--accent, var(--gold)) 0%, transparent 70%);
    opacity: .06;
}
.kpi-icon-wrap {
    width: 36px; height: 36px;
    border-radius: var(--radius-sm);
    background: var(--accent-bg, var(--gold-bg));
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .9rem;
    color: var(--accent, var(--gold));
    margin-bottom: .9rem;
}
.kpi-label {
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--tx3);
    margin-bottom: .35rem;
}
.kpi-value {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.85rem;
    font-weight: 800;
    color: var(--tx1);
    line-height: 1;
}
.kpi-value.lg { font-size: 1.3rem; }
.kpi-sub {
    font-size: .71rem;
    color: var(--tx3);
    margin-top: .4rem;
}
.kpi-trend {
    font-size: .72rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: .25rem;
    margin-top: .4rem;
}
.kpi-trend.up   { color: var(--green); }
.kpi-trend.down { color: var(--red); }

/* ═══ CARDS ═══════════════════════════════════════════════════ */
.sa-card {
    background: var(--bg-card);
    border: 1px solid var(--bd);
    border-radius: var(--radius-lg);
    overflow: hidden;
}
.sa-card-hd {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.5rem;
    border-bottom: 1px solid var(--bd);
    flex-wrap: wrap;
}
.sa-card-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: .9rem;
    font-weight: 700;
    color: var(--tx1);
    display: flex;
    align-items: center;
    gap: .6rem;
}
.sa-card-title i { color: var(--gold); }
.sa-card-body { padding: 1.5rem; }

/* ═══ TABLEAUX ════════════════════════════════════════════════ */
.sa-table { width: 100%; border-collapse: collapse; }
.sa-table thead th {
    padding: .65rem 1rem;
    font-size: .67rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
    color: var(--tx3);
    border-bottom: 1px solid var(--bd);
    white-space: nowrap;
    text-align: left;
    background: var(--bg-surface);
}
.sa-table thead th:first-child { padding-left: 1.5rem; }
.sa-table thead th:last-child  { padding-right: 1.5rem; }
.sa-table tbody td {
    padding: .75rem 1rem;
    border-bottom: 1px solid rgba(255,255,255,.04);
    font-size: .82rem;
    color: var(--tx2);
    vertical-align: middle;
}
.sa-table tbody td:first-child { padding-left: 1.5rem; }
.sa-table tbody td:last-child  { padding-right: 1.5rem; }
.sa-table tbody tr:last-child td { border-bottom: none; }
.sa-table tbody tr:hover { background: var(--bg-hover); }

/* ═══ BADGES ══════════════════════════════════════════════════ */
.sa-badge {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .22rem .65rem;
    border-radius: 6px;
    font-size: .7rem;
    font-weight: 700;
    white-space: nowrap;
}
.sa-badge.green  { background: var(--green-bg);  color: var(--green);  }
.sa-badge.red    { background: var(--red-bg);    color: var(--red);    }
.sa-badge.amber  { background: var(--amber-bg);  color: var(--amber);  }
.sa-badge.blue   { background: var(--elec-bg);   color: var(--elec);   }
.sa-badge.purple { background: var(--purple-bg); color: var(--purple); }
.sa-badge.gold   { background: var(--gold-bg);   color: var(--gold-lt);}
.sa-badge.muted  { background: rgba(255,255,255,.05); color: var(--tx3); }

/* ═══ FORMULAIRES ═════════════════════════════════════════════ */
.sa-fg { margin-bottom: .875rem; }
.sa-label {
    display: block;
    font-size: .73rem;
    font-weight: 600;
    color: var(--tx2);
    margin-bottom: .35rem;
    letter-spacing: .02em;
}
.sa-input, .sa-select, .sa-textarea {
    width: 100%;
    padding: .6rem .9rem;
    background: var(--bg-input);
    border: 1px solid var(--bd-strong);
    border-radius: var(--radius-sm);
    color: var(--tx1);
    font-size: .85rem;
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}
.sa-input:focus, .sa-select:focus, .sa-textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(232,160,32,.12);
}
.sa-input::placeholder, .sa-textarea::placeholder { color: var(--tx3); }
.sa-select option { background: var(--bg-card); }
.sa-form-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: .875rem; }
.sa-form-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: .875rem; }
@media (max-width: 640px) { .sa-form-grid-3, .sa-form-grid-2 { grid-template-columns: 1fr; } }

/* ═══ BOUTONS ═════════════════════════════════════════════════ */
.sa-btn {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .55rem 1.1rem;
    border-radius: var(--radius-sm);
    font-size: .82rem;
    font-weight: 600;
    border: none;
    cursor: pointer;
    text-decoration: none;
    font-family: 'Inter', sans-serif;
    transition: all .15s;
}
.sa-btn:hover { opacity: .88; }
.sa-btn.primary  { background: var(--gold);      color: #000;        }
.sa-btn.danger   { background: var(--red);       color: #fff;        }
.sa-btn.ghost    { background: var(--bg-hover);  color: var(--tx2);  border: 1px solid var(--bd-strong); }
.sa-btn.ghost:hover { color: var(--tx1); opacity: 1; background: rgba(255,255,255,.06); }
.sa-btn.elec     { background: var(--elec-bg);   color: var(--elec); border: 1px solid rgba(79,142,247,.2); }
.sa-btn.sm       { padding: .35rem .75rem; font-size: .75rem; }

/* ═══ GRILLES ══════════════════════════════════════════════════ */
.g2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
.g3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem; }
.g13 { display: grid; grid-template-columns: 1fr 3fr; gap: 1.5rem; }
.g31 { display: grid; grid-template-columns: 3fr 1fr; gap: 1.5rem; }
@media (max-width: 900px) { .g2,.g3,.g13,.g31 { grid-template-columns: 1fr; } }

/* ═══ DIVIDER ═════════════════════════════════════════════════ */
.sa-hr { border: none; border-top: 1px solid var(--bd); margin: 1.5rem 0; }

/* ═══ BARRE DE PROGRESSION ════════════════════════════════════ */
.sa-prog { height: 5px; background: rgba(255,255,255,.06); border-radius: 99px; overflow: hidden; }
.sa-prog-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--gold), var(--gold-lt)); }

/* ═══ ÉTOILES ═════════════════════════════════════════════════ */
.stars { color: var(--gold); font-size: .72rem; letter-spacing: 1px; }
.stars .empty { color: var(--tx3); }

/* ═══ EMPTY STATE ═════════════════════════════════════════════ */
.sa-empty {
    padding: 4rem 2rem;
    text-align: center;
    color: var(--tx3);
}
.sa-empty i { font-size: 2.5rem; opacity: .3; display: block; margin-bottom: 1rem; }
.sa-empty p { font-size: .875rem; }

/* ═══ MODAL ═══════════════════════════════════════════════════ */
.sa-modal-ov {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.75);
    backdrop-filter: blur(4px);
    z-index: 999;
    align-items: center;
    justify-content: center;
}
.sa-modal-ov.open { display: flex; }
.sa-modal-box {
    background: var(--bg-card);
    border: 1px solid var(--bd-strong);
    border-radius: var(--radius-xl);
    padding: 2rem;
    width: 400px;
    max-width: 92vw;
    box-shadow: 0 24px 60px rgba(0,0,0,.6);
}
.sa-modal-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1rem;
    font-weight: 700;
    color: var(--tx1);
    margin-bottom: 1.25rem;
    display: flex;
    align-items: center;
    gap: .6rem;
}
.sa-modal-title i { color: var(--gold); }

/* ═══ CHART CONTAINER ═════════════════════════════════════════ */
.chart-wrap { position: relative; width: 100%; }

/* ═══ SCROLLABLE TABLE WRAPPER ════════════════════════════════ */
.sa-table-wrap { overflow-x: auto; }

/* ═══ INLINE AVATAR ═══════════════════════════════════════════ */
.u-ava {
    width: 32px; height: 32px;
    border-radius: 8px;
    background: linear-gradient(135deg, var(--gold), #c47a0a);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-family: 'Playfair Display', Georgia, serif;
    font-weight: 800;
    font-size: .75rem;
    color: #000;
    flex-shrink: 0;
}

/* ═══ STAT ROW (sidebar mini stats) ══════════════════════════ */
.sa-stat-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: .5rem 0;
    border-bottom: 1px solid var(--bd);
    font-size: .82rem;
}
.sa-stat-row:last-child { border-bottom: none; }
.sa-stat-row .k { color: var(--tx3); }
.sa-stat-row .v { color: var(--tx1); font-weight: 600; }

/* ═══ PROFIL ZONE ═════════════════════════════════════════════ */
.sa-avatar-upload {
    width: 96px; height: 96px;
    border-radius: var(--radius-lg);
    background: linear-gradient(135deg, var(--gold), #c47a0a);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Playfair Display', Georgia, serif;
    font-weight: 800;
    font-size: 2.2rem;
    color: #000;
    overflow: hidden;
    box-shadow: var(--gold-glow);
    flex-shrink: 0;
}
.sa-avatar-upload img { width: 100%; height: 100%; object-fit: cover; }

/* Strength bar */
.strength-bar { height: 4px; background: var(--bg-hover); border-radius: 2px; margin-top: .4rem; overflow: hidden; }
.strength-fill { height: 100%; border-radius: 2px; transition: width .3s, background .3s; }
.strength-label { font-size: .7rem; margin-top: .3rem; font-weight: 600; }

/* ═══ SECTION HEADING ═════════════════════════════════════════ */
.sa-section-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--tx1);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: .6rem;
}
.sa-section-title i { color: var(--gold); }
.sa-section-title span {
    font-size: .72rem;
    font-weight: 600;
    color: var(--tx3);
    background: var(--bg-card);
    border: 1px solid var(--bd);
    border-radius: 20px;
    padding: .15rem .6rem;
}

/* ═══ TOP ROW HERO ════════════════════════════════════════════ */
.sa-hero {
    background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(232,160,32,.05) 100%);
    border: 1px solid var(--bd);
    border-radius: var(--radius-xl);
    padding: 1.75rem 2rem;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    flex-wrap: wrap;
    position: relative;
    overflow: hidden;
}
.sa-hero::before {
    content: '⚡';
    position: absolute;
    right: 2rem; top: 50%;
    transform: translateY(-50%);
    font-size: 5rem;
    opacity: .04;
    pointer-events: none;
}
.sa-hero-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--tx1);
    line-height: 1.2;
    margin-bottom: .35rem;
}
.sa-hero-sub { font-size: .85rem; color: var(--tx3); }
.sa-hero-gold { color: var(--gold-lt); }

/* Responsive */
@media (max-width: 768px) {
    .sa-sidebar { display: none; }
    .sa-content { padding: 1rem; }
    .kpi-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>
</head>
<body>

<div class="sa-shell">

<!-- ══════════════════ SIDEBAR ══════════════════ -->
<aside class="sa-sidebar">

    <!-- Logo -->
    <div class="sa-logo">
        <div class="sa-logo-badge">
            <i class="fas fa-crown"></i>
            <span>Super Admin</span>
        </div>
        <div class="sa-logo-name"><?= SITE_NAME ?></div>
        <div class="sa-logo-sub">Panneau de contrôle global</div>
    </div>

    <!-- Navigation -->
    <nav class="sa-nav">
        <div class="sa-nav-section">Tableau de bord</div>

        <?php
        $tabs_nav = [
            ['dashboard', 'fa-gauge-high',   'Vue d\'ensemble',    null],
            ['analytics', 'fa-chart-line',   'Analytiques',        null],
        ];
        foreach ($tabs_nav as [$t, $ic, $lbl, $bdg]): ?>
        <a class="sa-nav-item <?= $tab===$t?'active':'' ?>" href="?tab=<?= $t ?>">
            <span class="sa-nav-ic"><i class="fas <?= $ic ?>"></i></span>
            <?= $lbl ?>
            <?php if ($bdg): ?><span class="sa-nav-badge amber"><?= $bdg ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>

        <div class="sa-nav-section">Gestion</div>
        <?php
        $tabs_mgmt = [
            ['users',    'fa-users',       'Utilisateurs',   null],
            ['products', 'fa-box',         'Produits',       $kpi['rupture'] ?: null],
            ['delivery', 'fa-motorcycle',  'Livreurs',       null],
        ];
        foreach ($tabs_mgmt as [$t, $ic, $lbl, $bdg]): ?>
        <a class="sa-nav-item <?= $tab===$t?'active':'' ?>" href="?tab=<?= $t ?>">
            <span class="sa-nav-ic"><i class="fas <?= $ic ?>"></i></span>
            <?= $lbl ?>
            <?php if ($bdg): ?><span class="sa-nav-badge"><?= $bdg ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>

        <div class="sa-nav-section">Système</div>
        <?php
        $tabs_sys = [
            ['system',   'fa-server',      'Maintenance',    null],
            ['logs',     'fa-history',     'Logs',           null],
        ];
        foreach ($tabs_sys as [$t, $ic, $lbl, $bdg]): ?>
        <a class="sa-nav-item <?= $tab===$t?'active':'' ?>" href="?tab=<?= $t ?>">
            <span class="sa-nav-ic"><i class="fas <?= $ic ?>"></i></span>
            <?= $lbl ?>
            <?php if ($bdg): ?><span class="sa-nav-badge"><?= $bdg ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>

        <hr class="sa-nav-divider">
        <div class="sa-nav-section">Compte</div>
        <a class="sa-nav-item <?= $tab==='profil'?'active':'' ?>" href="?tab=profil">
            <span class="sa-nav-ic"><i class="fas fa-user-circle"></i></span>
            Mon Profil
        </a>
        <hr class="sa-nav-divider">
        <a class="sa-nav-item" href="index.php">
            <span class="sa-nav-ic"><i class="fas fa-shield-halved"></i></span>
            Espace Admin
        </a>
        <a class="sa-nav-item" href="../index.php" target="_blank">
            <span class="sa-nav-ic"><i class="fas fa-globe"></i></span>
            Voir le site
        </a>
        <a class="sa-nav-item" href="../logout.php"
           onclick="return confirm('Se déconnecter ?')"
           style="color:var(--red);">
            <span class="sa-nav-ic" style="color:var(--red);"><i class="fas fa-right-from-bracket"></i></span>
            Déconnexion
        </a>
    </nav>

    <!-- User box -->
    <div class="sa-sidebar-user">
        <div class="sa-ava">
            <?php
            $sp = $profil_data['photo_profil'] ?? '';
            if ($sp && file_exists(UPLOAD_PATH . $sp)):
            ?><img src="<?= UPLOAD_DIR . htmlspecialchars($sp) ?>" alt=""><?php
            else:
                echo strtoupper(mb_substr($super_nom, 0, 1));
            endif; ?>
        </div>
        <div style="min-width:0;">
            <div class="sa-ava-name"><?= htmlspecialchars($super_nom) ?></div>
            <div class="sa-ava-role"><i class="fas fa-crown" style="font-size:.55rem;"></i> Super Admin</div>
        </div>
    </div>
</aside>

<!-- ══════════════════ MAIN ══════════════════ -->
<main class="sa-main">

    <!-- Topbar -->
    <div class="sa-topbar">
        <div class="sa-topbar-left">
            <div class="sa-breadcrumb">
                <i class="fas fa-crown" style="color:var(--gold);"></i>
                <span>Super Admin</span>
                <i class="fas fa-chevron-right"></i>
                <?php
                $titles = [
                    'dashboard' => 'Vue d\'ensemble',
                    'analytics' => 'Analytiques',
                    'users'     => 'Utilisateurs',
                    'products'  => 'Produits',
                    'delivery'  => 'Livreurs',
                    'system'    => 'Maintenance',
                    'logs'      => 'Logs',
                    'profil'    => 'Mon Profil',
                ];
                ?>
                <span class="cur"><?= $titles[$tab] ?? 'Vue d\'ensemble' ?></span>
            </div>
        </div>

        <div class="sa-topbar-right">
            <div class="sa-clock">
                <i class="fas fa-clock"></i>
                <?= date('d/m/Y · H:i') ?>
            </div>
            <?php if ($kpi['notifs_nl'] > 0): ?>
            <a href="notifications.php" class="sa-tbtn sa-notif-dot" title="<?= $kpi['notifs_nl'] ?> notif(s)">
                <i class="fas fa-bell"></i>
                <span style="background:var(--red);color:#fff;font-size:.62rem;padding:0 4px;border-radius:4px;line-height:1.5;"><?= $kpi['notifs_nl'] ?></span>
            </a>
            <?php endif; ?>
            <?php if ($kpi['cmd_attente'] > 0): ?>
            <a href="commandes.php" class="sa-tbtn" title="Commandes en attente">
                <i class="fas fa-shopping-cart"></i>
                <span style="background:var(--amber);color:#000;font-size:.62rem;padding:0 4px;border-radius:4px;line-height:1.5;font-weight:700;"><?= $kpi['cmd_attente'] ?></span>
            </a>
            <?php endif; ?>
            <a href="index.php" class="sa-tbtn">
                <i class="fas fa-shield-halved"></i> Admin
            </a>
        </div>
    </div>

    <!-- Content -->
    <div class="sa-content">

        <?php if ($flash): ?>
        <div class="sa-flash <?= $flash['type'] ?>">
            <i class="fas fa-<?= $flash['type']==='success'?'circle-check':'circle-exclamation' ?>"></i>
            <?= htmlspecialchars($flash['content']) ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($alertes)): ?>
        <div class="sa-alerts">
            <?php foreach ($alertes as [$type,$icon,$msg]): ?>
            <div class="sa-alert <?= $type ?>">
                <i class="fas <?= $icon ?>"></i> <?= htmlspecialchars($msg) ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php
        // ── Routing vers l'onglet actif ──────────────────────────
        $tab_file = __DIR__ . '/sa_' . preg_replace('/[^a-z_]/', '', $tab) . '.php';
        if (file_exists($tab_file)) {
            include $tab_file;
        } else {
            include __DIR__ . '/sa_dashboard.php';
        }
        ?>

    </div><!-- /.sa-content -->
</main><!-- /.sa-main -->

</div><!-- /.sa-shell -->

<!-- ── Modal reset password ────────────────────────────────── -->
<div class="sa-modal-ov" id="resetModal">
    <div class="sa-modal-box">
        <div class="sa-modal-title">
            <i class="fas fa-key"></i>
            Réinitialiser le mot de passe
        </div>
        <p id="resetUserName" style="font-size:.82rem;color:var(--tx3);margin-bottom:1.25rem;"></p>
        <form method="POST">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="resetUserId">
            <div class="sa-fg">
                <label class="sa-label">Nouveau mot de passe *</label>
                <input type="password" name="nouveau_mdp" required class="sa-input"
                       placeholder="Minimum 6 caractères" minlength="6">
            </div>
            <div style="display:flex;gap:.75rem;margin-top:1.25rem;">
                <button type="submit" class="sa-btn primary" style="flex:1;justify-content:center;">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <button type="button" class="sa-btn ghost" onclick="closeReset()">Annuler</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($tab==='dashboard' && !empty($ca_12mois)): ?>
new Chart(document.getElementById('caChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($ca_12mois,'mois')) ?>,
        datasets: [{
            label: 'CA (FCFA)',
            data: <?= json_encode(array_map(fn($r)=>(float)$r['ca'], $ca_12mois)) ?>,
            backgroundColor: 'rgba(232,160,32,.65)',
            borderColor: '#e8a020',
            borderRadius: 6, borderWidth: 1,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { ticks: { color:'#44445a', font:{size:10} }, grid: { color:'rgba(255,255,255,.03)' } },
            y: { ticks: { color:'#44445a', font:{size:10}, callback: v => new Intl.NumberFormat('fr-FR',{notation:'compact'}).format(v)+' F' }, grid: { color:'rgba(255,255,255,.05)' } }
        }
    }
});
<?php endif; ?>

<?php if ($tab==='analytics' && !empty($ca_12mois)): ?>
new Chart(document.getElementById('ca12Chart'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($ca_12mois,'mois')) ?>,
        datasets: [
            {
                label: 'CA (FCFA)',
                data: <?= json_encode(array_map(fn($r)=>(float)$r['ca'], $ca_12mois)) ?>,
                borderColor: '#e8a020', backgroundColor: 'rgba(232,160,32,.07)',
                tension: .4, fill: true, pointRadius: 4, pointBackgroundColor: '#e8a020', yAxisID: 'y',
            },
            {
                label: 'Commandes',
                data: <?= json_encode(array_map(fn($r)=>(int)$r['nb_commandes'], $ca_12mois)) ?>,
                borderColor: '#4f8ef7', backgroundColor: 'rgba(79,142,247,.06)',
                tension: .4, fill: true, pointRadius: 4, pointBackgroundColor: '#4f8ef7', yAxisID: 'y1',
            }
        ]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { labels: { color: '#8888aa', font: { size: 11 } } } },
        scales: {
            x:  { ticks: { color:'#44445a' }, grid: { color:'rgba(255,255,255,.03)' } },
            y:  { ticks: { color:'#44445a', callback: v => new Intl.NumberFormat('fr-FR',{notation:'compact'}).format(v)+' F' }, grid: { color:'rgba(255,255,255,.05)' } },
            y1: { position: 'right', ticks: { color:'#44445a' }, grid: { drawOnChartArea: false } }
        }
    }
});
<?php endif; ?>

function openReset(id, nom) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('resetUserName').textContent = 'Utilisateur : ' + nom;
    document.getElementById('resetModal').classList.add('open');
}
function closeReset() {
    document.getElementById('resetModal').classList.remove('open');
}
document.getElementById('resetModal').addEventListener('click', function(e) {
    if (e.target === this) closeReset();
});
</script>
</body>
</html>