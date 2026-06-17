<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pageTitle = 'Admin Dashboard';

$stats = [
    'active' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
    'archived' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='archived'")->fetchColumn(),
    'low' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active' AND quantity > 0 AND quantity <= reorder_level")->fetchColumn(),
    'out' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active' AND quantity <= 0")->fetchColumn(),
    'value' => (float)$pdo->query("SELECT COALESCE(SUM(price * quantity), 0) FROM products WHERE status='active'")->fetchColumn(),
];
$lowProducts = $pdo->query("SELECT id, sku, name, quantity, reorder_level FROM products WHERE status='active' AND quantity <= reorder_level ORDER BY quantity ASC LIMIT 6")->fetchAll();
$recent = $pdo->query("SELECT sm.*, p.name, p.sku FROM stock_movements sm JOIN products p ON sm.product_id = p.id ORDER BY sm.created_at DESC LIMIT 8")->fetchAll();
$categoryStats = $pdo->query("SELECT c.name, COUNT(p.id) AS total FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.status='active' GROUP BY c.id ORDER BY total DESC")->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<section class="container section">
    <div class="section-heading">
        <div><p class="eyebrow">Admin</p><h1>Inventory Dashboard</h1></div>
        <a class="btn" href="<?= BASE_URL ?>/admin/product_form.php">Add Product</a>
    </div>
    <div class="stat-grid">
        <div class="stat-card"><span><?= $stats['active'] ?></span><small>Active products</small></div>
        <div class="stat-card warning"><span><?= $stats['low'] ?></span><small>Low stock</small></div>
        <div class="stat-card danger"><span><?= $stats['out'] ?></span><small>Out of stock</small></div>
        <div class="stat-card"><span><?= money($stats['value']) ?></span><small>Inventory value</small></div>
    </div>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-heading"><h2>Stock attention</h2><a href="<?= BASE_URL ?>/admin/products.php?stock=low">View all</a></div>
            <?php if (!$lowProducts): ?><p class="muted">No low-stock products.</p><?php endif; ?>
            <div class="stack-list">
                <?php foreach ($lowProducts as $product): ?>
                    <a class="list-row" href="<?= BASE_URL ?>/admin/product_form.php?id=<?= $product['id'] ?>">
                        <span><strong><?= e($product['name']) ?></strong><small><?= e($product['sku']) ?></small></span>
                        <span class="badge <?= (int)$product['quantity'] <= 0 ? 'danger' : 'warning' ?>"><?= (int)$product['quantity'] ?> left</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="panel">
            <div class="panel-heading"><h2>Categories</h2></div>
            <div class="stack-list">
                <?php foreach ($categoryStats as $cat): ?>
                    <div class="list-row"><span><?= e($cat['name']) ?></span><strong><?= (int)$cat['total'] ?></strong></div>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="panel wide">
            <div class="panel-heading"><h2>Recent stock activity</h2></div>
            <div class="table-wrap"><table><thead><tr><th>Product</th><th>Type</th><th>Amount</th><th>Note</th><th>Date</th></tr></thead><tbody>
                <?php foreach ($recent as $row): ?>
                    <tr><td><?= e($row['name']) ?><br><small><?= e($row['sku']) ?></small></td><td><span class="badge"><?= e($row['movement_type']) ?></span></td><td><?= (int)$row['quantity'] ?></td><td><?= e($row['note'] ?? '-') ?></td><td><?= e(date('d M Y H:i', strtotime($row['created_at']))) ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
        </section>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
