<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();
if (!$product) {
    flash('danger', 'Product not found.');
    redirect('/admin/products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'archive') {
        $stmt = $pdo->prepare("UPDATE products SET status='archived' WHERE id=:id");
        $stmt->execute(['id' => $id]);
        flash('success', 'Product archived. It can still be found under archived products.');
    } elseif ($action === 'restore') {
        $stmt = $pdo->prepare("UPDATE products SET status='active' WHERE id=:id");
        $stmt->execute(['id' => $id]);
        flash('success', 'Product restored.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id=:id');
        $stmt->execute(['id' => $id]);
        flash('success', 'Product permanently deleted.');
    }
    redirect('/admin/products.php');
}
$pageTitle = 'Archive or Delete Product';
include __DIR__ . '/../includes/header.php';
?>
<section class="container section narrow">
    <a class="back-link" href="<?= BASE_URL ?>/admin/product_form.php?id=<?= $id ?>">← Back to product</a>
    <div class="danger-zone">
        <p class="eyebrow">Product management</p>
        <h1><?= e($product['name']) ?></h1>
        <p>In real business software, products are usually archived instead of immediately deleted. This keeps historic data safer and avoids accidentally breaking reports or stock history.</p>
        <form method="post" class="form-stack">
            <?= csrfField() ?>
            <?php if ($product['status'] === 'active'): ?>
                <button class="btn btn-secondary" name="action" value="archive" type="submit">Archive Product</button>
            <?php else: ?>
                <button class="btn" name="action" value="restore" type="submit">Restore Product</button>
            <?php endif; ?>
            <hr>
            <p class="muted">Permanent deletion is available, but requires confirmation.</p>
            <label>Type DELETE to confirm<input name="confirm" data-confirm-target="delete-button" placeholder="DELETE"></label>
            <button class="btn btn-danger" id="delete-button" name="action" value="delete" type="submit" disabled>Permanently Delete Product</button>
        </form>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
