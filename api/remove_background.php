<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'طريقة غير مسموحة'], 405);
}

$apiKey = get_setting($pdo, 'removebg_api_key', '');

if (empty($apiKey)) {
    // ما في مفتاح API مضاف -> نرجع رابط موقع remove.bg يفتحه المستخدم يدوياً
    json_response([
        'success' => false,
        'fallback' => true,
        'fallback_url' => 'https://www.remove.bg/upload',
        'message' => 'لا يوجد مفتاح API مفعّل. افتح remove.bg وارفع الصورة يدوياً ثم ارفع الناتج هنا.',
    ]);
}

if (!isset($_FILES['image'])) {
    json_response(['success' => false, 'message' => 'لم يتم إرسال صورة'], 400);
}

$ch = curl_init('https://api.remove.bg/v1.0/removebg');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Api-Key: $apiKey"]);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'image_file' => new CURLFile($_FILES['image']['tmp_name'], $_FILES['image']['type'], $_FILES['image']['name']),
    'size' => 'auto',
]);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    json_response(['success' => false, 'message' => 'فشل الاتصال بخدمة إزالة الخلفية'], 400);
}

$targetDir = __DIR__ . '/../uploads/designs/';
if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
$filename = 'nobg_' . uniqid() . '_' . time() . '.png';
file_put_contents($targetDir . $filename, $result);

$relativePath = 'uploads/designs/' . $filename;
json_response(['success' => true, 'path' => $relativePath, 'url' => BASE_URL . '/' . $relativePath]);
