<?php
// =============================================
// commande.php - Commande AVEC OU SANS inscription
// =============================================
require_once 'includes/config.php';

// Vérifier que le panier n'est pas vide
if (empty($_SESSION['panier'])) {
    set_flash_message(" Votre panier est vide.", "warning");
    redirect('panier.php');
}

// Variables utilisateur
$utilisateur_id = null;
$user_data = [];

// Si connecté, récupérer les infos
if (is_logged_in()) {
    $utilisateur_id = $_SESSION['user']['id'];
    $user_data = $_SESSION['user'];
}

$total = calculerTotalPanier($pdo);
$produits_panier = getProduitsPanier($pdo);
$message = '';

// Modes de paiement disponibles
$modes_paiement = [
    'cod' => ' Paiement à la livraison (Cash)',
    'airtel' => ' Airtel Money',
    'moov' => ' Moov Money',
    'carte' => ' Carte bancaire'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $ville = trim($_POST['ville'] ?? 'Libreville');
    $quartier = trim($_POST['quartier'] ?? '');
    $mode_paiement = $_POST['mode_paiement'] ?? 'cod';
    $numero_paiement = trim($_POST['numero_paiement'] ?? '');
    $total_final = calculerTotalPanier($pdo);

    // Validation
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";
    if (empty($telephone)) $errors[] = "Le téléphone est requis.";
    if (empty($adresse)) $errors[] = "L'adresse est requise.";
    
    // Validation mode de paiement
    if (!array_key_exists($mode_paiement, $modes_paiement)) {
        $errors[] = "Mode de paiement invalide.";
    }
    
    // Validation numéro pour paiements mobiles
    if (in_array($mode_paiement, ['airtel', 'moov', 'carte']) && empty($numero_paiement)) {
        $errors[] = "Le numéro de paiement est requis pour ce mode de paiement.";
    }
    
    // Vérifier format numéro mobile money
    if (in_array($mode_paiement, ['airtel', 'moov'])) {
        $numero_clean = preg_replace('/[^0-9]/', '', $numero_paiement);
        if (strlen($numero_clean) < 8) {
            $errors[] = "Numéro de téléphone invalide pour le paiement mobile.";
        }
    }

    if (empty($errors) && $total_final > 0) {
        try {
            $pdo->beginTransaction();

            // Si utilisateur non connecté, créer un compte invité ou vérifier l'email
            if (!$utilisateur_id) {
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
                $stmt->execute([$email]);
                $existing_user = $stmt->fetch();
                
                if ($existing_user) {
                    $utilisateur_id = $existing_user['id'];
                } else {
                    // Créer un compte client automatiquement
                    $password_temp = bin2hex(random_bytes(8));
                    $stmt = $pdo->prepare("
                        INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) 
                        VALUES (?, ?, ?, ?, 'client')
                    ");
                    $stmt->execute([$nom, $email, $telephone, hash_password($password_temp)]);
                    $utilisateur_id = $pdo->lastInsertId();
                }
            }

            // Insertion de la commande
            $stmt = $pdo->prepare("
                INSERT INTO commandes 
                (utilisateur_id, nom_client, telephone, adresse_livraison, ville, quartier, montant_total, mode_paiement, numero_paiement, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')
            ");
            $stmt->execute([
                $utilisateur_id, 
                $nom, 
                $telephone, 
                $adresse, 
                $ville, 
                $quartier, 
                $total_final, 
                $mode_paiement,
                $numero_paiement
            ]);
            $commande_id = $pdo->lastInsertId();

            // Insertion des détails et mise à jour du stock
            foreach ($produits_panier as $produit) {
                $quantite_commandee = $_SESSION['panier'][$produit['id']];

                // Vérifier le stock
                if ($quantite_commandee > $produit['stock']) {
                    $pdo->rollBack();
                    $message = '<div class="alert alert-danger"> Stock insuffisant pour : ' . htmlspecialchars($produit['nom']) . '</div>';
                    goto end_checkout;
                }

                // Insérer les détails
                $stmt = $pdo->prepare("
                    INSERT INTO details_commande (commande_id, produit_id, quantite, prix_unitaire)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$commande_id, $produit['id'], $quantite_commandee, $produit['prix']]);

                // Mettre à jour le stock
                $stmt = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$quantite_commandee, $produit['id']]);
            }

            $pdo->commit();
            
            // Vider le panier
            viderPanier();
            
            // Message de succès
            set_flash_message(" Commande #{$commande_id} enregistrée avec succès !", "success");
            redirect('confirmation.php?commande=' . $commande_id);

        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Erreur commande: " . $e->getMessage());
            $message = '<div class="alert alert-danger"> Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        if (!empty($errors)) {
            $message = '<div class="alert alert-danger"> ' . implode('<br>', $errors) . '</div>';
        }
    }
}

