<?php
/**
 * Barcode Display
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Barcode Produk';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('/products/'); }

$stmt = db()->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { set_flash('danger', 'Produk tidak ditemukan.'); redirect('/products/'); }

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-barcode me-2"></i>Barcode Produk</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/products/">Produk</a></li>
                    <li class="breadcrumb-item active">Barcode</li>
                </ol>
            </nav>
        </div>
        <button class="btn btn-accent no-print" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Cetak Barcode
        </button>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card-glass text-center">
                <div class="card-body p-4">
                    <h5 style="font-family:'Poppins',sans-serif;font-weight:700;"><?= sanitize($product['name']) ?></h5>
                    <p class="text-muted mb-3"><?= format_rupiah($product['price']) ?></p>
                    
                    <div class="py-3">
                        <svg id="barcodeDisplay"></svg>
                    </div>

                    <p class="mt-2" style="font-family:monospace;font-size:1.1rem;letter-spacing:2px;"><?= sanitize($product['barcode']) ?></p>
                    
                    <a href="<?= BASE_URL ?>/products/" class="btn btn-glass mt-3 no-print">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    JsBarcode("#barcodeDisplay", "<?= $product['barcode'] ?>", {
        format: "EAN13",
        width: 2,
        height: 80,
        displayValue: false,
        background: "transparent",
        lineColor: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#fff'
    });
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
