<?php
// admin/sa_profil.php — Mon Profil Super Admin
// Variables : $profil_data, $super_id, $sa_nb_actions
$date_creation = $profil_data['date_creation']
    ? date('d/m/Y', strtotime($profil_data['date_creation']))
    : '—';
$photo = $profil_data['photo_profil'] ?? '';
?>

<style>
/* ── Profil Super Admin ─────────────────────── */
.profil-hero {
    background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(232,160,32,.08) 100%);
    border: 1px solid var(--bd);
    border-radius: var(--radius-xl);
    padding: 2rem;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 2rem;
    flex-wrap: wrap;
    position: relative;
    overflow: hidden;
}
.profil-hero::before {
    content: '👑';
    position: absolute;
    right: 2rem; top: 50%;
    transform: translateY(-50%);
    font-size: 6rem;
    opacity: .05;
    pointer-events: none;
}
.profil-upload-zone {
    position: relative;
    cursor: pointer;
}
.profil-upload-zone input[type="file"] {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
    width: 100%;
    height: 100%;
}
.profil-upload-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,.55);
    border-radius: var(--radius-lg);
    display: none;
    align-items: center;
    justify-content: center;
    font-size: .75rem;
    color: #fff;
    font-weight: 600;
    flex-direction: column;
    gap: .35rem;
}
.profil-upload-zone:hover .profil-upload-overlay { display: flex; }

/* Strength bar */
.strength-bar { height: 4px; background: var(--bg-hover); border-radius: 2px; margin-top: .4rem; overflow: hidden; }
.strength-fill { height: 100%; border-radius: 2px; transition: width .3s, background .3s; width: 0; }
.strength-label { font-size: .7rem; margin-top: .3rem; font-weight: 600; }

/* Champs mot de passe avec bouton œil */
.pwd-wrap { position: relative; }
.pwd-wrap .sa-input { padding-right: 2.5rem; }
.pwd-eye {
    position: absolute;
    right: .7rem; top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--tx3);
    cursor: pointer;
    font-size: .85rem;
    padding: 0;
}
.pwd-eye:hover { color: var(--tx1); }
</style>

<!-- Hero profil -->
<div class="profil-hero">
    <!-- Avatar uploadable -->
    <div class="profil-upload-zone">
        <form id="photoForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update_profil">
            <input type="hidden" name="nom" value="<?= htmlspecialchars($profil_data['nom'] ?? '') ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($profil_data['email'] ?? '') ?>">
            <input type="hidden" name="telephone" value="<?= htmlspecialchars($profil_data['telephone'] ?? '') ?>">
            <input type="hidden" name="photo_actuelle" value="<?= htmlspecialchars($photo) ?>">
            <div class="sa-avatar-upload">
                <?php if ($photo && file_exists(UPLOAD_PATH . $photo)): ?>
                <img src="<?= UPLOAD_DIR . htmlspecialchars($photo) ?>" alt="Photo de profil">
                <?php else: ?>
                <?= strtoupper(mb_substr($profil_data['nom'] ?? 'S', 0, 1)) ?>
                <?php endif; ?>
            </div>
            <div class="profil-upload-overlay">
                <i class="fas fa-camera"></i>
                Changer
            </div>
            <input type="file" name="photo" accept="image/*"
                   onchange="document.getElementById('photoForm').submit()">
        </form>
    </div>

    <div>
        <div style="font-family:'Playfair Display', Georgia, serif;font-size:1.6rem;font-weight:800;color:var(--tx1);line-height:1.1;margin-bottom:.4rem;">
            <?= htmlspecialchars($profil_data['nom'] ?? '') ?>
        </div>
        <div style="display:flex;flex-direction:column;gap:.3rem;margin-top:.5rem;">
            <span style="font-size:.85rem;color:var(--tx3);display:flex;align-items:center;gap:.5rem;">
                <i class="fas fa-envelope" style="color:var(--gold);width:14px;"></i>
                <?= htmlspecialchars($profil_data['email'] ?? '') ?>
            </span>
            <span style="font-size:.85rem;color:var(--tx3);display:flex;align-items:center;gap:.5rem;">
                <i class="fas fa-phone" style="color:var(--gold);width:14px;"></i>
                <?= htmlspecialchars($profil_data['telephone'] ?? '') ?>
            </span>
            <span style="font-size:.85rem;color:var(--tx3);display:flex;align-items:center;gap:.5rem;">
                <i class="fas fa-calendar-plus" style="color:var(--gold);width:14px;"></i>
                Membre depuis le <?= $date_creation ?>
            </span>
        </div>
    </div>

    <div style="margin-left:auto;display:flex;flex-direction:column;gap:.75rem;align-items:flex-end;">
        <span style="background:var(--gold-bg);color:var(--gold-lt);border:1px solid rgba(232,160,32,.2);padding:.4rem 1rem;border-radius:20px;font-size:.78rem;font-weight:700;display:flex;align-items:center;gap:.4rem;">
            <i class="fas fa-crown" style="font-size:.7rem;"></i> Super Administrateur
        </span>
        <div style="text-align:right;">
            <div style="font-size:.72rem;color:var(--tx3);">ID du compte</div>
            <div style="font-family:monospace;font-size:.85rem;color:var(--tx2);">#<?= $super_id ?></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:.72rem;color:var(--tx3);">Actions enregistrées</div>
            <div style="font-family:'Playfair Display', Georgia, serif;font-size:1.1rem;font-weight:800;color:var(--gold);"><?= $sa_nb_actions ?></div>
        </div>
    </div>
