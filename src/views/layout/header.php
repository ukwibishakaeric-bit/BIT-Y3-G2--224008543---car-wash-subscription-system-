<?php
$currentUser = Auth::user();
$flash = Flash::get();
$csrf = Csrf::token();
$isAdminUser = $currentUser && (($currentUser['role'] ?? '') === 'admin');
$currentRoute = $_GET['route'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SparkleRide | Car Wash Subscription System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a href="index.php?route=home" class="brand">SparkleRide CarWash</a>
        <nav class="main-nav">
            <a href="index.php?route=home">Home</a>
            <a href="index.php?route=home#about-us">About Us</a>
            <a href="index.php?route=home#featured-plans">Featured Plans</a>
            <a href="index.php?route=home#legal-section">Terms &amp; Privacy</a>

            <?php if ($currentUser): ?>
                <?php if ($isAdminUser): ?>
                    <a href="index.php?route=admin-dashboard">Admin Dashboard</a>
                <?php else: ?>
                    <a href="index.php?route=customer-dashboard">Customer Dashboard</a>
                <?php endif; ?>

                <<a href="index.php?route=profile" class="user-badge" title="View & Edit Profile">
    <?= htmlspecialchars((string) ($currentUser['username'] ?? 'User')) ?> • My Profile
</a>
                <form method="POST" action="index.php?route=logout" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn-link">Logout</button>
                </form>
            <?php else: ?>
                <a href="index.php?route=login" class="nav-btn nav-btn-outline">Login</a>
                <a href="index.php?route=register" class="nav-btn nav-btn-solid">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="<?= $currentRoute === 'home' ? 'home-main' : 'container main-content' ?>">
    <?php if ($flash): ?>
        <div class="<?= $currentRoute === 'home' ? 'container' : '' ?>" style="padding-top: 16px;">
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        </div>
    <?php endif; ?>