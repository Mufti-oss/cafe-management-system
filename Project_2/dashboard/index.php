<?php
/**
 * Dashboard
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

$pageTitle = 'Dashboard';

// ---- Stats ----
// Total transactions today
$stmt = db()->prepare("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'dibatalkan'");
$stmt->execute();
$todayOrders = $stmt->fetch()['total'];

// Revenue today
$stmt = db()->prepare("SELECT COALESCE(SUM(total), 0) as revenue FROM orders WHERE DATE(created_at) = CURDATE() AND status NOT IN ('dibatalkan', 'menunggu_pembayaran')");
$stmt->execute();
$todayRevenue = $stmt->fetch()['revenue'];

// Total products
$stmt = db()->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$totalProducts = $stmt->fetch()['total'];

// Active orders
$stmt = db()->prepare("SELECT COUNT(*) as total FROM orders WHERE status NOT IN ('selesai', 'dibatalkan')");
$stmt->execute();
$activeOrders = $stmt->fetch()['total'];

// ---- Chart: Last 7 days revenue ----
$chartLabels = [];
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('d M', strtotime($date));
    $stmt = db()->prepare("SELECT COALESCE(SUM(total), 0) as rev FROM orders WHERE DATE(created_at) = ? AND status NOT IN ('dibatalkan', 'menunggu_pembayaran')");
    $stmt->execute([$date]);
    $chartData[] = (float)$stmt->fetch()['rev'];
}

// ---- Recent Orders ----
$stmt = db()->prepare("SELECT o.*, u.full_name as cashier FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 8");
$stmt->execute();
$recentOrders = $stmt->fetchAll();

// ---- Top Products ----
$stmt = db()->prepare("
    SELECT p.name, p.price, SUM(od.quantity) as total_sold, SUM(od.subtotal) as total_revenue 
    FROM order_details od 
    JOIN products p ON od.product_id = p.id 
    JOIN orders o ON od.order_id = o.id 
    WHERE o.status != 'dibatalkan'
    GROUP BY od.product_id 
    ORDER BY total_sold DESC 
    LIMIT 5
");
$stmt->execute();
$topProducts = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/header.php';
include dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="main-content">
    <div class="content-header">
        <div>
            <h1 class="page-title"><i class="fas fa-chart-pie me-2"></i>Dashboard</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <span class="text-muted" style="font-size:0.82rem;">
                <i class="fas fa-calendar-day me-1"></i><?= date('l, d M Y') ?>
            </span>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card fade-in-up delay-1">
                <div class="stat-card-icon red"><i class="fas fa-receipt"></i></div>
                <div class="stat-card-value"><?= $todayOrders ?></div>
                <div class="stat-card-label">Transaksi Hari Ini</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card fade-in-up delay-2">
                <div class="stat-card-icon green"><i class="fas fa-money-bill-trend-up"></i></div>
                <div class="stat-card-value"><?= format_rupiah($todayRevenue) ?></div>
                <div class="stat-card-label">Pendapatan Hari Ini</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card fade-in-up delay-3">
                <div class="stat-card-icon blue"><i class="fas fa-box"></i></div>
                <div class="stat-card-value"><?= $totalProducts ?></div>
                <div class="stat-card-label">Total Produk</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card fade-in-up delay-4">
                <div class="stat-card-icon gold"><i class="fas fa-fire"></i></div>
                <div class="stat-card-value"><?= $activeOrders ?></div>
                <div class="stat-card-label">Pesanan Aktif</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Sales Chart -->
        <div class="col-lg-8">
            <div class="card-glass">
                <div class="card-body">
                    <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin-bottom:20px;">
                        <i class="fas fa-chart-line me-2" style="color:var(--accent)"></i>Penjualan 7 Hari Terakhir
                    </h6>
                    <div class="chart-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="col-lg-4">
            <div class="card-glass">
                <div class="card-body">
                    <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin-bottom:20px;">
                        <i class="fas fa-trophy me-2" style="color:var(--gold)"></i>Produk Terlaris
                    </h6>
                    <?php if (empty($topProducts)): ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-simple d-block"></i>
                            <p>Belum ada data penjualan</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($topProducts as $i => $tp): ?>
                        <div class="d-flex align-items-center gap-3 py-2 <?= $i < count($topProducts)-1 ? 'border-bottom' : '' ?>" style="border-color:var(--border-color)!important;">
                            <div style="width:28px;height:28px;border-radius:8px;background:<?= $i === 0 ? 'var(--accent-glow)' : 'var(--bg-input)' ?>;display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;color:<?= $i === 0 ? 'var(--accent)' : 'var(--text-muted)' ?>;">
                                <?= $i + 1 ?>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:600;font-size:0.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= sanitize($tp['name']) ?></div>
                                <div style="font-size:0.72rem;color:var(--text-muted);"><?= $tp['total_sold'] ?> terjual</div>
                            </div>
                            <div style="font-weight:700;font-size:0.82rem;color:var(--accent);"><?= format_rupiah($tp['total_revenue']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="card-glass">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 style="font-family:'Poppins',sans-serif;font-weight:700;margin:0;">
                            <i class="fas fa-clock-rotate-left me-2" style="color:var(--info)"></i>Pesanan Terbaru
                        </h6>
                        <a href="<?= BASE_URL ?>/orders/" class="btn btn-sm btn-glass">Lihat Semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No. Order</th>
                                    <th>Pelanggan</th>
                                    <th>Tipe</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentOrders)): ?>
                                <tr><td colspan="6" class="text-center py-4" style="color:var(--text-muted);">Belum ada pesanan</td></tr>
                                <?php else: ?>
                                <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><a href="<?= BASE_URL ?>/orders/detail.php?id=<?= $order['id'] ?>" style="font-weight:600;"><?= sanitize($order['order_number']) ?></a></td>
                                    <td><?= sanitize($order['customer_name']) ?></td>
                                    <td>
                                        <?php
                                        $typeLabels = ['dine_in' => 'Dine In', 'take_away' => 'Take Away', 'delivery' => 'Delivery'];
                                        echo $typeLabels[$order['order_type']] ?? $order['order_type'];
                                        ?>
                                    </td>
                                    <td style="font-weight:600;"><?= format_rupiah($order['total']) ?></td>
                                    <td><?= get_status_badge($order['status']) ?></td>
                                    <td style="color:var(--text-muted);font-size:0.8rem;"><?= format_date($order['created_at'], 'H:i') ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart');
    if (ctx) {
        const gridColor = 'rgba(139, 94, 60, 0.08)';
        const textColor = '#777777';
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'Pendapatan',
                    data: <?= json_encode($chartData) ?>,
                    borderColor: '#8B5E3C',
                    backgroundColor: 'rgba(139, 94, 60, 0.08)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointBackgroundColor: '#8B5E3C',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#ffffff',
                        titleColor: '#2C2C2C',
                        bodyColor: '#777777',
                        borderColor: '#DDB892',
                        borderWidth: 1,
                        cornerRadius: 8,
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                return 'Rp ' + Number(context.parsed.y).toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textColor, font: { family: 'Poppins', size: 11 } }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            color: textColor,
                            font: { family: 'Poppins', size: 11 },
                            callback: function(value) {
                                return 'Rp ' + (value/1000) + 'K';
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
