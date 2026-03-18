</main><!-- /.mp-main -->

<footer class="mp-footer">
    <div class="mp-container">
        <div class="mp-footer-grid">
            <!-- À propos -->
            <div>
                <div class="mp-footer-brand">
                    <i class="fas fa-store-alt"></i> <?= MP_NAME ?>
                </div>
                <p class="mp-footer-desc">
                    La place de marché gabonaise. Achetez auprès de vendeurs locaux vérifiés,
                    livraison rapide partout à Libreville.
                </p>
                <div class="mp-footer-social">
                    <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <!-- Acheteurs -->
            <div>
                <div class="mp-footer-title">Acheteurs</div>
                <a href="<?= MP_BASE ?>produits.php">Tous les produits</a>
                <a href="<?= MP_BASE ?>boutiques.php">Les boutiques</a>
                <a href="<?= MP_BASE ?>mes-commandes.php">Mes commandes</a>
                <a href="<?= MP_BASE ?>profil.php">Mon compte</a>
                <a href="<?= MP_BASE ?>panier.php">Mon panier</a>
            </div>

            <!-- Vendeurs -->
            <div>
                <div class="mp-footer-title">Vendeurs</div>
                <a href="<?= MP_BASE ?>devenir-vendeur.php">Devenir vendeur</a>
                <a href="<?= MP_BASE ?>vendor/index.php">Espace vendeur</a>
                <a href="<?= MP_BASE ?>vendor/produits.php">Mes produits</a>
                <a href="<?= MP_BASE ?>vendor/revenus.php">Mes revenus</a>
            </div>

            <!-- Inter-plateforme -->
            <div>
                <div class="mp-footer-title">Aussi sur</div>
                <a href="<?= SHOP_URL ?>" target="_blank" style="display:flex;align-items:center;gap:.5rem;">
                    <i class="fas fa-store" style="color:#d97706;"></i>
                    Boutique ShopExpress
                </a>
                <div class="mp-footer-title" style="margin-top:1.25rem;">Paiement accepté</div>
                <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.5rem;">
                    <span class="mp-pay-badge"> Cash</span>
                    <span class="mp-pay-badge"> Airtel Money</span>
                    <span class="mp-pay-badge"> Moov Money</span>
                </div>
            </div>
        </div>

        <div class="mp-footer-bottom">
            <span>© <?= date('Y') ?> <?= MP_NAME ?> · <?= SITE_NAME ?>. Tous droits réservés. 🇬🇦 Gabon</span>
            <span style="display:flex;align-items:center;gap:1rem;">
                <a href="<?= MP_BASE ?>index.php" style="color:rgba(255,255,255,.35);text-decoration:none;">Accueil</a>
                <a href="<?= SHOP_URL ?>" style="color:rgba(255,255,255,.35);text-decoration:none;" target="_blank">ShopExpress</a>
            </span>
        </div>
    </div>
</footer>

<!-- JS Marketplace — MP_BASE calculé dans config.php -->
<script src="<?= MP_BASE ?>js/mp_app.js"></script>
<?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>