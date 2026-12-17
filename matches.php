<?php
/**
 * LostLink - Suggested Matches (Smart Item Matching System)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/matcher.php';

$pdo       = getDB();
$studentId = current_student_id();

// Handle manual match refresh action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'recalculate') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Invalid security token.');
    } else {
        $total = recalculate_all_matches($pdo);
        set_flash('success', 'Smart matching scan completed! ' . $total . ' suggested match(es) evaluated.');
    }
    redirect(BASE_URL . '/matches.php');
}

$scope    = ($_GET['scope'] ?? 'all') === 'mine' && $studentId ? 'mine' : 'all';
$category = trim($_GET['category'] ?? '');
$minScore = (int)($_GET['min_score'] ?? 45);
if ($minScore < 45 || $minScore > 95) {
    $minScore = 45;
}

$conditions = ['m.match_score >= ?', "m.status != 'Dismissed'"];
$params     = [$minScore];

if ($scope === 'mine' && $studentId) {
    $conditions[] = '(l.user_id = ? OR f.user_id = ?)';
    $params[]     = $studentId;
    $params[]     = $studentId;
}

if ($category !== '' && in_array($category, LOSTLINK_CATEGORIES, true)) {
    $conditions[] = '(l.category = ? OR f.category = ?)';
    $params[]     = $category;
    $params[]     = $category;
}

$whereSql = 'WHERE ' . implode(' AND ', $conditions);

$sql = "SELECT
            m.id AS match_id,
            m.match_score,
            m.score_details,
            m.status AS match_status,
            l.id AS lost_id,
            l.user_id AS lost_user_id,
            l.item_name AS lost_name,
            l.category AS lost_category,
            l.location AS lost_location,
            l.item_date AS lost_date,
            l.image_path AS lost_image,
            l.status AS lost_status,
            lu.name AS lost_reporter,
            f.id AS found_id,
            f.user_id AS found_user_id,
            f.item_name AS found_name,
            f.category AS found_category,
            f.location AS found_location,
            f.item_date AS found_date,
            f.image_path AS found_image,
            f.status AS found_status,
            fu.name AS found_reporter
        FROM matches m
        INNER JOIN items l ON l.id = m.lost_item_id
        INNER JOIN users lu ON lu.id = l.user_id
        INNER JOIN items f ON f.id = m.found_item_id
        INNER JOIN users fu ON fu.id = f.user_id
        $whereSql
        ORDER BY m.match_score DESC, m.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$matches = $stmt->fetchAll();

$pageTitle  = 'Suggested Matches – LostLink';
$activePage = 'matches';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Suggested Matches</h1>
            <p>LostLink automatically compares lost &amp; found items by category, campus location, date, and title similarity.</p>
        </div>
        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="recalculate">
            <button type="submit" class="btn btn-primary btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                Run Smart Match Scan
            </button>
        </form>
    </div>
</section>

<div class="container page-section-top">
    <?php if ($studentId): ?>
        <div class="tabs-bar">
            <a href="<?= e(BASE_URL) ?>/matches.php?scope=all" class="tab-link <?= $scope === 'all' ? 'active' : '' ?>">
                All Campus Matches
            </a>
            <a href="<?= e(BASE_URL) ?>/matches.php?scope=mine" class="tab-link <?= $scope === 'mine' ? 'active' : '' ?>">
                Matches for My Items
            </a>
        </div>
    <?php endif; ?>

    <form method="GET" action="<?= e(BASE_URL) ?>/matches.php" class="filter-panel">
        <input type="hidden" name="scope" value="<?= e($scope) ?>">
        <div class="filter-grid filter-grid-3">
            <div class="form-group">
                <label class="form-label" for="category">Filter by Category</label>
                <select id="category" name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach (LOSTLINK_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                            <?= e($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="min_score">Minimum Match Score</label>
                <select id="min_score" name="min_score" class="form-control">
                    <option value="45" <?= $minScore === 45 ? 'selected' : '' ?>>45%+ (All Suggested)</option>
                    <option value="65" <?= $minScore === 65 ? 'selected' : '' ?>>65%+ (Likely Matches)</option>
                    <option value="80" <?= $minScore === 80 ? 'selected' : '' ?>>80%+ (High Confidence)</option>
                </select>
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Apply</button>
                <a href="<?= e(BASE_URL) ?>/matches.php?scope=<?= e($scope) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <?php if (empty($matches)): ?>
        <div class="empty-state">
            <h3>No suggested matches found for these filters</h3>
            <p>As soon as matching lost and found reports are submitted, LostLink will pair them here automatically.</p>
            <a href="<?= e(BASE_URL) ?>/browse.php" class="btn btn-soft-primary">Browse All Items</a>
        </div>
    <?php else: ?>
        <div class="matches-stack">
            <?php foreach ($matches as $m): ?>
                <article class="match-card">
                    <div class="match-card-header">
                        <div class="match-score-wrap">
                            <span class="match-score-pill">
                                <?= (int)$m['match_score'] ?>% Match
                            </span>
                            <div class="match-progress" aria-label="Match score <?= (int)$m['match_score'] ?> percent">
                                <div class="match-progress-fill" style="width: <?= (int)$m['match_score'] ?>%;"></div>
                            </div>
                        </div>
                        <div class="match-details-text">
                            <?= e($m['score_details']) ?>
                        </div>
                    </div>

                    <div class="match-pair-grid">
                        <!-- Lost Side -->
                        <div class="match-side lost-side">
                            <img src="<?= e(item_image_url($m['lost_image'], $m['lost_name'], $m['lost_category'])) ?>" alt="<?= e($m['lost_name']) ?>" class="match-thumb">
                            <div class="match-side-body">
                                <div class="match-side-badges">
                                    <span class="badge badge-lost">LOST</span>
                                    <span class="badge <?= e(status_badge_class($m['lost_status'])) ?>"><?= e($m['lost_status']) ?></span>
                                    <span class="badge badge-category"><?= e($m['lost_category']) ?></span>
                                </div>
                                <h3 class="match-side-title">
                                    <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['lost_id'] ?>">
                                        <?= e($m['lost_name']) ?>
                                    </a>
                                </h3>
                                <div class="match-side-meta">
                                    <span><strong>Location:</strong> <?= e($m['lost_location']) ?></span>
                                    <span><strong>Date Lost:</strong> <?= e(format_date($m['lost_date'])) ?></span>
                                    <span><strong>Reported by:</strong> <?= e($m['lost_reporter']) ?></span>
                                </div>
                                <div style="margin-top:0.65rem;">
                                    <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['lost_id'] ?>" class="btn btn-soft-primary btn-sm">
                                        View Lost Report
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="match-connector" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        </div>

                        <!-- Found Side -->
                        <div class="match-side found-side">
                            <img src="<?= e(item_image_url($m['found_image'], $m['found_name'], $m['found_category'])) ?>" alt="<?= e($m['found_name']) ?>" class="match-thumb">
                            <div class="match-side-body">
                                <div class="match-side-badges">
                                    <span class="badge badge-found">FOUND</span>
                                    <span class="badge <?= e(status_badge_class($m['found_status'])) ?>"><?= e($m['found_status']) ?></span>
                                    <span class="badge badge-category"><?= e($m['found_category']) ?></span>
                                </div>
                                <h3 class="match-side-title">
                                    <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['found_id'] ?>">
                                        <?= e($m['found_name']) ?>
                                    </a>
                                </h3>
                                <div class="match-side-meta">
                                    <span><strong>Location:</strong> <?= e($m['found_location']) ?></span>
                                    <span><strong>Date Found:</strong> <?= e(format_date($m['found_date'])) ?></span>
                                    <span><strong>Reported by:</strong> <?= e($m['found_reporter']) ?></span>
                                </div>
                                <div style="margin-top:0.65rem;">
                                    <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['found_id'] ?>" class="btn btn-soft-primary btn-sm">
                                        View Found Report
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
