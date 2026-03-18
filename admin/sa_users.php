<?php
// admin/sa_users.php — Gestion des Utilisateurs
// Variables : $utilisateurs, $kpi, $super_id
?>

<div class="sa-section-title">
    <i class="fas fa-users"></i> Gestion des Utilisateurs
    <span><?= count($utilisateurs) ?></span>
</div>

<!-- Stats rapides -->
<div class="kpi-grid" style="margin-bottom:2rem;">
    <div class="kpi-card" style="--accent:var(--tx2);">
        <div class="kpi-icon-wrap" style="background:rgba(255,255,255,.05);"><i class="fas fa-users" style="color:var(--tx2);"></i></div>
        <div class="kpi-label">Total</div>
        <div class="kpi-value"><?= $kpi['users'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--elec);">
        <div class="kpi-icon-wrap" style="background:var(--elec-bg);"><i class="fas fa-user" style="color:var(--elec);"></i></div>
        <div class="kpi-label">Clients</div>
        <div class="kpi-value"><?= $kpi['clients'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--amber);">
        <div class="kpi-icon-wrap" style="background:var(--amber-bg);"><i class="fas fa-motorcycle" style="color:var(--amber);"></i></div>
        <div class="kpi-label">Livreurs</div>
        <div class="kpi-value"><?= $kpi['livreurs'] ?></div>
    </div>
    <div class="kpi-card" style="--accent:var(--gold);">
        <div class="kpi-icon-wrap" style="background:var(--gold-bg);"><i class="fas fa-shield-halved" style="color:var(--gold);"></i></div>
        <div class="kpi-label">Admins</div>
        <div class="kpi-value"><?= $kpi['admins'] ?></div>
    </div>
</div>

<!-- Formulaire création + Tableau -->
<div class="g2" style="align-items:start;">

    <!-- Créer un compte -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-user-plus"></i> Créer un compte</div>
        </div>
        <div class="sa-card-body">
            <form method="POST">
                <input type="hidden" name="action" value="creer_compte">
                <div class="sa-fg">
                    <label class="sa-label">Nom complet *</label>
                    <input type="text" name="nom" required class="sa-input" placeholder="Prénom Nom">
                </div>
                <div class="sa-fg">
                    <label class="sa-label">Email *</label>
                    <input type="email" name="email" required class="sa-input" placeholder="email@shopexpress.ga">
                </div>
                <div class="sa-form-grid-2">
                    <div class="sa-fg">
                        <label class="sa-label">Téléphone *</label>
                        <input type="tel" name="telephone" required class="sa-input" placeholder="+241 06…">
                    </div>
                    <div class="sa-fg">
                        <label class="sa-label">Rôle *</label>
                        <select name="role" class="sa-select">
                            <option value="admin">Administrateur</option>
                            <option value="livreur">Livreur</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                </div>
                <div class="sa-fg">
                    <label class="sa-label">Mot de passe * (min 6 car.)</label>
                    <input type="password" name="mot_de_passe" required class="sa-input" placeholder="••••••••" minlength="6">
                </div>
                <button type="submit" class="sa-btn primary" style="width:100%;justify-content:center;margin-top:.5rem;">
                    <i class="fas fa-plus"></i> Créer le compte
                </button>
            </form>
        </div>
    </div>

    <!-- Liste utilisateurs -->
    <div class="sa-card">
        <div class="sa-card-hd">
            <div class="sa-card-title"><i class="fas fa-list"></i> Tous les comptes</div>
        </div>
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u):
                        $role_badge = match($u['role']) {
                            'super_admin' => ['gold',   'Super Admin'],
                            'admin'       => ['amber',  'Admin'],
                            'livreur'     => ['elec',   'Livreur'],
                            default       => ['muted',  'Client'],
                        };
                    ?>
                    <tr style="<?= $u['id']==$super_id?'background:rgba(232,160,32,.04);':'' ?>">
                        <td>
                            <div style="display:flex;align-items:center;gap:.6rem;">
                                <div class="u-ava" style="<?= $u['role']==='super_admin'?'':($u['role']==='admin'?'background:linear-gradient(135deg,#f59e0b,#c47a0a);':($u['role']==='livreur'?'background:linear-gradient(135deg,#4f8ef7,#2563eb);':'background:rgba(255,255,255,.1);color:var(--tx2);')) ?>">
                                    <?= strtoupper(mb_substr($u['nom'],0,1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;color:var(--tx1);font-size:.82rem;">
                                        <?= htmlspecialchars(mb_substr($u['nom'],0,22)) ?>
                                        <?php if ($u['id']==$super_id): ?><span style="font-size:.65rem;color:var(--gold);margin-left:.3rem;">Moi</span><?php endif; ?>
                                    </div>
                                    <div style="font-size:.7rem;color:var(--tx3);"><?= htmlspecialchars(mb_substr($u['email'],0,26)) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="sa-badge <?= $role_badge[0] ?>"><?= $role_badge[1] ?></span></td>
                        <td style="color:var(--tx3);font-size:.77rem;white-space:nowrap;">
                            <?= date('d/m/Y', strtotime($u['date_creation'])) ?>
                        </td>
                        <td>
                            <?php if ($u['id'] != $super_id): ?>
                            <div style="display:flex;gap:.3rem;flex-wrap:nowrap;">
                                <!-- Changer rôle -->
                                <form method="POST" style="display:flex;gap:.25rem;align-items:center;">
                                    <input type="hidden" name="action" value="modifier_role">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <select name="role" class="sa-select" style="width:100px;padding:.28rem .5rem;font-size:.72rem;">
                                        <?php foreach (['client','livreur','admin','super_admin'] as $r): ?>
                                        <option value="<?= $r ?>" <?= $u['role']===$r?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$r)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="sa-btn ghost sm" title="Changer rôle"><i class="fas fa-check"></i></button>
                                </form>
                                <!-- Reset MDP -->
                                <button class="sa-btn elec sm" onclick="openReset(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['nom'])) ?>')" title="Réinitialiser mot de passe">
                                    <i class="fas fa-key"></i>
                                </button>
                                <!-- Supprimer -->
                                <form method="POST" onsubmit="return confirm('Supprimer «<?= htmlspecialchars(addslashes($u['nom'])) ?>» ? Action irréversible.')">
                                    <input type="hidden" name="action" value="supprimer_user">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="sa-btn danger sm" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                            <?php else: ?>
                            <span style="font-size:.72rem;color:var(--tx3);font-style:italic;">Compte actuel</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>