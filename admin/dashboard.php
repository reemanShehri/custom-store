<?php
$page_title = 'الرئيسية';
require_once __DIR__ . '/_header.php';

$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$totalDesigns = $pdo->query("SELECT COUNT(*) FROM suggested_designs")->fetchColumn();

$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 6")->fetchAll();
?>
<h3 class="mb-4">نظرة عامة</h3>
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="stat-card bg-primary-subtle">
      <i class="bi bi-box-seam"></i>
      <div><h4><?= $totalProducts ?></h4><span>منتج</span></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="stat-card bg-success-subtle">
      <i class="bi bi-receipt"></i>
      <div><h4><?= $totalOrders ?></h4><span>طلب</span></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="stat-card bg-warning-subtle">
      <i class="bi bi-hourglass-split"></i>
      <div><h4><?= $pendingOrders ?></h4><span>طلب قيد الانتظار</span></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="stat-card bg-info-subtle">
      <i class="bi bi-images"></i>
      <div><h4><?= $totalDesigns ?></h4><span>تصميم مقترح</span></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>آخر الطلبات</span>
    <a href="orders.php" class="btn btn-sm btn-outline-primary">عرض الكل</a>
  </div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th>الكود</th><th>المنتج</th><th>اللون</th><th>المقاس</th><th>الحالة</th><th>التاريخ</th></tr></thead>
      <tbody>
      <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td><?= htmlspecialchars($o['order_code']) ?></td>
          <td><?= htmlspecialchars($o['product_name']) ?></td>
          <td><?= htmlspecialchars($o['color_name'] ?? '-') ?></td>
          <td><?= htmlspecialchars($o['size_name'] ?? '-') ?></td>
          <td><span class="badge bg-secondary status-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
          <td><?= $o['created_at'] ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($recentOrders)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">لا توجد طلبات بعد</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>
