<?php
/**
 * LostLink - Item Details & Item-Specific Suggested Matches
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo    = getDB();
$itemId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare(
    'SELECT items.*, users.name AS reporter_name, users.student_id AS reporter_student_id
     FROM items
     INNER JOIN users ON users.id = items.user_id
     WHERE items.id = ?
     LIMIT 1'
);
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    $pageTitle = 'Item Not Found – LostLink';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container" style="margin-top:3rem;"><div class="empty-state">'
        . '<h2>Item Not Found</h2>'
        . '<p>The requested lost or found report does not exist or may have been removed.</p>'
        . '<a href="' . e(BASE_URL) . '/browse.php" class="btn btn-primary">Browse All Items</a>'
        . '</div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$studentId = current_student_id();
$isOwner   = ($studentId !== null && (int)$item['user_id'] === $studentId);
$canSeeContact = ($studentId !== null || is_admin_logged_in());

// Fetch suggested matches involving this item
if ($item['type'] === 'lost') {
    $matchStmt = $pdo->prepare(
        "SELECT m.match_score, m.score_details, other.*
         FROM matches m
         INNER JOIN items other ON other.id = m.found_item_id
         WHERE m.lost_item_id = ? AND m.status != 'Dismissed'
         ORDER BY m.match_score DESC"
    );
} else {
    $matchStmt = $pdo->prepare(
        "SELECT m.match_score, m.score_details, other.*
         FROM matches m
         INNER JOIN items other ON other.id = m.lost_item_id
         WHERE m.found_item_id = ? AND m.status != 'Dismissed'
         ORDER BY m.match_score DESC"
    );
}
$matchStmt->execute([$itemId]);
$relatedMatches = $matchStmt->fetchAll();

$pageTitle  = $item['item_name'] . ' – LostLink';
$activePage = 'browse';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <a href="<?= e(BASE_URL) ?>/browse.php?tab=<?= e($item['type']) ?>" style="font-size:0.88rem;font-weight:600;">
                &larr; Back to <?= $item['type'] === 'lost' ? 'Lost' : 'Found' ?> Items
            </a>
            <h1 style="margin-top:0.35rem;"><?= e($item['item_name']) ?></h1>
        </div>
        <div class="action-group">
            <span class="badge <?= $item['type'] === 'lost' ? 'badge-lost' : 'badge-found' ?>" style="font-size:0.85rem;padding:0.4rem 0.9rem;">
                <?= $item['type'] === 'lost' ? 'LOST ITEM' : 'FOUND ITEM' ?>
            </span>
            <span class="badge <?= e(status_badge_class($item['status'])) ?>" style="font-size:0.85rem;padding:0.4rem 0.9rem;">
                <?= e($item['status']) ?>
            </span>
        </div>
    </div>
</section>

<div class="container">
    <div class="details-layout">
        <div class="details-image-card">
            <img src="<?= e(item_image_url($item['image_path'], $item['item_name'], $item['category'])) ?>" alt="<?= e($item['item_name']) ?>">
        </div>

        <div class="details-info-card">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
                <span class="item-category-chip">
                    <?= category_svg($item['category']) ?>
                    <?= e($item['category']) ?>
                </span>
                <span class="mono-id" style="font-size:0.875rem; font-weight:600; color:var(--ink-500);">
                    Report #<?= (int)$item['id'] ?> &middot; Posted <?= e(date('d M Y', strtotime($item['created_at']))) ?>
                </span>
            </div>

            <h2 style="margin:0.85rem 0 0.5rem; font-size:1.55rem; color:var(--ink-900);">
                <?= e($item['item_name']) ?>
            </h2>
            <p style="color:var(--ink-700); line-height:1.7; margin:0;">
                <?= nl2br(e($item['description'])) ?>
            </p>

            <div class="details-meta-grid">
                <div class="meta-item">
                    <label><?= $item['type'] === 'lost' ? 'Location Lost' : 'Location Found' ?></label>
                    <span><?= e($item['location']) ?></span>
                </div>
                <div class="meta-item">
                    <label><?= $item['type'] === 'lost' ? 'Date Lost' : 'Date Found' ?></label>
                    <span><?= e(format_date($item['item_date'])) ?></span>
                </div>
                <div class="meta-item">
                    <label>Reported By</label>
                    <span><?= e($item['reporter_name']) ?> (<span class="mono-id"><?= e($item['reporter_student_id']) ?></span>)</span>
                </div>
                <div class="meta-item">
                    <label>Current Status</label>
                    <span><?= e($item['status']) ?></span>
                </div>
            </div>

            <div class="contact-box">
                <strong class="contact-box-title">
                    Contact Information
                </strong>
                <?php if ($canSeeContact): ?>
                    <span style="font-weight:600; color:var(--ink-900);"><?= e($item['contact_info']) ?></span>
                <?php else: ?>
                    <p style="margin:0 0 0.65rem; font-size:0.9rem; color:var(--ink-700);">
                        Sign in with your student account to view contact details.
                    </p>
                    <a href="<?= e(BASE_URL) ?>/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI'] ?? '') ?>" class="btn btn-primary btn-sm">
                        Login to Contact Reporter
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($isOwner): ?>
                <div class="action-group" style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--border-subtle);">
                    <a href="<?= e(BASE_URL) ?>/edit_item.php?id=<?= (int)$item['id'] ?>" class="btn btn-soft-primary btn-sm">
                        Edit Report
                    </a>

                    <?php if ($item['status'] !== 'Recovered'): ?>
                        <form method="POST" action="<?= e(BASE_URL) ?>/dashboard.php" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_recovered">
                            <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-success btn-sm"
                                    data-confirm="Mark this item as Recovered?">
                                Mark as Recovered
                            </button>
                        </form>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(BASE_URL) ?>/dashboard.php" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_item">
                        <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                data-confirm="Are you sure you want to permanently delete this report?">
                            Delete Report
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Suggested Matches for this Item -->
    <section class="panel" style="margin-top:1rem;">
        <div class="panel-header">
            <div>
                <h2 class="panel-title">Suggested Matches for This Item</h2>
                <p class="panel-subtitle">
                    Matched by category, location, date, and title similarity.
                </p>
            </div>
            <a href="<?= e(BASE_URL) ?>/matches.php" class="btn btn-soft-primary btn-sm">View All Matches</a>
        </div>

        <?php if (empty($relatedMatches)): ?>
            <p style="color:var(--ink-600); margin:0;">
                No high-confidence matches detected for this item yet. Check back soon or browse all campus listings.
            </p>
        <?php else: ?>
            <div class="cards-grid">
                <?php foreach ($relatedMatches as $rm): ?>
                    <article class="item-card">
                        <div class="item-card-media">
                            <img src="<?= e(item_image_url($rm['image_path'], $rm['item_name'], $rm['category'])) ?>" alt="<?= e($rm['item_name']) ?>">
                            <div class="card-badges">
                                <span class="badge <?= $rm['type'] === 'lost' ? 'badge-lost' : 'badge-found' ?>">
                                    <?= strtoupper(e($rm['type'])) ?>
                                </span>
                                <span class="match-score-pill" style="font-size:0.75rem; padding:0.25rem 0.65rem;">
                                    <?= (int)$rm['match_score'] ?>% Match
                                </span>
                            </div>
                        </div>
                        <div class="item-card-body">
                            <h3 class="item-card-title">
                                <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$rm['id'] ?>">
                                    <?= e($rm['item_name']) ?>
                                </a>
                            </h3>
                            <p style="font-size:0.8125rem; color:var(--green-300); font-weight:600; margin:0 0 0.6rem;">
                                <?= e($rm['score_details']) ?>
                            </p>
                            <div class="item-card-info">
                                <div class="info-row">
                                    <span><strong>Location:</strong> <?= e($rm['location']) ?></span>
                                </div>
                                <div class="info-row">
                                    <span><strong>Date:</strong> <?= e(format_date($rm['item_date'])) ?></span>
                                </div>
                            </div>
                            <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$rm['id'] ?>" class="btn btn-soft-primary btn-sm btn-block">
                                Inspect Match
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
