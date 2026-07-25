-- ============================================
-- ملف ترحيل (Migration) — نفّذه فقط إذا كنت ركّبت المشروع سابقاً
-- ولا تريد إعادة استيراد database.sql وفقدان بياناتك الحالية.
-- إذا كان هذا أول تركيب للمشروع، تجاهل هذا الملف تماماً واستورد database.sql فقط.
-- ============================================

USE custom_store;

-- 1) إضافة خاصية إخفاء/إظهار كل تصميم مقترح على حدة
ALTER TABLE suggested_designs
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1;

-- 2) إعداد تفعيل/إخفاء قائمة "التصاميم المتوفرة للزبائن" كاملة
INSERT INTO settings (setting_key, setting_value)
VALUES ('suggested_designs_enabled', '1')
ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- 3) تحديث اسم المتجر (اختياري - نفّذها فقط إذا بدك تسمي المتجر "عزوز شوب")
UPDATE settings SET setting_value = 'عزوز شوب' WHERE setting_key = 'store_name';
