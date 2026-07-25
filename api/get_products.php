<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $products = $pdo->query("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC")->fetchAll();

    foreach ($products as &$p) {
        $colorsStmt = $pdo->prepare("SELECT * FROM product_colors WHERE product_id = ?");
        $colorsStmt->execute([$p['id']]);
        $p['colors'] = $colorsStmt->fetchAll();

        $sizesStmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ?");
        $sizesStmt->execute([$p['id']]);
        $p['sizes'] = $sizesStmt->fetchAll();

        $p['base_image_url'] = BASE_URL . '/' . $p['base_image'];
        foreach ($p['colors'] as &$c) {
            $c['color_image_url'] = $c['color_image'] ? BASE_URL . '/' . $c['color_image'] : $p['base_image_url'];
        }
    }

    json_response(['success' => true, 'products' => $products]);
} catch (Exception $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
