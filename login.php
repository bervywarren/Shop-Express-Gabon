<?php
// =============================================
// marketplace/login.php — Connexion unifiée
// Même session que ShopExpress
// =============================================
require_once 'includes/config.php';

if (is_logged_in()) redirect('index.php');

$page_title = 'Connexion';
$message    = '';
$redirect   = $_GET['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    if (!$email || !$mdp) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Email et mot de passe requis.</div>';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && verify_password($mdp, $user['mot_de_passe'])) {
            $_SESSION['user'] = [
                'id'        => $user['id'],
                'nom'       => $user['nom'],
                'email'     => $user['email'],
                'telephone' => $user['telephone'],
                'role'      => $user['role'],
            ];
            log_activity($pdo, 'Connexion marketplace', 'utilisateurs', $user['id']);

            // Redirection selon rôle
            if ($user['role'] === 'vendeur')      redirect('vendor/index.php');
            elseif ($user['role'] === 'admin' || $user['role'] === 'super_admin') redirect('../ecommerce/admin/index.php');
            else redirect($redirect);
        } else {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Email ou mot de passe incorrect.</div>';
        }
    }
}

include 'includes/header.php';
?>

<div class="mp-container" style="max-width:440px;padding-top:2rem;padding-bottom:3rem;">
    <div style="text-align:center;margin-bottom:2rem;">
        <div style="font-size:2.5rem;margin-bottom:.75rem;">Hey</div>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:.35rem;">Bon retour !</h1>
        <p style="color:var(--tx3);font-size:.875rem;">Connectez-vous à votre compte GabonMarket</p>
    </div>

    <?= $message ?>

    <div class="mp-card">
        <div class="mp-card-body">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Adresse email</label>
                    <input type="email" name="email" required class="form-control"
                           placeholder="votre@email.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Mot de passe</label>
                    <div style="position:relative;">
                        <input type="password" id="pwd" name="mot_de_passe" required class="form-control"
                               placeholder="••••••••" style="padding-right:2.75rem;">
                        <button type="button" onclick="togglePwd()" style="
                            position:absolute;right:.75rem;top:50%;transform:translateY(-50%);
                            background:none;border:none;color:var(--tx3);cursor:pointer;font-size:.85rem;
                        "><i class="fas fa-eye" id="eyeIcon"></i></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:.75rem;">
                    <i class="fas fa-right-to-bracket"></i> Se connecter
                </button>
            </form>
        </div>
    </div>

    <p style="text-align:center;margin-top:1.5rem;font-size:.875rem;color:var(--tx3);">
        Pas encore de compte ?
        <a href="register.php" style="color:var(--gold);font-weight:600;">Créer un compte</a>
    </p>
    <p style="text-align:center;margin-top:.5rem;font-size:.82rem;color:var(--tx4);">
        Vendeur ?
        <a href="devenir-vendeur.php" style="color:var(--tx3);">Ouvrir ma boutique</a>
    </p>

    <!-- Interconnexion ShopExpress -->
    <div style="margin-top:2rem;padding:1rem;background:var(--bd-lt);border-radius:var(--radius);text-align:center;font-size:.78rem;color:var(--tx3);">
        <i class="fas fa-info-circle" style="color:var(--gold);"></i>
        Votre compte ShopExpress fonctionne aussi ici - même identifiants.
    </div>
</div>

<script>
function togglePwd() {
    const pwd = document.getElementById('pwd');
    const icon = document.getElementById('eyeIcon');
    pwd.type = pwd.type === 'password' ? 'text' : 'password';
    icon.className = pwd.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>

<?php include 'includes/footer.php'; ?>