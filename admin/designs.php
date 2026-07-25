<?php
$page_title = 'التصاميم المقترحة';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// رفع تصميم جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['design_image'])) {
    $name = trim($_POST['name'] ?? '');
    $up = handle_image_upload($_FILES['design_image'], __DIR__ . '/../uploads/suggested', 'suggested');
    if ($up['success']) {
        $relativePath = 'uploads/suggested/' . $up['filename'];
        $pdo->prepare("INSERT INTO suggested_designs (name, image_path, is_active) VALUES (?, ?, 1)")->execute([$name, $relativePath]);
    }
    header('Location: designs.php');
    exit;
}

// تفعيل/إيقاف القائمة كاملة (إخفاء القسم عن اليوزر بدون حذف أي شيء)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_list'])) {
    $newVal = $_POST['toggle_list'] === '1' ? '1' : '0';
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('suggested_designs_enabled', ?)
        ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$newVal, $newVal]);
    header('Location: designs.php');
    exit;
}

// تفريغ القائمة بالكامل (حذف كل التصاميم دفعة وحدة)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_all'])) {
    $all = $pdo->query("SELECT image_path FROM suggested_designs")->fetchAll();
    $pdo->exec("DELETE FROM suggested_designs");
    foreach ($all as $d) {
        if (file_exists(__DIR__ . '/../' . $d['image_path'])) @unlink(__DIR__ . '/../' . $d['image_path']);
    }
    header('Location: designs.php?cleared=1');
    exit;
}

// إخفاء/إظهار تصميم واحد فقط
if (isset($_GET['toggle'])) {
    $stmt = $pdo->prepare("SELECT is_active FROM suggested_designs WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    $current = $stmt->fetchColumn();
    $pdo->prepare("UPDATE suggested_designs SET is_active = ? WHERE id = ?")->execute([$current ? 0 : 1, $_GET['toggle']]);
    header('Location: designs.php');
    exit;
}

// حذف تصميم واحد نهائياً
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT image_path FROM suggested_designs WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $d = $stmt->fetch();
    $pdo->prepare("DELETE FROM suggested_designs WHERE id = ?")->execute([$_GET['delete']]);
    if ($d && file_exists(__DIR__ . '/../' . $d['image_path'])) @unlink(__DIR__ . '/../' . $d['image_path']);
    header('Location: designs.php');
    exit;
}

$designs = $pdo->query("SELECT * FROM suggested_designs ORDER BY created_at DESC")->fetchAll();
$listEnabled = get_setting($pdo, 'suggested_designs_enabled', '1') === '1';
require_once __DIR__ . '/_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h3 class="mb-0">التصاميم المتوفرة للزبائن</h3>
  <div class="d-flex gap-2">
    <form method="POST" onsubmit="return confirm('سيتم حذف كل التصاميم نهائياً من القائمة. متابعة؟')">
      <input type="hidden" name="clear_all" value="1">
      <button type="submit" class="btn btn-outline-danger"><i class="bi bi-eraser"></i> تفريغ القائمة بالكامل</button>
    </form>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDesignModal">
      <i class="bi bi-plus-circle"></i> رفع تصميم جديد
    </button>
  </div>
</div>

<?php if (isset($_GET['cleared'])): ?><div class="alert alert-success">تم تفريغ القائمة بالكامل</div><?php endif; ?>

<div class="card mb-4">
  <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <strong>حالة القائمة لدى الزبائن:</strong>
      <span class="badge bg-<?= $listEnabled ? 'success' : 'secondary' ?>"><?= $listEnabled ? 'ظاهرة' : 'مخفية' ?></span>
      <p class="small text-muted mb-0 mt-1">لما تخفي القائمة، قسم "تصاميم جاهزة" ما بيظهر إطلاقاً عند الزبون، بدون حذف أي تصميم.</p>
    </div>
    <form method="POST">
      <input type="hidden" name="toggle_list" value="<?= $listEnabled ? '0' : '1' ?>">
      <button type="submit" class="btn btn-sm btn-outline-<?= $listEnabled ? 'secondary' : 'success' ?>">
        <?= $listEnabled ? 'إخفاء القائمة عن الزبائن' : 'إظهار القائمة للزبائن' ?>
      </button>
    </form>
  </div>
</div>

<p class="text-muted">هذه التصاميم بتظهر للمستخدم كخيارات جاهزة يقدر يسحبها على منتجه مباشرة بدل ما يرفع تصميمه الخاص.</p>

<div class="row g-3">
  <?php foreach ($designs as $d): ?>
    <div class="col-6 col-md-3 col-lg-2">
      <div class="card h-100 <?= $d['is_active'] ? '' : 'opacity-50' ?>">
        <img src="../<?= htmlspecialchars($d['image_path']) ?>" class="card-img-top" style="height:120px;object-fit:contain;background:#f8f9fa;">
        <div class="card-body p-2 text-center">
          <p class="small mb-2 text-truncate"><?= htmlspecialchars($d['name'] ?: 'بدون اسم') ?></p>
          <?php if (!$d['is_active']): ?><span class="badge bg-secondary mb-2 d-block">مخفي</span><?php endif; ?>
          <div class="d-flex gap-1">
            <a href="?toggle=<?= $d['id'] ?>" class="btn btn-sm btn-outline-secondary flex-grow-1" title="<?= $d['is_active'] ? 'إخفاء' : 'إظهار' ?>">
              <i class="bi bi-<?= $d['is_active'] ? 'eye-slash' : 'eye' ?>"></i>
            </a>
            <a href="?delete=<?= $d['id'] ?>" class="btn btn-sm btn-outline-danger flex-grow-1" onclick="return confirm('حذف التصميم نهائياً؟')"><i class="bi bi-trash"></i></a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($designs)): ?><div class="col-12 text-center text-muted py-5">لا توجد تصاميم مقترحة بعد</div><?php endif; ?>
</div>

<div class="modal fade" id="addDesignModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">رفع تصميم مقترح</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">اسم التصميم (اختياري)</label>
            <input type="text" name="name" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">الصورة (يفضل PNG بخلفية شفافة)</label>
            <input type="file" name="design_image" class="form-control" accept="image/*" required onchange="previewSelectedFile(this, 'newDesignPreviewWrap', 'newDesignPreview')">
            <div id="newDesignPreviewWrap" class="mt-2 d-none">
              <img id="newDesignPreview" src="" class="img-preview-box">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary w-100">رفع</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function previewSelectedFile(input, wrapId, imgId) {
    const wrap = document.getElementById(wrapId);
    const img = document.getElementById(imgId);
    if (!input.files || !input.files[0]) {
        wrap.classList.add('d-none');
        return;
    }
    const reader = new FileReader();
    reader.onload = (e) => {
        img.src = e.target.result;
        wrap.classList.remove('d-none');
    };
    reader.readAsDataURL(input.files[0]);
}
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>
