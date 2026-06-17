<?php
/**
 * Barcode Scanner
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Scan Barcode';

// AJAX: Lookup product by barcode
if (isset($_GET['barcode']) && !empty($_GET['barcode'])) {
    header('Content-Type: application/json');
    $barcode = sanitize($_GET['barcode']);
    $stmt = db()->prepare("SELECT id, name, price, stock, barcode FROM products WHERE barcode = ? AND is_active = 1");
    $stmt->execute([$barcode]);
    $product = $stmt->fetch();
    
    if ($product) {
        echo json_encode(['success' => true, 'product' => $product]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
    }
    exit;
}

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-barcode me-2"></i>Scan Barcode</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Scan Barcode</li>
                </ol>
            </nav>
        </div>
        <a href="<?= BASE_URL ?>/orders/create.php" class="btn btn-accent">
            <i class="fas fa-cash-register me-2"></i>Buka Kasir
        </a>
    </div>

    <div class="row g-3 justify-content-center">
        <div class="col-lg-6">
            <div class="card-glass">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <button type="button" class="btn btn-accent" id="btnStartScan">
                            <i class="fas fa-camera me-2"></i>Mulai Scan
                        </button>
                        <button type="button" class="btn btn-glass" id="btnStopScan" style="display:none;">
                            <i class="fas fa-stop me-2"></i>Stop
                        </button>
                    </div>
                    
                    <div class="scanner-container mb-3" id="scannerContainer" style="display:none;">
                        <div id="reader"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Atau masukkan barcode manual:</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="manualBarcode" placeholder="Ketik barcode...">
                            <button class="btn btn-accent" type="button" onclick="lookupBarcode(document.getElementById('manualBarcode').value)">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    <div id="scanResult" style="display:none;" class="mt-3 p-3 rounded-3" style="background:var(--bg-input);">
                    </div>
                </div>
            </div>
        </div>

        <!-- Scanned Items -->
        <div class="col-lg-6">
            <div class="card-glass">
                <div class="card-body">
                    <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin-bottom:16px;">
                        <i class="fas fa-list me-2"></i>Item Terscan (<span id="scanCount">0</span>)
                    </h6>
                    <div id="scannedItems">
                        <div class="empty-state">
                            <i class="fas fa-barcode d-block"></i>
                            <p>Belum ada item yang di-scan</p>
                        </div>
                    </div>
                    <div id="scanActions" style="display:none;" class="mt-3">
                        <div class="cart-summary-row total">
                            <span>Total</span>
                            <span id="scanTotal">Rp 0</span>
                        </div>
                        <a href="<?= BASE_URL ?>/orders/create.php" class="btn btn-accent w-100 mt-2" id="btnProceedOrder">
                            <i class="fas fa-arrow-right me-2"></i>Lanjut ke Kasir
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Html5-QRCode Library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
let html5QrCode = null;
let scannedCart = [];

document.getElementById('btnStartScan').addEventListener('click', startScanner);
document.getElementById('btnStopScan').addEventListener('click', stopScanner);

// Manual barcode enter key
document.getElementById('manualBarcode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        lookupBarcode(this.value);
        this.value = '';
    }
});

function startScanner() {
    const container = document.getElementById('scannerContainer');
    container.style.display = 'block';
    document.getElementById('btnStartScan').style.display = 'none';
    document.getElementById('btnStopScan').style.display = 'inline-flex';
    
    html5QrCode = new Html5Qrcode("reader");
    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 250, height: 150 } },
        onScanSuccess,
        onScanError
    ).catch(err => {
        showToast('Gagal mengakses kamera: ' + err, 'danger');
        stopScanner();
    });
}

function stopScanner() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('scannerContainer').style.display = 'none';
            document.getElementById('btnStartScan').style.display = 'inline-flex';
            document.getElementById('btnStopScan').style.display = 'none';
        }).catch(err => console.error(err));
    }
}

let lastScannedCode = '';
let lastScanTime = 0;

function onScanSuccess(decodedText) {
    // Debounce repeated scans
    const now = Date.now();
    if (decodedText === lastScannedCode && now - lastScanTime < 2000) return;
    lastScannedCode = decodedText;
    lastScanTime = now;
    
    lookupBarcode(decodedText);
}

function onScanError(error) {
    // Ignore scan errors (camera still scanning)
}

function lookupBarcode(barcode) {
    if (!barcode) return;
    
    fetch('<?= BASE_URL ?>/orders/scan.php?barcode=' + encodeURIComponent(barcode))
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                addScannedItem(data.product);
                showToast(data.product.name + ' berhasil di-scan!', 'success');
            } else {
                showToast('Produk tidak ditemukan: ' + barcode, 'danger');
            }
        })
        .catch(() => showToast('Error mencari produk', 'danger'));
}

function addScannedItem(product) {
    const existing = scannedCart.find(i => i.id === product.id);
    if (existing) {
        if (existing.quantity < product.stock) {
            existing.quantity++;
        } else {
            showToast('Stok habis!', 'warning');
            return;
        }
    } else {
        scannedCart.push({
            id: product.id,
            name: product.name,
            price: parseFloat(product.price),
            quantity: 1,
            maxStock: product.stock
        });
    }
    renderScannedItems();
}

function removeScannedItem(id) {
    scannedCart = scannedCart.filter(i => i.id !== id);
    renderScannedItems();
}

function renderScannedItems() {
    const container = document.getElementById('scannedItems');
    const actions = document.getElementById('scanActions');
    
    if (scannedCart.length === 0) {
        container.innerHTML = '<div class="empty-state"><i class="fas fa-barcode d-block"></i><p>Belum ada item</p></div>';
        actions.style.display = 'none';
        document.getElementById('scanCount').textContent = '0';
        return;
    }

    let html = '';
    let total = 0;
    scannedCart.forEach(item => {
        const sub = item.price * item.quantity;
        total += sub;
        html += `
        <div class="cart-item">
            <div class="cart-item-info">
                <div class="cart-item-name">${item.name}</div>
                <div class="cart-item-price">${formatRupiah(item.price)} x ${item.quantity}</div>
            </div>
            <div style="font-weight:700;font-size:0.88rem;">${formatRupiah(sub)}</div>
            <button type="button" onclick="removeScannedItem(${item.id})" style="background:none;border:none;color:var(--accent);cursor:pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>`;
    });
    
    container.innerHTML = html;
    document.getElementById('scanTotal').textContent = formatRupiah(total);
    document.getElementById('scanCount').textContent = scannedCart.length;
    actions.style.display = 'block';
    
    // Store in sessionStorage so POS page can pick it up
    sessionStorage.setItem('scannedCart', JSON.stringify(scannedCart));
}
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
