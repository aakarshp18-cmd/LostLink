<?php
/**
 * LostLink - Student Registration Page
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_student_logged_in()) {
    redirect(BASE_URL . '/dashboard.php');
}

$errors = [];
$old    = [
    'name'       => '',
    'email'      => '',
    'student_id' => '',
    'phone'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $name            = trim($_POST['name'] ?? '');
        $email           = strtolower(trim($_POST['email'] ?? ''));
        $studentId       = strtoupper(trim($_POST['student_id'] ?? ''));
        $phone           = trim($_POST['phone'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $old = [
            'name'       => $name,
            'email'      => $email,
            'student_id' => $studentId,
            'phone'      => $phone,
        ];

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Full name must be between 2 and 100 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid campus email address.';
        }
        if ($studentId === '' || !preg_match('/^[A-Za-z0-9\-_]{3,50}$/', $studentId)) {
            $errors[] = 'Student ID must be 3-50 characters (letters, numbers, hyphens).';
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $pdo = getDB();

            // Check duplicate email or student ID
            $checkStmt = $pdo->prepare('SELECT id, email, student_id FROM users WHERE email = ? OR student_id = ? LIMIT 1');
            $checkStmt->execute([$email, $studentId]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                if (strcasecmp($existing['email'], $email) === 0) {
                    $errors[] = 'An account with this email address is already registered.';
                }
                if (strcasecmp($existing['student_id'], $studentId) === 0) {
                    $errors[] = 'This Student ID is already registered.';
                }
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (name, email, student_id, phone, password) VALUES (?, ?, ?, ?, ?)'
                );
                $insertStmt->execute([$name, $email, $studentId, $phone, $hashedPassword]);

                $newUserId = (int)$pdo->lastInsertId();
                login_student([
                    'id'         => $newUserId,
                    'name'       => $name,
                    'email'      => $email,
                    'student_id' => $studentId,
                    'phone'      => $phone,
                ]);

                set_flash('success', 'Welcome to LostLink, ' . $name . '! Your student account is ready.');
                redirect(BASE_URL . '/dashboard.php');
            }
        }
    }
}

$pageTitle  = 'Student Registration – LostLink';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Student Registration</h1>
        <p>Join LostLink with your campus details to report lost or found items and track smart matches.</p>
    </div>
</section>

<div class="auth-wrapper">
    <div class="auth-card">
        <h2 class="auth-title">Create Your Student Account</h2>
        <p class="auth-subtitle">
            Already registered? <a href="<?= e(BASE_URL) ?>/login.php">Sign in here</a>.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <strong>Please fix the following issues:</strong>
                    <ul class="error-list">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="registerForm" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="name">Full Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="form-control" required maxlength="100"
                       placeholder="e.g., Aarav Sharma" value="<?= e($old['name']) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Campus Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" class="form-control" required maxlength="150"
                       placeholder="e.g., aarav.sharma@campus.edu" value="<?= e($old['email']) ?>">
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="student_id">Student ID <span class="req">*</span></label>
                    <input type="text" id="student_id" name="student_id" class="form-control" required maxlength="50"
                           placeholder="e.g., STU2024055" value="<?= e($old['student_id']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number <span class="req">*</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control" required maxlength="20"
                           placeholder="e.g., 9876543210" value="<?= e($old['phone']) ?>">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" class="form-control" required minlength="6"
                           placeholder="At least 6 characters">
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password <span class="req">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6"
                           placeholder="Re-enter password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Student Account</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
