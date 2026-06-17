<?php
/**
 * Application Configuration
 * Cafe POS System
 */

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// Base path detection
define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Detect base URL automatically
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
// Find the project root relative path
$baseParts = explode('/', trim($scriptDir, '/'));
$projectFolder = '';
foreach ($baseParts as $i => $part) {
    $projectFolder .= '/' . $part;
    if ($part === 'Project_2') {
        break;
    }
}
if (strpos($scriptDir, 'Project_2') === false) {
    $projectFolder = $scriptDir;
}
define('BASE_URL', $protocol . '://' . $host . $projectFolder);

// App constants
define('APP_NAME', 'Kopi Nusantara Cafe');
define('APP_VERSION', '1.0.0');

// Include database
require_once BASE_PATH . 'config/database.php';

// Get DB connection
function db(): PDO {
    return Database::getInstance()->getConnection();
}

// ============================================
// CSRF Protection
// ============================================
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf($token)) {
            die('CSRF token validation failed.');
        }
    }
}

// ============================================
// Helper Functions
// ============================================

function redirect(string $url): void {
    header("Location: " . BASE_URL . '/' . ltrim($url, '/'));
    exit;
}

function redirect_back(): void {
    $referer = $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/dashboard/';
    header("Location: " . $referer);
    exit;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function format_rupiah($amount): string {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function format_date(string $date, string $format = 'd M Y H:i'): string {
    return date($format, strtotime($date));
}

function generate_order_number(): string {
    $prefix = 'ORD';
    $date = date('Ymd');
    $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    return "{$prefix}-{$date}-{$random}";
}

function generate_barcode(): string {
    // Generate EAN-13 compatible barcode
    $prefix = '890'; // Country code
    $manufacturer = str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    $product = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    $code = $prefix . $manufacturer . $product;
    
    // Calculate check digit
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        $sum += $code[$i] * ($i % 2 === 0 ? 1 : 3);
    }
    $checkDigit = (10 - ($sum % 10)) % 10;
    
    return $code . $checkDigit;
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function is_admin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function current_user_id(): ?int {
    return $_SESSION['user_id'] ?? null;
}

function current_user_name(): string {
    return $_SESSION['full_name'] ?? 'Guest';
}

function current_user_role(): string {
    return $_SESSION['role'] ?? '';
}

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function get_setting(string $key, string $default = ''): string {
    static $settings = null;
    if ($settings === null) {
        try {
            $stmt = db()->query("SELECT setting_key, setting_value FROM settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            return $default;
        }
    }
    return $settings[$key] ?? $default;
}

function get_status_badge(string $status): string {
    $badges = [
        'menunggu_pembayaran' => '<span class="badge badge-pending"><i class="fas fa-clock me-1"></i>Menunggu Pembayaran</span>',
        'dibayar'             => '<span class="badge badge-processing"><i class="fas fa-check-circle me-1"></i>Dibayar</span>',
        'sedang_diproses'     => '<span class="badge badge-processing"><i class="fas fa-spinner me-1"></i>Sedang Diproses</span>',
        'sedang_dibuat'       => '<span class="badge badge-processing"><i class="fas fa-fire me-1"></i>Sedang Dibuat</span>',
        'siap_diambil'        => '<span class="badge badge-ready"><i class="fas fa-bell me-1"></i>Siap Diambil</span>',
        'selesai'             => '<span class="badge badge-completed"><i class="fas fa-check-double me-1"></i>Selesai</span>',
        'dibatalkan'          => '<span class="badge badge-cancelled"><i class="fas fa-times-circle me-1"></i>Dibatalkan</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-light text-dark">' . $status . '</span>';
}

function get_table_status_class(string $status): string {
    return match($status) {
        'kosong'   => 'success',
        'terisi'   => 'danger',
        'reserved' => 'warning',
        default    => 'secondary'
    };
}

function get_payment_method_label(string $method): string {
    $labels = [
        'cash'     => '<i class="fas fa-money-bill-wave me-1"></i>Cash',
        'qris'     => '<i class="fas fa-qrcode me-1"></i>QRIS',
        'debit'    => '<i class="fas fa-credit-card me-1"></i>Debit',
        'kredit'   => '<i class="fas fa-credit-card me-1"></i>Kredit',
        'e_wallet' => '<i class="fas fa-wallet me-1"></i>E-Wallet',
    ];
    return $labels[$method] ?? $method;
}
