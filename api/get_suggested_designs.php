<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $listEnabled = get_setting($pdo, 'suggested_designs_enabled', '1') === '1';

    if (!$listEnabled) {
        json_response(['success' => true, 'enabled' => false, 'designs' => []]);
    }

    $designs = $pdo->query("SELECT * FROM suggested_designs WHERE is_active = 1 ORDER BY created_at DESC")->fetchAll();
    foreach ($designs as &$d) {
        $d['image_url'] = BASE_URL . '/' . $d['image_path'];
    }
    json_response(['success' => true, 'enabled' => true, 'designs' => $designs]);
} catch (Exception $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
