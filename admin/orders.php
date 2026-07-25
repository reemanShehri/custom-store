<?php
$page_title = 'الطلبات';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $allowed = ['pending','processing','ready','completed','cancelled'];
    if (in_array($_POST['status'], $allowed)) {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$_POST['status'], $_POST['order_id']]);
    }
    header('Location: orders.php');
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$_GET['delete']]);
    header('Location: orders.php');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT * FROM orders";
$params = [];
if ($statusFilter) {
    $sql .= " WHERE status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusLabels = [
    'pending' => 'قيد الانتظار', 'processing' => 'قيد التنفيذ', 'ready' => 'جاهز',
    'completed' => 'مكتمل', 'cancelled' => 'ملغي',
];
$statusColors = [
    'pending' => 'warning', 'processing' => 'info', 'ready' => 'primary',
    'completed' => 'success', 'cancelled' => 'danger',
];

require_once __DIR__ . '/_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h3 class="mb-0">الطلبات</h3>
  <div class="btn-group">
    <a href="orders.php" class="btn btn-sm btn-outline-secondary <?= !$statusFilter?'active':'' ?>">الكل</a>
    <?php foreach ($statusLabels as $key => $label): ?>
      <a href="?status=<?= $key ?>" class="btn btn-sm btn-outline-secondary <?= $statusFilter==$key?'active':'' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($orders as $o): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card order-card h-100">
        <img src="../<?= htmlspecialchars($o['final_design_image']) ?>" class="card-img-top" style="height:220px;object-fit:contain;background:#f4f4f4;">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <h6 class="mb-0"><?= htmlspecialchars($o['product_name']) ?></h6>
            <span class="badge bg-<?= $statusColors[$o['status']] ?>"><?= $statusLabels[$o['status']] ?></span>
          </div>
          <p class="small text-muted mb-1">كود الطلب: <?= htmlspecialchars($o['order_code']) ?></p>
          <p class="small mb-1">
            <?php if ($o['color_name']): ?>اللون: <?= htmlspecialchars($o['color_name']) ?> &nbsp;<?php endif; ?>
            <?php if ($o['size_name']): ?>| المقاس: <?= htmlspecialchars($o['size_name']) ?><?php endif; ?>
          </p>
          <?php if ($o['customer_phone']): ?>
            <p class="small mb-1"><i class="bi bi-telephone"></i> <?= htmlspecialchars($o['customer_phone']) ?></p>
          <?php endif; ?>
          <p class="small text-muted mb-2"><?= $o['created_at'] ?></p>

          <form method="POST" class="d-flex gap-2">
            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($statusLabels as $key => $label): ?>
                <option value="<?= $key ?>" <?= $o['status']==$key?'selected':'' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <div class="d-flex gap-2 mt-2">
            <a href="../<?= htmlspecialchars($o['final_design_image']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary flex-grow-1">
              <i class="bi bi-eye"></i> عرض الصورة
            </a>
            <a href="?delete=<?= $o['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف الطلب؟')">
              <i class="bi bi-trash"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($orders)): ?><div class="col-12 text-center text-muted py-5">لا توجد طلبات</div><?php endif; ?>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
