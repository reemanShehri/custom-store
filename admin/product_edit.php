<?php
$page_title = 'إدارة المنتج';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = $_GET['id'] ?? null;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

// إضافة لون
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_color') {
    $color_name = trim($_POST['color_name']);
    $color_hex = trim($_POST['color_hex']);
    $colorImagePath = null;

    if (!empty($_FILES['color_image']['name'])) {
        $up = handle_image_upload($_FILES['color_image'], __DIR__ . '/../uploads/products', 'color');
        if ($up['success']) $colorImagePath = 'uploads/products/' . $up['filename'];
    }

    $pdo->prepare("INSERT INTO product_colors (product_id, color_name, color_hex, color_image) VALUES (?, ?, ?, ?)")
        ->execute([$id, $color_name, $color_hex, $colorImagePath]);
    header("Location: product_edit.php?id=$id");
    exit;
}

// إضافة مقاس
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_size') {
    $size_name = trim($_POST['size_name']);
    if ($size_name !== '') {
        $exists = $pdo->prepare("SELECT COUNT(*) FROM product_sizes WHERE product_id = ? AND size_name = ?");
        $exists->execute([$id, $size_name]);
        if ($exists->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO product_sizes (product_id, size_name) VALUES (?, ?)")->execute([$id, $size_name]);
        }
    }
    header("Location: product_edit.php?id=$id");
    exit;
}

// حذف لون / مقاس
if (isset($_GET['delete_color'])) {
    $pdo->prepare("DELETE FROM product_colors WHERE id = ? AND product_id = ?")->execute([$_GET['delete_color'], $id]);
    header("Location: product_edit.php?id=$id");
    exit;
}
if (isset($_GET['delete_size'])) {
    $pdo->prepare("DELETE FROM product_sizes WHERE id = ? AND product_id = ?")->execute([$_GET['delete_size'], $id]);
    header("Location: product_edit.php?id=$id");
    exit;
}

$colors = $pdo->prepare("SELECT * FROM product_colors WHERE product_id = ?");
$colors->execute([$id]);
$colors = $colors->fetchAll();

$sizes = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ?");
$sizes->execute([$id]);
$sizes = $sizes->fetchAll();

require_once __DIR__ . '/_header.php';
?>

<a href="products.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-right"></i> رجوع للمنتجات</a>

<?php if (isset($_GET['created'])): ?>
<div class="alert alert-success">تم إنشاء المنتج! الآن أضف الألوان والمقاسات المتاحة له.</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <img src="../<?= htmlspecialchars($product['base_image']) ?>" class="card-img-top" style="cursor:zoom-in;" onclick="document.getElementById('bigImg').src=this.src; new bootstrap.Modal(document.getElementById('bigImgModal')).show();">
      <div class="card-body">
        <h5><?= htmlspecialchars($product['name']) ?></h5>
        <p class="text-muted"><?= htmlspecialchars($product['description']) ?></p>
        <p class="fw-bold"><?= number_format($product['price'], 2) ?> د.أ</p>
      </div>
    </div>
  </div>

  <div class="col-md-8">
    <!-- الألوان -->
    <div class="card mb-4">
      <div class="card-header">إدارة الألوان</div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
          <input type="hidden" name="action" value="add_color">
          <div class="col-md-3">
            <label class="form-label small">اسم اللون</label>
            <input type="text" name="color_name" class="form-control form-control-sm" required placeholder="أحمر">
          </div>
          <div class="col-md-2">
            <label class="form-label small">الكود</label>
            <input type="color" name="color_hex" class="form-control form-control-sm form-control-color" value="#000000">
          </div>
          <div class="col-md-5">
            <label class="form-label small">صورة المنتج بهذا اللون (اختياري)</label>
            <input type="file" name="color_image" class="form-control form-control-sm" accept="image/*" onchange="previewSelectedFile(this, 'colorImagePreviewWrap', 'colorImagePreview')">
            <div id="colorImagePreviewWrap" class="mt-2 d-none">
              <img id="colorImagePreview" src="" class="img-preview-box" style="max-height:100px;">
            </div>
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">إضافة</button>
          </div>
        </form>

        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($colors as $c): ?>
            <div class="color-chip">
              <span class="swatch" style="background:<?= htmlspecialchars($c['color_hex']) ?>"></span>
              <?= htmlspecialchars($c['color_name']) ?>
              <a href="?id=<?= $id ?>&delete_color=<?= $c['id'] ?>" class="text-danger ms-1" onclick="return confirm('حذف اللون؟')"><i class="bi bi-x-circle"></i></a>
            </div>
          <?php endforeach; ?>
          <?php if (empty($colors)): ?><p class="text-muted small">لا توجد ألوان مضافة بعد</p><?php endif; ?>
        </div>
      </div>
    </div>

    <!-- المقاسات -->
    <div class="card">
      <div class="card-header">إدارة المقاسات</div>
      <div class="card-body">
        <form method="POST" class="row g-2 align-items-end mb-2">
          <input type="hidden" name="action" value="add_size">
          <div class="col-md-8">
            <input type="text" name="size_name" id="sizeNameInput" class="form-control form-control-sm" required placeholder="مثال: M أو 42">
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-sm btn-primary w-100">إضافة مقاس</button>
          </div>
        </form>

        <div class="mb-3">
          <small class="text-muted d-block mb-1">إضافة سريعة (مقاسات ملابس قياسية):</small>
          <div class="d-flex flex-wrap gap-1">
            <?php foreach (['S','M','L','XL','XXL','XXXL'] as $qs): ?>
              <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="add_size">
                <input type="hidden" name="size_name" value="<?= $qs ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary"><?= $qs ?> +</button>
              </form>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($sizes as $s): ?>
            <div class="size-chip">
              <?= htmlspecialchars($s['size_name']) ?>
              <a href="?id=<?= $id ?>&delete_size=<?= $s['id'] ?>" class="text-danger ms-1" onclick="return confirm('حذف المقاس؟')"><i class="bi bi-x-circle"></i></a>
            </div>
          <?php endforeach; ?>
          <?php if (empty($sizes)): ?><p class="text-muted small">لا توجد مقاسات مضافة بعد</p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal معاينة صورة بحجم أكبر -->
<div class="modal fade" id="bigImgModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-transparent border-0">
      <div class="modal-body text-center p-0 position-relative">
        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2 bg-dark rounded-circle p-2" data-bs-dismiss="modal"></button>
        <img id="bigImg" src="" class="w-100 rounded shadow-lg" style="background:#fff;">
      </div>
    </div>
  </div>
</div>

<script>
// معاينة فورية لأي صورة قبل رفعها (تُستخدم لصورة اللون هون)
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
