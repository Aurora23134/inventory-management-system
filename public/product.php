<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, s.name AS supplier_name, s.email AS supplier_email, s.phone AS supplier_phone
    FROM products p
    JOIN categories c ON p.category_id = c.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE p.id = :id");
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/../includes/header.php';
    echo '<div class="container section"><div class="empty-state">Product not found.</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}
[$label, $class] = stockStatus((int)$product['quantity']);
$pageTitle = $product['name'];
include __DIR__ . '/../includes/header.php';
?>
<section class="container section">
    <a class="back-link" href="<?= BASE_URL ?>/index.php">← Back to catalog</a>
    <div class="detail-grid">
        <div class="detail-image" style="background-image:url('<?= e($product['image_url'] ?: 'https://images.unsplash.com/photo-1581091226033-d5c48150dbaa?auto=format&fit=crop&w=900&q=80') ?>')"></div>
        <div class="detail-card">
            <div class="product-topline"><span><?= e($product['sku']) ?></span><span class="badge <?= $class ?>"><?= e($label) ?></span></div>
            <h1><?= e($product['name']) ?></h1>
            <p><?= e($product['description']) ?></p>
            <div class="info-grid">
                <div><small>Category</small><strong><?= e($product['category_name']) ?></strong></div>
                <div><small>Price</small><strong><?= money($product['price']) ?></strong></div>
                <div><small>Quantity</small><strong><?= (int)$product['quantity'] ?></strong></div>
                <div><small>Reorder level</small><strong><?= (int)$product['reorder_level'] ?></strong></div>
                <div><small>Location</small><strong><?= e($product['location']) ?></strong></div>
                <div><small>Supplier</small><strong><?= e($product['supplier_name'] ?? 'Unknown') ?></strong></div>
            </div>
            <?php if (isLoggedIn()): ?>
                <div class="detail-actions">
                    <a class="btn" href="<?= BASE_URL ?>/admin/product_form.php?id=<?= $product['id'] ?>">Edit Product</a>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/products.php">Manage Products</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
