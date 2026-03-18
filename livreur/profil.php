<?php
// =============================================
// livreur/profil.php — VERSION AMÉLIORÉE
// =============================================

define('AUTH_CHECKED', true);
require_once 'includes/auth_check.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom                   = trim($_POST['nom'] ?? '');
    $email                 = trim($_POST['email'] ?? '');
    $telephone             = trim($_POST['telephone'] ?? '');
    $mot_de_passe          = $_POST['mot_de_passe'] ?? '';
    $confirmer_mot_de_passe = $_POST['confirmer_mot_de_passe'] ?? '';

    if (empty($nom))                                    $errors[] = "Le nom est requis.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'adresse email est invalide.";
    if (empty($telephone))                              $errors[] = "Le numéro de téléphone est requis.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
        $stmt->execute([$email, $livreur_id]);
        if ($stmt->fetch()) $errors[] = "Cette adresse email est déjà utilisée.";
    }

    if (!empty($mot_de_passe)) {
        if ($mot_de_passe !== $confirmer_mot_de_passe) $errors[] = "Les mots de passe ne correspondent pas.";
        elseif (strlen($mot_de_passe) < 6)             $errors[] = "Le mot de passe doit faire au moins 6 caractères.";
    }

    if (empty($errors)) {
        $fields = ['nom' => $nom, 'email' => $email, 'telephone' => $telephone];
        $sql    = "UPDATE utilisateurs SET nom=:nom, email=:email, telephone=:telephone";

        if (!empty($mot_de_passe)) {
            $fields['mot_de_passe'] = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $sql .= ", mot_de_passe=:mot_de_passe";
        }

        $sql .= " WHERE id=:id";
        $fields['id'] = $livreur_id;

        try {
            $pdo->prepare($sql)->execute($fields);
            $_SESSION['user']['nom']       = $nom;
            $_SESSION['user']['email']     = $email;
            $_SESSION['user']['telephone'] = $telephone;
            set_flash_message(" Profil mis à jour avec succès !", "success");
            redirect('profil.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = "Erreur : " . $e->getMessage();
        }
    }
}

$stmt = $pdo->prepare("SELECT nom, email, telephone, date_creation FROM utilisateurs WHERE id = ?");
$stmt->execute([$livreur_id]);
$livreur = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id = ? AND statut = 'livree'");
$stmt->execute([$livreur_id]);
$total_livrees = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(montant_total) FROM commandes WHERE livreur_id = ? AND statut = 'livree'");
$stmt->execute([$livreur_id]);
$total_encaisse = $stmt->fetchColumn() ?? 0;

// Niveau livreur
if     ($total_livrees >= 100) { $niveau = '⭐⭐⭐ Expert';    $niveau_color = '#92400e'; }
elseif ($total_livrees >= 50)  { $niveau = '⭐⭐ Confirmé';   $niveau_color = '#065f46'; }
elseif ($total_livrees >= 10)  { $niveau = '⭐ Actif';        $niveau_color = '#1e40af'; }
else                           { $niveau = ' Débutant';     $niveau_color = '#44403c'; }

include 'includes/header.php';
?>

<div class="content">

    <?php display_message(); ?>

    <!-- Hero profil -->
    <div class="livreur-hero" style="margin-bottom:2.5rem;">
        <div class="hero-inner">
            <div class="avatar"> </div>
            <div>
                <h1><?= htmlspecialchars($livreur['nom']) ?></h1>
                <p class="subtitle">
                     Livreur officiel - Membre depuis le
                    <strong><?= date('d/m/Y', strtotime($livreur['date_creation'])) ?></strong>
                </p>
                <div class="status-dot" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.25);color:white;">
                    <?= $niveau ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong> Erreurs :</strong>
            <ul style="margin:.5rem 0 0 1.5rem;">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:2rem;align-items:start;">

        <!-- Formulaire -->
        <div class="card" style="padding:2rem;">
            <h3 class="section-heading" style="margin-bottom:1.75rem;"> Modifier mes informations</h3>

            <form action="profil.php" method="POST">

                <div class="form-group">
                    <label for="nom">Nom complet *</label>
                    <input type="text" id="nom" name="nom" required class="form-control"
                           value="<?= htmlspecialchars($_POST['nom'] ?? $livreur['nom']) ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required class="form-control"
                           value="<?= htmlspecialchars($_POST['email'] ?? $livreur['email']) ?>">
                </div>

                <div class="form-group">
                    <label for="telephone">Téléphone *</label>
                    <input type="tel" id="telephone" name="telephone" required class="form-control"
                           value="<?= htmlspecialchars($_POST['telephone'] ?? $livreur['telephone']) ?>">
                </div>

                <hr style="margin:1.75rem 0;">

                <h4 style="font-family:var(--font-display);font-size:1rem;font-weight:700;color:var(--mid);margin-bottom:1.25rem;">
                     Changer le mot de passe <span style="font-weight:400;font-size:.85rem;">(facultatif)</span>
                </h4>

                <div class="form-group">
                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                           placeholder="Laisser vide pour ne pas changer" class="form-control">
                </div>

                <div class="form-group">
                    <label for="confirmer_mot_de_passe">Confirmer le mot de passe</label>
                    <input type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe"
                           class="form-control">
                </div>

                <button type="submit" class="btn btn-primary btn-full" style="margin-top:1.25rem;">
                     Enregistrer les modifications
                </button>
            </form>
        </div>

        <!-- Stats personnelles -->
        <div style="display:flex;flex-direction:column;gap:1.25rem;">

            <div class="card" style="padding:1.75rem;background:linear-gradient(135deg,#d1fae5,#a7f3d0);text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:.5rem;"></div>
                <div style="font-family:var(--font-display);font-size:2.5rem;font-weight:800;color:#065f46;line-height:1;"><?= $total_livrees ?></div>
                <div style="color:#065f46;font-weight:600;font-size:.85rem;text-transform:uppercase;letter-spacing:.05em;margin-top:.4rem;">Livraisons réussies</div>
            </div>

            <div class="card" style="padding:1.75rem;background:linear-gradient(135deg,#fef3c7,#fde68a);text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:.5rem;"></div>
                <div style="font-family:var(--font-display);font-size:1.5rem;font-weight:800;color:#92400e;line-height:1;"><?= number_format($total_encaisse, 0, ',', ' ') ?></div>
                <div style="color:#92400e;font-size:.75rem;margin-top:.2rem;">FCFA encaissés</div>
            </div>

            <div class="card" style="padding:1.75rem;text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:.75rem;"></div>
                <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin-bottom:.5rem;">Votre niveau</div>
                <div style="display:inline-block;background:var(--charcoal);color:var(--amber);font-family:var(--font-display);font-weight:700;padding:.4rem 1.1rem;border-radius:20px;font-size:.9rem;">
                    <?= $niveau ?>
                </div>
                <?php if ($total_livrees < 100): ?>
                <div style="margin-top:.75rem;font-size:.8rem;color:var(--muted);">
                    <?php
                    $next = $total_livrees < 10 ? 10 : ($total_livrees < 50 ? 50 : 100);
                    $remaining = $next - $total_livrees;
                    echo "Plus que $remaining livraison" . ($remaining > 1 ? 's' : '') . " pour le niveau suivant";
                    ?>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>