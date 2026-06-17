<?php
/**
 * Customer Self-Ordering Menu Page
 * Cafe POS System (Public Access)
 */

require_once __DIR__ . '/config/config.php';

// Fetch table number from URL parameter if available
$urlTable = sanitize($_GET['table'] ?? '');

// Fetch categories from DB
$categories = db()->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Fetch active products
$products = db()->query("SELECT p.*, c.name as category_name, c.slug as category_slug 
                         FROM products p 
                         JOIN categories c ON p.category_id = c.id 
                         WHERE p.is_active = 1 AND p.stock > 0 
                         ORDER BY c.name, p.name")->fetchAll();

$taxPercent = (float)get_setting('tax_percent', '10');
$servicePercent = (float)get_setting('service_charge_percent', '5');
$cafeName = get_setting('cafe_name', 'Kopi Nusantara Cafe');
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Menu — <?= sanitize($cafeName) ?></title>
    
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg-body: #FAF9F6;
            --white: #FFFFFF;
            --primary-brown: #8B5E3C;
            --dark-brown: #6F4E37;
            --light-beige: #DDB892;
            --text-color: #2C2C2C;
            --secondary-text: #777777;
            --border-color: rgba(139, 94, 60, 0.12);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-body);
            color: var(--text-color);
            padding-bottom: 90px; /* Space for floating cart bar */
        }

        .header-bar {
            background: var(--white);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 16px 20px;
            box-shadow: 0 2px 10px rgba(139, 94, 60, 0.02);
        }

        .brand-logo {
            width: 36px;
            height: 36px;
            background: var(--primary-brown);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 16px;
        }

        .brand-name {
            font-weight: 750;
            color: var(--primary-brown);
            font-size: 1.1rem;
            margin: 0;
        }

        .hero-banner {
            padding: 24px 20px;
            background: linear-gradient(180deg, #F5EFEB 0%, var(--bg-body) 100%);
            text-align: left;
        }

        .hero-banner h1 {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--dark-brown);
            margin-bottom: 6px;
        }

        .hero-banner p {
            color: var(--secondary-text);
            font-size: 0.82rem;
            margin-bottom: 0;
        }

        .search-container {
            padding: 0 20px;
            margin-bottom: 20px;
        }

        .search-box {
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-text);
            font-size: 0.9rem;
        }

        .search-box input {
            width: 100%;
            height: 48px;
            padding-left: 44px;
            padding-right: 16px;
            border-radius: 24px;
            border: 1px solid var(--border-color);
            background: var(--white);
            font-size: 0.88rem;
            outline: none;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(139, 94, 60, 0.02);
        }

        .search-box input:focus {
            border-color: var(--primary-brown);
            box-shadow: 0 0 0 3px rgba(139, 94, 60, 0.12);
        }

        /* Swipable Horizontal Category Bar */
        .category-scroll {
            display: flex;
            overflow-x: auto;
            white-space: nowrap;
            padding: 0 20px 15px;
            gap: 10px;
            scrollbar-width: none; /* Firefox */
        }

        .category-scroll::-webkit-scrollbar {
            display: none; /* Safari/Chrome */
        }

        .category-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--secondary-text);
            cursor: pointer;
            transition: var(--transition);
        }

        .category-pill:hover, .category-pill.active {
            background: var(--primary-brown);
            border-color: var(--primary-brown);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(139, 94, 60, 0.1);
        }

        /* Menu Grid */
        .menu-container {
            padding: 0 20px;
        }

        .product-grid {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .menu-card {
            background: var(--white);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 12px;
            display: flex;
            gap: 12px;
            align-items: center;
            box-shadow: 0 2px 10px rgba(139, 94, 60, 0.02);
            transition: var(--transition);
        }

        .menu-card:hover {
            box-shadow: 0 4px 15px rgba(139, 94, 60, 0.05);
        }

        .menu-card-img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            background: #FAF8F5;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--light-beige);
            font-size: 1.8rem;
            overflow: hidden;
            flex-shrink: 0;
            border: 1px solid var(--border-color);
        }

        .menu-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .menu-card-info {
            flex: 1;
            min-width: 0;
        }

        .menu-card-title {
            font-weight: 650;
            font-size: 0.9rem;
            color: var(--text-color);
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .menu-card-desc {
            font-size: 0.72rem;
            color: var(--secondary-text);
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.3;
        }

        .menu-card-price {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--primary-brown);
        }

        .btn-add-item {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-brown);
            color: var(--white);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: var(--transition);
            box-shadow: 0 2px 6px rgba(139, 94, 60, 0.2);
            flex-shrink: 0;
        }

        .btn-add-item:hover {
            background: var(--dark-brown);
            transform: scale(1.05);
        }

        /* Floating Bottom Cart Bar */
        .floating-cart-bar {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            height: 56px;
            background: var(--dark-brown);
            border-radius: 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            color: var(--white);
            box-shadow: 0 8px 25px rgba(111, 78, 55, 0.3);
            z-index: 999;
            cursor: pointer;
            transition: var(--transition);
            opacity: 0;
            transform: translateY(100px);
        }

        .floating-cart-bar.show {
            opacity: 1;
            transform: translateY(0);
        }

        .floating-cart-bar:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(111, 78, 55, 0.4);
        }

        .cart-bar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cart-bar-badge {
            width: 24px;
            height: 24px;
            background: var(--white);
            color: var(--dark-brown);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.75rem;
        }

        .cart-bar-text {
            font-weight: 600;
            font-size: 0.85rem;
        }

        .cart-bar-right {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            font-size: 0.95rem;
        }

        /* Slide-up Cart Drawer */
        .cart-drawer-backdrop {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 1045;
            display: none;
            backdrop-filter: blur(2px);
        }

        .cart-drawer {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: var(--white);
            border-top-left-radius: 24px;
            border-top-right-radius: 24px;
            max-height: 85%;
            z-index: 1050;
            transform: translateY(100%);
            transition: transform 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            display: flex;
            flex-direction: column;
            box-shadow: 0 -10px 40px rgba(0,0,0,0.1);
        }

        .cart-drawer.open {
            transform: translateY(0);
        }

        .drawer-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        .drawer-header h5 {
            font-weight: 750;
            color: var(--dark-brown);
            margin: 0;
        }

        .btn-close-drawer {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--secondary-text);
            cursor: pointer;
            padding: 4px;
        }

        .drawer-content {
            padding: 16px 24px;
            overflow-y: auto;
            flex: 1;
        }

        .drawer-item-list {
            margin-bottom: 20px;
        }

        .drawer-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .drawer-item:last-child {
            border-bottom: none;
        }

        .drawer-item-info {
            flex: 1;
            min-width: 0;
            padding-right: 12px;
        }

        .drawer-item-name {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-color);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .drawer-item-price {
            font-size: 0.78rem;
            color: var(--secondary-text);
        }

        .drawer-item-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .drawer-item-controls button {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            background: var(--bg-body);
            color: var(--text-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }

        .drawer-item-controls span {
            font-weight: 600;
            font-size: 0.82rem;
            min-width: 16px;
            text-align: center;
        }

        .drawer-summary {
            background: var(--bg-body);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }

        .drawer-summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.82rem;
            margin-bottom: 6px;
            color: var(--secondary-text);
        }

        .drawer-summary-row.total {
            font-weight: 750;
            font-size: 1.05rem;
            color: var(--primary-brown);
            border-top: 1px dashed var(--border-color);
            padding-top: 8px;
            margin-top: 6px;
            margin-bottom: 0;
        }

        .checkout-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn-checkout-submit {
            width: 100%;
            height: 48px;
            background: var(--primary-brown);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            margin-top: 8px;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(139, 94, 60, 0.2);
        }

        .btn-checkout-submit:hover {
            background: var(--dark-brown);
        }

        .type-select-wrap {
            display: flex;
            gap: 8px;
            margin-bottom: 8px;
        }

        .type-btn {
            flex: 1;
            height: 38px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--white);
            color: var(--secondary-text);
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            transition: var(--transition);
        }

        .type-btn.active {
            border-color: var(--primary-brown);
            color: var(--primary-brown);
            background: rgba(139, 94, 60, 0.04);
        }

        /* Desktop Adjustments */
        @media (min-width: 768px) {
            body {
                max-width: 600px;
                margin: 0 auto;
                border-left: 1px solid var(--border-color);
                border-right: 1px solid var(--border-color);
                box-shadow: 0 0 30px rgba(0,0,0,0.02);
            }
            .header-bar {
                max-width: 600px;
                margin: 0 auto;
                left: 0; right: 0;
            }
            .floating-cart-bar {
                max-width: 560px;
                margin: 0 auto;
                left: 0; right: 0;
            }
            .cart-drawer {
                max-width: 600px;
                margin: 0 auto;
                left: 0; right: 0;
            }
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="header-bar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
        <div class="brand-logo">
            <i class="fas fa-mug-hot"></i>
        </div>
        <h1 class="brand-name"><?= sanitize($cafeName) ?></h1>
    </div>
    <?php if ($urlTable): ?>
        <span class="badge badge-pending py-2 px-3"><i class="fas fa-chair me-1"></i>Meja <?= sanitize($urlTable) ?></span>
    <?php endif; ?>
</div>

<!-- Hero Banner -->
<div class="hero-banner">
    <h1>Mau Ngopi Apa Hari Ini?</h1>
    <p>Silakan pilih menu favorit Anda di bawah ini dan pesan langsung dari ponsel.</p>
</div>

<!-- Search -->
<div class="search-container">
    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Cari kopi, makanan, cemilan...">
    </div>
</div>

<!-- Swipable Categories -->
<div class="category-scroll">
    <div class="category-pill active" data-category="all">
        <i class="fas fa-th"></i>Semua
    </div>
    <?php foreach ($categories as $cat): ?>
        <div class="category-pill" data-category="<?= sanitize($cat['slug']) ?>">
            <i class="fas <?= sanitize($cat['icon']) ?>"></i><?= sanitize($cat['name']) ?>
        </div>
    <?php endforeach; ?>
</div>

<!-- Menu Grid -->
<div class="menu-container">
    <div class="product-grid" id="productGrid">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-mug-hot d-block"></i>
                <p>Belum ada produk yang aktif.</p>
            </div>
        <?php else: ?>
            <?php foreach ($products as $p): ?>
                <div class="menu-card product-item" data-category="<?= sanitize($p['category_slug']) ?>" data-name="<?= strtolower(sanitize($p['name'])) ?>">
                    <div class="menu-card-img">
                        <?php if ($p['image']): ?>
                            <img src="<?= BASE_URL ?>/assets/uploads/products/<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['name']) ?>">
                        <?php else: ?>
                            <i class="fas fa-mug-hot"></i>
                        <?php endif; ?>
                    </div>
                    <div class="menu-card-info">
                        <div class="menu-card-title"><?= sanitize($p['name']) ?></div>
                        <div class="menu-card-desc"><?= sanitize($p['description'] ?? 'Pilihan minuman/makanan lezat.') ?></div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="menu-card-price"><?= format_rupiah($p['price']) ?></div>
                            <button type="button" class="btn-add-item" onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes(sanitize($p['name'])) ?>', <?= $p['price'] ?>, <?= $p['stock'] ?>)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Floating Bottom Cart Bar -->
<div class="floating-cart-bar" id="floatingCartBar" onclick="openCartDrawer()">
    <div class="cart-bar-left">
        <div class="cart-bar-badge" id="cartBadge">0</div>
        <span class="cart-bar-text">Lihat Keranjang</span>
    </div>
    <div class="cart-bar-right">
        <span id="cartBarTotal">Rp 0</span>
        <i class="fas fa-arrow-right ms-2" style="font-size: 0.8rem"></i>
    </div>
</div>

<!-- Slide-up Cart Drawer Backdrop -->
<div class="cart-drawer-backdrop" id="cartDrawerBackdrop" onclick="closeCartDrawer()"></div>

<!-- Slide-up Cart Drawer -->
<div class="cart-drawer" id="cartDrawer">
    <div class="drawer-header">
        <h5><i class="fas fa-shopping-basket me-2"></i>Detail Pesanan</h5>
        <button type="button" class="btn-close-drawer" onclick="closeCartDrawer()"><i class="fas fa-times"></i></button>
    </div>
    
    <div class="drawer-content">
        <!-- Item List -->
        <div class="drawer-item-list" id="drawerItemList">
            <!-- Dynamic items loaded here -->
        </div>

        <!-- Summary -->
        <div class="drawer-summary">
            <div class="drawer-summary-row">
                <span>Subtotal</span>
                <span id="summarySubtotal">Rp 0</span>
            </div>
            <div class="drawer-summary-row">
                <span>Pajak (<?= $taxPercent ?>%)</span>
                <span id="summaryTax">Rp 0</span>
            </div>
            <div class="drawer-summary-row">
                <span>Service Charge (<?= $servicePercent ?>%)</span>
                <span id="summaryService">Rp 0</span>
            </div>
            <div class="drawer-summary-row total">
                <span>Total</span>
                <span id="summaryTotal">Rp 0</span>
            </div>
        </div>

        <!-- Checkout Form -->
        <form class="checkout-form" id="checkoutForm" autocomplete="off">
            <input type="hidden" id="cartDataInput">
            <input type="hidden" id="orderTypeInput" value="dine_in">
            
            <div class="mb-2">
                <label class="form-label">Tipe Pesanan</label>
                <div class="type-select-wrap">
                    <div class="type-btn active" id="typeDineIn" onclick="setOrderType('dine_in')">
                        🍽️ Dine In
                    </div>
                    <div class="type-btn" id="typeTakeAway" onclick="setOrderType('take_away')">
                        🛍️ Take Away
                    </div>
                </div>
            </div>

            <div class="mb-2">
                <label for="customerName" class="form-label">Nama Pelanggan</label>
                <input type="text" class="form-control" id="customerName" placeholder="Masukkan nama Anda" required>
            </div>

            <div class="mb-2" id="tableFieldWrap">
                <label for="tableNumber" class="form-label">Nomor Meja</label>
                <input type="text" class="form-control" id="tableNumber" placeholder="Contoh: T01" value="<?= sanitize($urlTable) ?>" <?= $urlTable ? 'readonly style="background:#EAECEF;"' : '' ?> required>
            </div>

            <div class="mb-3">
                <label for="orderNotes" class="form-label">Catatan Pesanan (opsional)</label>
                <input type="text" class="form-control" id="orderNotes" placeholder="Contoh: kopi dikurangi gula, es dipisah...">
            </div>

            <button type="submit" class="btn-checkout-submit" id="btnSubmitCheckout">
                <i class="fas fa-paper-plane me-2"></i>Kirim Pesanan
            </button>
        </form>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom Toast notification library -->
<div class="toast-container" id="toastContainer"></div>

<script>
const TAX_PERCENT = <?= $taxPercent ?>;
const SERVICE_PERCENT = <?= $servicePercent ?>;
let cart = [];

// App JS functions
function showToast(message, type = 'success', duration = 3000) {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `custom-toast toast-${type}`;
    
    const icons = {
        success: 'fas fa-check-circle',
        danger: 'fas fa-exclamation-circle',
        warning: 'fas fa-exclamation-triangle',
        info: 'fas fa-info-circle'
    };

    toast.innerHTML = `
        <i class="${icons[type] || icons.info}" style="font-size:1.1rem"></i>
        <span style="flex:1">${message}</span>
    `;
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

function formatRupiah(amount) {
    return 'Rp ' + Number(amount).toLocaleString('id-ID');
}

// Shopping Cart Core Functions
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
    showToast(name + ' ditambahkan ke keranjang', 'success');
    updateFloatingBar();
    renderCartDrawer();
}

function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    
    item.quantity += delta;
    if (item.quantity <= 0) {
        cart = cart.filter(i => i.id !== id);
        showToast(item.name + ' dihapus dari keranjang', 'info');
    } else if (item.quantity > item.maxStock) {
        item.quantity = item.maxStock;
        showToast('Batas stok maksimum tercapai', 'warning');
    }
    
    updateFloatingBar();
    renderCartDrawer();
}

