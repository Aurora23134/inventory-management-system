<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
verifyCsrf();

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$errors = [];
$product = ['sku'=>'','name'=>'','description'=>'','category_id'=>'','supplier_id'=>'','price'=>'','quantity'=>'','reorder_level'=>LOW_STOCK_LIMIT,'location'=>'','image_url'=>'','status'=>'active'];
if ($editing) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();
    if (!$product) { flash('danger', 'Product not found.'); redirect('/admin/products.php'); }
}
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product = [
        'sku' => strtoupper(trim($_POST['sku'] ?? '')),
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'supplier_id' => ($_POST['supplier_id'] ?? '') !== '' ? (int)$_POST['supplier_id'] : null,
        'price' => $_POST['price'] ?? '',
        'quantity' => $_POST['quantity'] ?? '',
        'reorder_level' => $_POST['reorder_level'] ?? LOW_STOCK_LIMIT,
        'location' => trim($_POST['location'] ?? ''),
        'image_url' => trim($_POST['image_url'] ?? ''),
        'status' => in_array($_POST['status'] ?? 'active', ['active','archived'], true) ? $_POST['status'] : 'active',
    ];
    if ($product['sku'] === '' || !preg_match('/^[A-Z0-9-]{3,40}$/', $product['sku'])) $errors[] = 'SKU is required and may only contain letters, numbers and dashes.';
    if (strlen($product['name']) < 3) $errors[] = 'Product name must be at least 3 characters.';
    if (strlen($product['description']) < 10) $errors[] = 'Description must be at least 10 characters.';
    if ($product['category_id'] <= 0) $errors[] = 'Please select a category.';
    if (!is_numeric($product['price']) || (float)$product['price'] < 0) $errors[] = 'Price must be a positive number.';
    if (!filter_var($product['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) && $product['quantity'] !== '0') $errors[] = 'Quantity must be 0 or higher.';
    if (!filter_var($product['reorder_level'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) && $product['reorder_level'] !== '0') $errors[] = 'Reorder level must be 0 or higher.';
    if ($product['location'] === '') $errors[] = 'Location is required.';
    if ($product['image_url'] !== '' && !filter_var($product['image_url'], FILTER_VALIDATE_URL)) $errors[] = 'Image URL must be a valid URL.';
    $skuCheck = $pdo->prepare('SELECT id FROM products WHERE sku = :sku AND id != :id');
    $skuCheck->execute(['sku' => $product['sku'], 'id' => $id]);
    if ($skuCheck->fetch()) $errors[] = 'This SKU is already in use.';

    if (!$errors) {
        if ($editing) {
            $oldQtyStmt = $pdo->prepare('SELECT quantity FROM products WHERE id=:id');
            $oldQtyStmt->execute(['id'=>$id]);
            $oldQty = (int)$oldQtyStmt->fetchColumn();
            $stmt = $pdo->prepare('UPDATE products SET sku=:sku,name=:name,description=:description,category_id=:category_id,supplier_id=:supplier_id,price=:price,quantity=:quantity,reorder_level=:reorder_level,location=:location,image_url=:image_url,status=:status WHERE id=:id');
            $stmt->execute($product + ['id' => $id]);
            $diff = (int)$product['quantity'] - $oldQty;
            if ($diff !== 0) {
                $mov = $pdo->prepare('INSERT INTO stock_movements (product_id, movement_type, quantity, note) VALUES (:id, :type, :qty, :note)');
                $mov->execute(['id'=>$id, 'type'=>'adjustment', 'qty'=>abs($diff), 'note'=>'Quantity updated from product form']);
            }
            flash('success', 'Product updated successfully.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (sku,name,description,category_id,supplier_id,price,quantity,reorder_level,location,image_url,status) VALUES (:sku,:name,:description,:category_id,:supplier_id,:price,:quantity,:reorder_level,:location,:image_url,:status)');
            $stmt->execute($product);
            $newId = (int)$pdo->lastInsertId();
            $mov = $pdo->prepare('INSERT INTO stock_movements (product_id, movement_type, quantity, note) VALUES (:id, :type, :qty, :note)');
            $mov->execute(['id'=>$newId, 'type'=>'in', 'qty'=>(int)$product['quantity'], 'note'=>'Initial product stock']);
            flash('success', 'Product created successfully.');
        }
        redirect('/admin/products.php');
    }
}
$pageTitle = $editing ? 'Edit Product' : 'Add Product';
include __DIR__ . '/../includes/header.php';
?>
<section class="container section">
    <div class="section-heading"><div><p class="eyebrow">Admin</p><h1><?= $editing ? 'Edit Product' : 'Add Product' ?></h1></div><a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/products.php">Back to products</a></div>
    <?php if ($errors): ?><div class="alert danger"><strong>Please fix:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form-card">
        <?= csrfField() ?>
        <div class="form-grid">
            <label>SKU<input name="sku" value="<?= e($product['sku']) ?>" required placeholder="IMS-1008"></label>
            <label>Name<input name="name" value="<?= e($product['name']) ?>" required></label>
            <label>Category<select name="category_id" required><option value="">Select category</option><?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>" <?= (int)$product['category_id']===(int)$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option><?php endforeach; ?></select></label>
            <label>Supplier<select name="supplier_id"><option value="">No supplier</option><?php foreach ($suppliers as $sup): ?><option value="<?= $sup['id'] ?>" <?= (int)($product['supplier_id'] ?? 0)===(int)$sup['id']?'selected':'' ?>><?= e($sup['name']) ?></option><?php endforeach; ?></select></label>
            <label>Price<input type="number" step="0.01" min="0" name="price" value="<?= e((string)$product['price']) ?>" required></label>
            <label>Quantity<input type="number" min="0" name="quantity" value="<?= e((string)$product['quantity']) ?>" required></label>
            <label>Reorder level<input type="number" min="0" name="reorder_level" value="<?= e((string)$product['reorder_level']) ?>" required></label>
            <label>Location<input name="location" value="<?= e($product['location']) ?>" required></label>
            <label class="full">Image URL<input type="url" name="image_url" value="<?= e($product['image_url'] ?? '') ?>"></label>
            <label>Status<select name="status"><option value="active" <?= $product['status']==='active'?'selected':'' ?>>Active</option><option value="archived" <?= $product['status']==='archived'?'selected':'' ?>>Archived</option></select></label>
            <label class="full">Description<textarea name="description" rows="5" required><?= e($product['description']) ?></textarea></label>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $editing ? 'Save Changes' : 'Create Product' ?></button>
            <?php if ($editing): ?><a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/delete_product.php?id=<?= $id ?>">Archive / Delete</a><?php endif; ?>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
