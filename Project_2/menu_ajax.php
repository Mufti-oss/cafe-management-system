<?php
/**
 * Customer Order AJAX Handler
 * Cafe POS System (Public Access)
 */

require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'checkout') {
    $customerName = sanitize($_POST['customer_name'] ?? 'Guest');
    $orderType = sanitize($_POST['order_type'] ?? 'dine_in');
    $tableNumber = sanitize($_POST['table_number'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $itemsJson = $_POST['cart_items'] ?? '[]';
    
    $items = json_decode($itemsJson, true);
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Keranjang belanja kosong.']);
        exit;
    }
    
    if (empty($customerName)) {
        echo json_encode(['success' => false, 'message' => 'Nama pelanggan wajib diisi.']);
        exit;
    }

    if ($orderType === 'dine_in' && empty($tableNumber)) {
        echo json_encode(['success' => false, 'message' => 'Nomor meja wajib diisi untuk makan di tempat.']);
        exit;
    }

    // Calculate subtotal
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += (float)$item['price'] * (int)$item['quantity'];
    }

    $taxPercent = (float)get_setting('tax_percent', '10');
    $servicePercent = (float)get_setting('service_charge_percent', '5');
    
    $tax = $subtotal * ($taxPercent / 100);
    $serviceCharge = $subtotal * ($servicePercent / 100);
    $total = $subtotal + $tax + $serviceCharge;
    
    $orderNumber = generate_order_number();
    
    try {
        db()->beginTransaction();
        
        // Resolve table_id from table_number if dine_in
        $tableId = null;
        if ($orderType === 'dine_in') {
            $stmt = db()->prepare("SELECT id FROM tables WHERE table_number = ? LIMIT 1");
            $stmt->execute([$tableNumber]);
            $tableRow = $stmt->fetch();
            if ($tableRow) {
                $tableId = $tableRow['id'];
            }
        }
        
        // Insert order
        // user_id = 1 (Default Administrator / System Cashier)
        $stmt = db()->prepare("INSERT INTO orders (order_number, order_code, user_id, table_id, table_number, customer_name, order_type, subtotal, tax, service_charge, discount, total, notes, status) 
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'menunggu_pembayaran')");
        $stmt->execute([
            $orderNumber,
            $orderNumber,
            1, // Default user_id
            $tableId,
            $tableNumber ? $tableNumber : null,
            $customerName,
            $orderType,
            $subtotal,
            $tax,
            $serviceCharge,
            0, // discount
            $total,
            $notes
        ]);
        
        $orderId = db()->lastInsertId();
        
        // Insert items and decrease stock
        $stmtDetail = db()->prepare("INSERT INTO order_details (order_id, product_id, product_name, price, quantity, subtotal) 
                                     VALUES (?,?,?,?,?,?)");
        $stmtStock = db()->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
        
        foreach ($items as $item) {
            // Validate product details and stock
            $stmtCheck = db()->prepare("SELECT name, price, stock FROM products WHERE id = ? AND is_active = 1");
            $stmtCheck->execute([$item['id']]);
            $prod = $stmtCheck->fetch();
            
            if (!$prod) {
                throw new Exception("Produk " . $item['name'] . " tidak aktif atau tidak ditemukan.");
            }
            if ($prod['stock'] < $item['quantity']) {
                throw new Exception("Stok produk " . $prod['name'] . " tidak mencukupi. Tersisa: " . $prod['stock']);
            }
            
            $itemSubtotal = (float)$prod['price'] * (int)$item['quantity'];
            
            $stmtDetail->execute([
                $orderId, 
                $item['id'], 
                $prod['name'], 
                $prod['price'], 
                $item['quantity'], 
                $itemSubtotal
            ]);
            
            // Deduct stock
            $stmtStock->execute([$item['quantity'], $item['id'], $item['quantity']]);
        }
        
        // Update table status to occupied (terisi) if dine_in and table exists
        if ($tableId) {
            $stmtTable = db()->prepare("UPDATE tables SET status = 'terisi' WHERE id = ?");
            $stmtTable->execute([$tableId]);
        }
        
        db()->commit();
        echo json_encode(['success' => true, 'order_code' => $orderNumber]);
        
    } catch (Exception $e) {
        db()->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_status') {
    $code = sanitize($_GET['code'] ?? '');
    
    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Parameter order_code tidak valid.']);
        exit;
    }
    
    $stmt = db()->prepare("SELECT o.*, t.table_number as db_table_number 
                           FROM orders o 
                           LEFT JOIN tables t ON o.table_id = t.id 
                           WHERE o.order_number = ? OR o.order_code = ? 
                           LIMIT 1");
    $stmt->execute([$code, $code]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan.']);
        exit;
    }
    
    // Fetch items
    $stmtItems = db()->prepare("SELECT * FROM order_details WHERE order_id = ?");
    $stmtItems->execute([$order['id']]);
    $items = $stmtItems->fetchAll();
    
    // Status mappings
    $statusLabels = [
        'menunggu_pembayaran' => 'Pending',
        'dibayar'             => 'Paid',
        'sedang_diproses'     => 'Processing',
        'sedang_dibuat'       => 'Preparing',
        'siap_diambil'        => 'Ready',
        'selesai'             => 'Completed',
        'dibatalkan'          => 'Cancelled'
    ];
    
    echo json_encode([
        'success' => true,
        'status' => $order['status'],
        'status_label' => $statusLabels[$order['status']] ?? $order['status'],
        'order' => [
            'id' => $order['id'],
            'order_number' => $order['order_number'],
            'customer_name' => $order['customer_name'],
            'order_type' => $order['order_type'] === 'dine_in' ? 'Dine In' : 'Take Away',
            'table_number' => $order['table_number'] ? $order['table_number'] : ($order['db_table_number'] ? $order['db_table_number'] : '-'),
            'subtotal' => (float)$order['subtotal'],
            'tax' => (float)$order['tax'],
            'service_charge' => (float)$order['service_charge'],
            'total' => (float)$order['total'],
            'notes' => $order['notes'],
            'created_at' => date('d M Y H:i', strtotime($order['created_at']))
        ],
        'items' => array_map(function($i) {
            return [
                'name' => $i['product_name'],
                'price' => (float)$i['price'],
                'quantity' => (int)$i['quantity'],
                'subtotal' => (float)$i['subtotal']
            ];
        }, $items)
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal atau method tidak diperbolehkan.']);
exit;
