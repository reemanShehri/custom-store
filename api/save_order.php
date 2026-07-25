<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'طريقة غير مسموحة'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$product_id   = $input['product_id'] ?? null;
$product_name = $input['product_name'] ?? '';
$color_name   = $input['color_name'] ?? null;
$size_name    = $input['size_name'] ?? null;
$final_image  = $input['final_image'] ?? null; // base64
$customer_name  = $input['customer_name'] ?? null;
$customer_phone = $input['customer_phone'] ?? null;
$notes = $input['notes'] ?? null;

if (!$product_id || !$final_image) {
    json_response(['success' => false, 'message' => 'بيانات ناقصة: المنتج أو صورة التصميم غير موجودة'], 400);
}

$saved = save_base64_image($final_image, __DIR__ . '/../uploads/exports', 'order');
if (!$saved['success']) {
    json_response($saved, 400);
}

$relativePath = 'uploads/exports/' . $saved['filename'];
$order_code = generate_order_code();

try {
    $stmt = $pdo->prepare("INSERT INTO orders
        (order_code, product_id, product_name, color_name, size_name, final_design_image, customer_name, customer_phone, notes, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

    $stmt->execute([
        $order_code, $product_id, $product_name, $color_name, $size_name,
        $relativePath, $customer_name, $customer_phone, $notes
    ]);

    json_response([
        'success' => true,
        'order_code' => $order_code,
        'image_url' => BASE_URL . '/' . $relativePath,
    ]);
} catch (Exception $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
