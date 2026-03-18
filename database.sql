-- =============================================
-- SHOPEXPRESS GABON — BASE DE DONNÉES v2.0
-- Importer dans phpMyAdmin sur la base ecommerce_db
-- =============================================

CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- ─── TABLES ──────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    email         VARCHAR(100) UNIQUE NOT NULL,
    telephone     VARCHAR(20)  NOT NULL,
    mot_de_passe  VARCHAR(255) NOT NULL,
    role          ENUM('client','admin','super_admin','livreur') DEFAULT 'client',
    statut        ENUM('disponible','en_course') DEFAULT 'disponible',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role  (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(100) NOT NULL,
    description TEXT,
    icone       VARCHAR(50)  DEFAULT 'fa-tag',
    INDEX idx_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produits (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nom          VARCHAR(200) NOT NULL,
    description  TEXT,
    prix         DECIMAL(10,2) NOT NULL,
    stock        INT DEFAULT 0,
    categorie_id INT,
    image        VARCHAR(255) DEFAULT 'default.jpg',
    vues         INT DEFAULT 0,
    date_ajout   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_categorie (categorie_id),
    INDEX idx_prix      (prix)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commandes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id    INT NOT NULL,
    nom_client        VARCHAR(100) NOT NULL,
    telephone         VARCHAR(20)  NOT NULL,
    adresse_livraison TEXT NOT NULL,
    ville             VARCHAR(100) NOT NULL DEFAULT 'Libreville',
    quartier          VARCHAR(100),
    montant_total     DECIMAL(10,2) NOT NULL,
    mode_paiement     VARCHAR(20) DEFAULT 'cod',
    numero_paiement   VARCHAR(50)  NULL,
    statut            ENUM('en_attente','confirmee','en_livraison','livree','annulee') DEFAULT 'en_attente',
    vue               BOOLEAN DEFAULT FALSE,
    livreur_id        INT NULL,
    facture_id        INT NULL,
    date_commande     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_livraison    TIMESTAMP NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (livreur_id)     REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_statut (statut),
    INDEX idx_date   (date_commande)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS details_commande (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    commande_id   INT NOT NULL,
    produit_id    INT NOT NULL,
    quantite      INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id)  ON DELETE CASCADE,
    FOREIGN KEY (produit_id)  REFERENCES produits(id)   ON DELETE CASCADE,
    INDEX idx_commande (commande_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS panier (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    produit_id     INT NOT NULL,
    quantite       INT NOT NULL DEFAULT 1,
    date_ajout     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id)     REFERENCES produits(id)     ON DELETE CASCADE,
    UNIQUE KEY panier_unique (utilisateur_id, produit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    type           VARCHAR(50)  NOT NULL,
    titre          VARCHAR(200) NOT NULL,
    message        TEXT NOT NULL,
    lien           VARCHAR(255),
    utilisateur_id INT NULL,
    lu             BOOLEAN DEFAULT FALSE,
    date_creation  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_lu          (lu),
    INDEX idx_utilisateur (utilisateur_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS factures (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    commande_id    INT NOT NULL,
    numero_facture VARCHAR(50) UNIQUE NOT NULL,
    genere_par     INT NOT NULL,
    statut         ENUM('brouillon','validee','annulee') DEFAULT 'brouillon',
    notes          TEXT,
    date_creation  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (genere_par)  REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS logs_activite (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id    INT NULL,
    action            VARCHAR(200) NOT NULL,
    table_affectee    VARCHAR(100),
    id_enregistrement INT,
    details           TEXT,
    ip_adresse        VARCHAR(45),
    date_action       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_date (date_action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS evaluations_livreurs (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    commande_id     INT NOT NULL,
    livreur_id      INT NOT NULL,
    client_id       INT NOT NULL,
    note            TINYINT NOT NULL,
    rapidite        TINYINT NOT NULL,
    politesse       TINYINT NOT NULL,
    etat_colis      TINYINT NOT NULL,
    commentaire     TEXT,
    date_evaluation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY eval_unique (commande_id, client_id),
    FOREIGN KEY (commande_id) REFERENCES commandes(id)    ON DELETE CASCADE,
    FOREIGN KEY (livreur_id)  REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id)   REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_livreur (livreur_id),
    INDEX idx_date    (date_evaluation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── COMPTES UTILISATEURS ────────────────────────────────────────
-- Les mots de passe sont hachés avec bcrypt cost=10 (compatible PHP PASSWORD_DEFAULT)
-- IMPORTANT : Changez tous les mots de passe après installation !

-- superadmin@shopexpress.ga  /  SuperAdmin2025!
INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) VALUES
('Super Administrateur', 'superadmin@shopexpress.ga', '+241 07 00 00 01',
 '$2y$10$pP6tdmPbAVFqWLR0lfGdAuGcY3uSJ/Xip0UPEgrTYtHdI6LiGIHbK', 'super_admin');

-- admin@shopexpress.ga  /  Admin2025!
INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) VALUES
('Administrateur Principal', 'admin@shopexpress.ga', '+241 07 00 00 00',
 '$2y$10$MgJ2P1HdVXzuBxaDxyLcI.rFgwiAvhOeCslpwOdzjkzyiJK.Ookwe', 'admin');

-- Livreurs  /  Livreur123!
INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) VALUES
('Warren',  'livreur1@shopexpress.ga',   '+241 06 11 22 33',
 '$2y$10$faFmMzxXLfJDmaq7zXPsx.rGsrYnzm9J3fYrgRKJgBlZ1zTSXMDpS', 'livreur'),
('Arsène',  'livreur2@shopexpress.ga',   '+241 06 44 55 66',
 '$2y$10$faFmMzxXLfJDmaq7zXPsx.rGsrYnzm9J3fYrgRKJgBlZ1zTSXMDpS', 'livreur'),
('Miravic',  'livreur3@shopexpress.ga', '+241 06 77 88 99',
 '$2y$10$faFmMzxXLfJDmaq7zXPsx.rGsrYnzm9J3fYrgRKJgBlZ1zTSXMDpS', 'livreur');

-- marie.ndong@gmail.com  /  Client123!
INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role) VALUES
('Marie Ndong', 'marie.ndong@gmail.com', '+241 05 12 34 56',
 '$2y$10$kh8cLDnJvqBastVevFb4sOsUagWdz9T.qWpoinJ87GuC/8j6gJAse', 'client');

-- ─── CATÉGORIES ──────────────────────────────────────────────────
INSERT INTO categories (nom, description, icone) VALUES
('Parfums',           'Parfums de luxe pour hommes et femmes',                'fa-spray-can'),
('Sous-vêtements',    'Caleçons, boxers et lingerie — confort et élégance',   'fa-tshirt'),
('Soins du corps',    'Crèmes hydratantes, lotions et soins beauté',          'fa-heart'),
('Maquillage',        'Rouge à lèvres, fond de teint, palettes de couleurs',  'fa-star'),
('Soins capillaires', 'Shampoings, huiles et produits coiffants',             'fa-wind'),
('Accessoires beauté','Brosses, éponges, miroirs et trousses de maquillage',  'fa-briefcase');

-- ─── PRODUITS ────────────────────────────────────────────────────

-- Parfums (cat 1)
INSERT INTO produits (nom, description, prix, stock, categorie_id) VALUES
('Parfum Chanel N°5 Femme',          'Classique intemporel — rose, jasmin, ylang-ylang. Aldéhydé. 50ml.',           45000, 20, 1),
('Parfum Dior Sauvage Homme',        'Frais et viril — bergamote, poivre de Sichuan, ambroxan. 100ml.',             55000, 15, 1),
('Parfum Versace Eros Homme',        'Sensuel et puissant — menthe verte, pomme, fève tonka. 100ml.',               38000, 12, 1),
('Lancôme La Vie Est Belle',         'Féminin et doux — iris, praliné, patchouli vanillé. 75ml.',                   42000, 18, 1),
('Cologne Jean-Paul Gaultier Homme', 'Moderne et audacieux — lavande, cardamome, fève tonka. 125ml.',               32000, 25, 1),
('Bvlgari Omnia Femme',              'Oriental floral — hibiscus, mandarine, bois de santal. 65ml.',                48000, 10, 1);

-- Sous-vêtements (cat 2)
INSERT INTO produits (nom, description, prix, stock, categorie_id) VALUES
('Boxer Calvin Klein lot 3',         'Coton premium, élastique logoté. Noir, blanc, gris. S à XL.',                 15000, 40, 2),
('Caleçon long Nike Pro',            'DRI-FIT — évacuation transpiration. Running et sport.',                        9500,  35, 2),
('Slip coton Hom pack 5',            'Coton égyptien doux et respirant. Maintien optimal.',                         12000, 50, 2),
('Boxer Adidas Performance lot 2',   'CLIMACOOL. Coutures plates anti-frottement.',                                 11000, 30, 2);

-- Soins du corps (cat 3)
INSERT INTO produits (nom, description, prix, stock, categorie_id) VALUES
('Crème Nivea Soft 200ml',           'Hydratante légère — vitamine E et huile de jojoba.',                           5000,  60, 3),
('Lait Vaseline Cocoa Glow',         'Beurre de cacao pur — peau lumineuse en 2 semaines.',                          7500,  45, 3),
("Crème anti-âge L'Oréal Revitalift",'Pro-Rétinol et Centella Asiatica. Rides visiblement réduites.',               18000, 25, 3),
("Huile d'argan bio 50ml",           '100% pure et biologique. Visage, corps et cheveux.',                          14000, 20, 3),
('Savon surgras karité pack 3',      'Artisanal, beurre de karité. Nettoie sans assécher.',                          6000,  55, 3),
('Gel douche exfoliant St. Ives',    "Grains d'abricot et algues marines. Peau lisse dès le 1er usage.",             4500,  70, 3);

-- Maquillage (cat 4)
INSERT INTO produits (nom, description, prix, stock, categorie_id) VALUES
('Rouge à lèvres MAC Velvet Teddy',  'Fini mat velouté longue tenue. Nude très pigmenté. Rechargeable.',             22000, 30, 4),
("Fenty Beauty Pro Filt'r",          '40 teintes. Haute couverture matifiante 24h. Pour toutes carnations.',         35000, 20, 4),
('Palette Urban Decay Naked',        '12 ombres nude et bronze — mat, shimmer, glitter.',                            45000, 15, 4),
("Mascara L'Oréal Voluminous",       'Volumateur et allongeant. Résiste aux frottements. Kératine.',                  8500,  40, 4);

-- Soins capillaires (cat 5)
INSERT INTO produits (nom, description, prix, stock, categorie_id) VALUES
('Shampoing SheaMoisture Curl',      'Sans sulfates, cheveux bouclés et crépus. Huile de ricin.',                    9000,  35, 5),
('Après-shampoing Pantene Pro-V',    'Réparateur intensif. Protéines de soie et vitamine E.',                        7000,  40, 5),
('Sérum huileux Kérastase',          'Cheveux secs — brillance, légèreté et protection thermique.',                 16000, 18, 5),
('Beurre karité capillaire 200g',    'Pur karité africain non raffiné. Masque et stylisation.',                       5500,  50, 5);

-- Accessoires beauté (cat 6)
INSERT INTO produits (nom, description, prix, stock, categorie_id) VALUES
('Set pinceaux maquillage 12 pcs',   'Fond de teint, blush, estompe, liner, lèvres. Poils synthétiques.',           12000, 25, 6),
('Éponge teint Beauty Blender',      'Application naturelle sans marque. Latex. 2 éponges.',                          6500,  45, 6),
('Miroir LED maquillage double face', 'Grossissant x5 et x10. LED rechargeable USB. Pliable.',                       25000, 12, 6),
('Trousse maquillage cuir PU',       'Multi-compartiments imperméable. Voyage. 3 coloris.',                           8000,  30, 6);

-- ─── TRIGGERS ────────────────────────────────────────────────────

DROP TRIGGER IF EXISTS notif_nouvelle_commande;
DROP TRIGGER IF EXISTS notif_nouvelle_livraison;

DELIMITER $$

CREATE TRIGGER notif_nouvelle_commande
AFTER INSERT ON commandes
FOR EACH ROW
BEGIN
    INSERT INTO notifications (type, titre, message, lien, utilisateur_id)
    VALUES (
        'nouvelle_commande',
        'Nouvelle commande reçue',
        CONCAT('Commande #', NEW.id, ' de ', NEW.nom_client, ' — ', NEW.montant_total, ' FCFA'),
        CONCAT('commandes.php?id=', NEW.id),
        NULL
    );
END$$

CREATE TRIGGER notif_nouvelle_livraison
AFTER UPDATE ON commandes
FOR EACH ROW
BEGIN
    IF NEW.livreur_id IS NOT NULL AND OLD.livreur_id IS NULL THEN
        INSERT INTO notifications (type, titre, message, utilisateur_id, lien)
        VALUES (
            'nouvelle_livraison',
            'Nouvelle livraison assignée',
            CONCAT('Commande #', NEW.id, ' vous a été assignée — ', NEW.montant_total, ' FCFA'),
            NEW.livreur_id,
            'livraisons.php'
        );
    END IF;
END$$

DELIMITER ;