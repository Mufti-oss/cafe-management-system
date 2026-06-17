<?php
/**
 * Product List
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Produk';

// Handle delete
if (isset($_GET['delete']) && is_admin()) {
    check_csrf();
    $id = (int)$_GET['delete'];
    $stmt = db()->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    set_flash('success', 'Produk berhasil dihapus.');
    redirect('/products/');
}

// Filters
$categoryFilter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($categoryFilter) {
    $sql .= " AND p.category_id = ?";
    $params[] = (int)$categoryFilter;
}
if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.barcode LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories for filter
$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-box me-2"></i>Manajemen Produk</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Produk</li>
                </ol>
            </nav>
        </div>
        <a href="<?= BASE_URL ?>/products/create.php" class="btn btn-accent">
            <i class="fas fa-plus me-2"></i>Tambah Produk
        </a>
    </div>

    <!-- Filters -->
    <div class="card-glass mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Cari Produk</label>
                    <input type="text" name="search" class="form-control" placeholder="Nama atau barcode..." value="<?= sanitize($search) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kategori</label>
                    <select name="category" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-glass w-100"><i class="fas fa-search me-1"></i>Filter</button>
                </div>
                <?php if ($search || $categoryFilter): ?>
                <div class="col-md-2">
                    <a href="<?= BASE_URL ?>/products/" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card-glass">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width:50px">#</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Barcode</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th style="width:120px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                        <tr><td colspan="8" class="text-center py-4" style="color:var(--text-muted);">Tidak ada produk ditemukan.</td></tr>
                        <?php else: ?>
                        <?php foreach ($products as $i => $product): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:40px;height:40px;border-radius:10px;background:var(--bg-input);display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                                        <?php if ($product['image']): ?>
                                            <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $product['image'] ?>" style="width:100%;height:100%;object-fit:cover;">
                                        <?php else: ?>
                                            <i class="fas fa-mug-hot" style="color:var(--text-muted);"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600;font-size:0.88rem;"><?= sanitize($product['name']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-dark bg-opacity-50"><?= sanitize($product['category_name']) ?></span></td>
                            <td><code style="font-size:0.78rem;"><?= sanitize($product['barcode']) ?></code></td>
                            <td style="font-weight:600;"><?= format_rupiah($product['price']) ?></td>
                            <td>
                                <?php if ($product['stock'] <= 10): ?>
                                    <span class="badge bg-danger"><?= $product['stock'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-success"><?= $product['stock'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($product['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="<?= BASE_URL ?>/products/barcode.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-glass" title="Barcode">
                                        <i class="fas fa-barcode"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/products/edit.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-glass" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if (is_admin()): ?>
                                    <a href="<?= BASE_URL ?>/products/?delete=<?= $product['id'] ?>&csrf_token=<?= csrf_token() ?>" class="btn btn-sm btn-glass" onclick="return confirm('Hapus produk ini?')" title="Hapus">
                                        <i class="fas fa-trash text-danger"></i>
                                    </a>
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
    <div class="mt-3 text-muted" style="font-size:0.78rem;">Total: <?= count($products) ?> produk</div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
