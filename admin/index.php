<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>تسجيل دخول الإدارة</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<style>
    body { background: linear-gradient(135deg,#1F2A44,#3B4A6B); min-height:100vh; display:flex; align-items:center; font-family: 'Segoe UI', Tahoma, sans-serif; }
    .login-card { max-width: 400px; margin:auto; border-radius:16px; border:none; box-shadow:0 20px 50px rgba(0,0,0,.3); }
    .login-card .card-header { background:#1F2A44; color:#fff; border-radius:16px 16px 0 0; text-align:center; padding:2rem 1rem; }
    .btn-primary { background:#1F2A44; border:none; }
    .btn-primary:hover { background:#D97757; }
</style>
</head>
<body>
<div class="container">
    <div class="card login-card">
        <div class="card-header">
            <h4 class="mb-0">🎨 لوحة تحكم المتجر</h4>
            <small>سجّل دخولك لإدارة المنتجات والطلبات</small>
        </div>
        <div class="card-body p-4">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">اسم المستخدم</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2">دخول</button>
            </form>
            <p class="text-muted small mt-3 mb-0 text-center">افتراضياً: admin / admin123</p>
        </div>
    </div>
</div>
</body>
</html>
