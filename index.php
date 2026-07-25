<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
$storeName = get_setting($pdo, 'store_name', 'عزوز شوب');
$whatsappNumber = get_setting($pdo, 'whatsapp_number', '');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($storeName) ?> - اصنع منتجك</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<!-- Bootstrap (مطلوب لكل كلاسات row/col/card/btn المستخدمة بالصفحة) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<script src="https://cdn.tailwindcss.com"></script>

<!-- خط اسم المتجر (Lalezar) — يُحمَّل مباشرة هون لضمان تحميله بأسرع وقت ممكن -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lalezar&family=Cairo:wght@500;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="assets/css/store.css?v=<?= @filemtime(__DIR__ . '/assets/css/store.css') ?: time() ?>">
</head>
<body>

<!-- HERO -->
<section class="hero-band py-5 px-4 text-center">
  <div class="max-w-3xl mx-auto position-relative">
    <span class="badge" style="background:var(--amber);color:var(--navy);font-weight:1000;">🎨 AZOZ_SHOP </span>
    <h1 class="brand-name mt-3"><?= htmlspecialchars($storeName) ?></h1>
    <p class="font-display fw-bold mt-2" style="font-size:1.4rem;">اصنع منتجك مع تصميمك الخاص</p>
    <p class="opacity-75 mt-2">اختر المنتج، اللون والمقاس، وصمّم عليه مباشرة — بسحب وإفلات، بدون أي خبرة تصميم</p>
  </div>
</section>

<div class="container-fluid px-3 px-md-5 py-4" style="max-width:1400px;margin:auto;">

  <!-- خطوة 1: اسم المنتجات (اللي عملها الأدمن) -->
  <div class="mb-4">
    <h2 class="section-title"><span class="step-pill">1</span> اختر المنتج</h2>
    <div id="productList" class="d-flex gap-3 flex-wrap"></div>
  </div>

  <div class="row g-4">
    <!-- العمود الأيمن: خيارات المنتج -->
    <div class="col-lg-4 order-2 order-lg-1">

      <!-- الألوان -->
      <div class="mb-4">
        <h2 class="section-title"><span class="step-pill">2</span> اللون</h2>
        <div id="colorList" class="d-flex gap-2 flex-wrap"></div>
      </div>

      <!-- المقاسات -->
      <div class="mb-4">
        <h2 class="section-title"><span class="step-pill">3</span> المقاس</h2>
        <div id="sizeList" class="d-flex gap-2 flex-wrap"></div>
      </div>

      <!-- التصاميم المقترحة -->
      <div class="mb-4" id="suggestedDesignsSection">
        <h2 class="section-title"><span class="step-pill">4</span> اختر تصميم جاهز <small class="text-muted fw-normal">(اضغط 🔍 للمعاينة قبل الإضافة)</small></h2>
        <div id="suggestedDesigns" class="row g-2"></div>
      </div>

      <!-- رفع تصميم خاص -->
      <div class="mb-4">
        <h2 class="section-title"><span class="step-pill">5</span> أو ارفع تصميمك الخاص</h2>
        <label for="designUpload" class="upload-zone d-block">
          <i class="bi bi-cloud-arrow-up fs-3 d-block mb-1" style="color:var(--teal)"></i>
          <span class="small fw-semibold">اضغط لرفع صورة أو أكثر</span>
          <input type="file" id="designUpload" accept="image/*" multiple class="d-none">
        </label>
        <div id="myUploads" class="row g-2 mt-2"></div>

        <button id="removeBgBtn" class="btn btn-sm btn-outline-secondary w-100 mt-2">
          <i class="bi bi-magic"></i> تفريغ خلفية آخر صورة مرفوعة
        </button>
      </div>
    </div>

    <!-- الكانفا -->
    <div class="col-lg-8 order-1 order-lg-2">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="section-title mb-0"><i class="bi bi-brush"></i> صمم منتجك الآن</h2>
        <button id="btnPreview" class="btn btn-sm btn-outline-dark">
          <i class="bi bi-zoom-in"></i> معاينة بحجم أكبر
        </button>
      </div>
      <div id="canvasWrap" class="p-3 mb-3 mt-2 custom-cursor-zone" style="min-height:520px;">
        <canvas id="designCanvas" width="500" height="500"></canvas>
      </div>

      <!-- أدوات التحكم -->
      <div class="d-flex flex-wrap gap-2 justify-content-center mb-4">
        <button class="tool-btn" id="btnUndo" type="button"><i class="bi bi-arrow-counterclockwise fs-5"></i> تراجع</button>
        <button class="tool-btn danger" id="btnDelete" type="button"><i class="bi bi-trash fs-5"></i> حذف العنصر</button>
        <button class="tool-btn" id="btnBringFront" type="button"><i class="bi bi-front fs-5"></i> إلى الأمام</button>
        <button class="tool-btn" id="btnRotate" type="button"><i class="bi bi-arrow-clockwise fs-5"></i> تدوير 15°</button>
        <button class="tool-btn danger" id="btnClear" type="button"><i class="bi bi-x-octagon fs-5"></i> تفريغ الكل</button>
      </div>

      <!-- بيانات العميل -->
      <div class="card border-0 shadow-sm p-3 mb-3">
        <h2 class="section-title mb-3"><i class="bi bi-person"></i> بياناتك (اختياري لكن يسرّع تواصلنا معك)</h2>
        <div class="row g-2">
          <div class="col-md-6">
            <input type="text" id="customerName" class="form-control" placeholder="اسمك">
          </div>
          <div class="col-md-6">
            <input type="text" id="customerPhone" class="form-control" placeholder="رقم هاتفك">
          </div>
          <div class="col-12">
            <textarea id="customerNotes" class="form-control" placeholder="ملاحظات إضافية (مكان الطباعة، تفاصيل خاصة...)" rows="2"></textarea>
          </div>
        </div>
      </div>

      <!-- التصدير والإرسال -->
      <div class="d-flex flex-wrap gap-2">
        <button id="btnExport" class="btn btn-brand flex-grow-1" type="button">
          <i class="bi bi-download"></i> تصدير التصميم كصورة
        </button>
        <button id="btnWhatsapp" class="btn btn-whatsapp flex-grow-1" type="button">
          <i class="bi bi-whatsapp"></i> إرسال الطلب عبر واتساب
        </button>
      </div>
      <div id="statusMsg" class="mt-3"></div>
    </div>
  </div>
</div>

<footer class="text-center py-4 opacity-75 small">© <?= date('Y') ?> <span class="brand-name" style="font-size:1rem;"><?= htmlspecialchars($storeName) ?></span> — صُمم بحب لعملائنا</footer>

<!-- Lightbox معاينة الصورة بحجم أكبر (تُستخدم لكل الصور: منتج / تصميم مقترح / تصميم مرفوع / التصميم الحالي) -->
<div id="previewLightbox" class="preview-lightbox">
  <button class="preview-close" id="previewCloseBtn" type="button">&times;</button>
  <img id="previewLightboxImg" src="" alt="معاينة">
  <div class="preview-actions" id="previewActions"></div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.0/fabric.min.js"></script>
<script>
  const BASE_URL = "<?= BASE_URL ?>";
  const WHATSAPP_NUMBER = "<?= htmlspecialchars($whatsappNumber) ?>";
</script>
<script src="assets/js/designer.js?v=<?= @filemtime(__DIR__ . '/assets/js/designer.js') ?: time() ?>"></script>
</body>
</html>
