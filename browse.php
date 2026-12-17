<?php
/**
 * LostLink - Browse Lost and Found Items
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();

// Read query parameters cleanly
$tab      = $_GET['tab'] ?? 'all';
if (!in_array($tab, ['all', 'lost', 'found'], true)) {
    $tab = 'all';
}

$search   = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$location = trim($_GET['location'] ?? '');
$date     = trim($_GET['date'] ?? '');

// Build dynamic prepared SQL query
$conditions = [];
$params     = [];

if ($tab === 'lost' || $tab === 'found') {
    $conditions[] = 'items.type = ?';
    $params[]     = $tab;
}

if ($search !== '') {
    $conditions[] = '(items.item_name LIKE ? OR items.description LIKE ?)';
    $like         = '%' . $search . '%';
    $params[]     = $like;
    $params[]     = $like;
}

if ($category !== '' && in_array($category, LOSTLINK_CATEGORIES, true)) {
    $conditions[] = 'items.category = ?';
    $params[]     = $category;
}

if ($location !== '') {
    $conditions[] = 'items.location LIKE ?';
    $params[]     = '%' . $location . '%';
}

if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $conditions[] = 'items.item_date = ?';
    $params[]     = $date;
}

$whereSql = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$sql = "SELECT items.*, users.name AS reporter_name
        FROM items
        INNER JOIN users ON users.id = items.user_id
        $whereSql
        ORDER BY items.created_at DESC, items.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Counts per tab
$countAll   = (int)$pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$countLost  = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE type = 'lost'")->fetchColumn();
$countFound = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE type = 'found'")->fetchColumn();

$pageTitle  = 'Browse Lost & Found Items – LostLink';
$activePage = 'browse';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Browse Lost &amp; Found Items</h1>
            <p>Search and filter reported campus items by category, location, or date.</p>
        </div>
        <div class="action-group">
            <a href="<?= e(BASE_URL) ?>/report_lost.php" class="btn btn-primary btn-sm">+ Report Lost</a>
            <a href="<?= e(BASE_URL) ?>/report_found.php" class="btn btn-secondary-green btn-sm">+ Report Found</a>
        </div>
    </div>
</section>

<div class="container page-section-top">
    <!-- Tabs for All / Lost Items / Found Items -->
    <div class="tabs-bar" role="tablist">
        <a href="<?= e(BASE_URL) ?>/browse.php?tab=all" class="tab-link <?= $tab === 'all' ? 'active' : '' ?>">
            All Items (<?= $countAll ?>)
        </a>
        <a href="<?= e(BASE_URL) ?>/browse.php?tab=lost" class="tab-link <?= $tab === 'lost' ? 'active' : '' ?>">
            Lost Items (<?= $countLost ?>)
        </a>
        <a href="<?= e(BASE_URL) ?>/browse.php?tab=found" class="tab-link <?= $tab === 'found' ? 'active' : '' ?>">
            Found Items (<?= $countFound ?>)
        </a>
    </div>

    <!-- Search & Filters -->
    <form method="GET" action="<?= e(BASE_URL) ?>/browse.php" class="filter-panel">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <div class="filter-grid">
            <div class="form-group">
                <label class="form-label" for="q">Search Item Name</label>
                <input type="text" id="q" name="q" class="form-control"
                       placeholder="e.g., Black Wallet, Charger, ID Card..." value="<?= e($search) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="category">Category</label>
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
                <label class="form-label" for="location">Location</label>
                <input type="text" id="location" name="location" list="filterLocations" class="form-control"
                       placeholder="Any campus location" value="<?= e($location) ?>">
                <datalist id="filterLocations">
                    <?php foreach (LOSTLINK_LOCATIONS as $loc): ?>
                        <option value="<?= e($loc) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <label class="form-label" for="date">Date</label>
                <input type="date" id="date" name="date" class="form-control" value="<?= e($date) ?>">
            </div>

            <div class="action-group">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= e(BASE_URL) ?>/browse.php?tab=<?= e($tab) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <!-- Results Count -->
    <p class="results-summary">
        Showing <span class="mono-id"><?= count($items) ?></span> report<?= count($items) === 1 ? '' : 's' ?>
    </p>

    <?php if (empty($items)): ?>
        <div class="empty-state">
            <h3>No matching items found</h3>
            <p>Try adjusting your search keywords, category, location, or date filter.</p>
            <a href="<?= e(BASE_URL) ?>/browse.php" class="btn btn-soft-primary">Clear All Filters</a>
        </div>
    <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($items as $item): ?>
                <article class="item-card">
                    <div class="item-card-media">
                        <img src="<?= e(item_image_url($item['image_path'], $item['item_name'], $item['category'])) ?>" alt="<?= e($item['item_name']) ?>">
                        <div class="card-badges">
                            <span class="badge <?= $item['type'] === 'lost' ? 'badge-lost' : 'badge-found' ?>">
                                <?= $item['type'] === 'lost' ? 'LOST' : 'FOUND' ?>
                            </span>
                            <span class="badge <?= e(status_badge_class($item['status'])) ?>">
                                <?= e($item['status']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="item-card-body">
                        <div class="item-card-meta-top">
                            <span class="item-category-chip">
                                <?= category_svg($item['category']) ?>
                                <?= e($item['category']) ?>
                            </span>
                        </div>
                        <h3 class="item-card-title">
                            <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$item['id'] ?>">
                                <?= e($item['item_name']) ?>
                            </a>
                        </h3>
                        <p class="item-card-desc"><?= e(truncate_text($item['description'], 100)) ?></p>

                        <div class="item-card-info">
                            <div class="info-row">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                <span><?= e($item['location']) ?></span>
                            </div>
                            <div class="info-row">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span><?= e(format_date($item['item_date'])) ?></span>
                            </div>
                        </div>

                        <div class="item-card-actions">
                            <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$item['id'] ?>" class="btn btn-soft-primary btn-sm btn-block">
                                View Full Details
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
