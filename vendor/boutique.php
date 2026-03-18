<?php
require_once '../includes/config.php';
check_vendor_access();
$vendeur_id = get_user_id();
$boutique   = get_boutique_by_vendeur($pdo, $vendeur_id);
if (!$boutique || $boutique['statut'] !== 'active') redirect('index.php');

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = trim($_POST['nom']         ?? '');
    $description = trim($_POST['description'] ?? '');
    $telephone   = trim($_POST['telephone']   ?? '');
    $adresse     = trim($_POST['adresse']     ?? '');
    $ville       = trim($_POST['ville']       ?? 'Libreville');
    $logo        = $boutique['logo'];
    $banniere    = $boutique['banniere'];

    // Upload logo
    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
            $new = 'logo_boutique_'.uniqid().'.'.$ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_PATH.$new)) $logo = $new;
        }
    }
    // Upload bannière
    if (!empty($_FILES['banniere']['name']) && $_FILES['banniere']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['banniere']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
            if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
            $new = 'banner_boutique_'.uniqid().'.'.$ext;
            if (move_uploaded_file($_FILES['banniere']['tmp_name'], UPLOAD_PATH.$new)) $banniere = $new;
        }
    }

    if (!$nom) {
        $flash = ['type'=>'danger','content'=>'Le nom de la boutique est requis.'];
    } else {
        $pdo->prepare("UPDATE boutiques SET nom=?,description=?,telephone=?,adresse=?,ville=?,logo=?,banniere=? WHERE id=?")
            ->execute([$nom,$description,$telephone,$adresse,$ville,$logo,$banniere,$boutique['id']]);
        $boutique = get_boutique_by_vendeur($pdo, $vendeur_id);
        log_activity($pdo, 'Mise à jour boutique', 'boutiques', $boutique['id']);
        $flash = ['type'=>'success','content'=>'Boutique mise à jour avec succès !'];
    }
}

$page_title = 'Ma boutique';
include '../includes/header.php';
?>
<style>
.vendor-layout{display:flex;gap:0;}
.vendor-sidebar{width:220px;min-width:220px;background:var(--white);border-right:1px solid var(--bd);padding:1.5rem 0;position:sticky;top:130px;height:fit-content;}
.vendor-main{flex:1;padding:2rem;min-width:0;}
.vendor-nav-item{display:flex;align-items:center;gap:.65rem;padding:.6rem 1.25rem;color:var(--tx2);font-size:.85rem;font-weight:500;text-decoration:none;transition:all .12s;border-left:3px solid transparent;}
.vendor-nav-item:hover{background:var(--bd-lt);color:var(--tx1);}
.vendor-nav-item.active{background:var(--gold-bg);color:var(--gold);border-left-color:var(--gold);font-weight:600;}
.vendor-nav-item i{width:16px;text-align:center;color:var(--tx3);font-size:.8rem;}
.vendor-nav-item.active i{color:var(--gold);}

<?php include '../includes/vendor_nav.php'; ?>
<div style="max-width:720px;">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.75rem;flex-wrap:wrap;gap:.75rem;">
        <h1 style="font-size:1.3rem;font-weight:800;">Ma boutique</h1>
        <a href="../boutique.php?slug=<?= htmlspecialchars($boutique['slug']) ?>" class="btn btn-secondary btn-sm" target="_blank">
            <i class="fas fa-eye"></i> Voir ma boutique
        </a>
    </div>

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>" style="margin-bottom:1.5rem;"><i class="fas fa-<?= $flash['type']==='success'?'check-circle':'exclamation-circle' ?>"></i> <?= htmlspecialchars($flash['content']) ?></div>
    <?php endif; ?>

    <div class="mp-card">
        <div class="mp-card-hd"><div class="mp-card-title"><i class="fas fa-store"></i> Informations de la boutique</div></div>
        <div class="mp-card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Nom de la boutique *</label>
                    <input type="text" name="nom" required class="form-control" value="<?= htmlspecialchars($boutique['nom']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($boutique['description'] ?? '') ?></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.875rem;">
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($boutique['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ville</label>
                        <select name="ville" class="form-control">
                            <?php foreach (['Libreville','Port-Gentil','Franceville','Oyem','Mouila','Lambaréné'] as $v): ?>
                            <option value="<?= $v ?>" <?= $boutique['ville']===$v?'selected':'' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:span 2;">
                        <label class="form-label">Adresse</label>
                        <input type="text" name="adresse" class="form-control" value="<?= htmlspecialchars($boutique['adresse'] ?? '') ?>" placeholder="Adresse physique (optionnel)">
                    </div>
                </div>

                <!-- Logo -->
                <div class="form-group">
                    <label class="form-label">Logo de la boutique</label>
                    <div style="display:flex;align-items:center;gap:1rem;">
                        <div style="width:60px;height:60px;border-radius:var(--radius-sm);border:2px solid var(--bd);overflow:hidden;flex-shrink:0;background:var(--gold);display:flex;align-items:center;justify-content:center;font-family:'Montserrat',sans-serif;font-weight:800;font-size:1.5rem;color:white;">
                            <?php if ($boutique['logo'] && $boutique['logo']!=='default_boutique.jpg'): ?>
                            <img src="<?= UPLOAD_DIR . htmlspecialchars($boutique['logo']) ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none'">
                            <?php else: ?>
                            <?= strtoupper(mb_substr($boutique['nom'],0,1)) ?>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                    </div>
                </div>

                <!-- Bannière -->
                <div class="form-group">
                    <label class="form-label">Bannière (image de couverture)</label>
                    <?php if ($boutique['banniere']): ?>
                    <img src="<?= UPLOAD_DIR . htmlspecialchars($boutique['banniere']) ?>" style="width:100%;height:100px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid var(--bd);margin-bottom:.5rem;" onerror="this.style.display='none'">
                    <?php endif; ?>
                    <input type="file" name="banniere" class="form-control" accept="image/*">
                    <div style="font-size:.72rem;color:var(--tx4);margin-top:.25rem;">Recommandé : 1200×300px</div>
                </div>

                <!-- Infos non modifiables -->
                <div style="background:var(--bd-lt);border-radius:var(--radius);padding:1rem;margin-bottom:1rem;font-size:.8rem;color:var(--tx3);">
                    <div style="margin-bottom:.35rem;"><strong style="color:var(--tx2);">Slug public :</strong> /boutique.php?slug=<?= htmlspecialchars($boutique['slug']) ?></div>
                    <div><strong style="color:var(--tx2);">Statut :</strong>
                        <span class="badge badge-<?= $boutique['statut']==='active'?'success':'danger' ?>" style="margin-left:.25rem;"><?= ucfirst($boutique['statut']) ?></span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer les modifications
                </button>
            </form>
        </div>
    </div>
</div>
</div>
<?php include '../includes/footer.php'; ?>