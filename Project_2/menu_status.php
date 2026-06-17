<?php
/**
 * Customer Order Tracking Page
 * Cafe POS System (Public Access)
 */

require_once __DIR__ . '/config/config.php';

$code = sanitize($_GET['code'] ?? '');

if (empty($code)) {
    die("Error: Kode pesanan tidak valid.");
}

$cafeName = get_setting('cafe_name', 'Kopi Nusantara Cafe');
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pesanan #<?= sanitize($code) ?> — <?= sanitize($cafeName) ?></title>
    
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
            
            --success: #10B981;
            --info: #3B82F6;
            --warning: #F59E0B;
            --danger: #EF4444;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-body);
            color: var(--text-color);
            padding-bottom: 40px;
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

        .status-container {
            padding: 24px 20px;
        }

        /* Order Main Info Card */
        .info-card {
            background: var(--white);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            padding: 20px;
            box-shadow: 0 4px 18px rgba(139, 94, 60, 0.03);
            margin-bottom: 24px;
            text-align: center;
        }

        .status-big-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 16px;
            transition: var(--transition);
        }

        .status-big-icon.pending { background: #FEF3C7; color: #D97706; }
        .status-big-icon.paid { background: #DBEAFE; color: #2563EB; }
        .status-big-icon.processing { background: #E0F2FE; color: #0284C7; }
        .status-big-icon.preparing { background: #F3E8FF; color: #7C3AED; }
        .status-big-icon.ready { background: #D1FAE5; color: #10B981; }
        .status-big-icon.completed { background: #D1E7DD; color: #0F5132; }
        .status-big-icon.cancelled { background: #FEE2E2; color: #DC2626; }

        .order-title {
            font-size: 0.8rem;
            color: var(--secondary-text);
            text-transform: uppercase;
            letter-spacing: 1.2px;
            margin-bottom: 4px;
        }

        .order-code-text {
            font-weight: 750;
            font-size: 1.25rem;
            color: var(--text-color);
            margin-bottom: 12px;
        }

        .status-badge-text {
            font-size: 0.88rem;
            font-weight: 700;
            padding: 6px 16px;
            border-radius: 20px;
            display: inline-block;
        }

        /* Timeline Layout (Vertical) */
        .timeline {
            position: relative;
            padding-left: 36px;
            margin-bottom: 32px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 10px;
            bottom: 10px;
            width: 2px;
            background: var(--border-color);
            z-index: 1;
        }

        .timeline-step {
            position: relative;
            margin-bottom: 24px;
            opacity: 0.45;
            transition: var(--transition);
        }

        .timeline-step:last-child {
            margin-bottom: 0;
        }

        .timeline-step::before {
            content: '';
            position: absolute;
            left: -36px;
            top: 2px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--white);
            border: 2px solid var(--border-color);
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            font-size: 0.72rem;
            color: var(--secondary-text);
            transition: var(--transition);
        }

        /* Active & Completed States for timeline */
        .timeline-step.completed {
            opacity: 0.9;
        }
        .timeline-step.completed::before {
            background: var(--primary-brown);
            border-color: var(--primary-brown);
            color: var(--white);
            content: "\f00c"; /* check icon */
        }

        .timeline-step.active {
            opacity: 1;
            font-weight: 700;
        }
        .timeline-step.active::before {
            background: var(--white);
            border-color: var(--primary-brown);
            color: var(--primary-brown);
            content: "\f110"; /* spinner icon */
            animation: fa-spin 2s linear infinite;
        }

        .timeline-title {
            font-size: 0.88rem;
            color: var(--text-color);
            margin-bottom: 2px;
        }

        .timeline-desc {
            font-size: 0.75rem;
            color: var(--secondary-text);
        }

        /* Order Details Card */
        .details-card {
            background: var(--white);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            padding: 20px;
            box-shadow: 0 4px 18px rgba(139, 94, 60, 0.03);
        }

        .details-card h6 {
            font-weight: 750;
            color: var(--dark-brown);
            margin-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.82rem;
            margin-bottom: 8px;
            color: var(--secondary-text);
        }
        .meta-row span:last-child {
            font-weight: 600;
            color: var(--text-color);
        }

        .items-list {
            margin: 16px 0;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 8px;
        }

        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.82rem;
            padding: 8px 0;
            border-bottom: 1px dashed var(--border-color);
        }

        .item-row:last-child {
            border-bottom: none;
        }

        .item-row-left {
            flex: 1;
            min-width: 0;
        }

        .item-name {
            font-weight: 600;
            color: var(--text-color);
        }

        .item-meta {
            font-size: 0.72rem;
            color: var(--secondary-text);
        }

        .item-subtotal {
            font-weight: 600;
            color: var(--text-color);
        }

        .summary-block {
            padding-top: 8px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.82rem;
            margin-bottom: 6px;
            color: var(--secondary-text);
        }

        .summary-row.total {
            font-weight: 750;
            font-size: 1.05rem;
            color: var(--primary-brown);
            border-top: 1px dashed var(--border-color);
            padding-top: 8px;
            margin-top: 6px;
            margin-bottom: 0;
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
    <a href="<?= BASE_URL ?>/menu.php" class="btn btn-sm btn-glass"><i class="fas fa-plus me-1"></i>Pesan Lagi</a>
</div>

<div class="status-container">
    <!-- Status Card -->
    <div class="info-card">
        <div class="status-big-icon pending" id="bigIcon">
            <i class="fas fa-spinner fa-spin"></i>
        </div>
        <div class="order-title">Kode Pesanan</div>
        <div class="order-code-text" id="orderCode">#<?= sanitize($code) ?></div>
        <div class="status-badge-text badge-pending" id="statusBadge">Memuat...</div>
    </div>

    <!-- Timeline Progress -->
    <div class="timeline" id="timelineSection">
        <div class="timeline-step" id="stepPending">
            <div class="timeline-title">Pesanan Diterima</div>
            <div class="timeline-desc">Pesanan Anda telah dikirim dan menunggu konfirmasi pembayaran di kasir.</div>
        </div>
        <div class="timeline-step" id="stepPaid">
            <div class="timeline-title">Sudah Dibayar</div>
            <div class="timeline-desc">Pembayaran dikonfirmasi. Pesanan diteruskan ke dapur.</div>
        </div>
        <div class="timeline-step" id="stepProcessing">
            <div class="timeline-title">Dikonfirmasi Dapur</div>
            <div class="timeline-desc">Pesanan telah diterima oleh juru masak/barista.</div>
        </div>
        <div class="timeline-step" id="stepPreparing">
            <div class="timeline-title">Sedang Disiapkan</div>
            <div class="timeline-desc">Makanan atau kopi Anda sedang diracik oleh tim kami.</div>
        </div>
        <div class="timeline-step" id="stepReady">
            <div class="timeline-title">Siap Disajikan / Diambil</div>
            <div class="timeline-desc">Hore! Pesanan Anda telah selesai dibuat dan siap disajikan di meja.</div>
        </div>
        <div class="timeline-step" id="stepCompleted">
            <div class="timeline-title">Selesai</div>
            <div class="timeline-desc">Terima kasih telah berkunjung ke Kopi Nusantara! Selamat menikmati.</div>
        </div>
    </div>

    <!-- Details Summary -->
    <div class="details-card">
        <h6>Detail Pesanan</h6>
        
        <div class="meta-row">
            <span>Pelanggan</span>
            <span id="metaCustomer">-</span>
        </div>
        <div class="meta-row">
            <span>Tipe Pesanan</span>
            <span id="metaType">-</span>
        </div>
        <div class="meta-row">
            <span>Nomor Meja</span>
            <span id="metaTable">-</span>
        </div>
        <div class="meta-row">
            <span>Waktu Order</span>
            <span id="metaTime">-</span>
        </div>
        <div class="meta-row" id="metaNotesRow" style="display:none;">
            <span>Catatan</span>
            <span id="metaNotes" style="font-weight:400;color:var(--secondary-text);max-width:70%;text-align:right;">-</span>
        </div>

        <!-- Items ordered list -->
        <div class="items-list" id="itemsList">
            <!-- Dynamic item rows -->
        </div>

        <!-- Billing Summary -->
        <div class="summary-block">
            <div class="summary-row">
                <span>Subtotal</span>
                <span id="sumSubtotal">Rp 0</span>
            </div>
            <div class="summary-row">
                <span>Pajak (<?= $taxPercent ?>%)</span>
                <span id="sumTax">Rp 0</span>
            </div>
            <div class="summary-row">
                <span>Service Charge (<?= $servicePercent ?>%)</span>
                <span id="sumService">Rp 0</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span id="sumTotal">Rp 0</span>
            </div>
        </div>
    </div>
</div>

<script>
const orderCode = '<?= addslashes(sanitize($code)) ?>';
let pollInterval = null;

function formatRupiah(amount) {
    return 'Rp ' + Number(amount).toLocaleString('id-ID');
}

function updateStatusTimeline(status) {
    const steps = ['Pending', 'Paid', 'Processing', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
    
    // Elements mapping
    const elIcon = document.getElementById('bigIcon');
    const elBadge = document.getElementById('statusBadge');
    
    const stepPending = document.getElementById('stepPending');
    const stepPaid = document.getElementById('stepPaid');
    const stepProcessing = document.getElementById('stepProcessing');
    const stepPreparing = document.getElementById('stepPreparing');
    const stepReady = document.getElementById('stepReady');
    const stepCompleted = document.getElementById('stepCompleted');
    
    // Reset classes
    const allSteps = [stepPending, stepPaid, stepProcessing, stepPreparing, stepReady, stepCompleted];
    allSteps.forEach(s => s.className = 'timeline-step');
    
    // Status badges & big icons
    elIcon.className = 'status-big-icon';
    elBadge.className = 'status-badge-text';
    
    if (status === 'menunggu_pembayaran') {
        elIcon.classList.add('pending');
        elIcon.innerHTML = '<i class="fas fa-clock"></i>';
        elBadge.classList.add('badge-pending');
        elBadge.textContent = 'Menunggu Pembayaran';
        
        stepPending.classList.add('active');
    } 
    else if (status === 'dibayar') {
        elIcon.classList.add('paid');
        elIcon.innerHTML = '<i class="fas fa-receipt"></i>';
        elBadge.classList.add('badge-processing');
        elBadge.textContent = 'Sudah Dibayar';
        
        stepPending.classList.add('completed');
        stepPaid.classList.add('active');
    }
    else if (status === 'sedang_diproses') {
        elIcon.classList.add('processing');
        elIcon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        elBadge.classList.add('badge-processing');
        elBadge.textContent = 'Sedang Diproses';
        
        stepPending.classList.add('completed');
        stepPaid.classList.add('completed');
        stepProcessing.classList.add('active');
    }
    else if (status === 'sedang_dibuat') {
        elIcon.classList.add('preparing');
        elIcon.innerHTML = '<i class="fas fa-fire-burner"></i>';
        elBadge.classList.add('badge-processing');
        elBadge.textContent = 'Sedang Dibuat';
        
        stepPending.classList.add('completed');
        stepPaid.classList.add('completed');
        stepProcessing.classList.add('completed');
        stepPreparing.classList.add('active');
    }
    else if (status === 'siap_diambil') {
        elIcon.classList.add('ready');
        elIcon.innerHTML = '<i class="fas fa-bell"></i>';
        elBadge.classList.add('badge-ready');
        elBadge.textContent = 'Siap Diambil';
        
        stepPending.classList.add('completed');
        stepPaid.classList.add('completed');
        stepProcessing.classList.add('completed');
        stepPreparing.classList.add('completed');
        stepReady.classList.add('active');
    }
    else if (status === 'selesai') {
        elIcon.classList.add('completed');
        elIcon.innerHTML = '<i class="fas fa-check-double"></i>';
        elBadge.classList.add('badge-completed');
        elBadge.textContent = 'Selesai';
        
        stepPending.classList.add('completed');
        stepPaid.classList.add('completed');
        stepProcessing.classList.add('completed');
        stepPreparing.classList.add('completed');
        stepReady.classList.add('completed');
        stepCompleted.classList.add('completed');
        
        // Stop polling once order is completely finished
        clearInterval(pollInterval);
    }
    else if (status === 'dibatalkan') {
        elIcon.classList.add('cancelled');
        elIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
        elBadge.classList.add('badge-cancelled');
        elBadge.textContent = 'Dibatalkan';
        
        document.getElementById('timelineSection').style.display = 'none';
        clearInterval(pollInterval);
    }
}

function fetchOrderStatus() {
    fetch('<?= BASE_URL ?>/menu_ajax.php?action=get_status&code=' + encodeURIComponent(orderCode))
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update order meta
                document.getElementById('metaCustomer').textContent = data.order.customer_name;
                document.getElementById('metaType').textContent = data.order.order_type;
                document.getElementById('metaTable').textContent = data.order.table_number;
                document.getElementById('metaTime').textContent = data.order.created_at;
                
                if (data.order.notes) {
                    document.getElementById('metaNotesRow').style.display = 'flex';
                    document.getElementById('metaNotes').textContent = data.order.notes;
                } else {
                    document.getElementById('metaNotesRow').style.display = 'none';
                }

                // Render items
                const listContainer = document.getElementById('itemsList');
                let itemsHtml = '';
                data.items.forEach(item => {
                    itemsHtml += `
                    <div class="item-row">
                        <div class="item-row-left">
                            <div class="item-name">${item.name}</div>
                            <div class="item-meta">${formatRupiah(item.price)} x ${item.quantity}</div>
                        </div>
                        <div class="item-subtotal">${formatRupiah(item.subtotal)}</div>
                    </div>`;
                });
                listContainer.innerHTML = itemsHtml;

                // Update pricing summaries
                document.getElementById('sumSubtotal').textContent = formatRupiah(data.order.subtotal);
                document.getElementById('sumTax').textContent = formatRupiah(data.order.tax);
                document.getElementById('sumService').textContent = formatRupiah(data.order.service_charge);
                document.getElementById('sumTotal').textContent = formatRupiah(data.order.total);

                // Update timeline status
                updateStatusTimeline(data.status);
            } else {
                console.error("Gagal memuat status pesanan:", data.message);
                clearInterval(pollInterval);
                document.getElementById('statusBadge').textContent = 'Error';
            }
        })
        .catch(err => {
            console.error("Network error polling status:", err);
        });
}

// Initial fetch and start polling every 5 seconds
fetchOrderStatus();
pollInterval = setInterval(fetchOrderStatus, 5000);
</script>
</body>
</html>
