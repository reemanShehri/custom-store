<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'طريقة غير مسموحة'], 405);
}

if (!isset($_FILES['designs'])) {
    json_response(['success' => false, 'message' => 'لم يتم إرسال أي صورة'], 400);
}

$uploadedUrls = [];
$files = $_FILES['designs'];

// دعم رفع أكثر من ملف بنفس الوقت (input multiple)
$count = is_array($files['name']) ? count($files['name']) : 1;

for ($i = 0; $i < $count; $i++) {
    $file = is_array($files['name']) ? [
        'name' => $files['name'][$i],
        'type' => $files['type'][$i],
        'tmp_name' => $files['tmp_name'][$i],
        'error' => $files['error'][$i],
        'size' => $files['size'][$i],
    ] : $files;

    if ($file['error'] !== UPLOAD_ERR_OK) continue;

    $result = handle_image_upload($file, __DIR__ . '/../uploads/designs', 'usr_design');
    if ($result['success']) {
        $relativePath = 'uploads/designs/' . $result['filename'];
        $uploadedUrls[] = [
            'path' => $relativePath,
            'url' => BASE_URL . '/' . $relativePath,
        ];
    }
}

if (empty($uploadedUrls)) {
    json_response(['success' => false, 'message' => 'فشل رفع الصور'], 400);
}

json_response(['success' => true, 'designs' => $uploadedUrls]);
