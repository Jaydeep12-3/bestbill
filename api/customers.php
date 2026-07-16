<?php
// customers.php - REST API for Khata (Udhar) customer ledgers and transactions
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

// Verify authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = get_current_user_id();

// Handle GET requests (Read Customers or Customer Ledger Details)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $customer_id = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : 0;
    
    try {
        // If a customer_id is provided, return their ledger details
        if ($customer_id > 0) {
            // Verify ownership of customer
            $chk = $pdo->prepare("SELECT name, phone FROM customers WHERE id = ? AND user_id = ?");
            $chk->execute([$customer_id, $user_id]);
            $customer = $chk->fetch();
            
            if (!$customer) {
                echo json_encode(['success' => false, 'message' => 'Customer not found.']);
                exit;
            }
            
            // Fetch all transactions
            $stmt = $pdo->prepare("SELECT * FROM transactions WHERE customer_id = ? AND user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$customer_id, $user_id]);
            $ledger = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'customer' => $customer,
                'ledger' => $ledger
            ]);
            exit;
        }
        
        // Otherwise, fetch all customers with their computed balances
        // Total credit - Total payment = Balance
        $query = "
            SELECT 
                c.id, 
                c.name, 
                c.phone,
                COALESCE(SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END), 0) AS total_credit,
                COALESCE(SUM(CASE WHEN t.type = 'payment' THEN t.amount ELSE 0 END), 0) AS total_payment,
                (COALESCE(SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END), 0) - 
                 COALESCE(SUM(CASE WHEN t.type = 'payment' THEN t.amount ELSE 0 END), 0)) AS balance
            FROM customers c
            LEFT JOIN transactions t ON c.id = t.customer_id
            WHERE c.user_id = ?
            GROUP BY c.id
            ORDER BY c.name ASC
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id]);
        $customers = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'customers' => $customers]);
    } catch (PDOException $e) {
        error_log("Khata fetch error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error fetching ledger data.']);
    }
    exit;
}

// Handle POST requests (Create Customer, Add Transaction)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $action = $input['action'] ?? '';
    
    // ACTION: CREATE CUSTOMER
    if ($action === 'create_customer') {
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Customer name is required.']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO customers (user_id, name, phone) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $name, empty($phone) ? null : $phone]);
            $new_id = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'message' => 'Customer created successfully!',
                'customer' => [
                    'id' => $new_id,
                    'user_id' => $user_id,
                    'name' => $name,
                    'phone' => $phone,
                    'balance' => 0
                ]
            ]);
        } catch (PDOException $e) {
            error_log("Create customer error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to create customer.']);
        }
        exit;
    }
    
    // ACTION: ADD TRANSACTION (Credit or Payment)
    if ($action === 'add_transaction') {
        $customer_id = intval($input['customer_id'] ?? 0);
        $type = $input['type'] ?? ''; // 'credit' or 'payment'
        $amount = floatval($input['amount'] ?? 0);
        $description = trim($input['description'] ?? '');
        
        if ($customer_id <= 0 || !in_array($type, ['credit', 'payment']) || $amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid transaction details.']);
            exit;
        }
        
        try {
            // Verify ownership of customer
            $chk = $pdo->prepare("SELECT id FROM customers WHERE id = ? AND user_id = ?");
            $chk->execute([$customer_id, $user_id]);
            if (!$chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Customer not found.']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, customer_id, type, amount, description) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $customer_id, $type, $amount, empty($description) ? null : $description]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Transaction logged successfully!'
            ]);
        } catch (PDOException $e) {
            error_log("Add transaction error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to log transaction.']);
        }
        exit;
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
exit;
?>
