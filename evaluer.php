<?php
// =============================================
// evaluer.php — Client évalue un livreur après livraison
// =============================================
require_once 'includes/config.php';

if (!is_logged_in() || !is_client()) {
    set_flash_message("Vous devez être connecté en tant que client.", "danger");
    redirect('login.php');
}

$commande_id = (int)($_GET['commande'] ?? 0);
if (!$commande_id) redirect('profiluser.php');

// Vérifier que la commande appartient au client et est livrée
$stmt = $pdo->prepare("
    SELECT c.*, u.nom AS livreur_nom
    FROM commandes c
    LEFT JOIN utilisateurs u ON c.livreur_id = u.id
    WHERE c.id = ? AND c.utilisateur_id = ? AND c.statut = 'livree'
");
$stmt->execute([$commande_id, $_SESSION['user']['id']]);
$commande = $stmt->fetch();

if (!$commande) {
    set_flash_message("Commande introuvable ou non éligible à l'évaluation.", "danger");
    redirect('profiluser.php');
}

// Vérifier si déjà évalué
$stmt = $pdo->prepare("SELECT id FROM evaluations_livreurs WHERE commande_id=? AND client_id=?");
$stmt->execute([$commande_id, $_SESSION['user']['id']]);
$deja_evalue = $stmt->fetch();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$deja_evalue) {
    $note        = (int)($_POST['note'] ?? 0);
    $rapidite    = (int)($_POST['rapidite'] ?? 0);
    $politesse   = (int)($_POST['politesse'] ?? 0);
    $etat_colis  = (int)($_POST['etat_colis'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');

    foreach ([$note,$rapidite,$politesse,$etat_colis] as $n) {
        if ($n < 1 || $n > 5) { $errors[] = "Toutes les notes doivent être entre 1 et 5."; break; }
    }

    if (empty($errors)) {
        try {
            $pdo->prepare("
                INSERT INTO evaluations_livreurs
                    (commande_id, livreur_id, client_id, note, rapidite, politesse, etat_colis, commentaire)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $commande_id,
                $commande['livreur_id'],
                $_SESSION['user']['id'],
                $note, $rapidite, $politesse, $etat_colis, $commentaire
            ]);
            $success = true;
            $deja_evalue = true;
        } catch (PDOException $e) {
            $errors[] = "Erreur lors de l'enregistrement.";
        }
    }
}

include 'includes/header.php';
?>

<div class="container" style="max-width:640px;margin:3rem auto;">
    <div class="card" style="padding:2rem;">

        <div style="text-align:center;margin-bottom:2rem;">
            <div style="font-size:3rem;margin-bottom:.5rem;">⭐</div>
            <h1 style="font-size:1.5rem;margin-bottom:.5rem;">Évaluer votre livreur</h1>
            <p style="color:var(--text-light);">
                Commande #<?= str_pad($commande_id,5,'0',STR_PAD_LEFT) ?> —
                Livreur : <strong><?= htmlspecialchars($commande['livreur_nom'] ?? 'Inconnu') ?></strong>
            </p>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success" style="text-align:center;">
            <i class="fas fa-check-circle"></i>
            Merci pour votre évaluation ! Elle aide à améliorer notre service.
            <br><br>
            <a href="profiluser.php" class="btn btn-primary">Retour à mon profil</a>
        </div>

        <?php elseif ($deja_evalue): ?>
        <div class="alert alert-info" style="text-align:center;">
            <i class="fas fa-info-circle"></i> Vous avez déjà évalué ce livreur pour cette commande.
            <br><br>
            <a href="profiluser.php" class="btn btn-secondary">Retour à mon profil</a>
        </div>

        <?php else: ?>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="evalForm">

            <!-- Note globale -->
            <div class="form-group" style="text-align:center;margin-bottom:2rem;">
                <label style="font-weight:700;font-size:1rem;display:block;margin-bottom:1rem;">Note globale *</label>
                <div style="display:flex;gap:.5rem;justify-content:center;" id="stars-note">
                    <?php for ($i=1;$i<=5;$i++): ?>
                    <label style="cursor:pointer;">
                        <input type="radio" name="note" value="<?= $i ?>" required style="display:none;">
                        <i class="fa<?= $i<=3?'s':'r' ?> fa-star" style="font-size:2.5rem;color:#d1d5db;transition:.15s;" data-val="<?= $i ?>"></i>
                    </label>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Critères détaillés -->
            <?php
            $criteres = [
                'rapidite'   => ['', 'Rapidité', 'La livraison a été effectuée en temps voulu'],
                'politesse'  => ['', 'Politesse', 'Le livreur était courtois et professionnel'],
                'etat_colis' => ['', 'État du colis', 'Le colis est arrivé en bon état'],
            ];
            foreach ($criteres as $name => [$emoji, $label, $desc]): ?>
            <div class="form-group" style="background:var(--light-bg);border-radius:8px;padding:1rem;margin-bottom:1rem;">
                <label style="font-weight:600;font-size:.9rem;display:block;margin-bottom:.25rem;">
                    <?= $emoji ?> <?= $label ?> *
                </label>
                <p style="font-size:.8rem;color:var(--text-light);margin-bottom:.75rem;"><?= $desc ?></p>
                <div style="display:flex;gap:.4rem;" class="star-group" id="stars-<?= $name ?>">
                    <?php for ($i=1;$i<=5;$i++): ?>
                    <label style="cursor:pointer;">
                        <input type="radio" name="<?= $name ?>" value="<?= $i ?>" required style="display:none;">
                        <i class="far fa-star" style="font-size:1.5rem;color:#d1d5db;transition:.15s;" data-val="<?= $i ?>"></i>
                    </label>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Commentaire -->
            <div class="form-group">
                <label>Commentaire (facultatif)</label>
                <textarea name="commentaire" class="form-control" rows="4"
                          placeholder="Partagez votre expérience avec ce livreur…"
                          style="resize:vertical;"><?= htmlspecialchars($_POST['commentaire'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;padding:1rem;font-size:1rem;margin-top:.5rem;">
                <i class="fas fa-paper-plane"></i> Soumettre mon évaluation
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Système d'étoiles interactif
document.querySelectorAll('.fa-star, .fa-star').forEach(star => {
    const label = star.closest('label');
    const group = star.closest('[id^="stars-"]');
    if (!group) return;
    const name  = group.id.replace('stars-','');
    const stars = group.querySelectorAll('i');

    star.addEventListener('mouseover', () => {
        const val = parseInt(star.dataset.val);
        stars.forEach((s,i) => {
            s.classList.toggle('fas', i < val);
            s.classList.toggle('far', i >= val);
            s.style.color = i < val ? '#f59e0b' : '#d1d5db';
        });
    });

    group.addEventListener('mouseleave', () => {
        const checked = group.querySelector('input:checked');
        const val = checked ? parseInt(checked.value) : 0;
        stars.forEach((s,i) => {
            s.classList.toggle('fas', i < val);
            s.classList.toggle('far', i >= val);
            s.style.color = i < val ? '#f59e0b' : '#d1d5db';
        });
    });

    label.addEventListener('click', () => {
        const val = parseInt(star.dataset.val);
        stars.forEach((s,i) => {
            s.classList.toggle('fas', i < val);
            s.classList.toggle('far', i >= val);
            s.style.color = i < val ? '#f59e0b' : '#d1d5db';
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>