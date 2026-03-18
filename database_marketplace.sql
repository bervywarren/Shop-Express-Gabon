-- =============================================
-- MARKETPLACE GABON — Extension BDD
-- Importer APRÈS ecommerce_db (database.sql)
-- Même base : ecommerce_db
-- =============================================

USE ecommerce_db;

-- ── 1. Ajouter role vendeur dans utilisateurs ────────────────────
ALTER TABLE utilisateurs
    MODIFY COLUMN role ENUM('client','admin','super_admin','livreur','vendeur') DEFAULT 'client';

-- ── 2. Boutiques ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS boutiques (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    vendeur_id        INT NOT NULL UNIQUE,
    nom               VARCHAR(150) NOT NULL,
    slug              VARCHAR(150) NOT NULL UNIQUE,
    description       TEXT,
    logo              VARCHAR(255) DEFAULT 'default_boutique.jpg',
    banniere          VARCHAR(255) DEFAULT NULL,
    telephone         VARCHAR(20),
    adresse           VARCHAR(255),
    ville             VARCHAR(100) DEFAULT 'Libreville',
    statut            ENUM('en_attente','active','suspendue') DEFAULT 'en_attente',
    solde             DECIMAL(12,2) DEFAULT 0.00,
    total_vendu       DECIMAL(12,2) DEFAULT 0.00,
    total_commissions DECIMAL(12,2) DEFAULT 0.00,
    nb_ventes         INT DEFAULT 0,
    note_moyenne      DECIMAL(3,2)  DEFAULT 0.00,
    date_creation     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_validation   TIMESTAMP NULL,
    valide_par        INT NULL,
    FOREIGN KEY (vendeur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_statut (statut),
    INDEX idx_slug   (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 3. Taux de commission par catégorie ──────────────────────────
CREATE TABLE IF NOT EXISTS commissions_categories (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT NOT NULL UNIQUE,
    taux         DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    modifie_par  INT NULL,
    date_modif   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (modifie_par)  REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 4. Produits marketplace ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS produits_mp (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    vendeur_id     INT NOT NULL,
    boutique_id    INT NOT NULL,
    categorie_id   INT NULL,
    nom            VARCHAR(200) NOT NULL,
    description    TEXT,
    prix           DECIMAL(10,2) NOT NULL,
    prix_promo     DECIMAL(10,2) NULL,
    stock          INT DEFAULT 0,
    image          VARCHAR(255) DEFAULT 'default.jpg',
    statut         ENUM('actif','inactif','en_revision','rejete') DEFAULT 'en_revision',
    vues           INT DEFAULT 0,
    nb_ventes      INT DEFAULT 0,
    note_moyenne   DECIMAL(3,2) DEFAULT 0.00,
    date_ajout     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendeur_id)   REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id)  REFERENCES boutiques(id)    ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)   ON DELETE SET NULL,
    INDEX idx_vendeur   (vendeur_id),
    INDEX idx_boutique  (boutique_id),
    INDEX idx_statut    (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 5. Commandes marketplace ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS commandes_mp (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    client_id          INT NOT NULL,
    nom_client         VARCHAR(100) NOT NULL,
    telephone          VARCHAR(20)  NOT NULL,
    adresse_livraison  TEXT NOT NULL,
    ville              VARCHAR(100) DEFAULT 'Libreville',
    quartier           VARCHAR(100),
    montant_total      DECIMAL(12,2) NOT NULL,
    montant_commission DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    montant_vendeurs   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    mode_paiement      VARCHAR(20) DEFAULT 'cod',
    numero_paiement    VARCHAR(50) NULL,
    statut             ENUM('en_attente','confirmee','en_livraison','livree','annulee') DEFAULT 'en_attente',
    livreur_id         INT NULL,
    notes              TEXT NULL,
    date_commande      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_livraison     TIMESTAMP NULL,
    FOREIGN KEY (client_id)  REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (livreur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_client (client_id),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 6. Détails commande marketplace ──────────────────────────────
CREATE TABLE IF NOT EXISTS details_commande_mp (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    commande_id        INT NOT NULL,
    produit_id         INT NOT NULL,
    vendeur_id         INT NOT NULL,
    boutique_id        INT NOT NULL,
    quantite           INT NOT NULL,
    prix_unitaire      DECIMAL(10,2) NOT NULL,
    taux_commission    DECIMAL(5,2)  NOT NULL,
    montant_commission DECIMAL(10,2) NOT NULL,
    montant_vendeur    DECIMAL(10,2) NOT NULL,
    commission_versee  BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (commande_id) REFERENCES commandes_mp(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id)  REFERENCES produits_mp(id)  ON DELETE CASCADE,
    FOREIGN KEY (vendeur_id)  REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id) REFERENCES boutiques(id)    ON DELETE CASCADE,
    INDEX idx_commande (commande_id),
    INDEX idx_vendeur  (vendeur_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 7. Virements vendeurs ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS virements (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    vendeur_id      INT NOT NULL,
    boutique_id     INT NOT NULL,
    montant         DECIMAL(12,2) NOT NULL,
    methode         VARCHAR(50) DEFAULT 'Airtel Money',
    numero_compte   VARCHAR(50) NULL,
    statut          ENUM('en_attente','effectue','rejete') DEFAULT 'en_attente',
    notes           TEXT NULL,
    traite_par      INT NULL,
    date_demande    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_traitement TIMESTAMP NULL,
    FOREIGN KEY (vendeur_id)  REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (boutique_id) REFERENCES boutiques(id)    ON DELETE CASCADE,
    FOREIGN KEY (traite_par)  REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_vendeur (vendeur_id),
    INDEX idx_statut  (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 8. Avis produits marketplace ─────────────────────────────────
CREATE TABLE IF NOT EXISTS avis_produits_mp (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    produit_id  INT NOT NULL,
    client_id   INT NOT NULL,
    commande_id INT NOT NULL,
    note        TINYINT NOT NULL,
    commentaire TEXT,
    date_avis   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id)  REFERENCES produits_mp(id)  ON DELETE CASCADE,
    FOREIGN KEY (client_id)   REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (commande_id) REFERENCES commandes_mp(id) ON DELETE CASCADE,
    UNIQUE KEY unique_avis (produit_id, client_id, commande_id),
    INDEX idx_produit (produit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 9. Panier marketplace ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS panier_mp (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    client_id  INT NOT NULL,
    produit_id INT NOT NULL,
    vendeur_id INT NOT NULL,
    quantite   INT NOT NULL DEFAULT 1,
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id)  REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits_mp(id)  ON DELETE CASCADE,
    FOREIGN KEY (vendeur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE KEY panier_mp_unique (client_id, produit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 10. Demandes d'inscription vendeur ───────────────────────────
CREATE TABLE IF NOT EXISTS demandes_vendeur (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id       INT NOT NULL,
    nom_boutique         VARCHAR(150) NOT NULL,
    description          TEXT,
    telephone            VARCHAR(20),
    ville                VARCHAR(100) DEFAULT 'Libreville',
    categorie_principale INT NULL,
    statut               ENUM('en_attente','approuvee','rejetee') DEFAULT 'en_attente',
    notes_admin          TEXT NULL,
    traite_par           INT NULL,
    date_demande         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_traitement      TIMESTAMP NULL,
    FOREIGN KEY (utilisateur_id)       REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (categorie_principale) REFERENCES categories(id)   ON DELETE SET NULL,
    FOREIGN KEY (traite_par)           REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Taux de commission par défaut ────────────────────────────────
INSERT IGNORE INTO commissions_categories (categorie_id, taux)
SELECT id,
    CASE nom
        WHEN 'Parfums'            THEN 8.00
        WHEN 'Sous-vêtements'     THEN 9.00
        WHEN 'Soins corps'        THEN 10.00
        WHEN 'Maquillage'         THEN 10.00
        WHEN 'Soins capillaires'  THEN 10.00
        WHEN 'Accessoires beauté' THEN 11.00
        ELSE 10.00
    END
FROM categories;

-- ── Extension : 2ème boutique avec motif ──────────────────────────
ALTER TABLE demandes_vendeur
    ADD COLUMN IF NOT EXISTS est_2eme_boutique  TINYINT(1)   DEFAULT 0     AFTER categorie_principale,
    ADD COLUMN IF NOT EXISTS motif_2eme_boutique TEXT        DEFAULT NULL  AFTER est_2eme_boutique;

-- ── Extension formulaire demande vendeur ─────────────────────────
ALTER TABLE demandes_vendeur
    ADD COLUMN IF NOT EXISTS type_boutique      ENUM('en_ligne','physique','les_deux') DEFAULT 'en_ligne'     AFTER ville,
    ADD COLUMN IF NOT EXISTS adresse_physique   VARCHAR(255) DEFAULT NULL                                      AFTER type_boutique,
    ADD COLUMN IF NOT EXISTS site_web           VARCHAR(255) DEFAULT NULL                                      AFTER adresse_physique,
    ADD COLUMN IF NOT EXISTS facebook           VARCHAR(255) DEFAULT NULL                                      AFTER site_web,
    ADD COLUMN IF NOT EXISTS instagram          VARCHAR(255) DEFAULT NULL                                      AFTER facebook,
    ADD COLUMN IF NOT EXISTS whatsapp           VARCHAR(30)  DEFAULT NULL                                      AFTER instagram,
    ADD COLUMN IF NOT EXISTS nb_produits_estim  INT          DEFAULT NULL                                      AFTER whatsapp,
    ADD COLUMN IF NOT EXISTS document_identite  VARCHAR(255) DEFAULT NULL  COMMENT 'Nom fichier CNI/passeport' AFTER nb_produits_estim,
    ADD COLUMN IF NOT EXISTS logo_preliminaire  VARCHAR(255) DEFAULT NULL  COMMENT 'Logo optionnel'            AFTER document_identite,
    ADD COLUMN IF NOT EXISTS experience_vente   TEXT         DEFAULT NULL                                      AFTER logo_preliminaire,
    ADD COLUMN IF NOT EXISTS conditions_ok      TINYINT(1)   DEFAULT 0                                         AFTER experience_vente,
    ADD COLUMN IF NOT EXISTS est_2eme_boutique  TINYINT(1)   DEFAULT 0                                         AFTER conditions_ok,
    ADD COLUMN IF NOT EXISTS motif_2eme_boutique TEXT        DEFAULT NULL                                      AFTER est_2eme_boutique;