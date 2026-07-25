<?php
$page_title = 'الإعدادات';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['whatsapp_number', 'store_name', 'removebg_api_key'] as $key) {
        $value = trim($_POST[$key] ?? '');
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
    }
    header('Location: settings.php?saved=1');
    exit;
}

$settings = [];
foreach ($pdo->query("SELECT * FROM settings")->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

require_once __DIR__ . '/_header.php';
?>

<h3 class="mb-4">إعدادات المتجر</h3>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">تم حفظ الإعدادات</div><?php endif; ?>

<div class="card" style="max-width:600px">
  <div class="card-body">
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">اسم المتجر</label>
        <input type="text" name="store_name" class="form-control" value="<?= htmlspecialchars($settings['store_name'] ?? '') ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">رقم الواتساب (مع رمز الدولة بدون + أو 00، مثال: 9627xxxxxxxx)</label>
        <input type="text" name="whatsapp_number" class="form-control" value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '') ?>">
        <small class="text-muted">هذا الرقم اللي رح توصله رسائل الطلبات تلقائياً من المستخدمين</small>
      </div>
      <div class="mb-3">
        <label class="form-label">مفتاح remove.bg API (اختياري)</label>
        <input type="text" name="removebg_api_key" class="form-control" value="<?= htmlspecialchars($settings['removebg_api_key'] ?? '') ?>">
        <small class="text-muted">لو ضفت مفتاح API من remove.bg بيصير إزالة الخلفية أوتوماتيك جوا الموقع، وإذا تركته فاضي بيتفتح موقع remove.bg بصفحة جديدة للمستخدم يزيل الخلفية يدوياً</small>
      </div>
      <button type="submit" class="btn btn-primary w-100">حفظ الإعدادات</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
