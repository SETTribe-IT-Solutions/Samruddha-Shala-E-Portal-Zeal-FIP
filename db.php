<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'samruddha_shala';

try {
    // 1. Connect to MySQL server first without selecting database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 2. Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // 3. Connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 4. Create users table if it doesn't exist
    $tableSql = "
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(100) UNIQUE NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `role` VARCHAR(50) NOT NULL,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NULL,
            `otp` VARCHAR(10) NULL,
            `otp_expiry` DATETIME NULL,
            `created_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `school_name` VARCHAR(150) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($tableSql);

    // 5. Create work_types table if it doesn't exist
    $workTypesSql = "
        CREATE TABLE IF NOT EXISTS `work_types` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(150) NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($workTypesSql);

    // 6. Seed default work types if they don't exist
    $workTypeSeeds = [
        'Construction',
        'Non-Construction'
    ];

    $workTypeCheck = $pdo->prepare("SELECT COUNT(*) FROM `work_types` WHERE `name` = :name");
    $workTypeInsert = $pdo->prepare("INSERT INTO `work_types` (`name`, `status`) VALUES (:name, 'Active')");
    foreach ($workTypeSeeds as $seedName) {
        $workTypeCheck->execute([':name' => $seedName]);
        if ($workTypeCheck->fetchColumn() == 0) {
            $workTypeInsert->execute([':name' => $seedName]);
        }
    }
    
    // 7. Seed default users if they don't exist
    $seeds = [
        [
            'name' => 'Demo Head Master',
            'username' => '9876543210',
            'password' => 'password123',
            'role' => 'HM'
        ],
        [
            'name' => 'Demo CEO',
            'username' => '9876543211',
            'password' => 'password123',
            'role' => 'CEO'
        ],
        [
            'name' => 'Demo Sachiv',
            'username' => '9876543212',
            'password' => 'password123',
            'role' => 'Sachiv'
        ]
    ];

    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE `username` = :username");
    $insertStmt = $pdo->prepare("INSERT INTO `users` (`name`, `username`, `password`, `role`) VALUES (:name, :username, :password, :role)");

    foreach ($seeds as $seed) {
        $checkStmt->execute([':username' => $seed['username']]);
        if ($checkStmt->fetchColumn() == 0) {
            $insertStmt->execute([
                ':name' => $seed['name'],
                ':username' => $seed['username'],
                ':password' => password_hash($seed['password'], PASSWORD_DEFAULT),
                ':role' => $seed['role']
            ]);
        }
    }
    
} catch (PDOException $e) {
    // In production, you would log the error and show a user-friendly message.
    die("Database Connection / Setup Failed: " . $e->getMessage());
}
?>
