<?php
/**
 * ملف الاتصال بقاعدة البيانات
 * عدّل القيم التالية حسب إعدادات السيرفر عندك (XAMPP / phpMyAdmin)
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'custom_store');
define('DB_USER', 'root');
define('DB_PASS', ''); // عادة فاضية بالـ XAMPP الافتراضي

// رابط المشروع الأساسي (بدون / في الآخر) - مهم لبناء روابط الصور الكاملة (مثلاً لرسالة الواتساب)
define('BASE_URL', 'http://localhost/custom-store');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'فشل الاتصال بقاعدة البيانات: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE));
}
