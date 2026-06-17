<?php
/**
 * Create Product
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Tambah Produk';
$errors = [];
$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    
    $name        = sanitize($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $stock       = (int)($_POST['stock'] ?? 0);
    $is_active   = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($name)) $errors[] = 'Nama produk wajib diisi.';
    if ($category_id <= 0) $errors[] = 'Pilih kategori.';
    if ($price <= 0) $errors[] = 'Harga harus lebih dari 0.';
    if ($stock < 0) $errors[] = 'Stok tidak boleh negatif.';
    
    // Generate unique barcode
    $barcode = generate_barcode();
    $check = db()->prepare("SELECT id FROM products WHERE barcode = ?");
    $check->execute([$barcode]);
    while ($check->fetch()) {
        $barcode = generate_barcode();
        $check->execute([$barcode]);
    }
    
    // Handle image upload
    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $fileType = $_FILES['image']['type'];
        $fileSize = $_FILES['image']['size'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = 'Format gambar tidak didukung (JPG, PNG, WebP, GIF).';
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran gambar maksimal 2MB.';
        } else {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $imageName = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadDir = dirname(__DIR__) . '/assets/uploads/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                $errors[] = 'Gagal mengupload gambar.';
                $imageName = null;
            }
        }
    }
    
    if (empty($errors)) {
        $stmt = db()->prepare("INSERT INTO products (category_id, name, barcode, description, price, stock, image, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $name, $barcode, $description, $price, $stock, $imageName, $is_active]);
        
        set_flash('success', 'Produk berhasil ditambahkan.');
        redirect('/products/');
    }
}

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-plus-circle me-2"></i>Tambah Produk</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/products/">Produk</a></li>
                    <li class="breadcrumb-item active">Tambah</li>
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
                                <input type="text" name="name" class="form-control" value="<?= sanitize($name ?? '') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Pilih...</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($category_id ?? 0) == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="description" class="form-control" rows="3"><?= sanitize($description ?? '') ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="price" class="form-control" value="<?= $price ?? 0 ?>" min="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Stok <span class="text-danger">*</span></label>
                                <input type="number" name="stock" class="form-control" value="<?= $stock ?? 0 ?>" min="0" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Gambar Produk</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                <small class="text-muted">Max 2MB. Format: JPG, PNG, WebP, GIF</small>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                    <label class="form-check-label" for="isActive">Produk Aktif</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-accent flex-fill"><i class="fas fa-save me-2"></i>Simpan Produk</button>
                            <a href="<?= BASE_URL ?>/products/" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
