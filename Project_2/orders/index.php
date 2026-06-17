<?php
/**
 * Order List
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Pesanan';

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT o.*, u.full_name as cashier, t.table_number 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        LEFT JOIN tables t ON o.table_id = t.id 
        WHERE 1=1";
$params = [];

if ($statusFilter) {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}
if ($search) {
    $sql .= " AND (o.order_number LIKE ? OR o.customer_name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= " ORDER BY o.created_at DESC LIMIT 100";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['menunggu_pembayaran','dibayar','sedang_diproses','sedang_dibuat','siap_diambil','selesai','dibatalkan'];

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-receipt me-2"></i>Daftar Pesanan</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Pesanan</li>
                </ol>
            </nav>
        </div>
        <a href="<?= BASE_URL ?>/orders/create.php" class="btn btn-accent">
            <i class="fas fa-plus me-2"></i>Buat Pesanan
        </a>
    </div>

    <!-- Filters -->
    <div class="card-glass mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-control" placeholder="No. order / pelanggan..." value="<?= sanitize($search) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-glass w-100"><i class="fas fa-search me-1"></i>Filter</button>
                </div>
                <?php if ($search || $statusFilter): ?>
                <div class="col-md-2">
                    <a href="<?= BASE_URL ?>/orders/" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card-glass">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Pelanggan</th>
                            <th>Tipe</th>
                            <th>Meja</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Kasir</th>
                            <th>Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="9" class="text-center py-4" style="color:var(--text-muted);">Tidak ada pesanan.</td></tr>
                        <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>" style="font-weight:600;"><?= sanitize($order['order_number']) ?></a></td>
                            <td><?= sanitize($order['customer_name']) ?></td>
                            <td>
                                <?php
                                $types = ['dine_in'=>'<i class="fas fa-utensils me-1"></i>Dine In','take_away'=>'<i class="fas fa-bag-shopping me-1"></i>Take Away','delivery'=>'<i class="fas fa-motorcycle me-1"></i>Delivery'];
                                echo $types[$order['order_type']] ?? $order['order_type'];
                                ?>
                            </td>
                            <td><?= $order['table_number'] ? sanitize($order['table_number']) : '-' ?></td>
                            <td style="font-weight:600;"><?= format_rupiah($order['total']) ?></td>
                            <td><?= get_status_badge($order['status']) ?></td>
                            <td style="font-size:0.8rem;color:var(--text-muted);"><?= sanitize($order['cashier']) ?></td>
                            <td style="font-size:0.8rem;color:var(--text-muted);"><?= format_date($order['created_at'], 'd/m H:i') ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-glass" title="Detail"><i class="fas fa-eye"></i></a>
                                    <?php if ($order['status'] === 'menunggu_pembayaran'): ?>
                                    <a href="<?= BASE_URL ?>/payments/process.php?order_id=<?= $order['id'] ?>" class="btn btn-sm btn-accent" title="Bayar"><i class="fas fa-wallet"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
