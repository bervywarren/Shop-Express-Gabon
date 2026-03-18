<?php
// =============================================
// marketplace/includes/functions.php
// Reprend les fonctions de ShopExpress + nouvelles
// =============================================

// ── Auth (identiques à ShopExpress — même session) ───────────────
function is_logged_in()    { return isset($_SESSION['user']['id']); }
function is_admin()        { return is_logged_in() && in_array($_SESSION['user']['role'] ?? '', ['admin','super_admin']); }
function is_super_admin()  { return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'super_admin'; }
function is_admin_or_super(){ return is_admin(); }
function is_livreur()      { return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'livreur'; }
function is_client()       { return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'client'; }
function is_vendeur()      { return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'vendeur'; }
function get_user()        { return $_SESSION['user'] ?? null; }
function get_user_id()     { return $_SESSION['user']['id'] ?? null; }
function get_user_role()   { return $_SESSION['user']['role'] ?? null; }

function check_vendor_access() {
    if (!is_logged_in() || !is_vendeur()) {
        set_flash_message("Accès réservé aux vendeurs.", "danger");
        redirect('../login.php');
        exit;
    }
}

function check_admin_access() {
    if (!is_admin()) {
        set_flash_message("Accès refusé.", "danger");
        redirect('../login.php');
        exit;
    }
}

function check_super_admin_access() {
    if (!is_super_admin()) {
        set_flash_message("Accès réservé au Super Administrateur.", "danger");
        redirect('../login.php');
        exit;
    }
}

// ── Flash messages ───────────────────────────────────────────────
function set_flash_message($message, $type = 'success') {
    $_SESSION['flash'] = ['content' => $message, 'type' => $type];
}
function get_flash_message() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
function display_message() {
    $flash = get_flash_message();
    if ($flash) {
        $icons = ['success'=>'check-circle','danger'=>'exclamation-circle','warning'=>'exclamation-triangle','info'=>'info-circle'];
        $icon  = $icons[$flash['type']] ?? 'info-circle';
        echo '<div class="alert alert-'.$flash['type'].'" style="display:flex;align-items:center;gap:.6rem;margin-bottom:1.5rem;">';
        echo '<i class="fas fa-'.$icon.'"></i> '.htmlspecialchars($flash['content']);
        echo '</div>';
    }
}

// ── Redirect ─────────────────────────────────────────────────────
function redirect($url) {
    header("Location: $url");
    exit;
}

// ── Sécurité ─────────────────────────────────────────────────────
function securiser($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
function hash_password($p)        { return password_hash($p, PASSWORD_DEFAULT); }
function verify_password($p, $h)  { return password_verify($p, $h); }

// ── Commission ───────────────────────────────────────────────────
/**
 * Récupère le taux de commission pour une catégorie donnée
 */
function get_taux_commission($pdo, $categorie_id) {
    if (!$categorie_id) return COMMISSION_DEFAULT;
    $stmt = $pdo->prepare("SELECT taux FROM commissions_categories WHERE categorie_id = ?");
    $stmt->execute([$categorie_id]);
    $row = $stmt->fetch();
    return $row ? (float)$row['taux'] : COMMISSION_DEFAULT;
}

/**
 * Calcule commission et gains vendeur
 * Retourne ['taux', 'commission', 'vendeur']
 */
function calculer_commission($prix_unitaire, $quantite, $taux) {
    $sous_total  = $prix_unitaire * $quantite;
    $commission  = round($sous_total * $taux / 100, 0);
    $vendeur     = $sous_total - $commission;
    return [
        'taux'       => $taux,
        'commission' => $commission,
        'vendeur'    => $vendeur,
        'sous_total' => $sous_total,
    ];
}

// ── Boutique ─────────────────────────────────────────────────────
function get_boutique_by_vendeur($pdo, $vendeur_id) {
    $stmt = $pdo->prepare("SELECT * FROM boutiques WHERE vendeur_id = ?");
    $stmt->execute([$vendeur_id]);
    return $stmt->fetch();
}

function generer_slug($nom) {
    $slug = mb_strtolower(trim($nom));
    $slug = str_replace(['é','è','ê','ë'], 'e', $slug);
    $slug = str_replace(['à','â','ä'], 'a', $slug);
    $slug = str_replace(['ù','û','ü'], 'u', $slug);
    $slug = str_replace(['ô','ö'], 'o', $slug);
    $slug = str_replace(['î','ï'], 'i', $slug);
    $slug = str_replace(['ç'], 'c', $slug);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    return trim($slug, '-');
}

// ── Panier marketplace ───────────────────────────────────────────
function mp_compter_panier() {
    return array_sum(array_column($_SESSION['panier_mp'] ?? [], 'quantite'));
}

// ── Logs ─────────────────────────────────────────────────────────
function log_activity($pdo, $action, $table = null, $id = null, $details = null) {
    try {
        $pdo->prepare("
            INSERT INTO logs_activite (utilisateur_id, action, table_affectee, id_enregistrement, details, ip_adresse)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([get_user_id(), $action, $table, $id, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Exception $e) {}
}

// ── Notifications ────────────────────────────────────────────────
function envoyer_notification($pdo, $utilisateur_id, $type, $titre, $message, $lien = null) {
    try {
        $pdo->prepare("
            INSERT INTO notifications (type, titre, message, lien, utilisateur_id)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$type, $titre, $message, $lien, $utilisateur_id]);
    } catch (Exception $e) {}
}

// ── Helpers affichage ────────────────────────────────────────────
function get_status_label($statut) {
    return match($statut) {
        'en_attente'   => 'En attente',
        'confirmee'    => 'Confirmée',
        'en_livraison' => 'En livraison',
        'livree'       => 'Livrée',
        'annulee'      => 'Annulée',
        'active'       => 'Active',
        'suspendue'    => 'Suspendue',
        'en_revision'  => 'En révision',
        'approuvee'    => 'Approuvée',
        'rejetee'      => 'Rejetée',
        default        => ucfirst(str_replace('_', ' ', $statut))
    };
}

function stars_html($note, $max = 5) {
    $html = '';
    for ($i = 1; $i <= $max; $i++) {
        $html .= $i <= $note
            ? '<i class="fas fa-star" style="color:#f59e0b;font-size:.75rem;"></i>'
            : '<i class="far fa-star" style="color:#d1d5db;font-size:.75rem;"></i>';
    }
    return $html;
}

function format_prix($montant) {
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}