function updateFloatingBar() {
    const bar = document.getElementById('floatingCartBar');
    const badge = document.getElementById('cartBadge');
    const totalSpan = document.getElementById('cartBarTotal');
    
    if (cart.length === 0) {
        bar.classList.remove('show');
        return;
    }
    
    let totalItems = 0;
    let subtotal = 0;
    cart.forEach(item => {
        totalItems += item.quantity;
        subtotal += item.price * item.quantity;
    });
    
    const tax = subtotal * (TAX_PERCENT / 100);
    const service = subtotal * (SERVICE_PERCENT / 100);
    const total = subtotal + tax + service;
    
    badge.textContent = totalItems;
    totalSpan.textContent = formatRupiah(total);
    bar.classList.add('show');
}

function renderCartDrawer() {
    const container = document.getElementById('drawerItemList');
    let html = '';
    let subtotal = 0;
    
    if (cart.length === 0) {
        container.innerHTML = '<div class="empty-state text-center py-4"><i class="fas fa-shopping-basket d-block mb-2"></i><p>Keranjang masih kosong</p></div>';
        closeCartDrawer();
        return;
    }
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        html += `
        <div class="drawer-item">
            <div class="drawer-item-info">
                <div class="drawer-item-name">${item.name}</div>
                <div class="drawer-item-price">${formatRupiah(item.price)}</div>
            </div>
            <div class="drawer-item-controls">
                <button type="button" onclick="updateQty(${item.id}, -1)"><i class="fas fa-minus"></i></button>
                <span>${item.quantity}</span>
                <button type="button" onclick="updateQty(${item.id}, 1)"><i class="fas fa-plus"></i></button>
            </div>
            <div style="min-width:70px;text-align:right;font-weight:600;font-size:0.82rem;margin-left:8px;">
                ${formatRupiah(itemTotal)}
            </div>
        </div>`;
    });
    
    container.innerHTML = html;
    
    const tax = subtotal * (TAX_PERCENT / 100);
    const service = subtotal * (SERVICE_PERCENT / 100);
    const total = subtotal + tax + service;
    
    document.getElementById('summarySubtotal').textContent = formatRupiah(subtotal);
    document.getElementById('summaryTax').textContent = formatRupiah(tax);
    document.getElementById('summaryService').textContent = formatRupiah(service);
    document.getElementById('summaryTotal').textContent = formatRupiah(total);
}

