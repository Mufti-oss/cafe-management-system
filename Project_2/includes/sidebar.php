<?php
/**
 * Sidebar Navigation
 * Cafe POS System
 */

// Determine active page from URL
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
if (!function_exists('isActive')) {
    function isActive($path) {
        global $currentUri;
        return strpos($currentUri, $path) !== false ? 'active' : '';
    }
}

$userInitials = strtoupper(substr(current_user_name(), 0, 2));
?>
<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="fas fa-mug-hot"></i>
        </div>
        <div class="sidebar-brand-text">
            <?= get_setting('cafe_name', 'Kopi Nusantara') ?>
            <small>Premium POS</small>
        </div>
    </div>

    <nav class="sidebar-menu">
        <div class="sidebar-label">Menu Utama</div>
        <a href="<?= BASE_URL ?>/dashboard/" class="<?= isActive('/dashboard') ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/orders/create.php" class="<?= isActive('/orders/create') ?>">
            <i class="fas fa-cash-register"></i>
            <span>Kasir / POS</span>
        </a>
        <a href="<?= BASE_URL ?>/orders/scan.php" class="<?= isActive('/orders/scan') ?>">
            <i class="fas fa-barcode"></i>
            <span>Scan Barcode</span>
        </a>

        <div class="sidebar-label">Manajemen</div>
        <a href="<?= BASE_URL ?>/orders/" class="<?= isActive('/orders/index') || (isActive('/orders/') && !isActive('/orders/create') && !isActive('/orders/scan') && !isActive('/orders/detail')) ? 'active' : '' ?>">
            <i class="fas fa-receipt"></i>
            <span>Pesanan</span>
        </a>
        <a href="<?= BASE_URL ?>/products/" class="<?= isActive('/products') ?>">
            <i class="fas fa-box"></i>
            <span>Produk</span>
        </a>
        <a href="<?= BASE_URL ?>/tables/" class="<?= isActive('/tables') ?>">
            <i class="fas fa-chair"></i>
            <span>Meja</span>
        </a>
        <a href="<?= BASE_URL ?>/payments/" class="<?= isActive('/payments') ?>">
            <i class="fas fa-wallet"></i>
            <span>Pembayaran</span>
        </a>

        <div class="sidebar-label">Laporan</div>
        <a href="<?= BASE_URL ?>/transactions/" class="<?= isActive('/transactions') ?>">
            <i class="fas fa-clock-rotate-left"></i>
            <span>Riwayat Transaksi</span>
        </a>
        <a href="<?= BASE_URL ?>/reports/" class="<?= isActive('/reports') ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Laporan</span>
        </a>

        <?php if (is_admin()): ?>
        <div class="sidebar-label">Administrator</div>
        <a href="<?= BASE_URL ?>/settings/" class="<?= isActive('/settings') ?>">
            <i class="fas fa-gear"></i>
            <span>Pengaturan</span>
        </a>
        <a href="<?= BASE_URL ?>/auth/register.php" class="<?= isActive('/auth/register') ?>">
            <i class="fas fa-user-plus"></i>
            <span>Tambah User</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><?= $userInitials ?></div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= sanitize(current_user_name()) ?></div>
                <div class="sidebar-user-role"><?= current_user_role() ?></div>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout.php" title="Logout" class="ms-auto" style="color:var(--secondary-text);font-size:1rem;">
                <i class="fas fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<!-- Top bar for desktop -->
<div class="top-navbar d-none d-lg-flex align-items-center justify-content-between px-4 py-3">
    <div class="d-flex align-items-center gap-2">
        <h5 class="page-title-nav m-0"><?= sanitize($currentPage) ?></h5>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="text-muted small">
            <i class="fas fa-calendar-day me-1"></i><?= date('l, d M Y') ?>
        </div>
        <div class="vertical-divider"></div>
        <div class="d-flex align-items-center gap-3">
            <div class="nav-user-avatar"><?= $userInitials ?></div>
            <div class="text-start">
                <div class="nav-user-name"><?= sanitize(current_user_name()) ?></div>
                <div class="nav-user-role"><?= current_user_role() ?></div>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout.php" title="Logout" class="ms-2" style="color:var(--secondary-text);font-size:1rem;">
                <i class="fas fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</div>

<!-- Top bar for mobile -->
<div class="d-lg-none d-flex align-items-center justify-content-between p-3" style="position:sticky;top:0;z-index:1030;background:#FFFFFF;border-bottom:1px solid var(--border-color);">
    <button class="sidebar-toggle" onclick="toggleSidebar()" style="display:flex;">
        <i class="fas fa-bars"></i>
    </button>
    <span style="font-family:'Poppins',sans-serif;font-weight:700;font-size:0.95rem;color:var(--primary-brown);"><?= sanitize($currentPage) ?></span>
    <div style="width:38px;"></div>
</div>
