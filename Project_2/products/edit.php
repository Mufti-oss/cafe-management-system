<?php
/**
 * Edit Product
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Edit Produk';
$errors = [];

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('/products/'); }

$stmt = db()->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { set_flash('danger', 'Produk tidak ditemukan.'); redirect('/products/'); }

$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    
    $name        = sanitize($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $stock       = (int)($_POST['stock'] ?? 0);
    $is_active   = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name)) $errors[] = 'Nama produk wajib diisi.';
    if ($category_id <= 0) $errors[] = 'Pilih kategori.';
    if ($price <= 0) $errors[] = 'Harga harus lebih dari 0.';
    
    // Handle image
    $imageName = $product['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($_FILES['image']['type'], $allowedTypes)) {
            $errors[] = 'Format gambar tidak didukung.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran gambar maksimal 2MB.';
        } else {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $imageName = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadDir = dirname(__DIR__) . '/assets/uploads/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                // Delete old image
                if ($product['image'] && file_exists($uploadDir . $product['image'])) {
                    unlink($uploadDir . $product['image']);
                }
            } else {
                $errors[] = 'Gagal mengupload gambar.';
                $imageName = $product['image'];
            }
        }
    }
    
    if (empty($errors)) {
        $stmt = db()->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, image=?, is_active=? WHERE id=?");
        $stmt->execute([$category_id, $name, $description, $price, $stock, $imageName, $is_active, $id]);
        
        set_flash('success', 'Produk berhasil diperbarui.');
        redirect('/products/');
    }
} else {
    // Pre-fill
    $name = $product['name'];
    $category_id = $product['category_id'];
    $description = $product['description'];
    $price = $product['price'];
    $stock = $product['stock'];
    $is_active = $product['is_active'];
}

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-edit me-2"></i>Edit Produk</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/products/">Produk</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card-glass">
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger rounded-3">
                        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                    </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= sanitize($name) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Pilih...</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $category_id == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="description" class="form-control" rows="3"><?= sanitize($description) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="price" class="form-control" value="<?= $price ?>" min="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Stok <span class="text-danger">*</span></label>
                                <input type="number" name="stock" class="form-control" value="<?= $stock ?>" min="0" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Barcode</label>
                                <input type="text" class="form-control" value="<?= sanitize($product['barcode']) ?>" disabled>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Gambar Produk</label>
                                <?php if ($product['image']): ?>
                                <div class="mb-2">
                                    <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $product['image'] ?>" style="max-height:100px;border-radius:10px;">
                                </div>
                                <?php endif; ?>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah gambar.</small>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= $is_active ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="isActive">Produk Aktif</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-accent flex-fill"><i class="fas fa-save me-2"></i>Perbarui</button>
                            <a href="<?= BASE_URL ?>/products/" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
