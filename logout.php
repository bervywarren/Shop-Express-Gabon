<?php
require_once 'includes/config.php';
// Marquer livreur hors ligne si applicable
if (is_logged_in() && is_livreur()) {
    try {
        $pdo->prepare("UPDATE utilisateurs SET en_ligne=0 WHERE id=?")->execute([get_user_id()]);
    } catch (Exception $e) {}
}
session_unset();
session_destroy();
if (isset($_COOKIE[session_name()])) setcookie(session_name(),'',time()-3600,'/');
session_start();
set_flash_message("Vous avez été déconnecté. À bientôt !", "info");
redirect('login.php');