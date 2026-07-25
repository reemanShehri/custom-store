/* ==========================================================
   designer.js — منطق واجهة "اصنع منتجك"
   يعتمد على Fabric.js لإدارة الكانفا (سحب/إفلات/تكبير/تدوير)
   + معاينة إلزامية لأي صورة قبل إضافتها على المنتج
   ========================================================== */

let canvas;
let allProducts = [];
let activeProduct = null;
let activeColor = null;
let activeSize = null;
let productImageObj = null; // عنصر صورة المنتج الأساسية على الكانفا (ثابت، غير قابل للتحديد)
let myUploadedDesigns = []; // {path, url}
let undoStack = [];
let isRestoringState = false;

// مؤشر مخصص أكبر من الافتراضي لمنطقة تصميم المنتج فقط (كانفا Fabric)
const CUSTOM_CURSOR = "url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2240%22 height=%2240%22 viewBox=%220 0 40 40%22><circle cx=%2220%22 cy=%2220%22 r=%2210%22 fill=%22%232F8F8B%22 fill-opacity=%220.25%22 stroke=%22%231F2A44%22 stroke-width=%222%22/><circle cx=%2220%22 cy=%2220%22 r=%223%22 fill=%22%231F2A44%22/></svg>') 20 20, pointer";

document.addEventListener('DOMContentLoaded', () => {
    console.log('[designer.js] بدء التحميل...');
    safeRun('initCanvas', initCanvas);
    safeRun('bindLightbox', bindLightbox);      // نربط المعاينة أولاً وبمعزل عن الباقي (أهم ميزة)
    safeRun('loadProducts', loadProducts);
    safeRun('loadSuggestedDesigns', loadSuggestedDesigns);
    safeRun('bindGlobalButtons', bindGlobalButtons);
    safeRun('bindUploadInput', bindUploadInput);
    safeRun('bindRemoveBg', bindRemoveBg);
    console.log('[designer.js] انتهى التحميل ✅');
});

/**
 * تُنفّذ أي دالة تهيئة بمعزل عن غيرها — لو صار خطأ بميزة وحدة (مثلاً رفع الصور)
 * ما بينهار باقي الموقع (زر المعاينة، الأزرار، إلخ) معها.
 */
function safeRun(name, fn) {
    try {
        fn();
    } catch (err) {
        console.error(`[designer.js] خطأ أثناء تهيئة "${name}":`, err);
    }
}

/* ================= الكانفا ================= */
function initCanvas() {
    canvas = new fabric.Canvas('designCanvas', {
        preserveObjectStacking: true,
        backgroundColor: '#ffffff',
        defaultCursor: CUSTOM_CURSOR,
        hoverCursor: CUSTOM_CURSOR,
        moveCursor: CUSTOM_CURSOR,
    });

    canvas.on('object:modified', saveUndoState);
    canvas.on('object:added', () => { if (!isRestoringState) saveUndoState(); });
}

function saveUndoState() {
    if (isRestoringState) return;
    undoStack.push(JSON.stringify(canvas.toJSON()));
    if (undoStack.length > 25) undoStack.shift();
}

function showStatus(message, type = 'info') {
    const el = document.getElementById('statusMsg');
    if (!el) return;
    const colors = { info: 'alert-info', success: 'alert-success', danger: 'alert-danger', warning: 'alert-warning' };
    el.innerHTML = `<div class="alert ${colors[type] || 'alert-info'}">${message}</div>`;
    setTimeout(() => { el.innerHTML = ''; }, 5000);
}

