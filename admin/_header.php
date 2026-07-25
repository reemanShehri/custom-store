<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>لوحة التحكم - <?= htmlspecialchars($page_title ?? '') ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?: time() ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark admin-navbar">
  <div class="container-fluid px-4">
    <a class="navbar-brand fw-bold" href="dashboard.php">🎨 لوحة التحكم</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= $current=='dashboard.php'?'active':'' ?>" href="dashboard.php"><i class="bi bi-speedometer2"></i> الرئيسية</a></li>
        <li class="nav-item"><a class="nav-link <?= $current=='products.php'?'active':'' ?>" href="products.php"><i class="bi bi-box-seam"></i> المنتجات</a></li>
        <li class="nav-item"><a class="nav-link <?= $current=='designs.php'?'active':'' ?>" href="designs.php"><i class="bi bi-images"></i> التصاميم المقترحة</a></li>
        <li class="nav-item"><a class="nav-link <?= $current=='orders.php'?'active':'' ?>" href="orders.php"><i class="bi bi-receipt"></i> الطلبات</a></li>
        <li class="nav-item"><a class="nav-link <?= $current=='settings.php'?'active':'' ?>" href="settings.php"><i class="bi bi-gear"></i> الإعدادات</a></li>
      </ul>
      <span class="navbar-text text-light me-3">أهلاً، <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
      <a href="logout.php" class="btn btn-sm btn-outline-light">خروج</a>
    </div>
  </div>
</nav>
<div class="container-fluid px-4 py-4">
