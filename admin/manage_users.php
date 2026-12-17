<?php
/**
 * LostLink - Admin Manage Registered Students
 */
$pageTitle = 'Manage Students – Admin LostLink';
$adminPage = 'users';
require_once __DIR__ . '/_header.php';

$pdo = getDB();

// Handle Delete Student Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_user') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Invalid security token.');
        redirect(BASE_URL . '/admin/manage_users.php');
    }

    $userId = isset($_POST['user_id']) && ctype_digit((string)$_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    $userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $targetUser = $userStmt->fetch();

    if (!$targetUser) {
        set_flash('error', 'Student account not found.');
    } else {
        // Delete uploaded images belonging to this student's items before cascade delete
        $imgStmt = $pdo->prepare('SELECT image_path FROM items WHERE user_id = ? AND image_path IS NOT NULL');
        $imgStmt->execute([$userId]);
        foreach ($imgStmt->fetchAll() as $row) {
            delete_uploaded_image($row['image_path']);
        }

        $delStmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $delStmt->execute([$userId]);
        set_flash('info', 'Student "' . $targetUser['name'] . '" and their reports have been removed.');
    }
    redirect(BASE_URL . '/admin/manage_users.php');
}

$search = trim($_GET['q'] ?? '');
$params = [];
$where  = '';
if ($search !== '') {
    $where    = 'WHERE u.name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?';
    $like     = '%' . $search . '%';
    $params   = [$like, $like, $like];
}

$sql = "SELECT
            u.*,
            COUNT(i.id) AS total_reports,
            SUM(CASE WHEN i.status = 'Recovered' THEN 1 ELSE 0 END) AS recovered_reports
        FROM users u
        LEFT JOIN items i ON i.user_id = u.id
        $where
        GROUP BY u.id
        ORDER BY u.created_at DESC, u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
?>

<div class="container">
    <div class="panel-header" style="margin-bottom:1.25rem;">
        <div>
            <h1 style="margin:0 0 0.25rem; font-size:1.75rem;">Registered Students</h1>
            <p style="margin:0; color:var(--ink-600);">View all student accounts and their lost &amp; found reporting activity.</p>
        </div>
    </div>

    <form method="GET" action="" class="filter-panel">
        <div class="filter-grid filter-grid-2">
            <div class="form-group">
                <label class="form-label" for="q">Search Students</label>
                <input type="text" id="q" name="q" class="form-control"
                       placeholder="Search by student name, email, or student ID..." value="<?= e($search) ?>">
            </div>
            <div class="action-group">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Students List (<?= count($students) ?>)</h2>
        </div>

        <?php if (empty($students)): ?>
            <p style="color:var(--ink-600); margin:0;">No students found matching your search.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student Name</th>
                            <th>Student ID</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Reports (Recovered)</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $st): ?>
                            <tr>
                                <td class="mono-id">#<?= (int)$st['id'] ?></td>
                                <td><strong><?= e($st['name']) ?></strong></td>
                                <td><span class="badge badge-category mono-id"><?= e($st['student_id']) ?></span></td>
                                <td><?= e($st['email']) ?></td>
                                <td><?= e($st['phone']) ?></td>
                                <td>
                                    <?= (int)$st['total_reports'] ?> total
                                    (<?= (int)$st['recovered_reports'] ?> recovered)
                                </td>
                                <td><?= e(date('d M Y', strtotime($st['created_at']))) ?></td>
                                <td>
                                    <form method="POST" action="" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= (int)$st['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                data-confirm="Delete student '<?= e($st['name']) ?>' and all of their item reports?">
                                            Remove
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
