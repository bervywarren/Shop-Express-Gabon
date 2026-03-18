<?php
// =============================================
// register.php - Inscription (Version Sécurisée)
// =============================================
require_once 'includes/config.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $mot_de_passe_confirm = $_POST['mot_de_passe_confirm'] ?? '';
    
    // 1. Validations de base
    if (empty($nom)) $errors[] = "Le nom est requis.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format d'email invalide.";
    
    // Validation téléphone (Regex simple: accepte +, chiffres, entre 8 et 15 caractères)
    if (!preg_match("/^\+?[0-9]{8,15}$/", $telephone)) {
        $errors[] = "Le format du téléphone est invalide.";
    }

    // 2. Validation Force du Mot de Passe (8 car., 1 Maj, 1 Chiffre)
    $password_regex = "/^(?=.*[A-Z])(?=.*\d).{8,}$/";
    if (!preg_match($password_regex, $mot_de_passe)) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères, une majuscule et un chiffre.";
    }

    if ($mot_de_passe !== $mot_de_passe_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    // 3. Insertion avec gestion d'exception rigoureuse
    if (empty($errors)) {
        try {
            $password_hash = hash_password($mot_de_passe);
            
            $stmt = $pdo->prepare("
                INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) 
                VALUES (?, ?, ?, ?, 'client')
            ");
            $stmt->execute([$nom, $email, $telephone, $password_hash]);
            
            redirect('login.php?success=register');
            exit;

        } catch (PDOException $e) {
            // Code 23000 = Violation de contrainte UNIQUE (si l'email existe déjà)
            if ($e->getCode() == 23000) {
                $errors[] = "Cet email est déjà utilisé.";
            } else {
                // On log l'erreur réelle pour le dev, mais message générique pour l'user
                error_log("Erreur SQL Register : " . $e->getMessage());
                $errors[] = "Une erreur technique est survenue.";
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container" style="max-width: 600px; margin: 3rem auto;">
    <div class="form-style" style="background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <h2 style="text-align: center; margin-bottom: 2rem;"> Créer un compte</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" style="background: #fee2e2; color: #b91c1c; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem;">
                <strong> Erreurs :</strong>
                <ul style="margin: 0.5rem 0 0 1.5rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="register.php">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="nom"> Nom complet</label>
                <input type="text" id="nom" name="nom" required 
                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" 
                       class="form-control" placeholder="Ex: Jean Dupont">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="email"> Email</label>
                <input type="email" id="email" name="email" required 
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                       class="form-control" placeholder="votre@email.com">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="telephone"> Téléphone</label>
                <input type="tel" id="telephone" name="telephone" required 
                       value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>" 
                       class="form-control" placeholder="+241 XX XX XX XX">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="mot_de_passe"> Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required 
                       class="form-control" placeholder="8 car., 1 majuscule, 1 chiffre">
                <div style="height: 5px; background: #eee; margin-top: 8px; border-radius: 3px;">
                    <div id="strength-bar" style="height: 100%; width: 0%; transition: all 0.3s; border-radius: 3px;"></div>
                </div>
                <small id="strength-text" style="display: block; margin-top: 5px; color: #666;"></small>
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="mot_de_passe_confirm"> Confirmer le mot de passe</label>
                <input type="password" id="mot_de_passe_confirm" name="mot_de_passe_confirm" required 
                       class="form-control" placeholder="Retapez votre mot de passe">
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem; padding: 0.8rem;">
                Créer mon compte
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #eee;">
            <p>Déjà un compte ? <a href="login.php" style="color: var(--primary-color); font-weight: bold;">Se connecter</a></p>
        </div>
    </div>
</div>

<script>
// Script d'analyse de force en temps réel
document.getElementById('mot_de_passe').addEventListener('input', function() {
    const val = this.value;
    const bar = document.getElementById('strength-bar');
    const text = document.getElementById('strength-text');
    let strength = 0;

    if (val.length >= 8) strength += 25;
    if (val.match(/[A-Z]/)) strength += 25;
    if (val.match(/[0-9]/)) strength += 25;
    if (val.match(/[^A-Za-z0-9]/)) strength += 25;

    const colors = ['#ff4d4d', '#ffa64d', '#99ff33', '#2eb82e'];
    const labels = ['Très faible (8 car. min)', 'Faible (ajoutez une majuscule)', 'Moyen (ajoutez un chiffre)', 'Fort'];
    
    let index = Math.min(Math.floor(strength / 25) - 1, 3);
    if (index < 0) index = 0;

    bar.style.width = strength + '%';
    bar.style.backgroundColor = colors[index];
    text.innerText = val.length > 0 ? labels[index] : '';
});
</script>

<?php include 'includes/footer.php'; ?>