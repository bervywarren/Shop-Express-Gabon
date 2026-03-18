<?php
// =============================================
// includes/functions.php - AVEC SUPER ADMIN & LOGS
// =============================================

// =============================================
// FONCTIONS PANIER (identiques)
// =============================================
function ajouterAuPanier($produit_id, $quantite = 1) {
    if (!isset($_SESSION['panier'][$produit_id])) {
        $_SESSION['panier'][$produit_id] = 0;
    }
    $_SESSION['panier'][$produit_id] += $quantite;
}

function retirerDuPanier($produit_id) {
    if (isset($_SESSION['panier'][$produit_id])) {
        unset($_SESSION['panier'][$produit_id]);
    }
}

function viderPanier() {
    $_SESSION['panier'] = [];
}

function compterArticlesPanier() {
    return array_sum($_SESSION['panier'] ?? []);
}

function calculerTotalPanier($pdo) {
    $total = 0;
    if (empty($_SESSION['panier'])) {
        return $total;
    }
    
    $ids = array_keys($_SESSION['panier']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    
    $stmt = $pdo->prepare("SELECT id, prix FROM produits WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $produits = $stmt->fetchAll();
    
    foreach ($produits as $produit) {
        $total += $produit['prix'] * $_SESSION['panier'][$produit['id']];
    }
    
    return $total;
}

function getProduitsPanier($pdo) {
    if (empty($_SESSION['panier'])) {
        return [];
    }
    
    $ids = array_keys($_SESSION['panier']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    
    return $stmt->fetchAll();
}

// =============================================
// FONCTIONS SÉCURITÉ
// =============================================
function securiser($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit();
    } else {
        echo "<script>window.location.href='$url';</script>";
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $url . '"></noscript>';
        exit();
    }
}

function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

// =============================================
// FONCTIONS AUTHENTIFICATION AVEC SUPER ADMIN
// =============================================
function is_logged_in() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']);
}

function is_admin() {
    return is_logged_in() && $_SESSION['user']['role'] === 'admin';
}

function is_super_admin() {
    return is_logged_in() && $_SESSION['user']['role'] === 'super_admin';
}

function is_admin_or_super() {
    return is_logged_in() && in_array($_SESSION['user']['role'], ['admin', 'super_admin']);
}

function is_livreur() {
    return is_logged_in() && $_SESSION['user']['role'] === 'livreur';
}

function is_client() {
    return is_logged_in() && $_SESSION['user']['role'] === 'client';
}

function get_user() {
    return $_SESSION['user'] ?? null;
}

function get_user_id() {
    return $_SESSION['user']['id'] ?? null;
}

function get_user_role() {
    return $_SESSION['user']['role'] ?? null;
}

// =============================================
// CONTRÔLE D'ACCÈS STRICT AVEC SUPER ADMIN
// =============================================

function check_admin_access() {
    if (!is_logged_in()) {
        set_flash_message("Vous devez être connecté pour accéder à l'administration.", "danger");
        redirect('../login.php');
        exit();
    }
    
    if (!is_admin_or_super()) {
        set_flash_message("Accès refusé. Zone réservée aux administrateurs.", "danger");
        
        if (is_livreur()) {
            redirect('../livreur/index.php');
        } else {
            redirect('../index.php');
        }
        exit();
    }
}

function check_super_admin_access() {
    if (!is_logged_in()) {
        set_flash_message("Vous devez être connecté.", "danger");
        redirect('../login.php');
        exit();
    }
    
    if (!is_super_admin()) {
        set_flash_message("Accès refusé. Zone réservée au Super Administrateur.", "danger");
        
        if (is_admin()) {
            redirect('index.php');
        } elseif (is_livreur()) {
            redirect('../livreur/index.php');
        } else {
            redirect('../index.php');
        }
        exit();
    }
}

function check_livreur_access() {
    if (!is_logged_in()) {
        set_flash_message("Vous devez être connecté pour accéder à cette page.", "danger");
        redirect('../login.php');
        exit();
    }
    
    if (!is_livreur()) {
        set_flash_message("Accès refusé. Zone réservée aux livreurs.", "danger");
        
        if (is_admin_or_super()) {
            redirect('../admin/index.php');
        } else {
            redirect('../index.php');
        }
        exit();
    }
}

function check_client_access() {
    if (!is_logged_in()) {
        set_flash_message("Vous devez être connecté pour accéder à cette page.", "danger");
        redirect('login.php');
        exit();
    }
    
    if (is_admin_or_super()) {
        set_flash_message("Utilisez votre espace administrateur.", "warning");
        redirect('admin/index.php');
        exit();
    }
    
    if (is_livreur()) {
        set_flash_message("Utilisez votre espace livreur.", "warning");
        redirect('livreur/index.php');
        exit();
    }
}

function redirect_by_role() {
    if (!is_logged_in()) {
        redirect('login.php');
        exit();
    }
    
    if (is_super_admin() || is_admin()) {
        redirect('admin/index.php');
    } elseif (is_livreur()) {
        redirect('livreur/index.php');
    } else {
        redirect('profiluser.php');
    }
    exit();
}

// =============================================
// SYSTÈME DE LOGS D'ACTIVITÉ
// =============================================
function log_activity($pdo, $action, $table = null, $id_enregistrement = null, $details = null) {
    if (!is_logged_in()) return;
    
    try {
        $utilisateur_id = get_user_id();
        $ip_adresse = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        
        $stmt = $pdo->prepare("
            INSERT INTO logs_activite 
            (utilisateur_id, action, table_affectee, id_enregistrement, details, ip_adresse) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $utilisateur_id, 
            $action, 
            $table, 
            $id_enregistrement, 
            $details, 
            $ip_adresse
        ]);
    } catch (Exception $e) {
        error_log("Erreur log activité: " . $e->getMessage());
    }
}

