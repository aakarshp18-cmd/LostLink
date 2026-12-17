<?php
/**
 * LostLink - Shared Public & Student Page Header
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$pageTitle       = $pageTitle ?? 'LostLink – Campus Lost & Found Portal';
$pageDescription = $pageDescription ?? 'LostLink helps campus students report missing or found belongings immediately and match items by category, location, and date.';
$activePage      = $activePage ?? '';
$student         = current_student();
$flash           = get_flash();
$scheme          = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host            = $_SERVER['HTTP_HOST'] ?? 'localhost';
$previewImageUrl = $scheme . '://' . $host . BASE_URL . '/assets/images/og-preview.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#0a0f0d">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:image" content="<?= e($previewImageUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($pageDescription) ?>">
    <meta name="twitter:image" content="<?= e($previewImageUrl) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(BASE_URL) ?>/assets/images/logo.svg">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <a href="<?= e(BASE_URL) ?>/index.php" class="brand-logo" aria-label="LostLink Home">
                <img src="<?= e(BASE_URL) ?>/assets/images/logo.svg" alt="LostLink Logo" class="brand-icon">
                <div class="brand-text">
                    <span class="brand-name">Lost<span>Link</span></span>
                    <span class="brand-tag">Campus Lost &amp; Found</span>
                </div>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="main-nav" id="mainNav">
                <ul class="nav-links" id="primaryNavLinks">
                    <li>
                        <a href="<?= e(BASE_URL) ?>/index.php#home" data-scroll-target="home" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
                    </li>
                    <li>
                        <a href="<?= e(BASE_URL) ?>/index.php#browse" data-scroll-target="browse" class="<?= $activePage === 'browse' ? 'active' : '' ?>">Browse Items</a>
                    </li>
                    <li>
                        <a href="<?= e(BASE_URL) ?>/index.php#matches" data-scroll-target="matches" class="<?= $activePage === 'matches' ? 'active' : '' ?>">
                            Suggested Matches
                        </a>
                    </li>
                    <li>
                        <a href="<?= e(BASE_URL) ?>/report_lost.php" class="<?= $activePage === 'report_lost' ? 'active' : '' ?>">Report Lost</a>
                    </li>
                    <li>
                        <a href="<?= e(BASE_URL) ?>/report_found.php" class="<?= $activePage === 'report_found' ? 'active' : '' ?>">Report Found</a>
                    </li>
                </ul>

                <div class="nav-actions">
                    <?php if ($student): ?>
                        <a href="<?= e(BASE_URL) ?>/dashboard.php" class="btn btn-soft-primary btn-sm <?= $activePage === 'dashboard' ? 'active-btn' : '' ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                            Dashboard
                        </a>
                        <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
                    <?php else: ?>
                        <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-ghost btn-sm <?= $activePage === 'login' ? 'active-btn' : '' ?>">Login</a>
                        <a href="<?= e(BASE_URL) ?>/register.php" class="btn btn-primary btn-sm <?= $activePage === 'register' ? 'active-btn' : '' ?>">Register</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="container flash-wrapper">
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <div class="alert-content">
                    <span><?= e($flash['message']) ?></span>
                </div>
                <button type="button" class="alert-close" aria-label="Dismiss notification">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <main class="main-content">
