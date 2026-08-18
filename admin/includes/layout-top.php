<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
require_admin();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>Aurelle House Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">Aurelle House</div>
    <nav>
      <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Overview</a>
      <a href="products.php" class="<?= $currentPage === 'products.php' ? 'active' : '' ?>">Products</a>
      <a href="categories.php" class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>">Categories</a>
      <a href="orders.php" class="<?= $currentPage === 'orders.php' ? 'active' : '' ?>">Orders</a>
      <a href="coupons.php" class="<?= $currentPage === 'coupons.php' ? 'active' : '' ?>">Coupons</a>
      <a href="reviews.php" class="<?= $currentPage === 'reviews.php' ? 'active' : '' ?>">Reviews</a>
      <a href="change-password.php" class="<?= $currentPage === 'change-password.php' ? 'active' : '' ?>">Change Password</a>
    </nav>
    <a href="logout.php" class="admin-logout">Sign out (<?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?>)</a>
  </aside>
  <main class="admin-main">