// =============================================
// FONCTIONS FACTURES
// =============================================
function generer_numero_facture($pdo, $commande_id) {
    $annee = date('Y');
    $mois = date('m');
    $numero = 'FAC-' . $annee . $mois . '-' . str_pad($commande_id, 6, '0', STR_PAD_LEFT);
    return $numero;
}

function creer_facture($pdo, $commande_id, $genere_par, $notes = null) {
    try {
        $pdo->beginTransaction();
        
        // Vérifier si la facture existe déjà
        $stmt = $pdo->prepare("SELECT id FROM factures WHERE commande_id = ?");
        $stmt->execute([$commande_id]);
        if ($stmt->fetch()) {
            throw new Exception("Une facture existe déjà pour cette commande.");
        }
        
        // Générer le numéro
        $numero_facture = generer_numero_facture($pdo, $commande_id);
        
        // Créer la facture
        $stmt = $pdo->prepare("
            INSERT INTO factures (commande_id, numero_facture, genere_par, statut, notes) 
            VALUES (?, ?, ?, 'validee', ?)
        ");
        $stmt->execute([$commande_id, $numero_facture, $genere_par, $notes]);
        $facture_id = $pdo->lastInsertId();
        
        // Mettre à jour la commande
        $stmt = $pdo->prepare("UPDATE commandes SET facture_id = ? WHERE id = ?");
        $stmt->execute([$facture_id, $commande_id]);
        
        // Log l'activité
        log_activity($pdo, 'Génération facture', 'factures', $facture_id, "Facture $numero_facture pour commande #$commande_id");
        
        $pdo->commit();
        return $facture_id;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function get_facture_by_commande($pdo, $commande_id) {
    $stmt = $pdo->prepare("
        SELECT f.*, u.nom as generateur_nom 
        FROM factures f
        LEFT JOIN utilisateurs u ON f.genere_par = u.id
        WHERE f.commande_id = ?
    ");
    $stmt->execute([$commande_id]);
    return $stmt->fetch();
}

// =============================================
// FONCTIONS MESSAGES FLASH
// =============================================
function set_flash_message($message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'content' => $message,
        'type' => $type
    ];
}

function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

function display_message() {
    $flash = get_flash_message();
    if ($flash) {
        echo '<div class="alert alert-' . htmlspecialchars($flash['type']) . '">' . 
             htmlspecialchars($flash['content']) . '</div>';
    }
}

// =============================================
// FONCTIONS HELPER STATUTS
// =============================================
function get_status_label($statut) {
    $statuts = [
        'en_attente' => 'En attente',
        'confirmee' => 'Confirmée',
        'en_livraison' => 'En livraison',
        'livree' => 'Livrée',
        'annulee' => 'Annulée'
    ];
    return $statuts[$statut] ?? ucfirst($statut);
}

function get_status_class($statut) {
    $classes = [
        'en_attente' => 'warning',
        'confirmee' => 'info',
        'en_livraison' => 'primary',
        'livree' => 'success',
        'annulee' => 'danger'
    ];
    return $classes[$statut] ?? 'secondary';
}

function get_mode_paiement_label($mode) {
    $modes = [
        'cod' => 'Paiement à la livraison',
        'airtel' => 'Airtel Money',
        'moov' => 'Moov Money',
        'carte' => 'Carte bancaire'
    ];
    return $modes[$mode] ?? ucfirst($mode);
}

function get_role_label($role) {
    $roles = [
        'client' => 'Client',
        'admin' => 'Administrateur',
        'super_admin' => 'Super Administrateur',
        'livreur' => 'Livreur'
    ];
    return $roles[$role] ?? ucfirst($role);
}

// =============================================
// PROTECTION CSRF
// =============================================
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function validate_csrf_token() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        return false;
    }
    
    return true;
}

// =============================================
// FONCTIONS UTILITAIRES
// =============================================
function format_date($date) {
    return date('d/m/Y à H:i', strtotime($date));
}

function format_price($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}

function truncate_text($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}