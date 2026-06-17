<?php
/**
 * Create Order (POS Page)
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Kasir / POS';

// Get products
$products = db()->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 AND p.stock > 0 ORDER BY c.name, p.name")->fetchAll();
$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$tables = db()->query("SELECT * FROM tables WHERE status = 'kosong' ORDER BY table_number")->fetchAll();

$taxPercent = (float)get_setting('tax_percent', '10');
$servicePercent = (float)get_setting('service_charge_percent', '5');

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    
    $customerName = sanitize($_POST['customer_name'] ?? 'Guest');
    $orderType = sanitize($_POST['order_type'] ?? 'dine_in');
    $tableId = !empty($_POST['table_id']) ? (int)$_POST['table_id'] : null;
    $discount = (float)($_POST['discount'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');
    $items = json_decode($_POST['cart_items'] ?? '[]', true);
    
    if (empty($items)) {
        set_flash('danger', 'Keranjang kosong!');
        redirect('/orders/create.php');
    }
    
    // Calculate totals
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    $tax = $subtotal * ($taxPercent / 100);
    $serviceCharge = $subtotal * ($servicePercent / 100);
    $total = $subtotal + $tax + $serviceCharge - $discount;
    
    $orderNumber = generate_order_number();
    
    try {
        db()->beginTransaction();
        
        // Insert order
        $stmt = db()->prepare("INSERT INTO orders (order_number, user_id, table_id, customer_name, order_type, subtotal, tax, service_charge, discount, total, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$orderNumber, current_user_id(), $tableId, $customerName, $orderType, $subtotal, $tax, $serviceCharge, $discount, $total, $notes]);
        $orderId = db()->lastInsertId();
        
        // Insert order details & update stock
        $stmtDetail = db()->prepare("INSERT INTO order_details (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?,?,?,?,?,?)");
        $stmtStock = db()->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
        
        foreach ($items as $item) {
            $itemSubtotal = $item['price'] * $item['quantity'];
            $stmtDetail->execute([$orderId, $item['id'], $item['name'], $item['price'], $item['quantity'], $itemSubtotal]);
            $stmtStock->execute([$item['quantity'], $item['id'], $item['quantity']]);
        }
        
        // Update table status if dine in
        if ($tableId) {
            $stmtTable = db()->prepare("UPDATE tables SET status = 'terisi' WHERE id = ?");
            $stmtTable->execute([$tableId]);
        }
        
        db()->commit();
        
        set_flash('success', 'Pesanan ' . $orderNumber . ' berhasil dibuat!');
        redirect('/payments/process.php?order_id=' . $orderId);
        
    } catch (Exception $e) {
        db()->rollBack();
        set_flash('danger', 'Gagal membuat pesanan: ' . $e->getMessage());
        redirect('/orders/create.php');
    }
}

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-cash-register me-2"></i>Kasir / POS</h1>
        </div>
        <a href="<?= BASE_URL ?>/orders/scan.php" class="btn btn-gold">
            <i class="fas fa-barcode me-2"></i>Scan Barcode
        </a>
    </div>

    <form method="POST" id="posForm">
        <?= csrf_field() ?>
        <input type="hidden" name="cart_items" id="cartItemsInput">
        
        <div class="row g-3">
            <!-- Product Grid -->
            <div class="col-lg-7 col-xl-8">
                <!-- Category Filter -->
                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <button type="button" class="btn btn-sm btn-glass category-btn active" data-category="all">
                        <i class="fas fa-th me-1"></i>Semua
                    </button>
                    <?php foreach ($categories as $cat): ?>
                    <button type="button" class="btn btn-sm btn-glass category-btn" data-category="<?= $cat['id'] ?>">
                        <i class="fas <?= $cat['icon'] ?> me-1"></i><?= sanitize($cat['name']) ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                
                <!-- Search -->
                <div class="mb-3">
                    <input type="text" class="form-control" id="productSearch" placeholder="Cari produk...">
                </div>

                <!-- Products -->
                <div class="row g-2" id="productGrid">
                    <?php foreach ($products as $p): ?>
                    <div class="col-6 col-md-4 col-xl-3 product-item" data-category="<?= $p['category_id'] ?>" data-name="<?= strtolower($p['name']) ?>">
                        <div class="product-card" onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= $p['price'] ?>, <?= $p['stock'] ?>)">
                            <div class="product-card-img">
                                <?php if ($p['image']): ?>
                                    <img src="<?= BASE_URL ?>/assets/uploads/products/<?= $p['image'] ?>" alt="<?= sanitize($p['name']) ?>">
                                <?php else: ?>
                                    <i class="fas fa-mug-hot"></i>
                                <?php endif; ?>
                            </div>
                            <div class="product-card-body">
                                <div class="product-card-name"><?= sanitize($p['name']) ?></div>
                                <div class="product-card-category"><?= sanitize($p['category_name']) ?></div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="product-card-price"><?= format_rupiah($p['price']) ?></div>
                                    <div class="product-card-stock">Stok: <?= $p['stock'] ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Cart Panel -->
            <div class="col-lg-5 col-xl-4">
                <div class="cart-panel">
                    <div class="cart-header">
                        <h5><i class="fas fa-shopping-cart me-2"></i>Keranjang</h5>
                    </div>
                    
                    <!-- Customer Info -->
                    <div style="padding:16px 20px;border-bottom:1px solid var(--border-color);">
                        <div class="row g-2">
                            <div class="col-12">
                                <input type="text" name="customer_name" class="form-control form-control-sm" placeholder="Nama Pelanggan" value="Guest">
                            </div>
                            <div class="col-6">
                                <select name="order_type" class="form-select form-select-sm" id="orderType" onchange="toggleTableSelect()">
                                    <option value="dine_in">🍽️ Dine In</option>
                                    <option value="take_away">🛍️ Take Away</option>
                                    <option value="delivery">🏍️ Delivery</option>
                                </select>
                            </div>
                            <div class="col-6" id="tableSelectWrap">
                                <select name="table_id" class="form-select form-select-sm" id="tableSelect">
                                    <option value="">Pilih Meja</option>
                                    <?php foreach ($tables as $tbl): ?>
                                    <option value="<?= $tbl['id'] ?>">Meja <?= sanitize($tbl['table_number']) ?> (<?= $tbl['capacity'] ?> org)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Items -->
                    <div class="cart-items" id="cartItems">
                        <div class="empty-state" id="emptyCart">
                            <i class="fas fa-shopping-basket d-block"></i>
                            <p>Keranjang kosong</p>
                        </div>
                    </div>

                    <!-- Cart Footer -->
                    <div class="cart-footer">
                        <div class="cart-summary-row">
                            <span>Subtotal</span>
                            <span id="cartSubtotal">Rp 0</span>
                        </div>
                        <div class="cart-summary-row">
                            <span>Pajak (<?= $taxPercent ?>%)</span>
                            <span id="cartTax">Rp 0</span>
                        </div>
                        <div class="cart-summary-row">
                            <span>Service (<?= $servicePercent ?>%)</span>
                            <span id="cartService">Rp 0</span>
                        </div>
                        <div class="cart-summary-row">
                            <span>Diskon</span>
                            <input type="number" name="discount" class="form-control form-control-sm" style="width:120px;text-align:right;" value="0" min="0" onchange="updateCartTotals()">
                        </div>
                        <div class="cart-summary-row total">
                            <span>Total</span>
                            <span id="cartTotal">Rp 0</span>
                        </div>
                        
                        <input type="text" name="notes" class="form-control form-control-sm mt-2" placeholder="Catatan (opsional)">
                        
                        <button type="submit" class="btn btn-accent w-100 mt-3" id="btnSubmitOrder" disabled>
                            <i class="fas fa-check-circle me-2"></i>Proses Pesanan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const TAX_PERCENT = <?= $taxPercent ?>;
const SERVICE_PERCENT = <?= $servicePercent ?>;
let cart = [];

function addToCart(id, name, price, maxStock) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
        if (existing.quantity >= maxStock) {
            showToast('Stok tidak mencukupi!', 'warning');
            return;
        }
        existing.quantity++;
    } else {
        cart.push({ id, name, price, quantity: 1, maxStock });
    }
    showToast(name + ' ditambahkan', 'success');
    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    renderCart();
}

function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    item.quantity += delta;
    if (item.quantity <= 0) {
        removeFromCart(id);
        return;
    }
    if (item.quantity > item.maxStock) {
        item.quantity = item.maxStock;
        showToast('Stok maksimum!', 'warning');
    }
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItems');
    const emptyState = document.getElementById('emptyCart');
    
    if (cart.length === 0) {
        container.innerHTML = '<div class="empty-state" id="emptyCart"><i class="fas fa-shopping-basket d-block"></i><p>Keranjang kosong</p></div>';
        document.getElementById('btnSubmitOrder').disabled = true;
    } else {
        let html = '';
        cart.forEach(item => {
            html += `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-price">${formatRupiah(item.price)}</div>
                </div>
                <div class="cart-item-qty">
                    <button type="button" onclick="updateQty(${item.id}, -1)"><i class="fas fa-minus"></i></button>
                    <span>${item.quantity}</span>
                    <button type="button" onclick="updateQty(${item.id}, 1)"><i class="fas fa-plus"></i></button>
                </div>
                <div style="min-width:80px;text-align:right;font-weight:600;font-size:0.85rem;">
                    ${formatRupiah(item.price * item.quantity)}
                </div>
                <button type="button" onclick="removeFromCart(${item.id})" style="background:none;border:none;color:var(--accent);cursor:pointer;padding:4px;">
                    <i class="fas fa-trash-can"></i>
                </button>
            </div>`;
        });
        container.innerHTML = html;
        document.getElementById('btnSubmitOrder').disabled = false;
    }
    updateCartTotals();
}

function updateCartTotals() {
    let subtotal = 0;
    cart.forEach(item => subtotal += item.price * item.quantity);
    
    const tax = subtotal * (TAX_PERCENT / 100);
    const service = subtotal * (SERVICE_PERCENT / 100);
    const discount = parseFloat(document.querySelector('[name="discount"]').value) || 0;
    const total = subtotal + tax + service - discount;
    
    document.getElementById('cartSubtotal').textContent = formatRupiah(subtotal);
    document.getElementById('cartTax').textContent = formatRupiah(tax);
    document.getElementById('cartService').textContent = formatRupiah(service);
    document.getElementById('cartTotal').textContent = formatRupiah(Math.max(0, total));
}

function toggleTableSelect() {
    const type = document.getElementById('orderType').value;
    document.getElementById('tableSelectWrap').style.display = type === 'dine_in' ? 'block' : 'none';
}

// Category filter
document.querySelectorAll('.category-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.category-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const cat = this.dataset.category;
        document.querySelectorAll('.product-item').forEach(item => {
            item.style.display = (cat === 'all' || item.dataset.category === cat) ? '' : 'none';
        });
    });
});

// Product search
document.getElementById('productSearch').addEventListener('input', debounce(function() {
    const query = this.value.toLowerCase();
    document.querySelectorAll('.product-item').forEach(item => {
        item.style.display = item.dataset.name.includes(query) ? '' : 'none';
    });
}));

// Form submit
document.getElementById('posForm').addEventListener('submit', function(e) {
    if (cart.length === 0) { e.preventDefault(); return; }
    document.getElementById('cartItemsInput').value = JSON.stringify(cart);
});

// Load scanned cart from scanner page on load
document.addEventListener('DOMContentLoaded', function() {
    const savedCart = sessionStorage.getItem('scannedCart');
    if (savedCart) {
        try {
            cart = JSON.parse(savedCart);
            sessionStorage.removeItem('scannedCart');
            renderCart();
            showToast('Berhasil memuat item dari scanner', 'success');
        } catch(e) {
            console.error('Error parsing scanned cart:', e);
        }
    }
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