</div>

<!-- Formulaires -->
<div class="g2" style="align-items:start;">

    <!-- Modifier les informations -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-user-pen"></i> Modifier mes informations</div>
        </div>
        <div class="sa-card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profil">
                <input type="hidden" name="photo_actuelle" value="<?= htmlspecialchars($photo) ?>">

                <div class="sa-fg">
                    <label class="sa-label">Nom complet *</label>
                    <input type="text" name="nom" required class="sa-input"
                           value="<?= htmlspecialchars($profil_data['nom'] ?? '') ?>"
                           placeholder="Prénom Nom">
                </div>

                <div class="sa-fg">
                    <label class="sa-label">Adresse email *</label>
                    <input type="email" name="email" required class="sa-input"
                           value="<?= htmlspecialchars($profil_data['email'] ?? '') ?>"
                           placeholder="email@shopexpress.ga">
                </div>

                <div class="sa-fg">
                    <label class="sa-label">Téléphone *</label>
                    <input type="tel" name="telephone" required class="sa-input"
                           value="<?= htmlspecialchars($profil_data['telephone'] ?? '') ?>"
                           placeholder="+241 07 00 00 01">
                </div>

                <div class="sa-fg">
                    <label class="sa-label">Photo de profil</label>
                    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <?php if ($photo && file_exists(UPLOAD_PATH . $photo)): ?>
                        <img src="<?= UPLOAD_DIR . htmlspecialchars($photo) ?>"
                             style="width:48px;height:48px;border-radius:10px;object-fit:cover;border:2px solid var(--bd-strong);flex-shrink:0;">
                        <?php endif; ?>
                        <input type="file" name="photo" accept="image/*" class="sa-input" style="flex:1;">
                    </div>
                    <div style="font-size:.7rem;color:var(--tx3);margin-top:.3rem;">JPG, PNG, WEBP - max 5 Mo</div>
                </div>

                <button type="submit" class="sa-btn primary" style="width:100%;justify-content:center;margin-top:.5rem;">
                    <i class="fas fa-save"></i> Enregistrer les modifications
                </button>
            </form>
        </div>
    </div>

    <!-- Changer le mot de passe -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-lock"></i> Sécurité du compte</div>
        </div>
        <div class="sa-card-body">

            <!-- Alerte sécurité -->
            <div style="background:rgba(79,142,247,.08);border:1px solid rgba(79,142,247,.15);border-radius:var(--radius);padding:.85rem 1rem;margin-bottom:1.5rem;font-size:.8rem;color:var(--elec);display:flex;align-items:flex-start;gap:.6rem;">
                <i class="fas fa-shield-alt" style="margin-top:.1rem;flex-shrink:0;"></i>
                Utilisez un mot de passe fort : au moins 8 caractères avec majuscules, chiffres et caractères spéciaux.
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="change_password_sa">

                <div class="sa-fg">
                    <label class="sa-label">Mot de passe actuel *</label>
                    <div class="pwd-wrap">
                        <input type="password" id="pwd_current" name="current_password" required class="sa-input" placeholder="••••••••">
                        <button type="button" class="pwd-eye" onclick="togglePwd('pwd_current',this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="sa-fg">
                    <label class="sa-label">Nouveau mot de passe * (min 8 car.)</label>
                    <div class="pwd-wrap">
                        <input type="password" id="pwd_new" name="new_password" required class="sa-input"
                               placeholder="••••••••" minlength="8"
                               oninput="checkStrength(this.value)">
                        <button type="button" class="pwd-eye" onclick="togglePwd('pwd_new',this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                    <div class="strength-label" id="strengthLabel"></div>
                </div>

                <div class="sa-fg">
                    <label class="sa-label">Confirmer le nouveau mot de passe *</label>
                    <div class="pwd-wrap">
                        <input type="password" id="pwd_confirm" name="confirm_password" required class="sa-input" placeholder="••••••••">
                        <button type="button" class="pwd-eye" onclick="togglePwd('pwd_confirm',this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="sa-btn ghost" style="width:100%;justify-content:center;margin-top:.5rem;color:var(--elec);border-color:rgba(79,142,247,.25);">
                    <i class="fas fa-key"></i> Changer le mot de passe
                </button>
            </form>

            <hr class="sa-hr">

            <!-- Informations de session -->
            <div>
                <div style="font-size:.75rem;font-weight:700;color:var(--tx3);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.75rem;">Session active</div>
                <?php
                $session_infos = [
                    ['Identifiant session', session_id() ? mb_substr(session_id(),0,16).'…' : '—'],
                    ['Adresse IP',          $_SERVER['REMOTE_ADDR'] ?? '—'],
                    ['Navigateur',          mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '—', 0, 40).'…'],
                    ['Heure connexion',     date('d/m/Y H:i')],
                ];
                foreach ($session_infos as [$k, $v]):
                ?>
                <div class="sa-stat-row">
                    <span class="k"><?= $k ?></span>
                    <span class="v" style="font-family:monospace;font-size:.75rem;text-align:right;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($v) ?>">
                        <?= htmlspecialchars($v) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

function checkStrength(val) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    if (!fill) return;
    let score = 0;
    if (val.length >= 8)              score++;
    if (val.length >= 12)             score++;
    if (/[A-Z]/.test(val))            score++;
    if (/[0-9]/.test(val))            score++;
    if (/[^A-Za-z0-9]/.test(val))     score++;

    const levels = [
        { w:'0%',   c:'transparent',  t:'' },
        { w:'20%',  c:'#f05050',      t:'Très faible' },
        { w:'40%',  c:'#f97316',      t:'Faible' },
        { w:'60%',  c:'#f59e0b',      t:'Moyen' },
        { w:'80%',  c:'#22d3a0',      t:'Fort' },
        { w:'100%', c:'#16a34a',      t:'Très fort ✓' },
    ];
    const lv = levels[Math.min(score, 5)];
    fill.style.width      = val.length ? lv.w : '0%';
    fill.style.background = lv.c;
    label.textContent     = val.length ? lv.t : '';
    label.style.color     = lv.c;
}
</script>