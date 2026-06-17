<?php
/**
 * Order Detail
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Detail Pesanan';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('/orders/'); }

$stmt = db()->prepare("SELECT o.*, u.full_name as cashier, t.table_number FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN tables t ON o.table_id = t.id WHERE o.id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { set_flash('danger', 'Pesanan tidak ditemukan.'); redirect('/orders/'); }

// Order items
$stmt = db()->prepare("SELECT * FROM order_details WHERE order_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

// Payment info
$stmt = db()->prepare("SELECT * FROM payments WHERE order_id = ? LIMIT 1");
$stmt->execute([$id]);
$payment = $stmt->fetch();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    check_csrf();
    $newStatus = sanitize($_POST['new_status']);
    $validStatuses = ['menunggu_pembayaran','dibayar','sedang_diproses','sedang_dibuat','siap_diambil','selesai','dibatalkan'];
    
    if (in_array($newStatus, $validStatuses)) {
        $stmt = db()->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        
        // Free table if completed or cancelled
        if (in_array($newStatus, ['selesai', 'dibatalkan']) && $order['table_id']) {
            $stmt = db()->prepare("UPDATE tables SET status = 'kosong' WHERE id = ?");
            $stmt->execute([$order['table_id']]);
        }
        
        set_flash('success', 'Status pesanan berhasil diperbarui.');
        redirect('/orders/detail.php?id=' . $id);
    }
}

$statuses = ['menunggu_pembayaran','dibayar','sedang_diproses','sedang_dibuat','siap_diambil','selesai','dibatalkan'];
$typeLabels = ['dine_in' => 'Dine In', 'take_away' => 'Take Away', 'delivery' => 'Delivery'];

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-receipt me-2"></i><?= sanitize($order['order_number']) ?></h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/orders/">Pesanan</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <?php if ($payment): ?>
            <a href="<?= BASE_URL ?>/payments/receipt.php?order_id=<?= $order['id'] ?>" class="btn btn-gold">
                <i class="fas fa-print me-2"></i>Cetak Struk
            </a>
            <?php endif; ?>
            <?php if ($order['status'] === 'menunggu_pembayaran'): ?>
            <a href="<?= BASE_URL ?>/payments/process.php?order_id=<?= $order['id'] ?>" class="btn btn-accent">
                <i class="fas fa-wallet me-2"></i>Bayar
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <!-- Order Info -->
        <div class="col-lg-8">
            <div class="card-glass mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin:0;">Informasi Pesanan</h6>
                        <?= get_status_badge($order['status']) ?>
                    </div>
                    <div class="row g-3" style="font-size:0.88rem;">
                        <div class="col-md-6">
                            <div class="text-muted mb-1">Pelanggan</div>
                            <div style="font-weight:600;"><?= sanitize($order['customer_name']) ?></div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted mb-1">Tipe</div>
                            <div style="font-weight:600;"><?= $typeLabels[$order['order_type']] ?? $order['order_type'] ?></div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted mb-1">Meja</div>
                            <div style="font-weight:600;"><?= $order['table_number'] ?: '-' ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted mb-1">Kasir</div>
                            <div style="font-weight:600;"><?= sanitize($order['cashier']) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted mb-1">Waktu</div>
                            <div style="font-weight:600;"><?= format_date($order['created_at']) ?></div>
                        </div>
                        <?php if ($order['notes']): ?>
                        <div class="col-12">
                            <div class="text-muted mb-1">Catatan</div>
                            <div><?= sanitize($order['notes']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="card-glass">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Produk</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $i => $item): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td style="font-weight:600;"><?= sanitize($item['product_name']) ?></td>
                                    <td class="text-end"><?= format_rupiah($item['price']) ?></td>
                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                    <td class="text-end" style="font-weight:600;"><?= format_rupiah($item['subtotal']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary & Status -->
        <div class="col-lg-4">
            <!-- Summary -->
            <div class="card-glass mb-3">
                <div class="card-body">
                    <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin-bottom:16px;">Ringkasan</h6>
                    <div class="cart-summary-row"><span>Subtotal</span><span><?= format_rupiah($order['subtotal']) ?></span></div>
                    <div class="cart-summary-row"><span>Pajak</span><span><?= format_rupiah($order['tax']) ?></span></div>
                    <div class="cart-summary-row"><span>Service</span><span><?= format_rupiah($order['service_charge']) ?></span></div>
                    <?php if ($order['discount'] > 0): ?>
                    <div class="cart-summary-row"><span>Diskon</span><span>-<?= format_rupiah($order['discount']) ?></span></div>
                    <?php endif; ?>
                    <div class="cart-summary-row total"><span>Total</span><span><?= format_rupiah($order['total']) ?></span></div>
                </div>
            </div>

            <!-- Payment Info -->
            <?php if ($payment): ?>
            <div class="card-glass mb-3">
                <div class="card-body">
                    <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin-bottom:16px;">Pembayaran</h6>
                    <div class="cart-summary-row"><span>Metode</span><span><?= get_payment_method_label($payment['payment_method']) ?></span></div>
                    <div class="cart-summary-row"><span>Dibayar</span><span><?= format_rupiah($payment['amount_paid']) ?></span></div>
                    <div class="cart-summary-row"><span>Kembalian</span><span><?= format_rupiah($payment['change_amount']) ?></span></div>
                    <div class="cart-summary-row" style="font-size:0.78rem;color:var(--text-muted);"><span>Waktu</span><span><?= format_date($payment['payment_date']) ?></span></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Update Status -->
            <?php if (!in_array($order['status'], ['selesai', 'dibatalkan'])): ?>
            <div class="card-glass">
                <div class="card-body">
                    <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin-bottom:16px;">Ubah Status</h6>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <select name="new_status" class="form-select mb-3">
                            <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-accent w-100"><i class="fas fa-sync me-2"></i>Update Status</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
