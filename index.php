<?php
/**
 * LostLink - Unified Home, Browse Items & Suggested Matches Scrollable Portal
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/matcher.php';

$pdo = getDB();

// Handle manual match scan from #matches section
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'recalculate') {
    if (!verify_csrf_token()) {
        set_flash('error', 'Invalid security token.');
    } else {
        $total = recalculate_all_matches($pdo);
        set_flash('success', 'Smart matching scan completed! ' . $total . ' suggested match(es) evaluated.');
    }
    redirect(BASE_URL . '/index.php#matches');
}

// Fetch live campus statistics
$stats = [
    'lost'      => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE type = 'lost'")->fetchColumn(),
    'found'     => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE type = 'found'")->fetchColumn(),
    'recovered' => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Recovered'")->fetchColumn(),
    'matches'   => (int)$pdo->query("SELECT COUNT(*) FROM matches WHERE match_score >= 45 AND status != 'Dismissed'")->fetchColumn(),
];

// Fetch all lost & found items for the connected #browse section
$allItems = $pdo->query(
    "SELECT items.*, users.name AS reporter_name
     FROM items
     INNER JOIN users ON users.id = items.user_id
     ORDER BY items.created_at DESC, items.id DESC"
)->fetchAll();

// Fetch suggested matches for the connected #matches section
$matches = $pdo->query(
    "SELECT
        m.id AS match_id,
        m.match_score,
        m.score_details,
        l.id AS lost_id,
        l.item_name AS lost_name,
        l.category AS lost_category,
        l.location AS lost_location,
        l.item_date AS lost_date,
        l.image_path AS lost_image,
        l.status AS lost_status,
        lu.name AS lost_reporter,
        f.id AS found_id,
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
     WHERE m.match_score >= 45 AND m.status != 'Dismissed'
     ORDER BY m.match_score DESC, m.created_at DESC"
)->fetchAll();

$pageTitle  = 'LostLink – Campus Lost & Found Portal';
$activePage = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Section 1: Home (Hero + Live Stats) -->
<section id="home" data-scroll-section="home">
    <div class="hero-section">
        <div class="container">
            <div class="hero-minimal">
                <h1 class="hero-title">
                    Lost Something? <span class="highlight">Let's Find It Together!</span>
                </h1>
                <p class="hero-subtitle">
                    Report lost or found campus belongings in one place. LostLink automatically matches reports by category, location, and date.
                </p>
                <div class="hero-actions">
                    <a href="<?= e(BASE_URL) ?>/report_lost.php" class="btn btn-primary btn-lg">
                        Report Lost Item
                    </a>
                    <a href="<?= e(BASE_URL) ?>/report_found.php" class="btn btn-secondary-green btn-lg">
                        Report Found Item
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon amber">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['lost'] ?></div>
                        <div class="stat-label">Lost Items</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['found'] ?></div>
                        <div class="stat-label">Found Items</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['recovered'] ?></div>
                        <div class="stat-label">Reunited</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    </div>
                    <div>
                        <div class="stat-value"><?= $stats['matches'] ?></div>
                        <div class="stat-label">Suggested Matches</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 2: Browse Lost & Found Items -->
<section id="browse" data-scroll-section="browse" class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Browse Lost &amp; Found Items</h2>
                <p class="section-subtitle">Switch tabs or filter by item name and category.</p>
            </div>
            <div class="action-group">
                <a href="<?= e(BASE_URL) ?>/browse.php" class="btn btn-outline-secondary btn-sm">Advanced Filters &rarr;</a>
            </div>
        </div>

        <div class="tabs-bar" role="tablist">
            <button type="button" class="tab-link tab-btn active" data-browse-tab="all">
                All Items (<span class="mono-id"><?= count($allItems) ?></span>)
            </button>
            <button type="button" class="tab-link tab-btn" data-browse-tab="lost">
                Lost Items (<span class="mono-id"><?= $stats['lost'] ?></span>)
            </button>
            <button type="button" class="tab-link tab-btn" data-browse-tab="found">
                Found Items (<span class="mono-id"><?= $stats['found'] ?></span>)
            </button>
        </div>

        <div class="filter-panel">
            <div class="filter-grid filter-grid-3">
                <div class="form-group">
                    <label class="form-label" for="homeBrowseSearch">Search Item or Location</label>
                    <input type="text" id="homeBrowseSearch" class="form-control" placeholder="e.g., Black Wallet, Charger, Library...">
                </div>
                <div class="form-group">
                    <label class="form-label" for="homeBrowseCategory">Category</label>
                    <select id="homeBrowseCategory" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach (LOSTLINK_CATEGORIES as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="results-summary" id="homeBrowseCount" style="margin-bottom:0.55rem;">
                    <?= count($allItems) ?> reports
                </div>
            </div>
        </div>

        <?php if (empty($allItems)): ?>
            <div class="empty-state">
                <h3>No items reported yet</h3>
                <p>Report a lost or found item to get started.</p>
                <a href="<?= e(BASE_URL) ?>/report_lost.php" class="btn btn-primary">Report Lost Item</a>
            </div>
        <?php else: ?>
            <div class="cards-grid" id="homeBrowseGrid">
                <?php foreach ($allItems as $item): ?>
                    <article class="item-card"
                             data-type="<?= e($item['type']) ?>"
                             data-name="<?= e($item['item_name']) ?>"
                             data-category="<?= e($item['category']) ?>"
                             data-location="<?= e($item['location']) ?>">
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
                            <p class="item-card-desc"><?= e(truncate_text($item['description'], 95)) ?></p>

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
                                    View Details
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Section 3: Suggested Matches -->
<section id="matches" data-scroll-section="matches" class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Suggested Matches</h2>
                <p class="section-subtitle">Automatic pairings scored by category, campus location, date, and title.</p>
            </div>
            <div class="action-group">
                <form method="POST" action="<?= e(BASE_URL) ?>/index.php" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="recalculate">
                    <button type="submit" class="btn btn-primary btn-sm">Run Smart Match Scan</button>
                </form>
                <a href="<?= e(BASE_URL) ?>/matches.php" class="btn btn-outline-secondary btn-sm">Filter Matches &rarr;</a>
            </div>
        </div>

        <?php if (empty($matches)): ?>
            <div class="empty-state">
                <h3>No suggested matches yet</h3>
                <p>Matches appear here automatically as lost and found items are reported.</p>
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
                                    </div>
                                    <div style="margin-top:0.65rem;">
                                        <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$m['lost_id'] ?>" class="btn btn-outline-secondary btn-sm">
                                            View Lost Report
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="match-connector" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            </div>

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
</section>

<!-- How LostLink Works -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">How LostLink Works</h2>
                <p class="section-subtitle">Four steps from reporting an item to recovery.</p>
            </div>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-num">1</div>
                <h3>Sign In</h3>
                <p>Register with your campus email and student ID.</p>
            </div>
            <div class="step-card">
                <div class="step-num">2</div>
                <h3>Post Report</h3>
                <p>Add the item name, category, location, date, and photo.</p>
            </div>
            <div class="step-card">
                <div class="step-num">3</div>
                <h3>Auto-Match</h3>
                <p>LostLink scores matching lost and found items automatically.</p>
            </div>
            <div class="step-card">
                <div class="step-num">4</div>
                <h3>Recover</h3>
                <p>Contact the reporter, verify ownership, and mark Recovered.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
