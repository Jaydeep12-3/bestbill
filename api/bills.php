<?php
// bills.php - REST API for billing operations (logging bills, updating inventory, logging Khata)
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

// Verify authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = get_current_user_id();

// Handle POST request (Log new invoice)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $customer_id = !empty($input['customer_id']) ? intval($input['customer_id']) : null;
    $payment_type = $input['payment_type'] ?? 'cash';
    $total_amount = floatval($input['total_amount'] ?? 0);
    $items = $input['items'] ?? [];
    $bill_number = trim($input['bill_number'] ?? '');
    
    if ($total_amount <= 0 || empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Cannot create an empty bill.']);
        exit;
    }
    
    if ($payment_type === 'khata' && empty($customer_id)) {
        echo json_encode(['success' => false, 'message' => 'A customer must be selected for Khata billing.']);
        exit;
    }
    
    // Begin DB transaction
    try {
        $pdo->beginTransaction();
        
        // 1. Generate unique bill number if not already present (offline bills will come with a pre-generated bill number)
        if (empty($bill_number)) {
            $bill_number = 'BILL-' . date('YmdHis') . '-' . rand(1000, 9999);
        } else {
            // Verify that this bill number does not already exist
            $chk = $pdo->prepare("SELECT id FROM bills WHERE bill_number = ?");
            $chk->execute([$bill_number]);
            if ($chk->fetch()) {
                // If it already exists, let's assume it was already synced and return success
                $pdo->rollBack();
                echo json_encode(['success' => true, 'message' => 'Bill already processed previously.', 'bill_number' => $bill_number]);
                exit;
            }
        }
        
        // 2. Insert Bill Record
        $stmt = $pdo->prepare("INSERT INTO bills (user_id, customer_id, bill_number, total_amount, payment_type) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $customer_id, $bill_number, $total_amount, $payment_type]);
        $bill_id = $pdo->lastInsertId();
        
        // 3. Insert Bill Items & Adjust Inventory
        $item_stmt = $pdo->prepare("INSERT INTO bill_items (bill_id, product_id, product_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?)");
        $stock_stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND user_id = ?");
        
        foreach ($items as $item) {
            $product_id = !empty($item['product_id']) && is_numeric($item['product_id']) ? intval($item['product_id']) : null;
            $product_name = trim($item['product_name'] ?? '');
            $qty = floatval($item['quantity'] ?? 0);
            $price = floatval($item['price'] ?? 0);
            $item_total = floatval($item['total'] ?? ($qty * $price));
            
            if (empty($product_name) || $qty <= 0 || $price <= 0) {
                continue;
            }
            
            // Insert item
            $item_stmt->execute([$bill_id, $product_id, $product_name, $qty, $price, $item_total]);
            
            // Deduct stock if linked to a database product
            if ($product_id) {
                $stock_stmt->execute([$qty, $product_id, $user_id]);
            }
        }
        
        // 4. Log transaction if payment_type is 'khata'
        if ($payment_type === 'khata' && $customer_id) {
            $tx_stmt = $pdo->prepare("INSERT INTO transactions (user_id, customer_id, bill_id, type, amount, description) VALUES (?, ?, ?, ?, ?, ?)");
            $desc = "Debit for Invoice #" . $bill_number;
            $tx_stmt->execute([$user_id, $customer_id, $bill_id, 'credit', $total_amount, $desc]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Bill saved successfully!',
            'bill_id' => $bill_id,
            'bill_number' => $bill_number
        ]);
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Billing transaction failed: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error compiling invoice. Details: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
exit;
?>
