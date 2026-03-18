<?php
session_start();

// Détruire toutes les variables de session liées au livreur
unset($_SESSION['livreur_id']);
unset($_SESSION['livreur_nom']);
unset($_SESSION['livreur_telephone']);
unset($_SESSION['user_type']);

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion
header('Location: ../auth/login.php');
exit();
?>