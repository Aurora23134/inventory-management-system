<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pageTitle = 'Manage Products';
$search = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$stock = $_GET['stock'] ?? '';
$productStatus = $_GET['status'] ?? 'active';
$sort = $_GET['sort'] ?? 'updated';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$allowedSorts = ['updated' => 'p.updated_at DESC', 'name' => 'p.name ASC', 'quantity' => 'p.quantity ASC', 'price' => 'p.price DESC'];
$orderBy = $allowedSorts[$sort] ?? $allowedSorts['updated'];

$where = [];
$params = [];
if (in_array($productStatus, ['active','archived'], true)) {
    $where[] = 'p.status = :product_status';
    $params['product_status'] = $productStatus;
} else {
    $productStatus = 'all';
}
if ($search !== '') {
    $where[] = '(p.name LIKE :search OR p.sku LIKE :search OR p.description LIKE :search OR p.location LIKE :search)';
    $params['search'] = '%' . $search . '%';
}
if ($category > 0) {
    $where[] = 'p.category_id = :category';
    $params['category'] = $category;
}
if ($stock === 'low') {
    $where[] = 'p.quantity > 0 AND p.quantity <= p.reorder_level';
} elseif ($stock === 'out') {
    $where[] = 'p.quantity <= 0';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p {$whereSql}");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$sql = "SELECT p.*, c.name AS category_name, s.name AS supplier_name FROM products p JOIN categories c ON p.category_id=c.id LEFT JOIN suppliers s ON p.supplier_id=s.id {$whereSql} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<section class="container section">
    <div class="section-heading">
        <div><p class="eyebrow">Admin</p><h1>Manage Products</h1></div>
        <a class="btn" href="<?= BASE_URL ?>/admin/product_form.php">Add Product</a>
    </div>

    <form class="filter-bar" method="get">
        <input type="search" name="search" placeholder="Search product, SKU, location" value="<?= e($search) ?>">
        <select name="category"><option value="0">All categories</option><?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?></select>
        <select name="stock"><option value="">All stock</option><option value="low" <?= $stock==='low'?'selected':'' ?>>Low stock</option><option value="out" <?= $stock==='out'?'selected':'' ?>>Out of stock</option></select>
        <select name="status"><option value="active" <?= $productStatus==='active'?'selected':'' ?>>Active</option><option value="archived" <?= $productStatus==='archived'?'selected':'' ?>>Archived</option><option value="all" <?= $productStatus==='all'?'selected':'' ?>>All</option></select>
        <select name="sort"><option value="updated" <?= $sort==='updated'?'selected':'' ?>>Recently updated</option><option value="name" <?= $sort==='name'?'selected':'' ?>>Name</option><option value="quantity" <?= $sort==='quantity'?'selected':'' ?>>Lowest stock</option><option value="price" <?= $sort==='price'?'selected':'' ?>>Highest price</option></select>
        <button class="btn" type="submit">Apply</button>
    </form>

    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th>Category</th><th>Supplier</th><th>Stock</th><th>Location</th><th>Price</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($products as $product): [$label, $class] = stockStatus((int)$product['quantity']); ?>
            <tr>
                <td><strong><?= e($product['name']) ?></strong><br><small><?= e($product['sku']) ?></small></td>
                <td><?= e($product['category_name']) ?></td>
                <td><?= e($product['supplier_name'] ?? '-') ?></td>
                <td><span class="badge <?= $class ?>"><?= e($label) ?></span><br><small><?= (int)$product['quantity'] ?> / reorder <?= (int)$product['reorder_level'] ?></small></td>
                <td><?= e($product['location']) ?></td>
                <td><?= money($product['price']) ?></td>
                <td class="actions"><a class="btn btn-small btn-secondary" href="<?= BASE_URL ?>/public/product.php?id=<?= $product['id'] ?>">View</a><a class="btn btn-small" href="<?= BASE_URL ?>/admin/product_form.php?id=<?= $product['id'] ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>

    <div class="pagination">
        <?php for ($i=1; $i <= $pages; $i++): $query = $_GET; $query['page'] = $i; ?>
            <a class="<?= $i === $page ? 'active' : '' ?>" href="?<?= http_build_query($query) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
