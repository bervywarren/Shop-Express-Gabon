<?php
// =============================================
// admin/commandes.php - Statuts & espacement revus
// =============================================
require_once '../includes/config.php';

check_admin_access();

$livreurs = $pdo->query("
    SELECT id, nom, statut,
           IFNULL(en_ligne, 0) AS en_ligne
    FROM utilisateurs
    WHERE role = 'livreur'
    ORDER BY en_ligne DESC, statut ASC, nom ASC
")->fetchAll();

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo->beginTransaction();
        switch ($_POST['action']) {
            case 'changer_statut':
                $commande_id = (int)$_POST['commande_id'];
                $statut = $_POST['statut'];
                $statuts_valides = ['en_attente','confirmee','en_livraison','livree','annulee'];
                if (!in_array($statut, $statuts_valides)) throw new Exception("Statut invalide");
                $pdo->prepare("UPDATE commandes SET statut = ? WHERE id = ?")->execute([$statut, $commande_id]);
                log_activity($pdo, 'Changement statut commande', 'commandes', $commande_id, "Nouveau statut: $statut");
                if (in_array($statut, ['livree','annulee'])) {
                    $sl = $pdo->prepare("SELECT livreur_id FROM commandes WHERE id = ?");
                    $sl->execute([$commande_id]);
                    $lid = $sl->fetchColumn();
                    if ($lid) {
                        $na = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE livreur_id=? AND statut IN ('confirmee','en_livraison')");
                        $na->execute([$lid]);
                        if ($na->fetchColumn() == 0)
                            $pdo->prepare("UPDATE utilisateurs SET statut='disponible' WHERE id=?")->execute([$lid]);
                    }
                }
                break;
            case 'affecter_livreur':
                $commande_id = (int)$_POST['commande_id'];
                $livreur_id  = (int)$_POST['livreur_id'];
                $pdo->prepare("UPDATE commandes SET livreur_id=?, statut='confirmee' WHERE id=?")->execute([$livreur_id, $commande_id]);
                $pdo->prepare("UPDATE utilisateurs SET statut='en_course' WHERE id=?")->execute([$livreur_id]);
                break;
        }
        $pdo->commit();
        set_flash_message("Action effectuée avec succès.", "success");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash_message("Erreur : " . $e->getMessage(), "danger");
    }
    redirect('commandes.php');
    exit;
}

