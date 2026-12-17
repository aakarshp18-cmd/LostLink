<?php
/**
 * LostLink - Admin Dashboard
 */
$pageTitle = 'Admin Dashboard – LostLink';
$adminPage = 'dashboard';
require_once __DIR__ . '/_header.php';

$pdo = getDB();

$stats = [
    'students'  => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'lost'      => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE type = 'lost'")->fetchColumn(),
    'found'     => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE type = 'found'")->fetchColumn(),
    'active'    => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Active'")->fetchColumn(),
    'matched'   => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Matched'")->fetchColumn(),
    'recovered' => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status = 'Recovered'")->fetchColumn(),
    'matches'   => (int)$pdo->query('SELECT COUNT(*) FROM matches WHERE match_score >= 45')->fetchColumn(),
];

$recentItems = $pdo->query(
    "SELECT items.*, users.name AS reporter_name, users.student_id AS reporter_sid
     FROM items
     INNER JOIN users ON users.id = items.user_id
     ORDER BY items.created_at DESC, items.id DESC
     LIMIT 8"
)->fetchAll();

$recoveredItems = $pdo->query(
    "SELECT items.*, users.name AS reporter_name
     FROM items
     INNER JOIN users ON users.id = items.user_id
     WHERE items.status = 'Recovered'
     ORDER BY items.updated_at DESC, items.id DESC
     LIMIT 8"
)->fetchAll();
?>

<div class="container">
    <div class="panel-header" style="margin-bottom:1.5rem;">
        <div>
            <h1 style="margin:0 0 0.25rem; font-size:1.75rem;">Administrator Overview</h1>
            <p style="margin:0; color:var(--ink-600);">Monitor campus lost &amp; found activity, students, and recovered items.</p>
        </div>
        <div class="action-group">
            <a href="<?= e(BASE_URL) ?>/admin/manage_items.php" class="btn btn-primary btn-sm">Manage All Reports</a>
            <a href="<?= e(BASE_URL) ?>/admin/manage_users.php" class="btn btn-secondary-green btn-sm">View All Students</a>
        </div>
    </div>

    <!-- Overall Website Statistics -->
    <div class="stats-grid" style="margin-bottom:2rem;">
        <div class="stat-card">
            <div class="stat-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= $stats['students'] ?></div>
                <div class="stat-label">Registered Students</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= $stats['lost'] ?> / <?= $stats['found'] ?></div>
                <div class="stat-label">Lost / Found Reports</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= $stats['matches'] ?></div>
                <div class="stat-label">Suggested Matches (<?= $stats['matched'] ?> Matched)</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div>
                <div class="stat-value"><?= $stats['recovered'] ?></div>
                <div class="stat-label">Successfully Recovered</div>
            </div>
        </div>
    </div>

    <!-- Recent Reports -->
    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Recent Lost &amp; Found Reports</h2>
            <a href="<?= e(BASE_URL) ?>/admin/manage_items.php" class="btn btn-soft-primary btn-sm">View All &amp; Moderate &rarr;</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Item</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Reporter</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentItems as $it): ?>
                        <tr>
                            <td class="mono-id">#<?= (int)$it['id'] ?></td>
                            <td>
                                <div class="table-item-cell">
                                    <img src="<?= e(item_image_url($it['image_path'], $it['item_name'], $it['category'])) ?>" alt="" class="table-thumb">
                                    <strong><?= e($it['item_name']) ?></strong>
                                </div>
                            </td>
                            <td><span class="badge <?= $it['type'] === 'lost' ? 'badge-lost' : 'badge-found' ?>"><?= strtoupper(e($it['type'])) ?></span></td>
                            <td><?= e($it['category']) ?></td>
                            <td><?= e($it['location']) ?></td>
                            <td><?= e($it['reporter_name']) ?> (<?= e($it['reporter_sid']) ?>)</td>
                            <td><span class="badge <?= e(status_badge_class($it['status'])) ?>"><?= e($it['status']) ?></span></td>
                            <td>
                                <a href="<?= e(BASE_URL) ?>/item_details.php?id=<?= (int)$it['id'] ?>" class="btn btn-outline-secondary btn-sm">Inspect</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Successfully Recovered Items -->
    <section class="panel">
        <div class="panel-header">
            <h2 class="panel-title">Successfully Recovered Items</h2>
            <a href="<?= e(BASE_URL) ?>/admin/manage_items.php?status=Recovered" class="btn btn-soft-primary btn-sm">View All Recovered</a>
        </div>

        <?php if (empty($recoveredItems)): ?>
            <p style="color:var(--ink-600); margin:0;">No recovered items recorded yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Location</th>
                            <th>Date</th>
                            <th>Reporter</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recoveredItems as $rec): ?>
                            <tr>
                                <td><strong><?= e($rec['item_name']) ?></strong></td>
                                <td><span class="badge <?= $rec['type'] === 'lost' ? 'badge-lost' : 'badge-found' ?>"><?= strtoupper(e($rec['type'])) ?></span></td>
                                <td><?= e($rec['category']) ?></td>
                                <td><?= e($rec['location']) ?></td>
                                <td><?= e(format_date($rec['item_date'])) ?></td>
                                <td><?= e($rec['reporter_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
