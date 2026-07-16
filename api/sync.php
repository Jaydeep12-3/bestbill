<?php
// sync.php - Advanced Database Synchronization Endpoint
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

// Verify authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = get_current_user_id();

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Decode JSON input payload
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid data payload.']);
    exit;
}

$productsQueue = $input['products'] ?? [];
$customersQueue = $input['customers'] ?? [];
$billsQueue = $input['bills'] ?? [];
$transactionsQueue = $input['transactions'] ?? [];

try {
    $pdo->beginTransaction();
    
    // Maps to translate temporary client-side IDs to real server database IDs
    $productIdMap = [];
    $customerIdMap = [];
    $billIdMap = [];
    
    // ==========================================
    // 1. Sync Products
    // ==========================================
    foreach ($productsQueue as $prod) {
        $tempId = $prod['id'];
        $action = $prod['action'] ?? 'create';
        $name = trim($prod['name'] ?? '');
        $price = floatval($prod['price'] ?? 0);
        $unit = trim($prod['unit'] ?? 'piece');
        $category = trim($prod['category'] ?? '');
        $stock = intval($prod['stock'] ?? 0);
        
        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO products (user_id, name, price, unit, category, stock) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $price, $unit, empty($category) ? null : $category, $stock]);
            $realId = $pdo->lastInsertId();
            $productIdMap[$tempId] = $realId;
        } 
        elseif ($action === 'update') {
            $prodId = is_numeric($tempId) ? intval($tempId) : ($productIdMap[$tempId] ?? null);
            if ($prodId) {
                $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, unit = ?, category = ?, stock = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$name, $price, $unit, empty($category) ? null : $category, $stock, $prodId, $user_id]);
            }
        } 
        elseif ($action === 'delete') {
            $prodId = is_numeric($tempId) ? intval($tempId) : ($productIdMap[$tempId] ?? null);
            if ($prodId) {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
                $stmt->execute([$prodId, $user_id]);
            }
        }
    }
    
    // ==========================================
    // 2. Sync Customers
    // ==========================================
    foreach ($customersQueue as $cust) {
        $tempId = $cust['id'];
        $action = $cust['action'] ?? 'create_customer';
        $name = trim($cust['name'] ?? '');
        $phone = trim($cust['phone'] ?? '');
        
        if ($action === 'create_customer') {
            $stmt = $pdo->prepare("INSERT INTO customers (user_id, name, phone) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $name, empty($phone) ? null : $phone]);
            $realId = $pdo->lastInsertId();
            $customerIdMap[$tempId] = $realId;
        }
    }
    
    // ==========================================
    // 3. Sync Bills
    // ==========================================
    foreach ($billsQueue as $bill) {
        $billNo = trim($bill['bill_number']);
        $rawCustId = $bill['customer_id'];
        $payType = $bill['payment_type'] ?? 'cash';
        $totalAmt = floatval($bill['total_amount']);
        $items = $bill['items'] ?? [];
        
        // Resolve customer ID if it was created offline in the same session
        $realCustId = null;
        if (!empty($rawCustId)) {
            $realCustId = is_numeric($rawCustId) ? intval($rawCustId) : ($customerIdMap[$rawCustId] ?? null);
        }
        
        // Verify duplicate bill number
        $chk = $pdo->prepare("SELECT id FROM bills WHERE bill_number = ?");
        $chk->execute([$billNo]);
        $existingBill = $chk->fetch();
        
        if ($existingBill) {
            $billIdMap[$billNo] = $existingBill['id'];
            continue; // Skip insertion to prevent duplicates
        }
        
        // Insert Bill
        $stmt = $pdo->prepare("INSERT INTO bills (user_id, customer_id, bill_number, total_amount, payment_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $realCustId, $billNo, $totalAmt, $payType]);
        $realBillId = $pdo->lastInsertId();
        $billIdMap[$billNo] = $realBillId;
        
        // Insert items & deduct inventory stock
        $item_stmt = $pdo->prepare("INSERT INTO bill_items (bill_id, product_id, product_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?)");
        $stock_stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND user_id = ?");
        
        foreach ($items as $item) {
            $rawProdId = $item['product_id'];
            $prodName = trim($item['product_name']);
            $qty = floatval($item['quantity']);
            $price = floatval($item['price']);
            $total = floatval($item['total'] ?? ($qty * $price));
            
            // Resolve product ID mapping
            $realProdId = null;
            if (!empty($rawProdId)) {
                $realProdId = is_numeric($rawProdId) ? intval($rawProdId) : ($productIdMap[$rawProdId] ?? null);
            }
            
            // Log bill item
            $item_stmt->execute([$realBillId, $realProdId, $prodName, $qty, $price, $total]);
            
            // Update stock
            if ($realProdId) {
                $stock_stmt->execute([$qty, $realProdId, $user_id]);
            }
        }
    }
    
    // ==========================================
    // 4. Sync Transactions (Khata logs)
    // ==========================================
    foreach ($transactionsQueue as $tx) {
        $rawCustId = $tx['customer_id'];
        $type = $tx['type'] ?? 'credit';
        $amount = floatval($tx['amount']);
        $desc = trim($tx['description'] ?? '');
        $created_at = $tx['created_at'] ?? null;
        
        // Resolve customer ID
        $realCustId = is_numeric($rawCustId) ? intval($rawCustId) : ($customerIdMap[$rawCustId] ?? null);
        
        if (!$realCustId) {
            continue; // Skip if customer resolved to nothing
        }
        
        // Parse if linked to bill (for offline credit bills)
        $realBillId = null;
        // Search description or meta for bill number references, e.g. "Debit for Invoice #BILL-XXXX"
        if (preg_match('/Invoice #(BILL-\S+)/', $desc, $matches)) {
            $billNo = $matches[1];
            $realBillId = $billIdMap[$billNo] ?? null;
            if (!$realBillId) {
                // If not in map, look up in DB
                $chkBill = $pdo->prepare("SELECT id FROM bills WHERE bill_number = ? AND user_id = ?");
                $chkBill->execute([$billNo, $user_id]);
                $bRec = $chkBill->fetch();
                if ($bRec) {
                    $realBillId = $bRec['id'];
                }
            }
        }
        
        // Log transaction
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, customer_id, bill_id, type, amount, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        // Format timestamp safely or fallback
        $dateParam = $created_at ? date('Y-m-d H:i:s', strtotime($created_at)) : date('Y-m-d H:i:s');
        $stmt->execute([$user_id, $realCustId, $realBillId, $type, $amount, $desc, $dateParam]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Data synced successfully.']);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Synchronization pipeline failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Sync pipeline aborted. Database error: ' . $e->getMessage()]);
}
exit;
?>
