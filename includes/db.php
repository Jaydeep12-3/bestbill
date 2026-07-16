<?php
// db.php - Database connection and auto-schema initializer

if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1' || strpos($_SERVER['HTTP_HOST'], '192.168.') === 0) {
    // 1. Local WAMP / XAMPP Development credentials
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', 'root');
    define('DB_NAME', 'bestbill');
} else {
    // 2. InfinityFree Live Production credentials (Automatically detected!)
    define('DB_HOST', 'sqlXXX.infinityfree.com'); // <-- CHANGE THIS to your MySQL Hostname (e.g. sql308.infinityfree.com)
    define('DB_USER', 'if0_42422058');           // Your InfinityFree Hosting Username
    define('DB_PASS', '9g8Zn5LCkN7gy4');          // Your InfinityFree Hosting Password
    define('DB_NAME', 'if0_42422058_bestbill');   // <-- CHANGE THIS to your MySQL Database Name
}

try {
    // 1. First attempt: Connect directly to the target database (recommended for live hosts)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // 2. Fallback: If connection fails, check if we are on localhost to create the DB automatically
    if (DB_HOST === 'localhost' || DB_HOST === '127.0.0.1') {
        try {
            $fallback_dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
            $fallback_pdo = new PDO($fallback_dsn, DB_USER, DB_PASS, $options);
            $fallback_pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Re-attempt connecting directly to the database
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $ex) {
            throw new PDOException("Database auto-initialization failed: " . $ex->getMessage(), (int)$ex->getCode());
        }
    } else {
        // On live servers, propagate the connection failure directly
        throw new PDOException("Database connection failed: " . $e->getMessage(), (int)$e->getCode());
    }
}
    
    // 4. Create Tables if they do not exist
    
    // Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `shop_name` VARCHAR(100) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // Products table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `name` VARCHAR(100) NOT NULL,
        `price` DECIMAL(10, 2) NOT NULL,
        `unit` VARCHAR(20) NOT NULL,
        `category` VARCHAR(50) DEFAULT NULL,
        `stock` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Customers table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `customers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `name` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Bills table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `bills` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `customer_id` INT DEFAULT NULL,
        `bill_number` VARCHAR(50) NOT NULL UNIQUE,
        `total_amount` DECIMAL(10, 2) NOT NULL,
        `payment_type` ENUM('cash', 'khata') NOT NULL DEFAULT 'cash',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

    // Bill Items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `bill_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `bill_id` INT NOT NULL,
        `product_id` INT DEFAULT NULL,
        `product_name` VARCHAR(100) NOT NULL,
        `quantity` DECIMAL(10, 2) NOT NULL,
        `price` DECIMAL(10, 2) NOT NULL,
        `total` DECIMAL(10, 2) NOT NULL,
        FOREIGN KEY (`bill_id`) REFERENCES `bills`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // Transactions table (Khata logs)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `transactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `customer_id` INT NOT NULL,
        `bill_id` INT DEFAULT NULL,
        `type` ENUM('credit', 'payment') NOT NULL,
        `amount` DECIMAL(10, 2) NOT NULL,
        `description` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`bill_id`) REFERENCES `bills`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB;");

} catch (PDOException $e) {
    // If the database fails, we will output JSON or standard HTML depending on request context.
    // However, during normal operations, we want to fail gracefully.
    error_log("Database connection/init error: " . $e->getMessage());
    die("Database Connection failed. Please check your MySQL setup or configure credentials in file: includes/db.php. Details: " . $e->getMessage());
}
?>
