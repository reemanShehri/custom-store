-- ============================================
-- قاعدة بيانات متجر تصميم المنتجات (Custom Store)
-- استوردها من phpMyAdmin: أنشئ قاعدة بيانات باسم custom_store ثم استورد هذا الملف
-- ============================================

CREATE DATABASE IF NOT EXISTS custom_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE custom_store;

-- جدول الأدمن
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- كلمة المرور الافتراضية: admin123 (مشفرة bcrypt)
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$CVfQ/4XpkpQ7gtULZHXSXemTA3f91IbaPET9eaGenVIjEyy6QilGe');

-- جدول المنتجات
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    base_image VARCHAR(255) NOT NULL, -- صورة المنتج الأساسية اللي بتنعرض بالكانفا
    price DECIMAL(10,2) DEFAULT 0,
    print_area_x INT DEFAULT 100,      -- إحداثيات منطقة الطباعة المسموحة (اختياري لتوجيه المستخدم)
    print_area_y INT DEFAULT 100,
    print_area_width INT DEFAULT 200,
    print_area_height INT DEFAULT 200,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ألوان كل منتج
CREATE TABLE product_colors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    color_name VARCHAR(50) NOT NULL,
    color_hex VARCHAR(10) NOT NULL,
    color_image VARCHAR(255) DEFAULT NULL, -- صورة المنتج بهذا اللون (اختياري، لو فاضي بتستخدم base_image)
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- مقاسات كل منتج
CREATE TABLE product_sizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size_name VARCHAR(20) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- تصاميم مقترحة يرفعها الأدمن ليختار منها المستخدم (اسمها "التصاميم المتوفرة للزبائن")
CREATE TABLE suggested_designs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) DEFAULT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- الطلبات
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    color_name VARCHAR(50) DEFAULT NULL,
    size_name VARCHAR(20) DEFAULT NULL,
    final_design_image VARCHAR(255) NOT NULL, -- الصورة النهائية المصدّرة من الكانفا
    customer_name VARCHAR(100) DEFAULT NULL,
    customer_phone VARCHAR(30) DEFAULT NULL,
    notes TEXT,
    status ENUM('pending','processing','ready','completed','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- إعدادات عامة (رقم واتساب المتجر، إلخ)
CREATE TABLE settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(255)
);

INSERT INTO settings (setting_key, setting_value) VALUES
('whatsapp_number', '9627XXXXXXXX'),
('store_name', 'عزوز شوب'),
('removebg_api_key', ''),
('suggested_designs_enabled', '1');

-- بيانات تجريبية: منتج تيشيرت
INSERT INTO products (name, description, base_image, price) VALUES
('تيشيرت قطن أساسي', 'تيشيرت قطن 100% مريح، مناسب للطباعة والتصميم الخاص', 'uploads/products/sample-tshirt.png', 8.500);

INSERT INTO product_colors (product_id, color_name, color_hex) VALUES
(1, 'أبيض', '#FFFFFF'),
(1, 'أسود', '#000000'),
(1, 'كحلي', '#1F2A44');

INSERT INTO product_sizes (product_id, size_name) VALUES
(1, 'S'), (1, 'M'), (1, 'L'), (1, 'XL'), (1, 'XXL'), (1, 'XXXL');
