<?php
/**
 * =============================================
 * CRÉATION DES COMPTES ADMINISTRATEURS
 * =============================================
 * 
 * Instructions:
 * 1. Créez un fichier "setup_admin.php" à la racine
 * 2. Copiez ce code dedans
 * 3. Accédez à: http://localhost/ecommerce/setup_admin.php
 * 4. SUPPRIMEZ le fichier après utilisation !
 */

require_once 'includes/config.php';

//  SÉCURITÉ: Décommentez cette ligne après la première utilisation
// die("Script désactivé pour raisons de sécurité. Supprimez ce fichier.");

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Création Administrateurs</title>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .container {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 800px;
            width: 100%;
        }
        
        h1 {
            color: #667eea;
            margin-bottom: 2rem;
            text-align: center;
            font-size: 2rem;
        }
        
        .alert {
            padding: 1.25rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border-left: 5px solid;
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            border-color: #10b981;
        }
        
        .error {
            background: #fee2e2;
            color: #991b1b;
            border-color: #ef4444;
        }
        
        .info {
            background: #dbeafe;
            color: #1e40af;
            border-color: #3b82f6;
        }
        
        .warning {
            background: #fef3c7;
            color: #92400e;
            border-color: #f59e0b;
        }
        
        .credentials-box {
            background: #f9fafb;
            padding: 2rem;
            border-radius: 12px;
            margin: 1.5rem 0;
            border: 2px solid #e5e7eb;
        }
        
        .credential-item {
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background: white;
            border-radius: 8px;
            border-left: 4px solid;
        }
        
        .credential-item.super-admin {
            border-color: #dc2626;
        }
        
        .credential-item.admin {
            border-color: #6366f1;
        }
        
        .credential-item h3 {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .credential-row {
            display: flex;
            margin-bottom: 0.75rem;
            font-family: 'Courier New', monospace;
        }
        
        .credential-row .label {
            font-weight: 600;
            width: 150px;
            color: #6b7280;
        }
        
        .credential-row .value {
            color: #1f2937;
            font-weight: 500;
        }
        
        .copy-btn {
            background: #6366f1;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            margin-left: 1rem;
        }
        
        .copy-btn:hover {
            background: #4f46e5;
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        code {
            background: #1f2937;
            color: #10b981;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class='container'>";

echo "<h1><i class='fas fa-shield-alt'></i> Configuration des Administrateurs</h1>";

try {
    // 1. Vérifier/Créer le rôle super_admin
    $pdo->exec("ALTER TABLE utilisateurs MODIFY COLUMN role ENUM('client', 'admin', 'super_admin', 'livreur') DEFAULT 'client'");
    
    echo "<div class='alert info'>
        <i class='fas fa-check-circle'></i> Rôle 'super_admin' vérifié/ajouté avec succès
    </div>";
    
    // 2. Supprimer les anciens admins
    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE role IN ('admin', 'super_admin')");
    $stmt->execute();
    $deleted = $stmt->rowCount();
    
    echo "<div class='alert info'>
        <i class='fas fa-trash-alt'></i> $deleted ancien(s) administrateur(s) supprimé(s)
    </div>";
    
    // 3. DÉFINIR LES MOTS DE PASSE (modifiables ici)
    $super_admin_password = "SuperAdmin2025";
    $admin_password = "Admin2025";
    
    // 4. Créer le SUPER ADMIN
    $super_hash = password_hash($super_admin_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role, date_creation) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        'Super Administrateur',
        'superadmin@shopexpress.ga',
        '+241 07 00 00 01',
        $super_hash,
        'super_admin'
    ]);
    $super_id = $pdo->lastInsertId();
    
    // Vérifier que ça marche
    $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
    $stmt->execute([$super_id]);
    $test_hash = $stmt->fetchColumn();
    $super_verify = password_verify($super_admin_password, $test_hash);
    
    // 5. Créer l'ADMIN
    $admin_hash = password_hash($admin_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role, date_creation) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        'Administrateur Principal',
        'admin@shopexpress.ga',
        '+241 07 00 00 00',
        $admin_hash,
        'admin'
    ]);
    $admin_id = $pdo->lastInsertId();
    
    // Vérifier que ça marche
    $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
    $stmt->execute([$admin_id]);
    $test_hash = $stmt->fetchColumn();
    $admin_verify = password_verify($admin_password, $test_hash);
    
    echo "<div class='alert success'>
        <h3><i class='fas fa-check-circle'></i> Comptes créés avec succès !</h3>
    </div>";
    
    // Afficher les identifiants
    echo "<div class='credentials-box'>
        <h2 style='margin-bottom: 1.5rem; color: #1f2937;'>
            <i class='fas fa-key'></i> Identifiants de Connexion
        </h2>
        
        <!-- SUPER ADMIN -->
        <div class='credential-item super-admin'>
            <h3 style='color: #dc2626;'>
                <i class='fas fa-crown'></i> SUPER ADMINISTRATEUR
                " . ($super_verify ? "<span style='color: #10b981; margin-left: 1rem;'><i class='fas fa-check-circle'></i> Vérifié</span>" : "<span style='color: #ef4444; margin-left: 1rem;'><i class='fas fa-times-circle'></i> Erreur</span>") . "
            </h3>
            <div class='credential-row'>
                <span class='label'>Email :</span>
                <span class='value'>superadmin@shopexpress.ga</span>
                <button class='copy-btn' onclick=\"copyText('superadmin@shopexpress.ga')\">
                    <i class='fas fa-copy'></i> Copier
                </button>
            </div>
            <div class='credential-row'>
                <span class='label'>Mot de passe :</span>
                <span class='value'>$super_admin_password</span>
                <button class='copy-btn' onclick=\"copyText('$super_admin_password')\">
                    <i class='fas fa-copy'></i> Copier
                </button>
            </div>
            <div class='credential-row'>
                <span class='label'>ID :</span>
                <span class='value'>#$super_id</span>
            </div>
        </div>
        
        <!-- ADMIN -->
        <div class='credential-item admin'>
            <h3 style='color: #6366f1;'>
                <i class='fas fa-user-shield'></i> ADMINISTRATEUR
                " . ($admin_verify ? "<span style='color: #10b981; margin-left: 1rem;'><i class='fas fa-check-circle'></i> Vérifié</span>" : "<span style='color: #ef4444; margin-left: 1rem;'><i class='fas fa-times-circle'></i> Erreur</span>") . "
            </h3>
            <div class='credential-row'>
                <span class='label'>Email :</span>
                <span class='value'>admin@shopexpress.ga</span>
                <button class='copy-btn' onclick=\"copyText('admin@shopexpress.ga')\">
                    <i class='fas fa-copy'></i> Copier
                </button>
            </div>
            <div class='credential-row'>
                <span class='label'>Mot de passe :</span>
                <span class='value'>$admin_password</span>
                <button class='copy-btn' onclick=\"copyText('$admin_password')\">
                    <i class='fas fa-copy'></i> Copier
                </button>
            </div>
            <div class='credential-row'>
                <span class='label'>ID :</span>
                <span class='value'>#$admin_id</span>
            </div>
        </div>
    </div>";
    
    echo "<div class='alert warning'>
        <h3><i class='fas fa-exclamation-triangle'></i> TRÈS IMPORTANT - Sécurité</h3>
        <ol style='margin-left: 1.5rem; margin-top: 1rem; line-height: 2;'>
            <li><strong>Notez vos identifiants</strong> ou copiez-les (boutons Copier)</li>
            <li><strong>SUPPRIMEZ ce fichier immédiatement !</strong> Commande: <code>rm setup_admin.php</code></li>
            <li><strong>Testez la connexion</strong> avant de supprimer</li>
            <li><strong>Changez les mots de passe</strong> depuis votre profil après connexion</li>
        </ol>
    </div>";
    
    echo "<div class='alert info'>
        <h3><i class='fas fa-info-circle'></i> Prochaines Étapes</h3>
        <ol style='margin-left: 1.5rem; margin-top: 1rem; line-height: 2;'>
            <li>Testez la connexion Super Admin : <a href='login.php' target='_blank' style='color: #3b82f6;'>login.php</a></li>
            <li>Testez la connexion Admin : <a href='login.php' target='_blank' style='color: #3b82f6;'>login.php</a></li>
            <li>Accédez au Dashboard Super Admin : <a href='admin/superadmin.php' target='_blank' style='color: #3b82f6;'>admin/superadmin.php</a></li>
            <li>SUPPRIMEZ ce fichier setup_admin.php</li>
        </ol>
    </div>";
    
    echo "<div class='actions'>
        <a href='login.php' class='btn btn-primary'>
            <i class='fas fa-sign-in-alt'></i> Tester la Connexion
        </a>
    </div>";
    
} catch (PDOException $e) {
    echo "<div class='alert error'>
        <h3><i class='fas fa-times-circle'></i> Erreur de Base de Données</h3>
        <p style='margin-top: 1rem;'><strong>Message :</strong> " . htmlspecialchars($e->getMessage()) . "</p>
        <p style='margin-top: 0.5rem;'><strong>Vérifiez :</strong></p>
        <ul style='margin-left: 1.5rem; margin-top: 0.5rem;'>
            <li>Que la base de données 'ecommerce_db' existe</li>
            <li>Que la table 'utilisateurs' existe</li>
            <li>Les identifiants de connexion dans config.php</li>
        </ul>
    </div>";
}

echo "
    <script>
        function copyText(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('✓ Copié : ' + text);
            }, function() {
                alert('✗ Erreur lors de la copie');
            });
        }
    </script>
</div>
</body>
</html>";
?>