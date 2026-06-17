<?php
/**
 * Header Include
 * Cafe POS System
 */

if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/config.php';
}

$cafeName = get_setting('cafe_name', 'Kopi Nusantara Cafe');
$currentPage = $pageTitle ?? 'Dashboard';
$theme = 'light';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= $cafeName ?> - Point of Sale System">
    <title><?= sanitize($currentPage) ?> — <?= $cafeName ?> POS</title>
    
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    
    <script>
        document.documentElement.setAttribute('data-bs-theme', 'light');
    </script>
</head>
<body>
<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<?php
// Flash message
$flash = get_flash();
if ($flash):
?>
<div class="toast-container" style="position:fixed;top:20px;right:20px;z-index:9999;">
    <div class="custom-toast toast-<?= $flash['type'] ?> alert-flash">
        <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'danger' ? 'exclamation-circle' : 'info-circle') ?>" style="font-size:1.1rem"></i>
        <span style="flex:1"><?= $flash['message'] ?></span>
    </div>
</div>
<?php endif; ?>
