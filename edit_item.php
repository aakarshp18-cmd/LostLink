<?php
/**
 * LostLink - Edit Student's Own Item Report
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/matcher.php';

require_student_login();

$pdo       = getDB();
$studentId = current_student_id();
$itemId    = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

// Strictly enforce ownership: student may only edit their own report
$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$itemId, $studentId]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'Report not found or you do not have permission to edit it.');
    redirect(BASE_URL . '/dashboard.php');
}

$errors = [];
$old    = [
    'item_name'    => $item['item_name'],
    'category'     => $item['category'],
    'description'  => $item['description'],
    'location'     => $item['location'],
    'item_date'    => $item['item_date'],
    'contact_info' => $item['contact_info'],
    'status'       => $item['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $validation = validate_item_input($_POST);
        $errors     = $validation['errors'];
        $old        = $validation['data'];

        $status = trim($_POST['status'] ?? $item['status']);
        if (!in_array($status, ['Active', 'Matched', 'Recovered'], true)) {
            $errors[] = 'Invalid item status selected.';
        }
        $old['status'] = $status;

        $imagePath = $item['image_path'];
        if (empty($errors) && isset($_FILES['item_image'])) {
            $uploadResult = handle_image_upload($_FILES['item_image'], $imagePath);
            if ($uploadResult['error'] !== null) {
                $errors[] = $uploadResult['error'];
            } else {
                $imagePath = $uploadResult['path'];
            }
        }

        if (empty($errors)) {
            $upd = $pdo->prepare(
                'UPDATE items
                 SET item_name = ?, category = ?, description = ?, location = ?, item_date = ?, image_path = ?, contact_info = ?, status = ?
                 WHERE id = ? AND user_id = ?'
            );
            $upd->execute([
                $old['item_name'],
                $old['category'],
                $old['description'],
                $old['location'],
                $old['item_date'],
                $imagePath,
                $old['contact_info'],
                $status,
                $itemId,
                $studentId,
            ]);

            find_and_save_matches_for_item($pdo, $itemId);

            set_flash('success', 'Your item report has been updated.');
            redirect(BASE_URL . '/item_details.php?id=' . $itemId);
        }
    }
}

$pageTitle  = 'Edit Report – LostLink';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Edit <?= $item['type'] === 'lost' ? 'Lost' : 'Found' ?> Item Report</h1>
        <p>Update details, replace the photograph, or update recovery status for your report.</p>
    </div>
</section>

<div class="container">
    <div class="form-card">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <strong>Please fix the following errors:</strong>
                    <ul class="error-list">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="item_name">Item Name <span class="req">*</span></label>
                    <input type="text" id="item_name" name="item_name" class="form-control" required maxlength="150"
                           value="<?= e($old['item_name']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="category">Category <span class="req">*</span></label>
                    <select id="category" name="category" class="form-control" required>
                        <?php foreach (LOSTLINK_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>>
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="location">Location <span class="req">*</span></label>
                    <input type="text" id="location" name="location" list="campusLocations" class="form-control" required maxlength="150"
                           value="<?= e($old['location']) ?>">
                    <datalist id="campusLocations">
                        <?php foreach (LOSTLINK_LOCATIONS as $loc): ?>
                            <option value="<?= e($loc) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-group">
                    <label class="form-label" for="item_date">Date <span class="req">*</span></label>
                    <input type="date" id="item_date" name="item_date" class="form-control" required
                           max="<?= date('Y-m-d') ?>" value="<?= e($old['item_date']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="status">Report Status <span class="req">*</span></label>
                    <select id="status" name="status" class="form-control" required>
                        <?php foreach (['Active', 'Matched', 'Recovered'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $old['status'] === $st ? 'selected' : '' ?>>
                                <?= e($st) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="contact_info">Contact Information <span class="req">*</span></label>
                    <input type="text" id="contact_info" name="contact_info" class="form-control" required maxlength="150"
                           value="<?= e($old['contact_info']) ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="description">Description <span class="req">*</span></label>
                    <textarea id="description" name="description" class="form-control" required><?= e($old['description']) ?></textarea>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="item_image">Replace Photograph (Optional)</label>
                    <?php if ($item['image_path']): ?>
                        <div style="margin-bottom:0.6rem; display:flex; align-items:center; gap:0.75rem;">
                            <img src="<?= e(item_image_url($item['image_path'], $item['item_name'], $item['category'])) ?>" alt="Current Photo" style="width:68px;height:68px;object-fit:cover;border-radius:8px;border:1px solid var(--border-subtle);">
                            <span style="font-size:0.85rem;color:var(--ink-600);">Current uploaded image</span>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="item_image" name="item_image" class="form-control"
                           accept="image/jpeg,image/png,image/webp,image/gif">
                    <div class="upload-preview" id="uploadPreview">
                        <img id="uploadPreviewImg" src="" alt="New Preview">
                        <span id="uploadPreviewName" class="upload-preview-name"></span>
                    </div>
                </div>
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="<?= e(BASE_URL) ?>/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
