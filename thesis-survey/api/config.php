<?php
/**
 * config.php
 * Shared database connection + helpers for the thesis survey API.
 */

// ---- Database credentials -------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'thesis_survey');
define('DB_USER', 'root');
define('DB_PASS', '');   // set this on shared hosting

// ---- Admin password ---------------------------------------------------
// This gates /admin (viewing responses + exporting CSV). Generate a hash
// for your own password with:
//   php -r "echo password_hash('your-password', PASSWORD_DEFAULT);"
// then paste the result below. Never store the plain password here.
define('ADMIN_PASSWORD_HASH', '$2y$10$si/NTvTuHVUZkNVc5uKyJuJFkEwNkpPKZZss.28vDMhY2y8w01Nf2');

// ---- CORS -------------------------------------------------------------
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---- DB connection ------------------------------------------------------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            json_response(['error' => 'Database connection failed.'], 500);
        }
    }
    return $pdo;
}

// ---- Response helpers -----------------------------------------------------
function json_response($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function json_body(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ---- Admin auth guard -------------------------------------------------
function require_admin(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['is_admin'])) {
        json_response(['error' => 'Not authenticated. Please log in.'], 401);
    }
}