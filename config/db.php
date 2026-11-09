<?php
declare(strict_types=1);

// ==========================================
// PLANME - KẾT NỐI DATABASE BẰNG PDO
// ==========================================

$host = '127.0.0.1';
$port = '3306';
$dbname = 'planme';

// Thông tin MySQL trên XAMPP.
// Nếu bạn đã đặt mật khẩu MySQL, cần cấu hình
// thông qua biến môi trường PLANME_DB_PASSWORD.
$username = getenv('PLANME_DB_USER') ?: 'root';
$password = getenv('PLANME_DB_PASSWORD') ?: '';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

try {
    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log('PlanMe database error: ' . $e->getMessage());

    http_response_code(500);
    exit('Không thể kết nối cơ sở dữ liệu PlanMe.');
}