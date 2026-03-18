<?php
/**
 * =============================================
 * GÉNÉRATEUR DE MOT DE PASSE ADMIN
 * À exécuter UNE FOIS pour créer le nouvel admin
 * =============================================
 * 
 * Instructions:
 * 1. Créer un fichier "create_admin.php" à la racine
 * 2. Copier ce code dedans
 * 3. Accéder à: http://localhost/ecommerce/create_admin.php
 * 4. SUPPRIMER le fichier après utilisation !
 */

require_once 'includes/config.php';

// SÉCURITÉ: Commenter cette ligne après la première exécution
// die("Script désactivé pour raisons de sécurité");

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Création Administrateur</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
        }
        h1 {
            color: #667eea;
            margin-bottom: 2rem;
        }
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #10b981;
            margin: 1rem 0;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #ef4444;
            margin: 1rem 0;
        }
        .info {
            background: #dbeafe;
            color: #1e40af;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
            margin: 1rem 0;
        }
        .credentials {
            background: #f3f4f6;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1rem 0;
            font-family: monospace;
        }
        .warning {
            background: #fef3c7;
            color: #92400e;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #f59e0b;
            margin: 1rem 0;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class='container'>";

echo "<h1> Création du Compte Administrateur</h1>";

try {
    // 1. Supprimer tous les anciens admins
    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE role = 'admin'");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    
    echo "<div class='info'>✓ $deleted ancien(s) administrateur(s) supprimé(s)</div>";
    
    // 2. Créer le nouvel admin
    $nom = "Administrateur Principal";
    $email = "admin@shopexpress.ga";
    $telephone = "+241 07 00 00 00";
    $mot_de_passe = "Admin2025!";
    
    // Hasher le mot de passe
    $password_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
    
    // Insérer
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role, date_creation) 
        VALUES (?, ?, ?, ?, 'admin', NOW())
    ");
    $stmt->execute([$nom, $email, $telephone, $password_hash]);
    
    $admin_id = $pdo->lastInsertId();
    
    echo "<div class='success'>
        <h3>✓ Administrateur créé avec succès !</h3>
        <p>ID: #$admin_id</p>
    </div>";
    
    echo "<div class='credentials'>
        <h3>📋 Identifiants de connexion:</h3>
        <p><strong>Email:</strong> $email</p>
        <p><strong>Mot de passe:</strong> $mot_de_passe</p>
        <p><strong>URL de connexion:</strong> <a href='login.php'>http://localhost/ecommerce/login.php</a></p>
    </div>";
    
    // Vérifier la connexion
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($mot_de_passe, $admin['mot_de_passe'])) {
        echo "<div class='success'>
            ✓ Vérification réussie : Le mot de passe fonctionne correctement !
        </div>";
    } else {
        echo "<div class='error'>
             Erreur de vérification du mot de passe
        </div>";
    }
    
    echo "<div class='warning'>
         IMPORTANT : Pour des raisons de sécurité, SUPPRIMEZ ce fichier immédiatement !<br>
        Commande : <code>rm create_admin.php</code> ou supprimez-le manuellement
    </div>";
    
    echo "<div class='info'>
        <h3>Étapes suivantes:</h3>
        <ol>
            <li>Notez vos identifiants (email et mot de passe)</li>
            <li>SUPPRIMEZ ce fichier create_admin.php</li>
            <li>Connectez-vous à <a href='login.php'>login.php</a></li>
            <li>Changez votre mot de passe depuis votre profil admin</li>
        </ol>
    </div>";
    
} catch (PDOException $e) {
    echo "<div class='error'>
        <h3> Erreur de base de données</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
    </div>";
}

echo "</div></body></html>";
?>