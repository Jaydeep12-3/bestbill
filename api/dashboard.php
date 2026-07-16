<?php
// dashboard.php - REST API for aggregated dashboard metrics & sales history charting
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

// Verify authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = get_current_user_id();

try {
    // 1. Fetch Today's General Metrics (Sales, Bill counts)
    $today_stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(total_amount), 0) AS total_sales, 
            COUNT(id) AS total_bills 
        FROM bills 
        WHERE DATE(created_at) = CURDATE() AND user_id = ?
    ");
    $today_stmt->execute([$user_id]);
    $today_metrics = $today_stmt->fetch();
    
    // 2. Fetch Cash vs Khata Splits
    $split_stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN payment_type = 'cash' THEN total_amount ELSE 0 END), 0) AS cash_sales,
            COALESCE(SUM(CASE WHEN payment_type = 'khata' THEN total_amount ELSE 0 END), 0) AS khata_sales
        FROM bills 
        WHERE DATE(created_at) = CURDATE() AND user_id = ?
    ");
    $split_stmt->execute([$user_id]);
    $splits = $split_stmt->fetch();
    
    // 3. Fetch Low Stock Alerts
    $stock_stmt = $pdo->prepare("
        SELECT id, name, stock, unit, category
        FROM products 
        WHERE stock < 5 AND user_id = ?
        ORDER BY stock ASC 
        LIMIT 6
    ");
    $stock_stmt->execute([$user_id]);
    $low_stock = $stock_stmt->fetchAll();
    
    // 4. Fetch 7-Day Trend Charting Data (Inclusive of today)
    $chart_stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) AS sale_date, 
            SUM(total_amount) AS daily_total 
        FROM bills 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND user_id = ?
        GROUP BY DATE(created_at) 
        ORDER BY sale_date ASC
    ");
    $chart_stmt->execute([$user_id]);
    $chart_raw = $chart_stmt->fetchAll();
    
    // Structure 7 days trend timeline (fill empty days with 0.00 sales)
    $chart_data = [];
    $raw_indexed = [];
    foreach ($chart_raw as $row) {
        $raw_indexed[$row['sale_date']] = floatval($row['daily_total']);
    }
    
    for ($i = 6; $i >= 0; $i--) {
        $date_str = date('Y-m-d', strtotime("-$i days"));
        $display_label = date('M d', strtotime("-$i days"));
        $chart_data[] = [
            'date' => $date_str,
            'label' => $display_label,
            'total' => $raw_indexed[$date_str] ?? 0.00
        ];
    }
    
    // 5. Total outstanding Udhar (all time)
    $udhar_stmt = $pdo->prepare("
        SELECT 
            (COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE 0 END), 0) - 
             COALESCE(SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END), 0)) AS balance
        FROM transactions 
        WHERE user_id = ?
    ");
    $udhar_stmt->execute([$user_id]);
    $udhar_balance = $udhar_stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'metrics' => [
            'total_sales' => floatval($today_metrics['total_sales']),
            'total_bills' => intval($today_metrics['total_bills']),
            'cash_sales' => floatval($splits['cash_sales']),
            'khata_sales' => floatval($splits['khata_sales']),
            'total_outstanding' => floatval($udhar_balance['balance'] ?? 0)
        ],
        'low_stock' => $low_stock,
        'chart_data' => $chart_data
    ]);
    
} catch (PDOException $e) {
    error_log("Dashboard query failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to gather dashboard indicators.']);
}
exit;
?>
