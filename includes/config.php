<?php
// =============================================
// marketplace/includes/config.php
// Chemins fiables Windows XAMPP + BDD partagée
// =============================================

session_start();

// ── Base de données (MÊME que ShopExpress) ───────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce_db'); // BASE PARTAGÉE avec ecommerce

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("<h2>Erreur de connexion BDD</h2><p>".$e->getMessage()."</p>");
}

// ── Noms et URLs ─────────────────────────────────────────────────
define('SITE_NAME', 'ShopExpress Gabon');
define('MP_NAME',   'GabonMarket');
define('MP_URL',    'http://localhost/marketplace');
define('SHOP_URL',  'http://localhost/ecommerce');

// ── Chemin racine marketplace (absolu filesystem) ─────────────────
// __DIR__ = marketplace/includes → dirname(__DIR__) = marketplace/
define('MP_ROOT', str_replace('\\', '/', dirname(__DIR__)));

// ── Profondeur de la page courante par rapport à marketplace/ ─────
// Sert à calculer les chemins relatifs CSS/JS/uploads
// index.php         → depth 0
// vendor/index.php  → depth 1
// admin/index.php   → depth 1
$_script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
$_mp_root = MP_ROOT;
$_rel_path = ltrim(str_replace($_mp_root, '', $_script), '/');
$_depth = max(0, substr_count($_rel_path, '/'));

// MP_BASE = préfixe relatif vers la racine marketplace/
// depth 0 → ''      (page à la racine)
// depth 1 → '../'   (page dans un sous-dossier)
// depth 2 → '../../' (page dans un sous-sous-dossier)
define('MP_BASE', str_repeat('../', $_depth));

// ── Uploads partagés avec ecommerce ──────────────────────────────
// Chemin filesystem absolu (pour move_uploaded_file, unlink)
define('UPLOAD_PATH', MP_ROOT . '/../ecommerce/uploads/');

// Chemin web relatif depuis la page courante vers uploads/
// depth 0 → '../ecommerce/uploads/'
// depth 1 → '../../ecommerce/uploads/'
define('UPLOAD_DIR', str_repeat('../', $_depth + 1) . 'ecommerce/uploads/');

// Créer le dossier uploads si absent
if (!is_dir(UPLOAD_PATH)) {
    @mkdir(UPLOAD_PATH, 0755, true);
}

// ── Commission par défaut ────────────────────────────────────────
define('COMMISSION_DEFAULT', 10.00);

// ── Panier session ───────────────────────────────────────────────
if (!isset($_SESSION['panier_mp'])) {
    $_SESSION['panier_mp'] = [];
}

// ── Fonctions ────────────────────────────────────────────────────
require_once __DIR__ . '/functions.php';