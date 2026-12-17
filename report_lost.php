<?php
/**
 * LostLink - Report Lost Item Page
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/matcher.php';

require_student_login();

$student = current_student();
$errors  = [];
$old     = [
    'item_name'    => '',
    'category'     => '',
    'description'  => '',
    'location'     => '',
    'item_date'    => date('Y-m-d'),
    'contact_info' => trim(($student['email'] ?? '') . ' | ' . ($student['phone'] ?? ''), ' |'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $validation = validate_item_input($_POST);
        $errors     = $validation['errors'];
        $old        = $validation['data'];

        $imagePath = null;
        if (empty($errors) && isset($_FILES['item_image'])) {
            $uploadResult = handle_image_upload($_FILES['item_image']);
            if ($uploadResult['error'] !== null) {
                $errors[] = $uploadResult['error'];
            } else {
                $imagePath = $uploadResult['path'];
            }
        }

        if (empty($errors)) {
            $pdo  = getDB();
            $stmt = $pdo->prepare(
                "INSERT INTO items (user_id, type, item_name, category, description, location, item_date, image_path, contact_info, status)
                 VALUES (?, 'lost', ?, ?, ?, ?, ?, ?, ?, 'Active')"
            );
            $stmt->execute([
                (int)$student['id'],
                $old['item_name'],
                $old['category'],
                $old['description'],
                $old['location'],
                $old['item_date'],
                $imagePath,
                $old['contact_info'],
            ]);

            $newItemId  = (int)$pdo->lastInsertId();
            $matchCount = find_and_save_matches_for_item($pdo, $newItemId);

            if ($matchCount > 0) {
                set_flash(
                    'success',
                    'Lost item reported! Great news: LostLink found ' . $matchCount . ' potential match(es) for your item.'
                );
            } else {
                set_flash('success', 'Your lost item report has been published. We will automatically highlight any matching found items.');
            }
            redirect(BASE_URL . '/item_details.php?id=' . $newItemId);
        }
    }
}

$pageTitle  = 'Report Lost Item – LostLink';
$activePage = 'report_lost';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Report a Lost Item</h1>
        <p>Submit right away while location and details are fresh—LostLink scans found reports immediately.</p>
    </div>
</section>

<div class="container">
    <div class="form-card">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <strong>Unable to submit report:</strong>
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
                           placeholder="e.g., Black Wallet, Dell Laptop Charger" value="<?= e($old['item_name']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="category">Category <span class="req">*</span></label>
                    <select id="category" name="category" class="form-control" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach (LOSTLINK_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>>
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="location">Location Lost <span class="req">*</span></label>
                    <input type="text" id="location" name="location" list="campusLocations" class="form-control" required maxlength="150"
                           placeholder="e.g., College Library, CS Block Lab 2" value="<?= e($old['location']) ?>">
                    <datalist id="campusLocations">
                        <?php foreach (LOSTLINK_LOCATIONS as $loc): ?>
                            <option value="<?= e($loc) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-group">
                    <label class="form-label" for="item_date">Date Lost <span class="req">*</span></label>
                    <input type="date" id="item_date" name="item_date" class="form-control" required
                           max="<?= date('Y-m-d') ?>" value="<?= e($old['item_date']) ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="description">Item Description <span class="req">*</span></label>
                    <textarea id="description" name="description" class="form-control" required
                              placeholder="Describe color, brand, unique marks, stickers, or contents inside..."><?= e($old['description']) ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="item_image">Item Photograph (Optional)</label>
                    <input type="file" id="item_image" name="item_image" class="form-control"
                           accept="image/jpeg,image/png,image/webp,image/gif">
                    <span class="form-hint">JPG, PNG, WEBP or GIF up to 5 MB.</span>
                    <div class="upload-preview" id="uploadPreview">
                        <img id="uploadPreviewImg" src="" alt="Preview">
                        <span id="uploadPreviewName" class="upload-preview-name"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="contact_info">Contact Information <span class="req">*</span></label>
                    <input type="text" id="contact_info" name="contact_info" class="form-control" required maxlength="150"
                           placeholder="Phone number or email" value="<?= e($old['contact_info']) ?>">
                    <span class="form-hint">Visible to signed-in campus students for item handover.</span>
                </div>
            </div>

            <div class="action-group" style="margin-top:0.5rem;">
                <button type="submit" class="btn btn-primary">Submit Lost Item Report</button>
                <a href="<?= e(BASE_URL) ?>/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
