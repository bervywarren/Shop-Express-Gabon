<?php
// =============================================
// includes/config.php — Configuration ShopExpress
// =============================================

session_start();

// ── Base de données ──────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce_db');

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
    die("Erreur de connexion : " . $e->getMessage());
}

// ── Site ─────────────────────────────────────────────────────────
define('SITE_NAME', 'ShopExpress Gabon');
define('SITE_URL',  'http://localhost/ecommerce');

// ── Chemins uploads ──────────────────────────────────────────────
// NOTE : On n'utilise PAS realpath() car il retourne false si le
// dossier n'existe pas encore (bug Windows/XAMPP).
// dirname(__DIR__) = dossier parent de includes/ = racine ecommerce/

// Chemin FILESYSTEM absolu vers uploads/ (pour move_uploaded_file, unlink)
define('UPLOAD_PATH', str_replace('\\', '/', dirname(__DIR__)) . '/uploads/');

// Créer uploads/ automatiquement si absent
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

// Chemin WEB relatif vers uploads/ depuis la page appelante
// admin/produits.php  → depth 1 → '../uploads/'
// index.php           → depth 0 → 'uploads/'
$_sf    = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
$_root  = str_replace('\\', '/', dirname(__DIR__));
$_rel   = ltrim(str_replace($_root, '', $_sf), '/');
$_depth = max(0, substr_count($_rel, '/'));
define('UPLOAD_DIR', str_repeat('../', $_depth) . 'uploads/');

// ── Panier ───────────────────────────────────────────────────────
if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

// ── Fonctions ────────────────────────────────────────────────────
require_once __DIR__ . '/functions.php';