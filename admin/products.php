<?php
$page_title = 'المنتجات';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$msg = '';

// إضافة منتج جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);

    if (empty($name) || !isset($_FILES['base_image'])) {
        $msg = '<div class="alert alert-danger">الاسم وصورة المنتج مطلوبان</div>';
    } else {
        $upload = handle_image_upload($_FILES['base_image'], __DIR__ . '/../uploads/products', 'product');
        if (!$upload['success']) {
            $msg = '<div class="alert alert-danger">' . htmlspecialchars($upload['message']) . '</div>';
        } else {
            $relativePath = 'uploads/products/' . $upload['filename'];
            $stmt = $pdo->prepare("INSERT INTO products (name, description, base_image, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $description, $relativePath, $price]);
            $newId = $pdo->lastInsertId();
            header("Location: product_edit.php?id=$newId&created=1");
            exit;
        }
    }
}

// تعديل بيانات منتج موجود (اسم / وصف / سعر / صورة أساسية)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_product') {
    $editId = $_POST['product_id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);

    if ($editId && $name !== '') {
        // لو رفع صورة جديدة، نستبدل القديمة. لو لأ، منخلي الصورة الحالية زي ما هي
        if (!empty($_FILES['base_image']['name'])) {
            $upload = handle_image_upload($_FILES['base_image'], __DIR__ . '/../uploads/products', 'product');
            if ($upload['success']) {
                $stmtOld = $pdo->prepare("SELECT base_image FROM products WHERE id = ?");
                $stmtOld->execute([$editId]);
                $oldImg = $stmtOld->fetchColumn();

                $relativePath = 'uploads/products/' . $upload['filename'];
                $pdo->prepare("UPDATE products SET name=?, description=?, price=?, base_image=? WHERE id=?")
                    ->execute([$name, $description, $price, $relativePath, $editId]);

                if ($oldImg && file_exists(__DIR__ . '/../' . $oldImg)) @unlink(__DIR__ . '/../' . $oldImg);
            } else {
                $msg = '<div class="alert alert-danger">' . htmlspecialchars($upload['message']) . '</div>';
            }
        } else {
            $pdo->prepare("UPDATE products SET name=?, description=?, price=? WHERE id=?")
                ->execute([$name, $description, $price, $editId]);
        }
    }
    header('Location: products.php?updated=1');
    exit;
}

// حذف منتج
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT base_image FROM products WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $prod = $stmt->fetch();
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$_GET['delete']]);
    if ($prod && file_exists(__DIR__ . '/../' . $prod['base_image'])) {
        @unlink(__DIR__ . '/../' . $prod['base_image']);
    }
    header('Location: products.php?deleted=1');
    exit;
}

$products = $pdo->query("SELECT p.*,
    (SELECT COUNT(*) FROM product_colors WHERE product_id = p.id) AS colors_count,
    (SELECT COUNT(*) FROM product_sizes WHERE product_id = p.id) AS sizes_count
    FROM products p ORDER BY created_at DESC")->fetchAll();

require_once __DIR__ . '/_header.php';
?>

<?= $msg ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">تم حذف المنتج بنجاح</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="alert alert-success">تم تحديث بيانات المنتج بنجاح</div><?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h3 class="mb-0">المنتجات</h3>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
    <i class="bi bi-plus-circle"></i> إضافة منتج جديد
  </button>
</div>

<div class="row g-4">
  <?php foreach ($products as $p): ?>
    <div class="col-md-4 col-lg-3">
      <div class="card product-card h-100">
        <img src="../<?= htmlspecialchars($p['base_image']) ?>" class="card-img-top" alt="" style="cursor:zoom-in;"
             onclick="previewImage('../<?= htmlspecialchars($p['base_image']) ?>', '<?= htmlspecialchars(addslashes($p['name'])) ?>')">
        <div class="card-body">
          <h6 class="card-title mb-1"><?= htmlspecialchars($p['name']) ?></h6>
          <p class="text-muted small mb-2"><?= number_format($p['price'], 2) ?> د.أ</p>
          <div class="d-flex gap-2 small text-muted mb-3">
            <span><i class="bi bi-palette"></i> <?= $p['colors_count'] ?> لون</span>
            <span><i class="bi bi-rulers"></i> <?= $p['sizes_count'] ?> مقاس</span>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-dark flex-grow-1"
                    onclick="openEditModal(<?= (int)$p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($p['description']), ENT_QUOTES) ?>', <?= (float)$p['price'] ?>, '../<?= htmlspecialchars($p['base_image']) ?>')">
              <i class="bi bi-pencil-square"></i> تعديل
            </button>
            <a href="product_edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
              <i class="bi bi-palette"></i> الألوان والمقاسات
            </a>
            <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger"
               onclick="return confirm('هل أنت متأكد من حذف هذا المنتج؟ سيتم حذف كل ألوانه ومقاساته وتصاميمه أيضاً')">
              <i class="bi bi-trash"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($products)): ?>
    <div class="col-12 text-center text-muted py-5">لا توجد منتجات بعد. ابدأ بإضافة أول منتج!</div>
  <?php endif; ?>
