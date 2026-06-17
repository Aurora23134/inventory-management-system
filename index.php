<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Product Catalog';
$search = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$status = $_GET['stock'] ?? '';
$sort = $_GET['sort'] ?? 'name';

$allowedSorts = ['name' => 'p.name ASC', 'price' => 'p.price ASC', 'stock' => 'p.quantity ASC', 'newest' => 'p.created_at DESC'];
$orderBy = $allowedSorts[$sort] ?? $allowedSorts['name'];

$params = [];
$where = ["p.status = 'active'"];
if ($search !== '') {
    $where[] = '(p.name LIKE :search OR p.sku LIKE :search OR p.description LIKE :search)';
    $params['search'] = '%' . $search . '%';
}
if ($category > 0) {
    $where[] = 'p.category_id = :category';
    $params['category'] = $category;
}
if ($status === 'low') {
    $where[] = 'p.quantity > 0 AND p.quantity <= p.reorder_level';
} elseif ($status === 'out') {
    $where[] = 'p.quantity <= 0';
} elseif ($status === 'available') {
    $where[] = 'p.quantity > p.reorder_level';
}

$sql = "SELECT p.*, c.name AS category_name, s.name AS supplier_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN suppliers s ON p.supplier_id = s.id
        WHERE " . implode(' AND ', $where) . " ORDER BY {$orderBy}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$stats = [
    'products' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
    'low' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active' AND quantity > 0 AND quantity <= reorder_level")->fetchColumn(),
    'out' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active' AND quantity <= 0")->fetchColumn(),
];
include __DIR__ . '/includes/header.php';
?>
<section class="hero catalog-hero">
    <div class="container hero-grid">
        <div>
            <p class="eyebrow">Portfolio Project</p>
            <h1>Inventory Management System</h1>
            <p>A compact business inventory platform with product catalog, admin tools, stock monitoring and secure CRUD functionality.</p>
            <div class="hero-actions">
                <a class="btn" href="#catalog">Browse Catalog</a>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/login.php">Admin Dashboard</a>
            </div>
        </div>
        <div class="hero-panel">
            <div class="mini-stat"><span><?= $stats['products'] ?></span><small>Active products</small></div>
            <div class="mini-stat warning"><span><?= $stats['low'] ?></span><small>Low stock alerts</small></div>
            <div class="mini-stat danger"><span><?= $stats['out'] ?></span><small>Out of stock</small></div>
        </div>
    </div>
</section>

<section class="container section" id="catalog">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Public Catalog</p>
            <h2>Products</h2>
        </div>
        <p class="muted">Users can view product information without admin access.</p>
    </div>

    <form class="filter-bar" method="get">
        <input type="search" name="search" placeholder="Search by name, SKU or description" value="<?= e($search) ?>">
        <select name="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="stock">
            <option value="">All stock statuses</option>
            <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
            <option value="low" <?= $status === 'low' ? 'selected' : '' ?>>Low stock</option>
            <option value="out" <?= $status === 'out' ? 'selected' : '' ?>>Out of stock</option>
        </select>
        <select name="sort">
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Sort by name</option>
            <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Sort by price</option>
            <option value="stock" <?= $sort === 'stock' ? 'selected' : '' ?>>Sort by stock</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
        </select>
        <button class="btn" type="submit">Filter</button>
    </form>

    <?php if (!$products): ?>
        <div class="empty-state">No products found. Try changing your filters.</div>
    <?php endif; ?>

    <div class="product-grid">
        <?php foreach ($products as $product): [$label, $class] = stockStatus((int)$product['quantity']); ?>
            <article class="product-card">
                <div class="product-image" style="background-image:url('<?= e($product['image_url'] ?: 'https://images.unsplash.com/photo-1581091226033-d5c48150dbaa?auto=format&fit=crop&w=900&q=80') ?>')"></div>
                <div class="product-content">
                    <div class="product-topline"><span><?= e($product['sku']) ?></span><span class="badge <?= $class ?>"><?= e($label) ?></span></div>
                    <h3><?= e($product['name']) ?></h3>
                    <p><?= e(substr($product['description'], 0, 120)) ?><?= strlen($product['description']) > 120 ? '...' : '' ?></p>
                    <div class="product-meta">
                        <span><?= e($product['category_name']) ?></span>
                        <span><?= (int)$product['quantity'] ?> in stock</span>
                    </div>
                    <div class="product-footer">
                        <strong><?= money($product['price']) ?></strong>
                        <a class="btn btn-small" href="<?= BASE_URL ?>/public/product.php?id=<?= $product['id'] ?>">View Details</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
