<?php
// logout.php — Déconnexion universelle (clients, admins, livreurs)
require_once 'includes/config.php';

// ── Si c'est un livreur, le marquer hors ligne ──────────────────
if (is_logged_in() && is_livreur()) {
    try {
        $col = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'en_ligne'")->fetchAll();
        if (!empty($col)) {
            $pdo->prepare("UPDATE utilisateurs SET en_ligne = 0 WHERE id = ?")
                ->execute([$_SESSION['user']['id']]);
        }
    } catch (Exception $e) {
        error_log("Logout en_ligne: " . $e->getMessage());
    }
}

session_unset();
session_destroy();

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

session_start();
set_flash_message("Vous avez été déconnecté. À bientôt !", "info");
redirect('login.php');