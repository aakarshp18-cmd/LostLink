<?php
/**
 * LostLink - Logout Handler
 */
require_once __DIR__ . '/includes/auth.php';

$role = $_GET['role'] ?? 'student';

if ($role === 'admin') {
    logout_admin();
    set_flash('info', 'You have been signed out from the Admin Portal.');
    redirect(BASE_URL . '/admin/login.php');
}

logout_student();
set_flash('info', 'You have been signed out successfully.');
redirect(BASE_URL . '/index.php');
