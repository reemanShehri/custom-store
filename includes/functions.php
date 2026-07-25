<?php
/**
 * دوال مساعدة عامة تستخدم بأكثر من مكان بالمشروع
 */

function json_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function generate_order_code() {
    return 'ORD-' . strtoupper(substr(uniqid(), -6));
}

/**
 * رفع صورة والتأكد من صيغتها وحجمها، وإرجاع المسار النسبي
 */
function handle_image_upload($file, $target_dir, $prefix = 'img') {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $max_size = 8 * 1024 * 1024; // 8MB

    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'حدث خطأ أثناء رفع الملف'];
    }

    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'حجم الصورة أكبر من المسموح (8MB)'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'message' => 'صيغة الصورة غير مدعومة'];
    }

    $filename = $prefix . '_' . uniqid() . '_' . time() . '.' . $ext;
    $full_target_dir = rtrim($target_dir, '/') . '/';

    if (!is_dir($full_target_dir)) {
        mkdir($full_target_dir, 0755, true);
    }

    $destination = $full_target_dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'فشل حفظ الصورة على السيرفر'];
    }

    return ['success' => true, 'path' => $destination, 'filename' => $filename];
}

/**
 * حفظ صورة مرسلة بصيغة base64 (مستخدمة عند تصدير الكانفا النهائي)
 */
function save_base64_image($base64_string, $target_dir, $prefix = 'design') {
    if (preg_match('/^data:image\/(\w+);base64,/', $base64_string, $type)) {
        $data = substr($base64_string, strpos($base64_string, ',') + 1);
        $ext = strtolower($type[1]) === 'jpeg' ? 'jpg' : strtolower($type[1]);
        $data = base64_decode($data);

        if ($data === false) {
            return ['success' => false, 'message' => 'تعذر فك تشفير الصورة'];
        }

        $filename = $prefix . '_' . uniqid() . '_' . time() . '.' . $ext;
        $full_target_dir = rtrim($target_dir, '/') . '/';

        if (!is_dir($full_target_dir)) {
            mkdir($full_target_dir, 0755, true);
        }

        $destination = $full_target_dir . $filename;
        file_put_contents($destination, $data);

        return ['success' => true, 'path' => $destination, 'filename' => $filename];
    }
    return ['success' => false, 'message' => 'صيغة الصورة غير صالحة'];
}

function get_setting($pdo, $key, $default = '') {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}
