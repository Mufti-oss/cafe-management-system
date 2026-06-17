<?php
/**
 * Update Order Status (AJAX)
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/auth/middleware.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$newStatus = sanitize($_POST['status'] ?? '');
$token = $_POST['csrf_token'] ?? '';

if (!verify_csrf($token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$validStatuses = ['menunggu_pembayaran','dibayar','sedang_diproses','sedang_dibuat','siap_diambil','selesai','dibatalkan'];

if (!$orderId || !in_array($newStatus, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    // Get current order
    $stmt = db()->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    // Update status
    $stmt = db()->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $orderId]);
    
    // Free table if completed/cancelled
    if (in_array($newStatus, ['selesai', 'dibatalkan']) && $order['table_id']) {
        $stmt = db()->prepare("UPDATE tables SET status = 'kosong' WHERE id = ?");
        $stmt->execute([$order['table_id']]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Status updated']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