/* ================= Lightbox عام (معاينة قبل الإضافة) ================= */
function bindLightbox() {
    const closeBtn = document.getElementById('previewCloseBtn');
    const lightbox = document.getElementById('previewLightbox');
    const previewBtn = document.getElementById('btnPreview');

    if (!closeBtn || !lightbox || !previewBtn) {
        console.error('[bindLightbox] عنصر مفقود من الصفحة:', { closeBtn, lightbox, previewBtn });
        return;
    }

    closeBtn.addEventListener('click', closePreview);
    lightbox.addEventListener('click', (e) => {
        if (e.target.id === 'previewLightbox') closePreview();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closePreview();
    });

    // معاينة التصميم الحالي على الكانفا بحجم أكبر
    previewBtn.addEventListener('click', () => {
        console.log('[btnPreview] تم الضغط على زر المعاينة');
        if (!canvas) {
            console.error('[btnPreview] الكانفا غير جاهزة بعد');
            showStatus('الكانفا لم تُحمّل بعد، جرّب مرة أخرى بعد ثانية', 'warning');
            return;
        }
        const dataUrl = getCanvasDataUrl();
        openPreview(dataUrl, { confirmLabel: null });
    });

    console.log('[bindLightbox] تم الربط بنجاح ✅');
}

/**
 * يفتح نافذة معاينة كبيرة لأي صورة.
 * options.confirmLabel: نص زر التأكيد (مثلاً "إضافة على المنتج"). لو تركته null بيصير معاينة فقط (زر إغلاق فقط).
 * options.onConfirm: دالة تُنفَّذ عند الضغط على زر التأكيد.
 */
function openPreview(imageUrl, options = {}) {
    console.log('[openPreview] فتح معاينة لصورة:', imageUrl);
    const lightbox = document.getElementById('previewLightbox');
    const img = document.getElementById('previewLightboxImg');
    const actions = document.getElementById('previewActions');

    if (!lightbox || !img || !actions) {
        console.error('[openPreview] عناصر نافذة المعاينة غير موجودة بالصفحة');
        return;
    }

    img.src = imageUrl;
    actions.innerHTML = '';

    if (options.confirmLabel) {
        const confirmBtn = document.createElement('button');
        confirmBtn.type = 'button';
        confirmBtn.className = 'btn btn-brand';
        confirmBtn.textContent = options.confirmLabel;
        confirmBtn.addEventListener('click', () => {
            closePreview();
            if (typeof options.onConfirm === 'function') options.onConfirm();
        });

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-outline-secondary';
        cancelBtn.textContent = 'إلغاء';
        cancelBtn.addEventListener('click', closePreview);

        actions.appendChild(confirmBtn);
        actions.appendChild(cancelBtn);
    }

    // نضبط الظهور بطريقتين معاً (class + inline style) لضمان الظهور حتى لو تعارضت ملفات CSS
    lightbox.classList.add('open');
    lightbox.style.display = 'flex';
}

function closePreview() {
    const lightbox = document.getElementById('previewLightbox');
    if (!lightbox) return;
    lightbox.classList.remove('open');
    lightbox.style.display = 'none';
}

/* ================= تحميل المنتجات ================= */
async function loadProducts() {
    try {
        const res = await fetch(BASE_URL + '/api/get_products.php');
        const data = await res.json();
        if (!data.success) return;

        allProducts = data.products;
        const list = document.getElementById('productList');
        list.innerHTML = '';

        allProducts.forEach(p => {
            const div = document.createElement('div');
            div.className = 'product-pick text-center p-2 thumb-wrap';
            div.style.width = '130px';
            div.dataset.id = p.id;
            div.innerHTML = `
                <button type="button" class="thumb-preview-btn" title="معاينة">🔍</button>
                <img src="${p.base_image_url}" alt="${p.name}">
                <div class="small fw-semibold mt-1 px-1">${p.name}</div>
                <div class="small text-muted">${parseFloat(p.price).toFixed(2)} د.أ</div>
            `;

            const imgEl = div.querySelector('img');
            const nameEl = div.querySelector('.small.fw-semibold');
            const previewBtnEl = div.querySelector('.thumb-preview-btn');

            // الضغط على الصورة/البطاقة نفسها = اختيار المنتج مباشرة
            if (imgEl) imgEl.addEventListener('click', () => selectProduct(p));
            if (nameEl) nameEl.addEventListener('click', () => selectProduct(p));

            // الضغط على زر 🔍 = معاينة بحجم أكبر قبل الاختيار
            if (previewBtnEl) {
                previewBtnEl.addEventListener('click', (e) => {
                    e.stopPropagation();
                    console.log('[productList] معاينة منتج:', p.name);
                    openPreview(p.base_image_url, {
                        confirmLabel: 'اختيار هذا المنتج',
                        onConfirm: () => selectProduct(p),
                    });
                });
            }

            list.appendChild(div);
        });

        if (allProducts.length > 0) {
            selectProduct(allProducts[0]);
        }
    } catch (err) {
        console.error(err);
        showStatus('تعذر تحميل المنتجات، تأكد من الاتصال بالسيرفر', 'danger');
    }
}

