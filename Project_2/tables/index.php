<?php
/**
 * Table Management & QR Code Generator
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Manajemen Meja';

// Handle table status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    check_csrf();
    $tableId = (int)($_POST['table_id'] ?? 0);
    $newStatus = sanitize($_POST['status'] ?? 'kosong');
    
    $validStatuses = ['kosong', 'terisi', 'reserved'];
    if ($tableId && in_array($newStatus, $validStatuses)) {
        $stmt = db()->prepare("UPDATE tables SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $tableId]);
        set_flash('success', 'Status meja berhasil diperbarui.');
        redirect('/tables/');
    }
}

// Fetch tables
$tables = db()->query("SELECT * FROM tables ORDER BY table_number")->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-chair me-2"></i>Manajemen Meja Cafe</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Meja</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Tables Grid -->
    <div class="row g-3">
        <?php foreach ($tables as $tbl): ?>
            <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                <div class="table-card status-<?= sanitize($tbl['status']) ?>">
                    <div class="table-card-number">Meja <?= sanitize($tbl['table_number']) ?></div>
                    <div class="table-card-capacity"><i class="fas fa-users me-1"></i><?= (int)$tbl['capacity'] ?> Kursi</div>
                    
                    <div class="mt-2 mb-2">
                        <?php if ($tbl['status'] === 'kosong'): ?>
                            <span class="badge bg-success text-white">Kosong</span>
                        <?php elseif ($tbl['status'] === 'terisi'): ?>
                            <span class="badge bg-danger text-white">Terisi</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Reserved</span>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex flex-column gap-1 mt-3">
                        <button type="button" class="btn btn-sm btn-glass py-1" onclick="showQrModal('<?= sanitize($tbl['table_number']) ?>')">
                            <i class="fas fa-qrcode me-1"></i>QR Code
                        </button>
                        
                        <!-- Change status dropdown trigger -->
                        <div class="dropdown">
                            <button class="btn btn-sm btn-glass py-1 w-100 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                Status
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark" style="background:#6F4E37; border-color:rgba(255,255,255,0.1);">
                                <li>
                                    <form method="POST" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="table_id" value="<?= $tbl['id'] ?>">
                                        <input type="hidden" name="status" value="kosong">
                                        <button type="submit" class="dropdown-item fw-bold text-success">Set Kosong</button>
                                    </form>
                                </li>
                                <li>
                                    <form method="POST" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="table_id" value="<?= $tbl['id'] ?>">
                                        <input type="hidden" name="status" value="terisi">
                                        <button type="submit" class="dropdown-item fw-bold text-danger">Set Terisi</button>
                                    </form>
                                </li>
                                <li>
                                    <form method="POST" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="table_id" value="<?= $tbl['id'] ?>">
                                        <input type="hidden" name="status" value="reserved">
                                        <button type="submit" class="dropdown-item fw-bold text-warning">Set Reserved</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- QR Code Viewer Modal -->
<div class="modal fade" id="qrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 380px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-qrcode me-2"></i>QR Code Meja <span id="modalTableLabel"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3 d-flex justify-content-center">
                    <!-- QR Target Div -->
                    <div id="qrcode" style="padding:16px; background:#FFFFFF; border: 1px solid var(--border-color); border-radius:12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02)"></div>
                </div>
                <div class="text-muted small mb-4" style="word-break: break-all;">
                    Link self-ordering:<br>
                    <span id="qrLinkText" class="fw-bold text-dark"></span>
                </div>
                <button type="button" class="btn btn-accent w-100" onclick="printQrCode()">
                    <i class="fas fa-print me-2"></i>Cetak QR Code
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Print utility stylesheet for QR code popup -->
<style id="print-style"></style>

<!-- QRCode.js loaded globally via footer layout, if not, we import a fallback script -->
<script>
let qrCodeGenerator = null;
let currentTable = '';
let currentUrl = '';

function showQrModal(tableNumber) {
    currentTable = tableNumber;
    // Build menu link
    // Examples: http://localhost/Project_2/menu.php?table=T01
    const host = window.location.origin;
    // Get the base path dynamically from layout
    const path = '<?= BASE_URL ?>';
    currentUrl = path + '/menu.php?table=' + encodeURIComponent(tableNumber);
    
    document.getElementById('modalTableLabel').textContent = tableNumber;
    document.getElementById('qrLinkText').textContent = currentUrl;
    
    // Clear old QR code
    const qrDiv = document.getElementById('qrcode');
    qrDiv.innerHTML = '';
    
    // Generate new QR code using dynamic qrcodejs
    if (typeof QRCode !== 'undefined') {
        qrCodeGenerator = new QRCode(qrDiv, {
            text: currentUrl,
            width: 200,
            height: 200,
            colorDark: "#6F4E37", // Coffee brown color
            colorLight: "#FFFFFF",
            correctLevel: QRCode.CorrectLevel.H
        });
    } else {
        // Fallback if QRCode not loaded (using external API)
        qrDiv.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(currentUrl)}" style="width:200px; height:200px;"/>`;
    }
    
    // Open bootstrap modal
    const modal = new bootstrap.Modal(document.getElementById('qrModal'));
    modal.show();
}

function printQrCode() {
    // Generate printable iframe window
    const printWindow = window.open('', '_blank', 'width=400,height=500');
    const qrImage = document.querySelector('#qrcode img') || document.querySelector('#qrcode canvas');
    
    let qrSrc = '';
    if (qrImage) {
        qrSrc = qrImage.src || qrImage.toDataURL("image/png");
    } else {
        // Fetch from API
        qrSrc = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(currentUrl)}`;
    }
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Cetak QR Code Meja ${currentTable}</title>
            <style>
                body {
                    font-family: 'Poppins', sans-serif;
                    text-align: center;
                    padding: 40px 20px;
                }
                .container {
                    border: 2px solid #6F4E37;
                    border-radius: 16px;
                    padding: 30px;
                    display: inline-block;
                }
                .title {
                    font-size: 24px;
                    font-weight: 700;
                    color: #6F4E37;
                    margin-bottom: 5px;
                }
                .subtitle {
                    font-size: 14px;
                    color: #777777;
                    margin-bottom: 25px;
                }
                .qr-img {
                    width: 220px;
                    height: 220px;
                    margin-bottom: 25px;
                }
                .footer {
                    font-size: 12px;
                    color: #888888;
                }
            </style>
        </head>
        <body onload="window.print(); window.close();">
            <div class="container">
                <div class="title">KOPI NUSANTARA</div>
                <div class="subtitle">SCAN MEJA ${currentTable} UNTUK MEMESAN</div>
                <img class="qr-img" src="${qrSrc}" />
                <div class="footer">Silakan scan QR menggunakan smartphone Anda.</div>
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
}
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
