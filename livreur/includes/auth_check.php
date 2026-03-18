<?php
/**
 * livreur/includes/auth_check.php
 * Authentification + gestion statut en ligne/hors ligne
 */

require_once __DIR__ . '/../../includes/config.php';

// ── Accès réservé aux livreurs ──────────────────────────────────
if (!is_logged_in()) {
    set_flash_message("Vous devez être connecté pour accéder à cette page.", "danger");
    redirect('../login.php');
    exit;
}

if (!is_livreur()) {
    set_flash_message("Accès refusé. Zone réservée aux livreurs.", "danger");
    redirect(is_admin_or_super() ? '../admin/index.php' : '../index.php');
    exit;
}

// ── Variables globales livreur ──────────────────────────────────
$livreur_id        = $_SESSION['user']['id'];
$livreur_nom       = $_SESSION['user']['nom'];
$livreur_email     = $_SESSION['user']['email'];
$livreur_telephone = $_SESSION['user']['telephone'] ?? '';

// ── Migration : ajouter colonne en_ligne si elle n'existe pas ───
try {
    $col = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'en_ligne'")->fetchAll();
    if (empty($col)) {
        $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN en_ligne TINYINT(1) DEFAULT 0 AFTER statut");
    }
} catch (Exception $e) {
    error_log("Migration en_ligne: " . $e->getMessage());
}

// ── Marquer le livreur comme EN LIGNE ───────────────────────────
try {
    $pdo->prepare("UPDATE utilisateurs SET en_ligne = 1 WHERE id = ?")
        ->execute([$livreur_id]);
} catch (Exception $e) {
    error_log("Mise à jour en_ligne: " . $e->getMessage());
}

// ── Récupérer les données complètes du livreur ──────────────────
try {
    $stmt = $pdo->prepare("SELECT statut, en_ligne FROM utilisateurs WHERE id = ? AND role = 'livreur'");
    $stmt->execute([$livreur_id]);
    $livreur_data    = $stmt->fetch();
    $livreur_statut  = $livreur_data['statut']   ?? 'disponible';
    $livreur_en_ligne = (bool)($livreur_data['en_ligne'] ?? true);
} catch (Exception $e) {
    error_log("Récupération données livreur: " . $e->getMessage());
    $livreur_statut   = 'disponible';
    $livreur_en_ligne = true;
}

// ── Livraisons en attente non vues ──────────────────────────────
// (assignées pendant que le livreur était hors ligne)
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM commandes
        WHERE livreur_id = ? AND statut = 'confirmee'
    ");
    $stmt->execute([$livreur_id]);
    $livreur_nouvelles_livraisons = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $livreur_nouvelles_livraisons = 0;
}