function selectProduct(product) {
    activeProduct = product;

    document.querySelectorAll('.product-pick').forEach(el => {
        el.classList.toggle('active', el.dataset.id == product.id);
    });

    renderColors(product.colors || []);
    renderSizes(product.sizes || []);

    activeColor = (product.colors && product.colors[0]) ? product.colors[0] : null;
    activeSize = (product.sizes && product.sizes[0]) ? product.sizes[0] : null;

    loadProductOnCanvas();
}

function renderColors(colors) {
    const wrap = document.getElementById('colorList');
    wrap.innerHTML = '';
    if (colors.length === 0) {
        wrap.innerHTML = '<span class="text-muted small">لا توجد ألوان لهذا المنتج</span>';
        return;
    }
    colors.forEach((c, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'swatch-btn' + (idx === 0 ? ' active' : '');
        btn.style.background = c.color_hex;
        btn.title = c.color_name;
        btn.addEventListener('click', () => {
            document.querySelectorAll('.swatch-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeColor = c;
            loadProductOnCanvas();
        });
        wrap.appendChild(btn);
    });
}

function renderSizes(sizes) {
    const wrap = document.getElementById('sizeList');
    wrap.innerHTML = '';
    if (sizes.length === 0) {
        wrap.innerHTML = '<span class="text-muted small">لا توجد مقاسات لهذا المنتج</span>';
        return;
    }
    sizes.forEach((s, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'size-btn' + (idx === 0 ? ' active' : '');
        btn.textContent = s.size_name;
        btn.addEventListener('click', () => {
            document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeSize = s;
        });
        wrap.appendChild(btn);
    });
}

/* ================= عرض صورة المنتج كخلفية ثابتة بالكانفا ================= */
function loadProductOnCanvas() {
    if (!activeProduct) return;

    const imgUrl = (activeColor && activeColor.color_image_url) ? activeColor.color_image_url : activeProduct.base_image_url;

    // نحتفظ بكل عناصر التصميم (اللوجوهات) الحالية، ونستبدل فقط صورة المنتج بالخلفية
    const existingDesigns = canvas.getObjects().filter(o => o !== productImageObj);

    fabric.Image.fromURL(imgUrl, (img) => {
        const maxW = canvas.getWidth() * 0.85;
        const maxH = canvas.getHeight() * 0.85;
        const scale = Math.min(maxW / img.width, maxH / img.height);

        img.set({
            left: canvas.getWidth() / 2,
            top: canvas.getHeight() / 2,
            originX: 'center',
            originY: 'center',
            scaleX: scale,
            scaleY: scale,
            selectable: false,
            evented: false,
            hoverCursor: 'default',
        });

        canvas.clear();
        canvas.add(img);
        productImageObj = img;
        canvas.sendToBack(img);

        // إعادة إضافة التصاميم اللي كانت موجودة (لو المستخدم بدل لون بعد ما صمم)
        existingDesigns.forEach(obj => canvas.add(obj));

        canvas.requestRenderAll();
    }, { crossOrigin: 'anonymous' });
}

/* ================= التصاميم المقترحة ================= */
async function loadSuggestedDesigns() {
    try {
        const res = await fetch(BASE_URL + '/api/get_suggested_designs.php');
        const data = await res.json();

        const section = document.getElementById('suggestedDesignsSection');
        if (!data.success || data.enabled === false || (data.designs || []).length === 0) {
            section.classList.add('d-none');
            return;
        }
        section.classList.remove('d-none');

        const wrap = document.getElementById('suggestedDesigns');
        wrap.innerHTML = '';
        data.designs.forEach(d => {
            const col = document.createElement('div');
            col.className = 'col-4 thumb-wrap';
            col.innerHTML = `
                <button type="button" class="thumb-preview-btn" title="معاينة">🔍</button>
                <img src="${d.image_url}" class="design-thumb" title="اضغط للمعاينة والإضافة">
            `;
            // أي ضغط على الصورة (أو زر 🔍) = معاينة أولاً، ثم تأكيد الإضافة
            const openThisPreview = () => {
                console.log('[suggestedDesigns] معاينة تصميم:', d.image_url);
                openPreview(d.image_url, {
                    confirmLabel: 'إضافة على المنتج',
                    onConfirm: () => addDesignToCanvas(d.image_url),
                });
            };
            const imgEl = col.querySelector('img');
            const btnEl = col.querySelector('.thumb-preview-btn');
            if (imgEl) imgEl.addEventListener('click', openThisPreview);
            if (btnEl) btnEl.addEventListener('click', (e) => { e.stopPropagation(); openThisPreview(); });
            wrap.appendChild(col);
        });
    } catch (err) {
        console.error(err);
    }
}

function addDesignToCanvas(url) {
    fabric.Image.fromURL(url, (img) => {
        const maxSize = Math.min(canvas.getWidth(), canvas.getHeight()) * 0.35;
        const scale = Math.min(maxSize / img.width, maxSize / img.height, 1);

        img.set({
            left: canvas.getWidth() / 2,
            top: canvas.getHeight() / 2,
            originX: 'center',
            originY: 'center',
            scaleX: scale,
            scaleY: scale,
            cornerColor: '#2F8F8B',
            cornerStyle: 'circle',
            transparentCorners: false,
            borderColor: '#2F8F8B',
            hoverCursor: CUSTOM_CURSOR,
        });

        canvas.add(img);
        canvas.setActiveObject(img);
        canvas.requestRenderAll();
        showStatus('تمت إضافة التصميم على المنتج ✅', 'success');
    }, { crossOrigin: 'anonymous' });
}

/* ================= رفع تصميم خاص من جهاز المستخدم ================= */
function bindUploadInput() {
    const uploadInput = document.getElementById('designUpload');
    if (!uploadInput) return;

    uploadInput.addEventListener('change', async (e) => {
        const files = e.target.files;
        if (!files.length) return;

        const formData = new FormData();
        for (let f of files) formData.append('designs[]', f);

        showStatus('جاري رفع الصورة...', 'info');
        try {
            const res = await fetch(BASE_URL + '/api/upload_design.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (!data.success) {
                showStatus(data.message || 'فشل رفع الصورة', 'danger');
                return;
            }
            data.designs.forEach(d => myUploadedDesigns.push(d));
            renderMyUploads();
            showStatus('تم رفع الصورة، اضغط عليها بالأسفل لمعاينتها وإضافتها على المنتج ✅', 'success');

            // نفتح معاينة أول صورة مرفوعة مباشرة تسهيلاً على المستخدم (بدون إضافة تلقائية)
            const last = data.designs[data.designs.length - 1];
            openPreview(last.url, {
                confirmLabel: 'إضافة على المنتج',
                onConfirm: () => addDesignToCanvas(last.url),
            });
        } catch (err) {
            console.error(err);
            showStatus('حدث خطأ أثناء رفع الصورة', 'danger');
        }
        uploadInput.value = '';
    });
}

function renderMyUploads() {
    const wrap = document.getElementById('myUploads');
    wrap.innerHTML = '';
    myUploadedDesigns.forEach(d => {
        const col = document.createElement('div');
        col.className = 'col-4 thumb-wrap';
        col.innerHTML = `
            <button type="button" class="thumb-preview-btn" title="معاينة">🔍</button>
            <img src="${d.url}" class="design-thumb" title="اضغط للمعاينة والإضافة">
        `;
        const openThisPreview = () => {
            openPreview(d.url, {
                confirmLabel: 'إضافة على المنتج',
                onConfirm: () => addDesignToCanvas(d.url),
            });
        };
        const imgEl = col.querySelector('img');
        const btnEl = col.querySelector('.thumb-preview-btn');
        if (imgEl) imgEl.addEventListener('click', openThisPreview);
        if (btnEl) btnEl.addEventListener('click', (e) => { e.stopPropagation(); openThisPreview(); });
        wrap.appendChild(col);
    });
}

/* ================= إزالة خلفية آخر صورة مرفوعة ================= */
function bindRemoveBg() {
    const removeBgBtn = document.getElementById('removeBgBtn');
    if (!removeBgBtn) return;

    removeBgBtn.addEventListener('click', async () => {
        if (myUploadedDesigns.length === 0) {
            showStatus('ارفع صورة أولاً قبل تفريغ الخلفية', 'warning');
            return;
        }
        const last = myUploadedDesigns[myUploadedDesigns.length - 1];

        showStatus('جاري تفريغ الخلفية...', 'info');
        try {
            const imgRes = await fetch(last.url);
            const blob = await imgRes.blob();
            const formData = new FormData();
            formData.append('image', blob, 'design.png');

            const res = await fetch(BASE_URL + '/api/remove_background.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                myUploadedDesigns.push({ path: data.path, url: data.url });
                renderMyUploads();
                showStatus('تم تفريغ الخلفية، اضغط على الصورة الجديدة بالأسفل لمعاينتها وإضافتها ✅', 'success');
                openPreview(data.url, {
                    confirmLabel: 'إضافة على المنتج',
                    onConfirm: () => addDesignToCanvas(data.url),
                });
            } else if (data.fallback) {
                showStatus('لا توجد خدمة تفريغ خلفية مفعّلة داخل الموقع حالياً. سيتم فتح remove.bg لك — بعد التفريغ، نزّل الصورة وارفعها هنا من جديد.', 'warning');
                window.open(data.fallback_url, '_blank');
            } else {
                showStatus(data.message || 'فشل تفريغ الخلفية', 'danger');
            }
        } catch (err) {
            console.error(err);
            showStatus('حدث خطأ أثناء تفريغ الخلفية', 'danger');
        }
    });
}

/* ================= أدوات التحكم بالكانفا (تراجع/حذف/تدوير/ترتيب/تفريغ) ================= */
function bindGlobalButtons() {
    const ids = ['btnDelete', 'btnBringFront', 'btnRotate', 'btnClear', 'btnUndo', 'btnExport', 'btnWhatsapp'];
    const missing = ids.filter(id => !document.getElementById(id));
    if (missing.length) {
        console.error('[bindGlobalButtons] أزرار مفقودة من الصفحة:', missing);
    }

    document.getElementById('btnDelete')?.addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (obj && obj !== productImageObj) {
            canvas.remove(obj);
            canvas.discardActiveObject();
            canvas.requestRenderAll();
            saveUndoState();
        } else {
            showStatus('اختر عنصر (تصميم) من المنتج أولاً لحذفه', 'warning');
        }
    });

    document.getElementById('btnBringFront')?.addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (obj) {
            canvas.bringToFront(obj);
            canvas.requestRenderAll();
            saveUndoState();
        } else {
            showStatus('اختر عنصر أولاً', 'warning');
        }
    });

    document.getElementById('btnRotate')?.addEventListener('click', () => {
        const obj = canvas.getActiveObject();
        if (obj) {
            const newAngle = ((obj.angle || 0) + 15) % 360;
            obj.set({ angle: newAngle });
            obj.setCoords();
            canvas.requestRenderAll();
            saveUndoState();
        } else {
            showStatus('اختر عنصر أولاً لتدويره', 'warning');
        }
    });

    document.getElementById('btnClear')?.addEventListener('click', () => {
        if (!confirm('هل تريد مسح كل التصاميم المضافة على المنتج؟')) return;
        canvas.getObjects().filter(o => o !== productImageObj).forEach(o => canvas.remove(o));
        canvas.discardActiveObject();
        canvas.requestRenderAll();
        undoStack = [];
        saveUndoState();
    });

    document.getElementById('btnUndo')?.addEventListener('click', () => {
        if (undoStack.length <= 1) {
            showStatus('لا يوجد المزيد للتراجع عنه', 'warning');
            return;
        }
        undoStack.pop(); // إزالة الحالة الحالية
        const prevState = undoStack[undoStack.length - 1];
        isRestoringState = true;
        canvas.loadFromJSON(prevState, () => {
            const bgImg = canvas.getObjects().find(o => o.selectable === false);
            if (bgImg) {
                productImageObj = bgImg;
                canvas.sendToBack(bgImg);
            }
            canvas.requestRenderAll();
            isRestoringState = false;
        });
    });

    document.getElementById('btnExport')?.addEventListener('click', exportDesignImage);
    document.getElementById('btnWhatsapp')?.addEventListener('click', sendOrderViaWhatsapp);
}

