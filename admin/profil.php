<?php
// =============================================
// admin/profil.php 
// =============================================
require_once '../includes/config.php';

if (!is_admin()) {
    set_flash_message("Accès refusé.", "danger");
    redirect('../index.php');
}

$admin_id = $_SESSION['user']['id'];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $nom   = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $tel   = trim($_POST['telephone'] ?? '');
        if (empty($nom))   $errors[] = "Le nom est requis.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";
        if (empty($tel))   $errors[] = "Le téléphone est requis.";
        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email=? AND id!=?");
            $check->execute([$email, $admin_id]);
            if ($check->fetch()) $errors[] = "Cet email est déjà utilisé.";
        }
        if (empty($errors)) {
            $pdo->prepare("UPDATE utilisateurs SET nom=?,email=?,telephone=? WHERE id=?")->execute([$nom,$email,$tel,$admin_id]);
            $_SESSION['user']['nom']       = $nom;
            $_SESSION['user']['email']     = $email;
            $_SESSION['user']['telephone'] = $tel;
            $success = "Informations mises à jour !";
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (empty($current)) $errors[] = "Le mot de passe actuel est requis.";
        if (strlen($new) < 6) $errors[] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
        if ($new !== $confirm) $errors[] = "Les mots de passe ne correspondent pas.";
        if (empty($errors)) {
            $row = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id=?");
            $row->execute([$admin_id]);
            $data = $row->fetch();
            if (!password_verify($current, $data['mot_de_passe'])) {
                $errors[] = "Mot de passe actuel incorrect.";
            } else {
                $pdo->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $admin_id]);
                $success = "Mot de passe changé !";
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id=?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

$stats = [
    'commandes' => $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
    'produits'  => $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn(),
    'clients'   => $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='client'")->fetchColumn(),
    'ca'        => $pdo->query("SELECT IFNULL(SUM(montant_total),0) FROM commandes WHERE statut='livree'")->fetchColumn(),
];

include 'includes/header.php';
?>

<!-- Header Profil -->
<div style="background:linear-gradient(135deg,var(--p-600),var(--p-dark));border-radius:var(--radius-xl);padding:2.5rem;margin-bottom:2rem;color:white;display:flex;align-items:center;gap:2rem;flex-wrap:wrap;">
    <div style="width:88px;height:88px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:2.5rem;font-weight:800;flex-shrink:0;border:3px solid rgba(255,255,255,.3);">
        <?= strtoupper(mb_substr($admin['nom'],0,1)) ?>
    </div>
    <div>
        <h1 style="font-size:1.75rem;font-weight:800;margin-bottom:.35rem;"><?= htmlspecialchars($admin['nom']) ?></h1>
        <p style="opacity:.85;font-size:.875rem;"><i class="fas fa-envelope"></i> <?= htmlspecialchars($admin['email']) ?></p>
        <p style="opacity:.85;font-size:.875rem;"><i class="fas fa-phone"></i> <?= htmlspecialchars($admin['telephone']) ?></p>
        <p style="opacity:.7;font-size:.8rem;margin-top:.5rem;"><i class="fas fa-calendar"></i> Membre depuis <?= date('d/m/Y', strtotime($admin['date_creation'])) ?></p>
    </div>
    <span style="margin-left:auto;background:rgba(255,255,255,.15);padding:.4rem 1rem;border-radius:20px;font-size:.8rem;font-weight:700;">
        <i class="fas fa-shield-halved"></i> Administrateur
    </span>
</div>

<!-- Alertes -->
<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <i class="fas fa-circle-exclamation"></i>
    <ul style="margin:.5rem 0 0 1rem;padding:0;">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success"><i class="fas fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card primary">
        <div class="stat-icon"><i class="fas fa-cart-shopping"></i></div>
        <div class="stat-label">Commandes totales</div>
        <div class="stat-value"><?= $stats['commandes'] ?></div>
    </div>
    <div class="stat-card info">
        <div class="stat-icon"><i class="fas fa-box"></i></div>
        <div class="stat-label">Produits gérés</div>
        <div class="stat-value"><?= $stats['produits'] ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-label">Clients actifs</div>
        <div class="stat-value"><?= $stats['clients'] ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
        <div class="stat-label">CA total</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= number_format($stats['ca'],0,',',' ') ?> F</div>
    </div>
</div>

<!-- Formulaires côte à côte -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">

    <!-- Informations personnelles -->
    <div class="card">
        <h3><i class="fas fa-user-pen"></i> Informations personnelles</h3>

        <div style="background:var(--slate-50);border-radius:var(--radius-md);padding:1rem;margin-bottom:1.25rem;">
            <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--slate-100);">
                <span class="text-muted text-sm">ID Admin</span>
                <strong>#<?= $admin_id ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;padding:.5rem 0;">
                <span class="text-muted text-sm">Rôle</span>
                <span class="badge badge-primary">Administrateur</span>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="update_info">
            <div class="form-group">
                <label>Nom complet <span class="required">*</span></label>
                <input type="text" name="nom" required class="form-control" value="<?= htmlspecialchars($admin['nom']) ?>">
            </div>
            <div class="form-group">
                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" required class="form-control" value="<?= htmlspecialchars($admin['email']) ?>">
            </div>
            <div class="form-group">
                <label>Téléphone <span class="required">*</span></label>
                <input type="tel" name="telephone" required class="form-control" value="<?= htmlspecialchars($admin['telephone']) ?>">
            </div>
            <button type="submit" class="btn btn-primary w-full">
                <i class="fas fa-save"></i> Enregistrer les modifications
            </button>
        </form>
    </div>

    <!-- Mot de passe -->
    <div class="card">
        <h3><i class="fas fa-lock"></i> Sécurité du compte</h3>

        <div class="alert alert-warning" style="font-size:.82rem;">
            <i class="fas fa-shield-alt"></i>
            Utilisez un mot de passe fort : au moins 6 caractères avec lettres et chiffres.
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label>Mot de passe actuel <span class="required">*</span></label>
                <input type="password" name="current_password" required class="form-control" placeholder="••••••••">
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe <span class="required">*</span></label>
                <input type="password" name="new_password" required class="form-control" minlength="6" placeholder="Minimum 6 caractères"
                       oninput="checkStrength(this.value)">
                <div id="strengthBar" style="height:4px;border-radius:2px;background:var(--slate-200);margin-top:.5rem;overflow:hidden;">
                    <div id="strengthFill" style="height:100%;width:0;border-radius:2px;transition:all .3s;"></div>
                </div>
                <p id="strengthLabel" class="form-hint"></p>
            </div>
            <div class="form-group">
                <label>Confirmer le mot de passe <span class="required">*</span></label>
                <input type="password" name="confirm_password" required class="form-control" placeholder="Répétez le mot de passe">
            </div>
            <button type="submit" class="btn btn-success w-full">
                <i class="fas fa-key"></i> Changer le mot de passe
            </button>
        </form>
    </div>

</div>

<script>
function checkStrength(val) {
    const bar = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    let score = 0;
    if (val.length >= 6) score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        {w:'0%',   c:'transparent', t:''},
        {w:'25%',  c:'#ef4444',     t:'Très faible'},
        {w:'50%',  c:'#f59e0b',     t:'Faible'},
        {w:'75%',  c:'#3b82f6',     t:'Bon'},
        {w:'90%',  c:'#10b981',     t:'Fort'},
        {w:'100%', c:'#059669',     t:'Très fort'},
    ];
    const l = levels[Math.min(score, 5)];
    bar.style.width = l.w;
    bar.style.background = l.c;
    label.textContent = l.t;
    label.style.color = l.c;
}
</script>

<?php include '../includes/footer.php'; ?>