$filtre_statut = $_GET['statut'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT c.*, u.nom as livreur_nom, u.statut as livreur_statut,
               cl.nom as client_nom, cl.email as client_email
        FROM commandes c
        LEFT JOIN utilisateurs u  ON c.livreur_id   = u.id
        LEFT JOIN utilisateurs cl ON c.utilisateur_id = cl.id";

$params = [];
$where  = [];
if ($filtre_statut) { $where[] = "c.statut = ?";  $params[] = $filtre_statut; }
if ($search)        { $where[] = "cl.nom LIKE ?";  $params[] = "%$search%"; }
if ($where)         { $sql .= " WHERE " . implode(' AND ', $where); }
$sql .= " ORDER BY c.date_commande DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$commandes = $stmt->fetchAll();

$stats = [
    'en_attente'   => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='en_attente'")->fetchColumn(),
    'confirmee'    => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='confirmee'")->fetchColumn(),
    'en_livraison' => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='en_livraison'")->fetchColumn(),
    'livree'       => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='livree'")->fetchColumn(),
    'annulee'      => $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut='annulee'")->fetchColumn(),
];

// Config statuts : couleurs, icônes, étapes
$scfg = [
    'en_attente'   => ['label'=>'En attente',  'icon'=>'fa-clock',        'color'=>'#f59e0b','pill_bg'=>'#fef3c7','text'=>'#92400e','step'=>1],
    'confirmee'    => ['label'=>'Confirmée',   'icon'=>'fa-circle-check', 'color'=>'#3b82f6','pill_bg'=>'#dbeafe','text'=>'#1e40af','step'=>2],
    'en_livraison' => ['label'=>'En livraison','icon'=>'fa-truck',        'color'=>'#8b5cf6','pill_bg'=>'#ede9fe','text'=>'#5b21b6','step'=>3],
    'livree'       => ['label'=>'Livrée',      'icon'=>'fa-box-open',     'color'=>'#10b981','pill_bg'=>'#d1fae5','text'=>'#065f46','step'=>4],
    'annulee'      => ['label'=>'Annulée',     'icon'=>'fa-ban',          'color'=>'#ef4444','pill_bg'=>'#fee2e2','text'=>'#991b1b','step'=>0],
];

$etapes = ['en_attente','confirmee','en_livraison','livree'];

include 'includes/header.php';
?>

<style>
/* ── Pipeline bar ── */
.pipeline-bar {
    display: flex;
    background: white;
    border: 1px solid var(--slate-200);
    border-radius: var(--radius-lg);
    overflow: hidden;
    margin-bottom: 1.75rem;
    box-shadow: var(--shadow-subtle);
}
.pip-item {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: .3rem;
    padding: 1rem .5rem;
    text-decoration: none;
    color: var(--slate-500);
    border-right: 1px solid var(--slate-100);
    transition: background .18s;
    border-bottom: 3px solid transparent;
    cursor: pointer;
}
.pip-item:last-child { border-right: none; }
.pip-item:hover { background: var(--slate-50); }
.pip-icon-wrap {
    width: 36px; height: 36px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .875rem;
    background: var(--slate-100);
    color: var(--slate-400);
    transition: all .18s;
    margin-bottom: .1rem;
}
.pip-count { font-size: 1.5rem; font-weight: 800; line-height: 1; color: var(--slate-800); }
.pip-label { font-size: .7rem; color: var(--slate-400); font-weight: 600; white-space: nowrap; }

/* Actif "Toutes" */
.pip-all-active { border-bottom-color: var(--p-500) !important; background: var(--p-50) !important; }
.pip-all-active .pip-icon-wrap { background: var(--p-100); color: var(--p-600); }
.pip-all-active .pip-count { color: var(--p-600); }

/* Actif par statut */
.pip-active-en_attente   { border-bottom-color:#f59e0b !important; background:#fffbeb !important; }
.pip-active-confirmee    { border-bottom-color:#3b82f6 !important; background:#eff6ff !important; }
.pip-active-en_livraison { border-bottom-color:#8b5cf6 !important; background:#f5f3ff !important; }
.pip-active-livree       { border-bottom-color:#10b981 !important; background:#f0fdf4 !important; }
.pip-active-annulee      { border-bottom-color:#ef4444 !important; background:#fef2f2 !important; }

.pip-active-en_attente .pip-icon-wrap   { background:#fef3c7; color:#f59e0b; }
.pip-active-confirmee .pip-icon-wrap    { background:#dbeafe; color:#3b82f6; }
.pip-active-en_livraison .pip-icon-wrap { background:#ede9fe; color:#8b5cf6; }
.pip-active-livree .pip-icon-wrap       { background:#d1fae5; color:#10b981; }
.pip-active-annulee .pip-icon-wrap      { background:#fee2e2; color:#ef4444; }

.pip-active-en_attente .pip-count   { color:#f59e0b; }
.pip-active-confirmee .pip-count    { color:#3b82f6; }
.pip-active-en_livraison .pip-count { color:#8b5cf6; }
.pip-active-livree .pip-count       { color:#10b981; }
.pip-active-annulee .pip-count      { color:#ef4444; }

/* ── Status pill ── */
.s-pill {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .32rem .8rem;
    border-radius: 20px;
    font-size: .775rem;
    font-weight: 700;
    white-space: nowrap;
    border: 1.5px solid;
}

/* ── Step tracker ── */
.step-track { display: flex; align-items: center; }
.step-dot {
    width: 24px; height: 24px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .6rem; font-weight: 700;
    flex-shrink: 0;
}
.step-line { flex: 1; height: 3px; min-width: 12px; border-radius: 2px; }
.sd-done   { background: #10b981; color: white; box-shadow: 0 0 0 2px #d1fae5; }
.sd-active { background: #6366f1; color: white; box-shadow: 0 0 0 3px rgba(99,102,241,.25); }
.sd-todo   { background: var(--slate-200); color: var(--slate-400); }
.sl-done   { background: #10b981; }
.sl-todo   { background: var(--slate-200); }

/* ── Row ── */
.cmd-row td { padding: 1rem 1.25rem !important; vertical-align: middle; }
.cmd-row:hover { background: #f9fafb !important; }

/* ── Dropdown ── */
.sd-menu {
    position: absolute;
    top: calc(100% + 5px);
    right: 0;
    background: white;
    border: 1px solid var(--slate-200);
    border-radius: 14px;
    box-shadow: 0 12px 32px rgba(0,0,0,.12);
    min-width: 205px;
    z-index: 2000;
    overflow: hidden;
    display: none;
    animation: dropIn .18s ease;
}
@keyframes dropIn {
    from { opacity:0; transform:translateY(-6px) scale(.97); }
    to   { opacity:1; transform:translateY(0) scale(1); }
}
.sd-mh {
    padding: .6rem 1rem .4rem;
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .07em;
    color: var(--slate-400);
    border-bottom: 1px solid var(--slate-100);
}
.sd-item {
    display: flex;
    align-items: center;
    gap: .65rem;
    padding: .65rem 1rem;
    font-size: .835rem;
    font-weight: 600;
    cursor: pointer;
    transition: background .13s;
    width: 100%;
    border: none;
    background: none;
    text-align: left;
    color: var(--slate-700);
}
.sd-item:hover { background: var(--slate-50); }
.sd-cancel { color: #ef4444 !important; }
.sd-cancel:hover { background: #fef2f2 !important; }
.sd-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.sd-div { height: 1px; background: var(--slate-100); margin: .2rem 0; }

/* Table scrollable */
.table-container { overflow: visible !important; }
</style>

<!-- ── TITRE ── -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.75rem;flex-wrap:wrap;gap:1rem;">
    <h1 class="page-title" style="margin-bottom:0;">
        <i class="fas fa-cart-shopping"></i> Gestion des Commandes
    </h1>
    <div style="display:flex;align-items:center;gap:.6rem;">
        <?php if ($filtre_statut || $search): ?>
        <a href="commandes.php" class="btn btn-ghost btn-sm">
            <i class="fas fa-xmark"></i> Réinitialiser
        </a>
        <?php endif; ?>
        <span style="background:var(--slate-100);color:var(--slate-600);padding:.3rem .85rem;border-radius:20px;font-size:.78rem;font-weight:700;">
            <?= count($commandes) ?> commande<?= count($commandes)!=1?'s':'' ?>
        </span>
    </div>
</div>

<!-- ── PIPELINE ── -->
<div class="pipeline-bar">
    <!-- Toutes -->
    <?php $q_suffix = $search ? "?q=".urlencode($search) : ''; ?>
    <a href="commandes.php<?= $q_suffix ?>"
       class="pip-item <?= !$filtre_statut ? 'pip-all-active' : '' ?>">
        <div class="pip-icon-wrap"><i class="fas fa-list"></i></div>
        <div class="pip-count"><?= array_sum($stats) ?></div>
        <div class="pip-label">Toutes</div>
    </a>

    <?php
    $pip_icons = ['en_attente'=>'fa-clock','confirmee'=>'fa-circle-check','en_livraison'=>'fa-truck','livree'=>'fa-box-open','annulee'=>'fa-ban'];
    foreach ($pip_icons as $key => $icon):
        $active = ($filtre_statut === $key);
        $sep = $search ? "&q=".urlencode($search) : '';
    ?>
    <a href="commandes.php?statut=<?= $key ?><?= $sep ?>"
       class="pip-item <?= $active ? 'pip-active-'.$key : '' ?>">
        <div class="pip-icon-wrap"><i class="fas <?= $icon ?>"></i></div>
        <div class="pip-count"><?= $stats[$key] ?></div>
        <div class="pip-label"><?= $scfg[$key]['label'] ?></div>
    </a>
    <?php endforeach; ?>
</div>

<!-- ── RECHERCHE ── -->
<form method="GET" style="margin-bottom:1.5rem;">
    <?php if ($filtre_statut): ?><input type="hidden" name="statut" value="<?= $filtre_statut ?>"><?php endif; ?>
    <div style="display:flex;gap:.5rem;max-width:480px;">
        <div class="table-search" style="flex:1;">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" name="q" placeholder="Rechercher un client…"
                   value="<?= htmlspecialchars($search) ?>" style="width:100%;">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Chercher</button>
    </div>
</form>

<!-- ── TABLEAU ── -->
<div class="table-container">
    <div class="table-header">
        <span class="table-title">
            <?php if ($filtre_statut && isset($scfg[$filtre_statut])): ?>
                <span style="display:inline-flex;align-items:center;gap:.5rem;">
                    <span style="width:9px;height:9px;border-radius:50%;background:<?= $scfg[$filtre_statut]['color'] ?>;display:inline-block;"></span>
                    <?= $scfg[$filtre_statut]['label'] ?>
                </span>
            <?php else: ?>
                Toutes les commandes
            <?php endif; ?>
        </span>
        <?php if ($search): ?>
        <span style="font-size:.8rem;color:var(--slate-500);">
            Résultats pour «&nbsp;<em><?= htmlspecialchars($search) ?></em>&nbsp;»
        </span>
        <?php endif; ?>
    </div>

    <div style="overflow-x:auto;">
    <table class="data-table" style="min-width:980px;table-layout:fixed;">
        <colgroup>
            <col style="width:95px;">
            <col style="width:190px;">
            <col style="width:120px;">
            <col style="width:115px;">
            <col style="width:145px;">
            <col style="width:130px;">
            <col style="width:190px;">
            <col style="width:155px;">
        </colgroup>
        <thead>
            <tr>
                <th>N° Cmd</th>
                <th>Client</th>
                <th>Montant</th>
                <th>Date</th>
                <th>Livreur</th>
                <th>Statut</th>
                <th>Progression</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($commandes)): ?>
            <tr>
                <td colspan="8">
                    <div class="empty-state">
                        <div class="empty-icon"><i class="fas fa-cart-shopping"></i></div>
                        <h3>Aucune commande</h3>
                        <p>Aucune commande ne correspond à vos critères.</p>
                        <a href="commandes.php" class="btn btn-outline">Voir toutes les commandes</a>
                    </div>
                </td>
            </tr>
            <?php else: ?>
            <?php foreach ($commandes as $cmd):
                $s    = $cmd['statut'];
                $cfg  = $scfg[$s] ?? $scfg['en_attente'];
                $step = $cfg['step'];
                $annulee = ($s === 'annulee');
            ?>
            <tr class="cmd-row">

                <!-- N° -->
                <td>
                    <span style="font-family:monospace;font-weight:800;font-size:.88rem;color:var(--slate-600);">
                        #<?= str_pad($cmd['id'], 5, '0', STR_PAD_LEFT) ?>
                    </span>
                </td>

                <!-- Client -->
                <td>
                    <div style="display:flex;align-items:center;gap:.55rem;min-width:0;">
                        <div style="width:32px;height:32px;border-radius:50%;background:var(--p-100);color:var(--p-600);
                                    display:flex;align-items:center;justify-content:center;
                                    font-weight:700;font-size:.78rem;flex-shrink:0;">
                            <?= strtoupper(mb_substr($cmd['client_nom'] ?? '?', 0, 1)) ?>
                        </div>
                        <div style="min-width:0;overflow:hidden;">
                            <div style="font-weight:600;font-size:.855rem;color:var(--slate-800);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <?= htmlspecialchars($cmd['client_nom']) ?>
                            </div>
                            <div style="font-size:.7rem;color:var(--slate-400);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <?= htmlspecialchars($cmd['client_email']) ?>
                            </div>
                        </div>
                    </div>
                </td>

                <!-- Montant -->
                <td>
                    <span style="font-weight:800;font-size:.9rem;color:var(--slate-900);">
                        <?= number_format($cmd['montant_total'], 0, ',', ' ') ?>
                    </span>
                    <span style="font-size:.68rem;color:var(--slate-400);"> FCFA</span>
                </td>

                <!-- Date -->
                <td>
                    <div style="font-size:.82rem;font-weight:500;color:var(--slate-700);">
                        <?= date('d/m/Y', strtotime($cmd['date_commande'])) ?>
                    </div>
                    <div style="font-size:.7rem;color:var(--slate-400);">
                        <?= date('H:i', strtotime($cmd['date_commande'])) ?>
                    </div>
                </td>

                <!-- Livreur -->
                <td>
                    <?php if ($cmd['livreur_nom']): ?>
                    <div style="display:flex;align-items:center;gap:.4rem;min-width:0;">
                        <div style="width:26px;height:26px;border-radius:50%;background:#dbeafe;color:#1e40af;
                                    display:flex;align-items:center;justify-content:center;
                                    font-size:.62rem;font-weight:700;flex-shrink:0;">
                            <?= strtoupper(mb_substr($cmd['livreur_nom'], 0, 1)) ?>
                        </div>
                        <span style="font-size:.82rem;font-weight:600;color:var(--slate-700);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?= htmlspecialchars($cmd['livreur_nom']) ?>
                        </span>
                    </div>
                    <?php else: ?>
                    <span style="font-size:.78rem;color:var(--slate-300);font-style:italic;">Non assigné</span>
                    <?php endif; ?>
                </td>

                <!-- Statut pill -->
                <td>
                    <span class="s-pill"
                          style="background:<?= $cfg['pill_bg'] ?>;
                                 color:<?= $cfg['text'] ?>;
                                 border-color:<?= $cfg['color'] ?>55;">
                        <i class="fas <?= $cfg['icon'] ?>" style="font-size:.68rem;"></i>
                        <?= $cfg['label'] ?>
                    </span>
                </td>

                <!-- Progression -->
                <td>
                    <?php if ($annulee): ?>
                    <span style="display:inline-flex;align-items:center;gap:.35rem;
                                 font-size:.75rem;font-weight:700;color:#ef4444;
                                 background:#fef2f2;padding:.3rem .7rem;border-radius:20px;
                                 border:1.5px solid #fca5a5;">
                        <i class="fas fa-ban" style="font-size:.65rem;"></i> Annulée
                    </span>
                    <?php else: ?>
                    <div>
                        <div class="step-track">
                            <?php foreach ($etapes as $i => $etape):
                                $ecfg  = $scfg[$etape];
                                $done  = $step > $ecfg['step'];
                                $cur   = $step === $ecfg['step'];
                            ?>
                            <div class="step-dot <?= $done?'sd-done':($cur?'sd-active':'sd-todo') ?>"
                                 title="<?= $ecfg['label'] ?>">
                                <?= $done
                                    ? '<i class="fas fa-check" style="font-size:.5rem;"></i>'
                                    : ($i+1) ?>
                            </div>
                            <?php if ($i < count($etapes)-1): ?>
                            <div class="step-line <?= $done?'sl-done':'sl-todo' ?>"></div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <div style="font-size:.67rem;color:var(--slate-400);margin-top:.3rem;">
                            Ét. <?= $step ?>/4 &mdash;
                            <span style="color:<?= $cfg['color'] ?>;font-weight:600;"><?= $cfg['label'] ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </td>

                <!-- Actions -->
                <td style="text-align:right;">
                    <div style="display:inline-flex;align-items:center;gap:.4rem;position:relative;">

                        <!-- Changer statut -->
                        <div style="position:relative;">
                            <button class="btn btn-secondary btn-sm"
                                    onclick="event.stopPropagation();toggleDrop('sd<?= $cmd['id'] ?>')"
                                    style="display:inline-flex;align-items:center;gap:.3rem;">
                                <i class="fas fa-sliders" style="font-size:.7rem;"></i>
                                Statut
                                <i class="fas fa-chevron-down" style="font-size:.56rem;"></i>
                            </button>
                            <div class="sd-menu" id="sd<?= $cmd['id'] ?>">
                                <div class="sd-mh">Passer à</div>
                                <?php
                                $next = array_filter(['en_attente','confirmee','en_livraison','livree'], fn($st) => $st !== $s);
                                foreach ($next as $ns):
                                    $nc = $scfg[$ns];
                                ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="changer_statut">
                                    <input type="hidden" name="commande_id" value="<?= $cmd['id'] ?>">
                                    <input type="hidden" name="statut" value="<?= $ns ?>">
                                    <button type="submit" class="sd-item">
                                        <span class="sd-dot" style="background:<?= $nc['color'] ?>;"></span>
                                        <span style="color:<?= $nc['text'] ?>;"><?= $nc['label'] ?></span>
                                    </button>
                                </form>
                                <?php endforeach; ?>

                                <?php if ($s !== 'annulee'): ?>
                                <div class="sd-div"></div>
                                <form method="POST">
                                    <input type="hidden" name="action" value="changer_statut">
                                    <input type="hidden" name="commande_id" value="<?= $cmd['id'] ?>">
                                    <input type="hidden" name="statut" value="annulee">
                                    <button type="submit" class="sd-item sd-cancel"
                                            onclick="return confirm('Annuler définitivement cette commande ?')">
                                        <span class="sd-dot" style="background:#ef4444;"></span>
                                        Annuler la commande
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Affecter livreur -->
                        <?php if ($s === 'en_attente' && !empty($livreurs)): ?>
                        <div style="position:relative;">
                            <button class="btn btn-primary btn-sm"
                                    onclick="event.stopPropagation();toggleDrop('ld<?= $cmd['id'] ?>')"
                                    data-tooltip="Affecter un livreur"
                                    style="padding:.38rem .65rem;">
                                <i class="fas fa-truck"></i>
                            </button>
                            <div class="sd-menu" id="ld<?= $cmd['id'] ?>">
                                <div class="sd-mh">Choisir un livreur</div>
                                <?php foreach ($livreurs as $l): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="affecter_livreur">
                                    <input type="hidden" name="commande_id" value="<?= $cmd['id'] ?>">
                                    <input type="hidden" name="livreur_id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="sd-item">
                                        <!-- Avatar avec point de connexion -->
                                        <div style="position:relative;flex-shrink:0;">
                                            <div style="width:26px;height:26px;border-radius:50%;background:#dbeafe;color:#1e40af;
                                                        display:flex;align-items:center;justify-content:center;
                                                        font-size:.62rem;font-weight:700;">
                                                <?= strtoupper(mb_substr($l['nom'],0,1)) ?>
                                            </div>
                                            <!-- Point en ligne / hors ligne -->
                                            <span style="position:absolute;bottom:-1px;right:-1px;
                                                         width:9px;height:9px;border-radius:50%;
                                                         background:<?= $l['en_ligne'] ? '#22c55e' : '#94a3b8' ?>;
                                                         border:2px solid #fff;">
                                            </span>
                                        </div>
                                        <div style="flex:1;overflow:hidden;min-width:0;">
                                            <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.82rem;">
                                                <?= htmlspecialchars($l['nom']) ?>
                                            </div>
                                            <div style="font-size:.65rem;color:#94a3b8;margin-top:.05rem;">
                                                <?= $l['en_ligne'] ? '🟢 En ligne' : '⚫ Hors ligne' ?>
                                                · <?= $l['statut']==='disponible' ? 'Disponible' : 'En course' ?>
                                            </div>
                                        </div>
                                        <!-- Badge statut -->
                                        <span style="font-size:.6rem;padding:.15rem .45rem;border-radius:10px;font-weight:700;flex-shrink:0;
                                                     <?= $l['statut']==='disponible' ? 'background:#d1fae5;color:#065f46;' : 'background:#fee2e2;color:#991b1b;' ?>">
                                            <?= $l['statut']==='disponible' ? 'Dispo' : 'Occupé' ?>
                                        </span>
                                    </button>
                                </form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
function toggleDrop(id) {
    const menu = document.getElementById(id);
    if (!menu) return;
    const open = menu.style.display === 'block';
    closeAllDrops();
    if (!open) menu.style.display = 'block';
}
function closeAllDrops() {
    document.querySelectorAll('.sd-menu').forEach(m => m.style.display = 'none');
}
document.addEventListener('click', closeAllDrops);

// Auto-dismiss flash
setTimeout(() => {
    const f = document.getElementById('flashAlert');
    if (f) { f.style.transition='opacity .4s'; f.style.opacity='0'; setTimeout(()=>f.remove(),400); }
}, 3500);
</script>

<?php include '../includes/footer.php'; ?>