/* ================= تصدير الصورة ================= */
function getCanvasDataUrl() {
    return canvas.toDataURL({ format: 'png', quality: 1, multiplier: 2 });
}

function exportDesignImage() {
    const dataUrl = getCanvasDataUrl();
    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = 'my-design-' + Date.now() + '.png';
    link.click();
    showStatus('تم تصدير الصورة، تفقد مجلد التنزيلات 📥', 'success');
}

/* ================= حفظ الطلب + إرسال واتساب ================= */
async function sendOrderViaWhatsapp() {
    if (!activeProduct) {
        showStatus('اختر منتج أولاً', 'warning');
        return;
    }
    if (!WHATSAPP_NUMBER) {
        showStatus('لم يتم ضبط رقم الواتساب من الإدارة بعد', 'danger');
        return;
    }

    const dataUrl = getCanvasDataUrl();
    const customerName = document.getElementById('customerName').value.trim();
    const customerPhone = document.getElementById('customerPhone').value.trim();
    const notes = document.getElementById('customerNotes').value.trim();

    showStatus('جاري تجهيز الطلب...', 'info');

    try {
        const res = await fetch(BASE_URL + '/api/save_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                product_id: activeProduct.id,
                product_name: activeProduct.name,
                color_name: activeColor ? activeColor.color_name : null,
                size_name: activeSize ? activeSize.size_name : null,
                final_image: dataUrl,
                customer_name: customerName || null,
                customer_phone: customerPhone || null,
                notes: notes || null,
            }),
        });
        const data = await res.json();

        if (!data.success) {
            showStatus(data.message || 'فشل حفظ الطلب', 'danger');
            return;
        }

        // بناء نص رسالة الواتساب تلقائياً بكل تفاصيل الطلب (Order History مسجّل بالفعل بلوحة التحكم)
        let message = `مرحباً، أرغب بطلب المنتج التالي:\n\n`;
        message += `🛍️ المنتج: ${activeProduct.name}\n`;
        if (activeColor) message += `🎨 اللون: ${activeColor.color_name}\n`;
        if (activeSize) message += `📏 المقاس: ${activeSize.size_name}\n`;
        message += `🔖 كود الطلب: ${data.order_code}\n`;
        if (customerName) message += `👤 الاسم: ${customerName}\n`;
        if (notes) message += `📝 ملاحظات: ${notes}\n`;
        message += `\n🖼️ صورة التصميم النهائي:\n${data.image_url}`;

        const waUrl = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;
        window.open(waUrl, '_blank');
        showStatus('تم حفظ طلبك بنجاح، سيتم فتح واتساب لإرسال التفاصيل ✅', 'success');
    } catch (err) {
        console.error(err);
        showStatus('حدث خطأ أثناء إرسال الطلب', 'danger');
    }
}
