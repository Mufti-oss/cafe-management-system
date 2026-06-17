<?php
/**
 * Kitchen Display System (KDS)
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Kitchen Display';

// Handle incoming active orders
$sql = "SELECT o.*, t.table_number as db_table_number 
        FROM orders o 
        LEFT JOIN tables t ON o.table_id = t.id 
        WHERE o.status NOT IN ('selesai', 'dibatalkan') 
        ORDER BY o.created_at ASC";
$orders = db()->query($sql)->fetchAll();

// Fetch items for each active order
$ordersWithItems = [];
foreach ($orders as $order) {
    $stmtItems = db()->prepare("SELECT * FROM order_details WHERE order_id = ?");
    $stmtItems->execute([$order['id']]);
    $order['items'] = $stmtItems->fetchAll();
    
    $ordersWithItems[] = $order;
}

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-fire-burner me-2"></i>Kitchen Display (KDS)</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/">Dashboard</a></li>
                    <li class="breadcrumb-item active">Kitchen Display</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.location.reload()" class="btn btn-glass">
                <i class="fas fa-arrows-rotate me-2"></i>Refresh Data
            </button>
        </div>
    </div>

    <!-- Active Filter Buttons -->
    <div class="d-flex gap-2 mb-4 flex-wrap">
        <button type="button" class="btn btn-sm btn-accent filter-kds-btn" data-filter="all">
            Semua Pesanan Aktif (<span id="count-all">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-glass filter-kds-btn" data-filter="menunggu_pembayaran">
            Menunggu Pembayaran (<span id="count-pending">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-glass filter-kds-btn" data-filter="dibayar_proses">
            Persiapan/Dapur (<span id="count-prep">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-glass filter-kds-btn" data-filter="siap_diambil">
            Siap Disajikan (<span id="count-ready">0</span>)
        </button>
    </div>

    <!-- Kitchen Orders Grid -->
    <div class="row g-3" id="kitchenGrid">
        <?php if (empty($ordersWithItems)): ?>
            <div class="col-12">
                <div class="card-glass py-5 text-center">
                    <div class="empty-state">
                        <i class="fas fa-circle-check d-block mb-3 text-success" style="font-size:3rem;"></i>
                        <h5>Semua Pesanan Selesai!</h5>
                        <p class="text-muted">Tidak ada pesanan baru yang aktif saat ini.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($ordersWithItems as $order): 
                $tableText = $order['table_number'] ? $order['table_number'] : ($order['db_table_number'] ? $order['db_table_number'] : '-');
                $orderAgeMinutes = round((time() - strtotime($order['created_at'])) / 60);
                
                // Classify group filter
                $filterGroup = $order['status'];
                if (in_array($order['status'], ['dibayar', 'sedang_diproses', 'sedang_dibuat'])) {
                    $filterGroup = 'dibayar_proses';
                }
            ?>
                <div class="col-md-6 col-xl-4 kitchen-card-item" data-filter-group="<?= $filterGroup ?>" id="order-card-<?= $order['id'] ?>">
                    <div class="card-glass h-100" style="border-top: 4px solid var(--primary-brown);">
                        <div class="card-body d-flex flex-column justify-content-between p-3" style="min-height: 280px;">
                            <div>
                                <!-- Card Header -->
                                <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?= sanitize($order['customer_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= sanitize($order['order_number']) ?></div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge <?= $order['order_type'] === 'dine_in' ? 'bg-primary' : 'bg-secondary' ?> mb-1">
                                            <?= $order['order_type'] === 'dine_in' ? '🍽️ Dine In' : '🛍️ Take Away' ?>
                                        </span>
                                        <?php if ($order['order_type'] === 'dine_in'): ?>
                                            <span class="badge bg-dark d-block">Meja <?= sanitize($tableText) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Order Time & Age -->
                                <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.75rem;">
                                    <span class="text-muted"><i class="far fa-clock me-1"></i><?= date('H:i', strtotime($order['created_at'])) ?></span>
                                    <span class="fw-bold <?= $orderAgeMinutes > 15 ? 'text-danger' : 'text-success' ?>">
                                        <i class="fas fa-hourglass-half me-1"></i><?= $orderAgeMinutes ?> mnt lalu
                                    </span>
                                </div>

                                <!-- Items List -->
                                <div class="mb-3" style="max-height: 180px; overflow-y: auto;">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tbody>
                                            <?php foreach ($order['items'] as $item): ?>
                                                <tr>
                                                    <td class="fw-bold text-dark" style="width: 28px; font-size: 0.85rem;"><?= $item['quantity'] ?>x</td>
                                                    <td style="font-size: 0.85rem;"><?= sanitize($item['product_name']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                    
                                    <!-- Notes -->
                                    <?php if (!empty($order['notes'])): ?>
                                        <div class="mt-2 p-2 rounded-2 bg-light border-start border-warning border-3" style="font-size: 0.75rem; font-style: italic; color:#6F4E37;">
                                            <strong>Catatan:</strong> "<?= sanitize($order['notes']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Footer / Action Area -->
                            <div class="border-top pt-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted" style="font-size: 0.78rem;">Status:</span>
                                    <div id="status-badge-container-<?= $order['id'] ?>">
                                        <?= get_status_badge($order['status']) ?>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-1" id="action-buttons-<?= $order['id'] ?>">
                                    <?php if ($order['status'] === 'menunggu_pembayaran'): ?>
                                        <button onclick="updateStatus(<?= $order['id'] ?>, 'dibayar')" class="btn btn-sm btn-gold w-100">
                                            <i class="fas fa-wallet me-1"></i>Bayar di Kasir
                                        </button>
                                    <?php elseif ($order['status'] === 'dibayar'): ?>
                                        <button onclick="updateStatus(<?= $order['id'] ?>, 'sedang_diproses')" class="btn btn-sm btn-accent w-100">
                                            <i class="fas fa-spinner me-1"></i>Mulai Proses
                                        </button>
                                    <?php elseif ($order['status'] === 'sedang_diproses'): ?>
                                        <button onclick="updateStatus(<?= $order['id'] ?>, 'sedang_dibuat')" class="btn btn-sm btn-accent w-100">
                                            <i class="fas fa-fire-burner me-1"></i>Mulai Meracik
                                        </button>
                                    <?php elseif ($order['status'] === 'sedang_dibuat'): ?>
                                        <button onclick="updateStatus(<?= $order['id'] ?>, 'siap_diambil')" class="btn btn-sm btn-success w-100">
                                            <i class="fas fa-bell me-1"></i>Siap Sajikan
                                        </button>
                                    <?php elseif ($order['status'] === 'siap_diambil'): ?>
                                        <button onclick="updateStatus(<?= $order['id'] ?>, 'selesai')" class="btn btn-sm btn-dark w-100">
                                            <i class="fas fa-circle-check me-1"></i>Selesaikan
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-danger" onclick="cancelOrder(<?= $order['id'] ?>)" title="Batalkan Pesanan">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
const csrfToken = '<?= csrf_token() ?>';

// AJAX update status function
function updateStatus(orderId, status) {
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('status', status);
    formData.append('csrf_token', csrfToken);

    fetch('<?= BASE_URL ?>/orders/update_status.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Pesanan berhasil diperbarui!', 'success');
            
            if (status === 'selesai' || status === 'dibatalkan') {
                // Remove card from grid
                const card = document.getElementById('order-card-' + orderId);
                if (card) {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8)';
                    card.style.transition = 'all 0.3s ease';
                    setTimeout(() => {
                        card.remove();
                        updateFiltersCount();
                        checkEmptyKds();
                    }, 300);
                }
            } else {
                // Update actions and badge dynamically by reloading the KDS page or changing HTML
                // For KDS kitchen experience, simple reload or custom state transition
                window.location.reload();
            }
        } else {
            showToast(data.message || 'Gagal memperbarui status.', 'danger');
        }
    })
    .catch(err => {
        console.error(err);
        showToast('Kesalahan jaringan saat memperbarui status.', 'danger');
    });
}

function cancelOrder(orderId) {
    if (confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')) {
        updateStatus(orderId, 'dibatalkan');
    }
}

function checkEmptyKds() {
    const cards = document.querySelectorAll('.kitchen-card-item');
    if (cards.length === 0) {
        const grid = document.getElementById('kitchenGrid');
        grid.innerHTML = `
            <div class="col-12">
                <div class="card-glass py-5 text-center">
                    <div class="empty-state">
                        <i class="fas fa-circle-check d-block mb-3 text-success" style="font-size:3rem;"></i>
                        <h5>Semua Pesanan Selesai!</h5>
                        <p class="text-muted">Tidak ada pesanan baru yang aktif saat ini.</p>
                    </div>
                </div>
            </div>`;
    }
}

// Counting logic for filtering
function updateFiltersCount() {
    const cards = document.querySelectorAll('.kitchen-card-item');
    let countAll = 0;
    let countPending = 0;
    let countPrep = 0;
    let countReady = 0;

    cards.forEach(card => {
        countAll++;
        const filterGroup = card.dataset.filterGroup;
        if (filterGroup === 'menunggu_pembayaran') countPending++;
        if (filterGroup === 'dibayar_proses') countPrep++;
        if (filterGroup === 'siap_diambil') countReady++;
    });

    document.getElementById('count-all').textContent = countAll;
    document.getElementById('count-pending').textContent = countPending;
    document.getElementById('count-prep').textContent = countPrep;
    document.getElementById('count-ready').textContent = countReady;
}

// Initial count of filter tabs
document.addEventListener('DOMContentLoaded', function() {
    updateFiltersCount();

    // Filter triggers
    document.querySelectorAll('.filter-kds-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-kds-btn').forEach(b => {
                b.classList.remove('btn-accent');
                b.classList.add('btn-glass');
            });
            this.classList.add('btn-accent');
            this.classList.remove('btn-glass');

            const filter = this.dataset.filter;
            document.querySelectorAll('.kitchen-card-item').forEach(card => {
                if (filter === 'all' || card.dataset.filterGroup === filter) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // Auto reload KDS page every 30 seconds for incoming orders
    setInterval(() => {
        window.location.reload();
    }, 30000);
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