</div>

<!-- Modal إضافة منتج -->
<div class="modal fade" id="addProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add_product">
        <div class="modal-header">
          <h5 class="modal-title">إضافة منتج جديد</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">اسم المنتج</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">الوصف</label>
            <textarea name="description" class="form-control" rows="3"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">السعر (د.أ)</label>
            <input type="number" step="0.01" name="price" class="form-control" value="0">
          </div>
          <div class="mb-3">
            <label class="form-label">صورة المنتج الأساسية</label>
            <input type="file" name="base_image" id="addImageInput" class="form-control" accept="image/*" required onchange="previewSelectedFile(this, 'addImagePreviewWrap', 'addImagePreview')">
            <small class="text-muted">هذه الصورة ستظهر بالكانفا للمستخدم يصمم عليها. يفضل خلفية بيضاء/شفافة</small>
            <div id="addImagePreviewWrap" class="mt-2 d-none">
              <img id="addImagePreview" src="" class="img-preview-box">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary w-100">إضافة المنتج ثم إدارة الألوان والمقاسات</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal تعديل منتج -->
<div class="modal fade" id="editProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_product">
        <input type="hidden" name="product_id" id="editProductId">
        <div class="modal-header">
          <h5 class="modal-title">تعديل المنتج</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">اسم المنتج</label>
            <input type="text" name="name" id="editProductName" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">الوصف</label>
            <textarea name="description" id="editProductDescription" class="form-control" rows="3"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">السعر (د.أ)</label>
            <input type="number" step="0.01" name="price" id="editProductPrice" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">الصورة الحالية</label>
            <div><img id="editCurrentImage" src="" class="img-preview-box"></div>
          </div>
          <div class="mb-3">
            <label class="form-label">استبدال الصورة (اختياري — اتركه فاضي للإبقاء على الصورة الحالية)</label>
            <input type="file" name="base_image" id="editImageInput" class="form-control" accept="image/*" onchange="previewSelectedFile(this, 'editImagePreviewWrap', 'editImagePreview')">
            <div id="editImagePreviewWrap" class="mt-2 d-none">
              <small class="text-muted d-block mb-1">معاينة الصورة الجديدة:</small>
              <img id="editImagePreview" src="" class="img-preview-box">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary w-100">حفظ التعديلات</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal معاينة صورة منتج بحجم أكبر -->
<div class="modal fade" id="viewImageModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-transparent border-0">
      <div class="modal-body text-center p-0 position-relative">
        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2 bg-dark rounded-circle p-2" data-bs-dismiss="modal"></button>
        <img id="viewImageTarget" src="" class="w-100 rounded shadow-lg" style="background:#fff;">
        <p id="viewImageCaption" class="text-white mt-2 fw-bold"></p>
      </div>
    </div>
  </div>
</div>

<script>
// معاينة فورية لأي صورة يتم اختيارها من input قبل رفعها (للإضافة والتعديل)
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

// فتح مودال معاينة صورة منتج موجود بحجم أكبر
function previewImage(url, name) {
    document.getElementById('viewImageTarget').src = url;
    document.getElementById('viewImageCaption').textContent = name;
    new bootstrap.Modal(document.getElementById('viewImageModal')).show();
}

// فتح مودال تعديل منتج معبّأ ببياناته الحالية
function openEditModal(id, name, description, price, imageUrl) {
    document.getElementById('editProductId').value = id;
    document.getElementById('editProductName').value = name;
    document.getElementById('editProductDescription').value = description;
    document.getElementById('editProductPrice').value = price;
    document.getElementById('editCurrentImage').src = imageUrl;
    document.getElementById('editImageInput').value = '';
    document.getElementById('editImagePreviewWrap').classList.add('d-none');
    new bootstrap.Modal(document.getElementById('editProductModal')).show();
}
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>
