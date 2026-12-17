<?php
/**
 * LostLink - Student Dashboard
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_student_login();

$pdo       = getDB();
$student   = current_student();
$studentId = (int)$student['id'];

// Handle Student Actions (Mark Recovered / Delete Own Report)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Invalid security token. Please try again.');
        redirect(BASE_URL . '/dashboard.php');
    }

    $action = $_POST['action'] ?? '';
    $itemId = isset($_POST['item_id']) && ctype_digit((string)$_POST['item_id']) ? (int)$_POST['item_id'] : 0;

    // Verify ownership strictly before any mutation
    $ownStmt = $pdo->prepare('SELECT * FROM items WHERE id = ? AND user_id = ? LIMIT 1');
    $ownStmt->execute([$itemId, $studentId]);
    $ownedItem = $ownStmt->fetch();

    if (!$ownedItem) {
        set_flash('error', 'Unauthorized action or item not found.');
        redirect(BASE_URL . '/dashboard.php');
    }

    if ($action === 'mark_recovered') {
        $upd = $pdo->prepare("UPDATE items SET status = 'Recovered' WHERE id = ? AND user_id = ?");
        $upd->execute([$itemId, $studentId]);

        // Clean up unconfirmed suggested matches for recovered item
        $cleanMatches = $pdo->prepare(
            "DELETE FROM matches WHERE (lost_item_id = ? OR found_item_id = ?) AND status = 'Suggested'"
        );
        $cleanMatches->execute([$itemId, $itemId]);

        set_flash('success', '"' . $ownedItem['item_name'] . '" has been marked as Recovered!');
        redirect(BASE_URL . '/dashboard.php');
    }

    if ($action === 'delete_item') {
        $del = $pdo->prepare('DELETE FROM items WHERE id = ? AND user_id = ?');
        $del->execute([$itemId, $studentId]);

        delete_uploaded_image($ownedItem['image_path']);

        set_flash('info', 'Report "' . $ownedItem['item_name'] . '" has been deleted.');
        redirect(BASE_URL . '/dashboard.php');
    }
}

// Fetch student's lost items
$lostStmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? AND type = 'lost' ORDER BY created_at DESC, id DESC");
$lostStmt->execute([$studentId]);
$myLostItems = $lostStmt->fetchAll();

// Fetch student's found items
$foundStmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? AND type = 'found' ORDER BY created_at DESC, id DESC");
$foundStmt->execute([$studentId]);
$myFoundItems = $foundStmt->fetchAll();

// Fetch suggested matches involving this student's items
$matchStmt = $pdo->prepare(
    "SELECT
        m.id AS match_id,
        m.match_score,
        m.score_details,
        l.id AS lost_id, l.user_id AS lost_user_id, l.item_name AS lost_name, l.category AS lost_category, l.location AS lost_location, l.item_date AS lost_date, l.image_path AS lost_image, l.status AS lost_status,
        f.id AS found_id, f.user_id AS found_user_id, f.item_name AS found_name, f.category AS found_category, f.location AS found_location, f.item_date AS found_date, f.image_path AS found_image, f.status AS found_status
     FROM matches m
     INNER JOIN items l ON l.id = m.lost_item_id
     INNER JOIN items f ON f.id = m.found_item_id
     WHERE (l.user_id = ? OR f.user_id = ?) AND m.match_score >= 45 AND m.status != 'Dismissed'
     ORDER BY m.match_score DESC"
);
$matchStmt->execute([$studentId, $studentId]);
$myMatches = $matchStmt->fetchAll();

$recoveredCount = 0;
foreach (array_merge($myLostItems, $myFoundItems) as $it) {
    if ($it['status'] === 'Recovered') {
        $recoveredCount++;
    }
}

$pageTitle  = 'Student Dashboard – LostLink';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Welcome, <?= e($student['name']) ?></h1>
            <p>Student ID: <strong class="mono-id"><?= e($student['student_id']) ?></strong> &middot; <?= e($student['email']) ?></p>
        </div>
        <div class="action-group">
            <a href="<?= e(BASE_URL) ?>/report_lost.php" class="btn btn-primary btn-sm">+ Report Lost Item</a>
            <a href="<?= e(BASE_URL) ?>/report_found.php" class="btn btn-secondary-green btn-sm">+ Report Found Item</a>
        </div>
    </div>
</section>

<div class="container page-section-top">
    <!-- Student Stats -->
    <div class="stats-grid" style="margin-bottom:2rem;">
        <div class="stat-card">
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= count($myLostItems) ?></div>
                <div class="stat-label">My Lost Reports</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= count($myFoundItems) ?></div>
                <div class="stat-label">My Found Reports</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= count($myMatches) ?></div>
                <div class="stat-label">Suggested Matches</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= $recoveredCount ?></div>
                <div class="stat-label">Items Recovered</div>
            </div>
        </div>
    </div>

    <!-- Suggested Matches for My Items -->
    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Suggested Matches for Your Reports</h2>
            <a href="<?= e(BASE_URL) ?>/matches.php?scope=mine" class="btn btn-soft-primary btn-sm">Open Match Center</a>
        </div>

        <?php if (empty($myMatches)): ?>
            <p style="color:var(--ink-600); margin:0;">
                No suggested matches yet. When a matching item is reported on campus, it will appear here automatically.
            </p>
        <?php else: ?>
            <div class="matches-stack">
                <?php foreach ($myMatches as $m): ?>
                    <div class="match-card" style="padding:1.1rem;">
                        <div class="match-card-header" style="margin-bottom:0.9rem; padding-bottom:0.7rem;">
                            <div class="match-score-wrap">
                                <span class="match-score-pill"><?= (int)$m['match_score'] ?>% Match</span>
                                <span class="match-details-text"><?= e($m['score_details']) ?></span>
                            </div>
                        </div>
                        <div class="match-pair-grid">
                            <div class="match-side lost-side">
                                <img src="<?= e(item_image_url($m['lost_image'], $m['lost_name'], $m['lost_category'] ?? '')) ?>" alt="<?= e($m['lost_name']) ?>" class="match-thumb">
                                <div>
                                    <span class="badge badge-lost">LOST</span>
                                    <h4 style="margin:0.35rem 0 0.25rem;">
                                        <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['lost_id'] ?>">
                                            <?= e($m['lost_name']) ?>
                                        </a>
                                    </h4>
                                    <div style="font-size:0.85rem;color:var(--ink-600);">
                                        <?= e($m['lost_location']) ?> &middot; <?= e(format_date($m['lost_date'])) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="match-connector">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            </div>

                            <div class="match-side found-side">
                                <img src="<?= e(item_image_url($m['found_image'], $m['found_name'], $m['found_category'] ?? '')) ?>" alt="<?= e($m['found_name']) ?>" class="match-thumb">
                                <div>
                                    <span class="badge badge-found">FOUND</span>
                                    <h4 style="margin:0.35rem 0 0.25rem;">
                                        <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['found_id'] ?>">
                                            <?= e($m['found_name']) ?>
                                        </a>
                                    </h4>
                                    <div style="font-size:0.85rem;color:var(--ink-600);">
                                        <?= e($m['found_location']) ?> &middot; <?= e(format_date($m['found_date'])) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- My Lost Items -->
    <?php
    $renderStudentItemsTable = function (array $items, string $emptyMsg, string $ctaUrl, string $ctaLabel): void {
        if (empty($items)) {
            echo '<p style="color:var(--ink-600); margin:0;">' . e($emptyMsg) . ' '
                . '<a href="' . e($ctaUrl) . '">' . e($ctaLabel) . '</a></p>';
            return;
        }
        ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(item_image_url($it['image_path'], $it['item_name'], $it['category'])) ?>" alt="<?= e($it['item_name']) ?>" class="table-thumb">
                                    <div>
                                        <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$it['id'] ?>" style="font-weight:700;color:var(--ink-900);">
                                            <?= e($it['item_name']) ?>
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($it['category']) ?></td>
                            <td><?= e($it['location']) ?></td>
                            <td><?= e(format_date($it['item_date'])) ?></td>
                            <td>
                                <span class="badge <?= e(status_badge_class($it['status'])) ?>">
                                    <?= e($it['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$it['id'] ?>" class="btn btn-outline-secondary btn-sm">View</a>
                                    <a href="<?= e(BASE_URL) ?>/edit_item.php?id=<?= (int)$it['id'] ?>" class="btn btn-soft-primary btn-sm">Edit</a>

                                    <?php if ($it['status'] !== 'Recovered'): ?>
                                        <form method="POST" action="" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="mark_recovered">
                                            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm"
                                                    data-confirm="Mark '<?= e($it['item_name']) ?>' as Recovered?">
                                                Mark Recovered
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" action="" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_item">
                                        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                data-confirm="Delete report '<?= e($it['item_name']) ?>'? This cannot be undone.">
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
        <?php
    };
    ?>

    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">My Reported Lost Items</h2>
            <a href="<?= e(BASE_URL) ?>/report_lost.php" class="btn btn-soft-primary btn-sm">+ Report Lost Item</a>
        </div>
        <?php $renderStudentItemsTable($myLostItems, 'You have not reported any lost items yet.', BASE_URL . '/report_lost.php', 'Report a lost item'); ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">My Reported Found Items</h2>
            <a href="<?= e(BASE_URL) ?>/report_found.php" class="btn btn-soft-primary btn-sm">+ Report Found Item</a>
        </div>
        <?php $renderStudentItemsTable($myFoundItems, 'You have not reported any found items yet.', BASE_URL . '/report_found.php', 'Report a found item'); ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
