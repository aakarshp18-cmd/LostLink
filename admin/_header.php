<?php
/**
 * LostLink - Shared Admin Portal Header
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin_login();

$admin      = current_admin();
$adminPage  = $adminPage ?? 'dashboard';
$pageTitle  = $pageTitle ?? 'Admin Dashboard – LostLink';
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="LostLink Administrator Portal for managing campus lost and found items and student accounts.">
    <meta name="theme-color" content="#0a0f0d">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(BASE_URL) ?>/assets/images/logo.svg">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
    <header class="admin-header">
        <div class="container admin-nav-wrap">
            <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="admin-brand">
                <img src="<?= e(BASE_URL) ?>/assets/images/logo.svg" alt="LostLink" style="width:34px;height:34px;">
                <span>LostLink Admin</span>
            </a>

            <nav class="admin-nav-links">
                <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="<?= $adminPage === 'dashboard' ? 'active' : '' ?>">Overview</a>
                <a href="<?= e(BASE_URL) ?>/admin/manage_items.php" class="<?= $adminPage === 'items' ? 'active' : '' ?>">Manage Items</a>
                <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="<?= $adminPage === 'users' ? 'active' : '' ?>">Manage Students</a>
                <a href="<?= e(BASE_URL) ?>/index.php">Public Portal</a>
                <a href="<?= e(BASE_URL) ?>/logout.php?role=admin" class="admin-logout-link">Logout (<?= e($admin['username']) ?>)</a>
            </nav>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="container flash-wrapper">
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <main class="main-content" style="padding-top:2rem;">
