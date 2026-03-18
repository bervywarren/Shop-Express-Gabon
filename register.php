<?php
require_once 'includes/config.php';
if (is_logged_in()) redirect('index.php');
$page_title = 'Créer un compte';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom  = trim($_POST['nom']  ?? '');
    $mail = trim($_POST['email'] ?? '');
    $tel  = trim($_POST['telephone'] ?? '');
    $mdp  = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['mot_de_passe2'] ?? '';

    if (!$nom || !filter_var($mail, FILTER_VALIDATE_EMAIL) || !$tel || strlen($mdp) < 6) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Tous les champs sont requis (mot de passe min. 6 caractères).</div>';
    } elseif ($mdp !== $mdp2) {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Les mots de passe ne correspondent pas.</div>';
    } else {
        $chk = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=?");
        $chk->execute([$mail]);
        if ($chk->fetch()) {
            $message = '<div class="alert alert-warning"><i class="fas fa-exclamation-circle"></i> Cet email est déjà utilisé. <a href="login.php">Connectez-vous</a></div>';
        } else {
            $pdo->prepare("INSERT INTO utilisateurs (nom,email,telephone,mot_de_passe,role) VALUES (?,?,?,?,?)")
                ->execute([$nom, $mail, $tel, hash_password($mdp), 'client']);
            $id = $pdo->lastInsertId();
            $_SESSION['user'] = ['id'=>$id,'nom'=>$nom,'email'=>$mail,'telephone'=>$tel,'role'=>'client'];
            log_activity($pdo, 'Inscription marketplace', 'utilisateurs', $id);
            set_flash_message("Bienvenue sur GabonMarket, $nom !", "success");
            redirect('index.php');
        }
    }
}

include 'includes/header.php';
?>
<div class="mp-container" style="max-width:480px;padding-top:2rem;padding-bottom:3rem;">
    <div style="text-align:center;margin-bottom:2rem;">
        <div style="font-size:2.5rem;margin-bottom:.75rem;"></div>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:.35rem;">Créer un compte</h1>
        <p style="color:var(--tx3);font-size:.875rem;">Achetez auprès de vendeurs gabonais vérifiés</p>
    </div>
    <?= $message ?>
    <div class="mp-card">
        <div class="mp-card-body">
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nom complet *</label>
                    <input type="text" name="nom" required class="form-control" placeholder="Prénom Nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem;">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" required class="form-control" placeholder="email@exemple.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone *</label>
                        <input type="tel" name="telephone" required class="form-control" placeholder="+241 07…" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mot de passe *</label>
                        <input type="password" name="mot_de_passe" required class="form-control" placeholder="••••••••" minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirmer *</label>
                        <input type="password" name="mot_de_passe2" required class="form-control" placeholder="••••••••">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:.5rem;">
                    <i class="fas fa-user-plus"></i> Créer mon compte
                </button>
            </form>
        </div>
    </div>
    <p style="text-align:center;margin-top:1.5rem;font-size:.875rem;color:var(--tx3);">
        Déjà un compte ? <a href="login.php" style="color:var(--gold);font-weight:600;">Se connecter</a>
    </p>
    <p style="text-align:center;margin-top:.5rem;font-size:.82rem;color:var(--tx4);">
        Votre compte ShopExpress fonctionne ici aussi.
    </p>
</div>
<?php include 'includes/footer.php'; ?>