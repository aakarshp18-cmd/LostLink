<?php
/**
 * LostLink - Admin Manage Items (View, Filter, Update Status, Delete Fake/Inappropriate Reports)
 */
$pageTitle = 'Manage Items – Admin LostLink';
$adminPage = 'items';
require_once __DIR__ . '/_header.php';

$pdo = getDB();

// Handle Admin Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Invalid security token.');
        redirect(BASE_URL . '/admin/manage_items.php');
    }

    $action = $_POST['action'] ?? '';
    $itemId = isset($_POST['item_id']) && ctype_digit((string)$_POST['item_id']) ? (int)$_POST['item_id'] : 0;

    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();

    if (!$item) {
        set_flash('error', 'Item report not found.');
        redirect(BASE_URL . '/admin/manage_items.php');
    }

    if ($action === 'update_status') {
        $newStatus = $_POST['status'] ?? '';
        if (in_array($newStatus, ['Active', 'Matched', 'Recovered'], true)) {
            $upd = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
            $upd->execute([$newStatus, $itemId]);
            set_flash('success', 'Status for "' . $item['item_name'] . '" updated to ' . $newStatus . '.');
        }
        redirect(BASE_URL . '/admin/manage_items.php');
    }

    if ($action === 'delete_item') {
        $del = $pdo->prepare('DELETE FROM items WHERE id = ?');
        $del->execute([$itemId]);
        delete_uploaded_image($item['image_path']);
        set_flash('info', 'Report #' . $itemId . ' ("' . $item['item_name'] . '") has been deleted.');
        redirect(BASE_URL . '/admin/manage_items.php');
    }
}

// Filters
$search   = trim($_GET['q'] ?? '');
$type     = trim($_GET['type'] ?? '');
$category = trim($_GET['category'] ?? '');
$status   = trim($_GET['status'] ?? '');

$conditions = [];
$params     = [];

if ($search !== '') {
    $conditions[] = '(items.item_name LIKE ? OR items.location LIKE ? OR users.name LIKE ?)';
    $like         = '%' . $search . '%';
    $params[]     = $like;
    $params[]     = $like;
    $params[]     = $like;
}
if (in_array($type, ['lost', 'found'], true)) {
    $conditions[] = 'items.type = ?';
    $params[]     = $type;
}
if (in_array($category, LOSTLINK_CATEGORIES, true)) {
    $conditions[] = 'items.category = ?';
    $params[]     = $category;
}
if (in_array($status, ['Active', 'Matched', 'Recovered'], true)) {
    $conditions[] = 'items.status = ?';
    $params[]     = $status;
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
$stmt     = $pdo->prepare(
    "SELECT items.*, users.name AS reporter_name, users.email AS reporter_email
     FROM items
     INNER JOIN users ON users.id = items.user_id
     $whereSql
     ORDER BY items.created_at DESC, items.id DESC"
);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>

<div class="container">
    <div class="panel-header" style="margin-bottom:1.25rem;">
        <div>
            <h1 style="margin:0 0 0.25rem; font-size:1.75rem;">Manage Reported Items</h1>
            <p style="margin:0; color:var(--ink-600);">Review all lost and found reports, update statuses, or remove inappropriate/fake entries.</p>
        </div>
    </div>

    <form method="GET" action="" class="filter-panel">
        <div class="filter-grid">
            <div class="form-group">
                <label class="form-label" for="q">Search Item / Location / Student</label>
                <input type="text" id="q" name="q" class="form-control" placeholder="Search..." value="<?= e($search) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="type">Type</label>
                <select id="type" name="type" class="form-control">
                    <option value="">All Types</option>
                    <option value="lost" <?= $type === 'lost' ? 'selected' : '' ?>>Lost</option>
                    <option value="found" <?= $type === 'found' ? 'selected' : '' ?>>Found</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="category">Category</label>
                <select id="category" name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach (LOSTLINK_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <?php foreach (['Active', 'Matched', 'Recovered'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= e(BASE_URL) ?>/admin/manage_items.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="panel">
        <div class="panel-header">
            <h2 class="panel-title">All Reports (<?= count($items) ?>)</h2>
        </div>

        <?php if (empty($items)): ?>
            <p style="color:var(--ink-600); margin:0;">No reports match your filter criteria.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Location &amp; Date</th>
                            <th>Reporter</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>#<?= (int)$it['id'] ?></td>
                                <td>
                                    <div class="table-item-cell">
                                        <img src="<?= e(item_image_url($it['image_path'], $it['item_name'], $it['category'])) ?>" alt="" class="table-thumb">
                                        <div>
                                            <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$it['id'] ?>" style="font-weight:700; color:var(--ink-900);">
                                                <?= e($it['item_name']) ?>
                                            </a>
                                            <div style="font-size:0.8125rem; color:var(--ink-500);"><?= e($it['category']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?= $it['type'] === 'lost' ? 'badge-lost' : 'badge-found' ?>">
                                        <?= strtoupper(e($it['type'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?= e($it['location']) ?></div>
                                    <div style="font-size:0.8125rem; color:var(--ink-500);"><?= e(format_date($it['item_date'])) ?></div>
                                </td>
                                <td>
                                    <div><?= e($it['reporter_name']) ?></div>
                                    <div style="font-size:0.8125rem; color:var(--ink-500);"><?= e($it['reporter_email']) ?></div>
                                </td>
                                <td>
                                    <form method="POST" action="" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                        <select name="status" class="form-control status-select-compact" onchange="this.form.submit()">
                                            <?php foreach (['Active', 'Matched', 'Recovered'] as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $it['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$it['id'] ?>" class="btn btn-outline-secondary btn-sm">View</a>
                                        <form method="POST" action="" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                    data-confirm="Permanently delete report #<?= (int)$it['id'] ?> ('<?= e($it['item_name']) ?>')?">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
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
