<?php
/**
 * LostLink - Student Login Page
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_student_logged_in()) {
    redirect(BASE_URL . '/dashboard.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errors[] = 'Please enter a valid email and password.';
        } else {
            $pdo  = getDB();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                login_student($user);
                set_flash('success', 'Welcome back, ' . $user['name'] . '!');

                // Only allow safe local redirects
                $redirectTarget = $_GET['redirect'] ?? '';
                if ($redirectTarget !== '' && strpos($redirectTarget, '/') === 0 && strpos($redirectTarget, '//') !== 0) {
                    redirect($redirectTarget);
                }
                redirect(BASE_URL . '/dashboard.php');
            } else {
                $errors[] = 'Invalid email address or password.';
            }
        }
    }
}

$pageTitle  = 'Student Login – LostLink';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Student Login</h1>
        <p>Sign in to manage your lost &amp; found reports, check suggested matches, and mark recovered items.</p>
    </div>
</section>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2 class="auth-title">Welcome Back</h2>
        <p class="auth-subtitle">
            New to LostLink? <a href="<?= e(BASE_URL) ?>/register.php">Register as a student</a>.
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
                <label class="form-label" for="email">Campus Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="form-control" required
                       placeholder="e.g., aarav.sharma@campus.edu" value="<?= e($email) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password" class="form-control" required
                       placeholder="Enter your password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In to Dashboard</button>
        </form>

        <div class="demo-credentials">
            <strong>Demo Student Account:</strong><br>
            Email: <code>aarav.sharma@campus.edu</code><br>
            Password: <code>Student@123</code>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
