<?php
/**
 * LostLink - Admin Login Page
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_admin_logged_in()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$errors     = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $errors[] = 'Please enter your admin username/email and password.';
        } else {
            $pdo  = getDB();
            $stmt = $pdo->prepare('SELECT * FROM admin WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$identifier, $identifier]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                login_admin($admin);
                set_flash('success', 'Signed in as ' . $admin['full_name'] . '.');
                redirect(BASE_URL . '/admin/dashboard.php');
            } else {
                $errors[] = 'Invalid administrator credentials.';
            }
        }
    }
}

$pageTitle = 'Admin Login – LostLink';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Administrator Login</h1>
        <p>Restricted access for campus Lost &amp; Found administrators.</p>
    </div>
</section>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2 class="auth-title">Admin Portal Sign In</h2>
        <p class="auth-subtitle">
            Student accounts cannot access administrative dashboards.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="identifier">Username or Admin Email <span class="req">*</span></label>
                <input type="text" id="identifier" name="identifier" class="form-control" required
                       placeholder="e.g., admin or admin@lostlink.edu" value="<?= e($identifier) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required
                       placeholder="Enter admin password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Access Admin Dashboard</button>
        </form>

        <div class="demo-credentials">
            <strong>Demo Admin Account:</strong><br>
            Username: <code>admin</code> (or <code>admin@lostlink.edu</code>)<br>
            Password: <code>Admin@123</code>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