// Drawer Visibility
function openCartDrawer() {
    document.getElementById('cartDrawerBackdrop').style.display = 'block';
    setTimeout(() => {
        document.getElementById('cartDrawer').classList.add('open');
    }, 50);
}

function closeCartDrawer() {
    document.getElementById('cartDrawer').classList.remove('open');
    setTimeout(() => {
        document.getElementById('cartDrawerBackdrop').style.display = 'none';
    }, 300);
}

// Order Type Selection
function setOrderType(type) {
    document.getElementById('orderTypeInput').value = type;
    const tableField = document.getElementById('tableFieldWrap');
    
    if (type === 'dine_in') {
        document.getElementById('typeDineIn').classList.add('active');
        document.getElementById('typeTakeAway').classList.remove('active');
        tableField.style.display = 'block';
        document.getElementById('tableNumber').setAttribute('required', 'required');
    } else {
        document.getElementById('typeDineIn').classList.remove('active');
        document.getElementById('typeTakeAway').classList.add('active');
        tableField.style.display = 'none';
        document.getElementById('tableNumber').removeAttribute('required');
    }
}

// Search and Category Pill Filters
document.addEventListener('DOMContentLoaded', function() {
    // Search filter
    document.getElementById('searchInput').addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        filterMenu(query, getActiveCategory());
    });

    // Category pills filter
    document.querySelectorAll('.category-pill').forEach(pill => {
        pill.addEventListener('click', function() {
            document.querySelectorAll('.category-pill').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            const category = this.dataset.category;
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            filterMenu(query, category);
        });
    });
    
    function getActiveCategory() {
        const active = document.querySelector('.category-pill.active');
        return active ? active.dataset.category : 'all';
    }

    function filterMenu(query, category) {
        document.querySelectorAll('.product-item').forEach(item => {
            const matchesQuery = !query || item.dataset.name.includes(query);
            const matchesCategory = category === 'all' || item.dataset.category === category;
            
            if (matchesQuery && matchesCategory) {
                item.style.setProperty('display', 'flex', 'important');
            } else {
                item.style.setProperty('display', 'none', 'important');
            }
        });
    }

    // Checkout submission via AJAX
    document.getElementById('checkoutForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const customerName = document.getElementById('customerName').value.trim();
        const orderType = document.getElementById('orderTypeInput').value;
        const tableNumber = orderType === 'dine_in' ? document.getElementById('tableNumber').value.trim() : '';
        const notes = document.getElementById('orderNotes').value.trim();
        
        if (cart.length === 0) {
            showToast('Keranjang Anda kosong!', 'danger');
            return;
        }

        const btn = document.getElementById('btnSubmitCheckout');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim Pesanan...';

        const formData = new FormData();
        formData.append('customer_name', customerName);
        formData.append('order_type', orderType);
        formData.append('table_number', tableNumber);
        formData.append('notes', notes);
        formData.append('cart_items', JSON.stringify(cart));

        fetch('<?= BASE_URL ?>/menu_ajax.php?action=checkout', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Pesanan berhasil dibuat!', 'success');
                // Clear cart
                cart = [];
                updateFloatingBar();
                closeCartDrawer();
                // Redirect to status page
                setTimeout(() => {
                    window.location.href = '<?= BASE_URL ?>/menu_status.php?code=' + encodeURIComponent(data.order_code);
                }, 1000);
            } else {
                showToast(data.message || 'Gagal mengirim pesanan.', 'danger');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Kirim Pesanan';
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Kesalahan jaringan. Silakan coba lagi.', 'danger');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Kirim Pesanan';
        });
    });
});
</script>
</body>
</html>
