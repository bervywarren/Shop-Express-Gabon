<?php
// =============================================
// login.php - Système de connexion sécurisé
// =============================================

require_once 'includes/config.php';

// Rediriger si déjà connecté selon le rôle (Correction de la redirection automatique)
if (is_logged_in()) {
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'super_admin' || $role === 'admin') {
        redirect('admin/index.php');
    } elseif ($role === 'livreur') {
        redirect('livreur/index.php');
    } else {
        redirect('profiluser.php');
    }
}

$message = '';

// Message de succès d'inscription
if (isset($_GET['success']) && $_GET['success'] === 'register') {
    $message = '<div class="alert alert-success">Inscription réussie ! Vous pouvez maintenant vous connecter.</div>';
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $mot_de_passe === '') {
        $message = '<div class="alert alert-danger">Veuillez remplir tous les champs.</div>';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {

                // SÉCURITÉ : Régénérer l'ID de session après une authentification réussie
                session_regenerate_id(true);

                // Initialisation de la session avec toutes les données nécessaires
                $_SESSION['user'] = [
                    'id'        => $user['id'],
                    'nom'       => $user['nom'],
                    'email'     => $user['email'],
                    'telephone' => $user['telephone'] ?? '',
                    'role'      => $user['role'], // Très important pour check_super_admin_access()
                ];

                set_flash_message("Bienvenue {$user['nom']} !", "success");

                // Redirection robuste selon le rôle
                switch ($user['role']) {
                    case 'super_admin':
                    case 'admin':
                        redirect('admin/index.php');
                        break;
                    case 'livreur':
                        redirect('livreur/index.php');
                        break;
                    default:
                        redirect('index.php');
                        break;
                }

            } else {
                $message = '<div class="alert alert-danger">Email ou mot de passe incorrect.</div>';
            }

        } catch (PDOException $e) {
            error_log('Erreur connexion : ' . $e->getMessage());
            $message = '<div class="alert alert-danger">Erreur interne du système.</div>';
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-box">
        <div style="text-align:center; margin-bottom: 1.5rem;">
            <div style="display:inline-flex; align-items:center; justify-content:center; width:60px; height:60px; background: linear-gradient(135deg, #1e1b4b, #4f46e5); border-radius: 16px; margin-bottom: 1rem; box-shadow: 0 8px 20px rgba(30,27,75,.3);">
                <i class="fas fa-shopping-bag" style="color: #fbbf24; font-size: 1.5rem;"></i>
            </div>
        </div>
        <h2>Connexion</h2>

        <?= $message ?>

        <form method="POST" action="login.php" style="margin-top: 1.5rem;">
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope" style="margin-right:.4rem; color: var(--primary-light);"></i>Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    class="form-control"
                    placeholder="votre@email.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="mot_de_passe"><i class="fas fa-lock" style="margin-right:.4rem; color: var(--primary-light);"></i>Mot de passe</label>
                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    required
                    class="form-control"
                    placeholder="••••••••"
                >
            </div>

            <button type="submit" class="btn btn-primary w-full" style="margin-top: 1.5rem; padding: .875rem; font-size: 1rem; width: 100%;">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </button>
        </form>

        <div style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--gray-100);">
            <p style="color: var(--gray-400); font-size: .9375rem; margin-bottom: .75rem;">Pas encore de compte ?</p>
            <a href="register.php" class="btn btn-secondary">
                <i class="fas fa-user-plus"></i> Créer un compte
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>