end_checkout:
include 'includes/header.php';
?>

<div class="container" style="max-width: 900px; margin: 3rem auto;">
    <div style="background: white; border-radius: 16px; padding: 3rem; box-shadow: var(--shadow-xl);">
        
        <h2 style="text-align: center; margin-bottom: 2rem; font-size: 2rem;"> Finalisation de la commande</h2>

        <?php if (!is_logged_in()): ?>
        <div style="padding: 1rem; background: #e0f2fe; border-left: 4px solid #3b82f6; border-radius: 8px; margin-bottom: 2rem;">
            <p style="margin: 0; color: #1e40af;">
                ℹ <strong>Commande sans inscription :</strong> Vous pouvez commander sans créer de compte. 
                Un compte sera automatiquement créé avec votre email pour suivre votre commande.
            </p>
        </div>
        <?php endif; ?>

        <?= $message ?>
        
        <?php if (!empty($produits_panier)): ?>
        
            <!-- Récapitulatif -->
            <div style="margin-bottom: 3rem; padding: 2rem; border: 2px solid var(--border-color); border-radius: 12px; background: var(--light-bg);">
                <h4 style="border-bottom: 2px solid var(--primary-color); padding-bottom: 1rem; margin-bottom: 1.5rem; color: var(--primary-color);">
                     Récapitulatif de votre commande
                </h4>
                <?php foreach ($produits_panier as $produit): ?>
                <div style="display: flex; justify-content: space-between; padding: 1rem 0; border-bottom: 1px solid var(--border-color);">
                    <span style="font-weight: 500;">
                        <?= htmlspecialchars($produit['nom']) ?> 
                        <span style="color: var(--text-light);">× <?= $_SESSION['panier'][$produit['id']] ?></span>
                    </span>
                    <span style="font-weight: 700; color: var(--primary-color);">
                        <?= format_price($produit['prix'] * $_SESSION['panier'][$produit['id']]) ?>
                    </span>
                </div>
                <?php endforeach; ?>
                
                <div style="display: flex; justify-content: space-between; padding-top: 1.5rem; margin-top: 1rem; font-size: 1.5rem; font-weight: 700;">
                    <span>Total :</span>
                    <span style="color: var(--success-color);"><?= format_price($total) ?></span>
                </div>
            </div>

            <!-- Formulaire -->
            <form method="POST" action="commande.php" class="form-style">
                <h4 style="margin-bottom: 1.5rem; color: var(--text-dark); font-size: 1.3rem;">
                     Vos informations
                </h4>
                
                <div class="form-group">
                    <label for="nom"> Nom complet *</label>
                    <input type="text" id="nom" name="nom" required 
                           value="<?= htmlspecialchars($_POST['nom'] ?? $user_data['nom'] ?? '') ?>"
                           class="form-control"
                           placeholder="Votre nom complet">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="email"> Email *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?= htmlspecialchars($_POST['email'] ?? $user_data['email'] ?? '') ?>"
                               class="form-control"
                               placeholder="votre@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone"> Téléphone *</label>
                        <input type="tel" id="telephone" name="telephone" required 
                               value="<?= htmlspecialchars($_POST['telephone'] ?? $user_data['telephone'] ?? '') ?>"
                               class="form-control"
                               placeholder="+241 XX XX XX XX">
                    </div>
                </div>
                
                <h4 style="margin: 2rem 0 1.5rem 0; color: var(--text-dark); font-size: 1.3rem;">
                     Adresse de livraison
                </h4>
                
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="ville"> Ville *</label>
                        <input type="text" id="ville" name="ville" required 
                               value="<?= htmlspecialchars($_POST['ville'] ?? 'Libreville') ?>"
                               class="form-control"
                               placeholder="Libreville, Port-Gentil, etc.">
                    </div>
                    
                    <div class="form-group">
                        <label for="quartier"> Quartier</label>
                        <input type="text" id="quartier" name="quartier" 
                               value="<?= htmlspecialchars($_POST['quartier'] ?? '') ?>"
                               class="form-control"
                               placeholder="Quartier">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="adresse"> Adresse complète *</label>
                    <textarea id="adresse" name="adresse" rows="3" required 
                              class="form-control"
                              placeholder="Rue, numéro, indications précises..."><?= htmlspecialchars($_POST['adresse'] ?? '') ?></textarea>
                </div>

                <h4 style="margin: 2rem 0 1.5rem 0; color: var(--text-dark); font-size: 1.3rem;">
                     Mode de paiement
                </h4>
                
                <div class="form-group">
                    <label for="mode_paiement">Choisissez votre mode de paiement *</label>
                    <select id="mode_paiement" name="mode_paiement" required class="form-control" onchange="togglePaymentNumber()">
                        <?php foreach ($modes_paiement as $key => $label): ?>
                            <option value="<?= $key ?>" <?= (isset($_POST['mode_paiement']) && $_POST['mode_paiement'] === $key) ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" id="numero_paiement_group" style="display: none;">
                    <label for="numero_paiement"> Numéro de téléphone / Carte *</label>
                    <input type="text" id="numero_paiement" name="numero_paiement" 
                           value="<?= htmlspecialchars($_POST['numero_paiement'] ?? '') ?>"
                           class="form-control"
                           placeholder="Ex: +241 XX XX XX XX ou 1234 5678 9012 3456">
                    <small style="color: var(--text-light); font-size: 0.85rem; display: block; margin-top: 0.5rem;">
                        <span id="payment_hint"></span>
                    </small>
                </div>

                <script>
                function togglePaymentNumber() {
                    const select = document.getElementById('mode_paiement');
                    const group = document.getElementById('numero_paiement_group');
                    const input = document.getElementById('numero_paiement');
                    const hint = document.getElementById('payment_hint');
                    
                    if (select.value === 'cod') {
                        group.style.display = 'none';
                        input.required = false;
                    } else {
                        group.style.display = 'block';
                        input.required = true;
                        
                        if (select.value === 'airtel') {
                            hint.textContent = 'Entrez votre numéro Airtel Money (Ex: +241 XX XX XX XX)';
                        } else if (select.value === 'moov') {
                            hint.textContent = 'Entrez votre numéro Moov Money (Ex: +241 XX XX XX XX)';
                        } else if (select.value === 'carte') {
                            hint.textContent = 'Entrez votre numéro de carte bancaire';
                        }
                    }
                }
                
                // Appeler au chargement de la page
                window.onload = function() {
                    togglePaymentNumber();
                };
                </script>

                <div style="padding: 1.5rem; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 8px; margin: 2rem 0;">
                    <p style="margin: 0; color: #92400e; font-weight: 500;">
                         <strong>Note importante :</strong><br>
                        <span style="font-size: 0.95rem;">
                            Pour les paiements mobiles, nous vérifierons le numéro avant validation. 
                            Un agent vous contactera pour confirmer la transaction.
                        </span>
                    </p>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <a href="panier.php" class="btn btn-secondary" style="flex: 1;">
                        ← Retour au panier
                    </a>
                    <button type="submit" class="btn btn-success" style="flex: 2; font-size: 1.1rem; padding: 1rem;">
                         Confirmer la commande
                    </button>
                </div>
            </form>

        <?php else: ?>
            <div style="text-align: center; padding: 3rem;">
                <div style="font-size: 5rem; margin-bottom: 1rem;"></div>
                <h3>Votre panier est vide</h3>
                <p style="color: var(--text-light); margin: 1rem 0;">Ajoutez des produits avant de commander.</p>
                <a href="produits.php" class="btn btn-primary" style="margin-top: 1rem;">Voir les produits</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>