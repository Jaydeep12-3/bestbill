<?php
// products.php - REST API for Product CRUD operations
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

// Verify authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = get_current_user_id();

// Handle GET requests (Read)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY name ASC");
        $stmt->execute([$user_id]);
        $products = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'products' => $products]);
    } catch (PDOException $e) {
        error_log("Fetch products error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error fetching products.']);
    }
    exit;
}

// Handle POST requests (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $action = $input['action'] ?? '';
    
    // ACTION: CREATE
    if ($action === 'create') {
        $name = trim($input['name'] ?? '');
        $price = floatval($input['price'] ?? 0);
        $unit = trim($input['unit'] ?? 'piece');
        $category = trim($input['category'] ?? '');
        $stock = intval($input['stock'] ?? 0);
        
        if (empty($name) || $price <= 0 || empty($unit)) {
            echo json_encode(['success' => false, 'message' => 'Product Name, Price, and Unit are required.']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO products (user_id, name, price, unit, category, stock) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $price, $unit, empty($category) ? null : $category, $stock]);
            $new_id = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Product created successfully!',
                'product' => [
                    'id' => $new_id,
                    'user_id' => $user_id,
                    'name' => $name,
                    'price' => $price,
                    'unit' => $unit,
                    'category' => $category,
                    'stock' => $stock
                ]
            ]);
        } catch (PDOException $e) {
            error_log("Create product error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to create product.']);
        }
        exit;
    }
    
    // ACTION: UPDATE
    if ($action === 'update') {
        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $price = floatval($input['price'] ?? 0);
        $unit = trim($input['unit'] ?? 'piece');
        $category = trim($input['category'] ?? '');
        $stock = intval($input['stock'] ?? 0);
        
        if ($id <= 0 || empty($name) || $price <= 0 || empty($unit)) {
            echo json_encode(['success' => false, 'message' => 'Invalid data. Name, Price, and Unit are required.']);
            exit;
        }
        
        try {
            // Verify ownership
            $chk = $pdo->prepare("SELECT id FROM products WHERE id = ? AND user_id = ?");
            $chk->execute([$id, $user_id]);
            if (!$chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Product not found or access denied.']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, unit = ?, category = ?, stock = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$name, $price, $unit, empty($category) ? null : $category, $stock, $id, $user_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Product updated successfully!',
                'product' => [
                    'id' => $id,
                    'user_id' => $user_id,
                    'name' => $name,
                    'price' => $price,
                    'unit' => $unit,
                    'category' => $category,
                    'stock' => $stock
                ]
            ]);
        } catch (PDOException $e) {
            error_log("Update product error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to update product.']);
        }
        exit;
    }
    
    // ACTION: DELETE
    if ($action === 'delete') {
        $id = intval($input['id'] ?? 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
            exit;
        }
        
        try {
            // Verify ownership
            $chk = $pdo->prepare("SELECT id FROM products WHERE id = ? AND user_id = ?");
            $chk->execute([$id, $user_id]);
            if (!$chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Product not found or access denied.']);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Product deleted successfully.']);
        } catch (PDOException $e) {
            error_log("Delete product error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Failed to delete product.']);
        }
        exit;
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
exit;
?>
