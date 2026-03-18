<?php
require_once 'includes/config.php';
if (!is_logged_in()) { set_flash_message("Connectez-vous pour accéder à votre profil.", "danger"); redirect('login.php'); }
$page_title = 'Mon profil';
$client_id  = get_user_id();
$message    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profil') {
        $nom = trim($_POST['nom'] ?? '');
        $tel = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if (!$nom || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$tel) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Tous les champs sont requis.</div>';
        } else {
            $chk = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=? AND id!=?");
            $chk->execute([$email, $client_id]);
            if ($chk->fetch()) {
                $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Cet email est déjà utilisé.</div>';
            } else {
                $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=? WHERE id=?")
                    ->execute([$nom,$email,$tel,$client_id]);
                $_SESSION['user']['nom']       = $nom;
                $_SESSION['user']['email']     = $email;
                $_SESSION['user']['telephone'] = $tel;
                set_flash_message("Profil mis à jour !", "success");
                redirect('profil.php');
            }
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (strlen($new) < 6) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Mot de passe min. 6 caractères.</div>';
        } elseif ($new !== $confirm) {
            $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Les mots de passe ne correspondent pas.</div>';
        } else {
            $row = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id=?");
            $row->execute([$client_id]);
            if (!password_verify($current, $row->fetchColumn())) {
                $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Mot de passe actuel incorrect.</div>';
            } else {
                $pdo->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")
                    ->execute([hash_password($new), $client_id]);
                set_flash_message("Mot de passe modifié !", "success");
                redirect('profil.php');
            }
        }
    }
}

$user = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
$user->execute([$client_id]);
$user = $user->fetch();

// Stats client
$nb_cmds  = $pdo->prepare("SELECT COUNT(*) FROM commandes_mp WHERE client_id=?"); $nb_cmds->execute([$client_id]); $nb_cmds = $nb_cmds->fetchColumn();
$nb_shop  = $pdo->prepare("SELECT COUNT(*) FROM commandes   WHERE utilisateur_id=?"); $nb_shop->execute([$client_id]); $nb_shop = $nb_shop->fetchColumn();

include 'includes/header.php';
?>
<div class="mp-container" style="max-width:820px;padding-top:1.5rem;">
    <!-- Barre navigation -->
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap;">
        <button onclick="history.back()" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;cursor:pointer;font-family:'Inter',sans-serif;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-arrow-left"></i> Retour
        </button>
        <a href="<?= MP_BASE ?>mes-commandes.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--bd);border-radius:var(--radius-sm);background:var(--white);color:var(--tx2);font-size:.8rem;font-weight:600;text-decoration:none;transition:all .15s;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--bd)';this.style.color='var(--tx2)'">
            <i class="fas fa-box"></i> Mes commandes
        </a>
        <?php if (is_vendeur()): ?>
        <a href="<?= MP_BASE ?>vendor/index.php" style="display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .9rem;border:1px solid var(--gold);border-radius:var(--radius-sm);background:var(--gold);color:#fff;font-size:.8rem;font-weight:700;text-decoration:none;margin-left:auto;">
            <i class="fas fa-store"></i> Mon espace vendeur
        </a>
        <?php endif; ?>
    </div>
    <h1 style="font-size:1.4rem;font-weight:800;margin-bottom:2rem;">
        <i class="fas fa-user-circle" style="color:var(--gold);"></i> Mon compte
    </h1>

    <?= $message ?>

    <!-- Stats rapides -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1.1rem;text-align:center;border-top:3px solid var(--gold);">
            <div style="font-size:1.5rem;margin-bottom:.25rem;"></div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.4rem;color:var(--tx1);"><?= $nb_cmds ?></div>
            <div style="font-size:.75rem;color:var(--tx3);">Commandes Marketplace</div>
        </div>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1.1rem;text-align:center;border-top:3px solid #6366f1;">
            <div style="font-size:1.5rem;margin-bottom:.25rem;"></div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.4rem;color:var(--tx1);"><?= $nb_shop ?></div>
            <div style="font-size:.75rem;color:var(--tx3);">Commandes ShopExpress</div>
        </div>
        <div style="background:var(--white);border:1px solid var(--bd);border-radius:var(--radius-lg);padding:1.1rem;text-align:center;border-top:3px solid var(--green);">
            <div style="font-size:1.5rem;margin-bottom:.25rem;"></div>
            <div style="font-family:'Montserrat',sans-serif;font-weight:800;font-size:1rem;color:var(--tx1);"><?= date('d/m/Y', strtotime($user['date_creation'])) ?></div>
            <div style="font-size:.75rem;color:var(--tx3);">Membre depuis</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">

        <!-- Modifier infos -->
        <div class="mp-card">
            <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-user-pen"></i> Mes informations</div></div>
            <div class="mp-card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profil">
                    <div class="form-group">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="nom" required class="form-control" value="<?= htmlspecialchars($user['nom']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" required class="form-control" value="<?= htmlspecialchars($user['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone *</label>
                        <input type="tel" name="telephone" required class="form-control" value="<?= htmlspecialchars($user['telephone']) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </form>
            </div>
        </div>

        <!-- Changer mot de passe -->
        <div class="mp-card">
            <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-lock"></i> Mot de passe</div></div>
            <div class="mp-card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label class="form-label">Mot de passe actuel *</label>
                        <input type="password" name="current_password" required class="form-control" placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nouveau mot de passe *</label>
                        <input type="password" name="new_password" required class="form-control" placeholder="Min. 6 caractères" minlength="6">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirmer *</label>
                        <input type="password" name="confirm_password" required class="form-control" placeholder="••••••••">
                    </div>
                    <button type="submit" class="btn btn-secondary btn-full">
                        <i class="fas fa-key"></i> Changer le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Liens rapides -->
    <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:1.5rem;">
        <a href="mes-commandes.php" class="btn btn-secondary"><i class="fas fa-box"></i> Mes commandes</a>
        <a href="panier.php" class="btn btn-secondary"><i class="fas fa-shopping-cart"></i> Mon panier</a>
        <?php if (!is_vendeur()): ?>
        <a href="devenir-vendeur.php" class="btn btn-primary"><i class="fas fa-store"></i> Devenir vendeur</a>
        <?php endif; ?>
        <a href="<?= SHOP_URL ?>/profiluser.php" class="btn btn-secondary" style="color:#6366f1;border-color:#6366f1;" target="_blank">
            <i class="fas fa-store"></i> Profil ShopExpress
        </a>
    </div>
</div>
<?php include 'includes/footer.php'; ?>