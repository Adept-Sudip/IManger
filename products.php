<?php

require_once __DIR__ . '/config/functions.php';
require_login();

$user = auth_user();
$isOwner = is_owner();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isOwner) {
        set_flash('error', 'Only the owner can manage products.');
        redirect('products.php');
    }

    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        db_run('DELETE FROM products WHERE id = ?', 'i', [$productId])->close();
        set_flash('success', 'Product deleted successfully.');
        redirect('products.php');
    }

    $productId = (int) ($_POST['product_id'] ?? 0);
    $productName = trim($_POST['product_name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $costPrice = (float) ($_POST['cost_price'] ?? 0);
    $sellingPrice = (float) ($_POST['selling_price'] ?? 0);
    $stockQty = (int) ($_POST['stock_qty'] ?? 0);

    if ($productName === '') {
        $errors[] = 'Product name is required.';
    }

    if ($sku === '') {
        $errors[] = 'SKU is required.';
    }

    if ($costPrice < 0 || $sellingPrice < 0 || $stockQty < 0) {
        $errors[] = 'Prices and stock cannot be negative.';
    }

    $duplicate = fetch_one(
        'SELECT id FROM products WHERE sku = ? AND id <> ?',
        'si',
        [$sku, $productId]
    );

    if ($duplicate) {
        $errors[] = 'SKU already exists.';
    }

    if (!$errors) {
        if ($productId > 0) {
            db_run(
                'UPDATE products SET product_name = ?, sku = ?, cost_price = ?, selling_price = ?, stock_qty = ?, updated_at = NOW() WHERE id = ?',
                'ssddii',
                [$productName, $sku, $costPrice, $sellingPrice, $stockQty, $productId]
            )->close();
            set_flash('success', 'Product updated successfully.');
        } else {
            db_run(
                'INSERT INTO products (product_name, sku, cost_price, selling_price, stock_qty) VALUES (?, ?, ?, ?, ?)',
                'ssddi',
                [$productName, $sku, $costPrice, $sellingPrice, $stockQty]
            )->close();
            set_flash('success', 'Product added successfully.');
        }

        redirect('products.php');
    }
}

$editingProduct = null;
if (isset($_GET['edit'])) {
    $editingProduct = fetch_one('SELECT * FROM products WHERE id = ?', 'i', [(int) $_GET['edit']]);
}

$search = trim($_GET['search'] ?? '');
$products = fetch_all(
    'SELECT * FROM products WHERE product_name LIKE ? OR sku LIKE ? ORDER BY id DESC',
    'ss',
    ['%' . $search . '%', '%' . $search . '%']
);

$title = 'Products | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<div class="grid-2">
    <section class="card">
        <?php if ($isOwner): ?>
            <h2><?php echo $editingProduct ? 'Edit Product' : 'Add Product'; ?></h2>

            <?php if ($errors): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo e($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" data-validate>
                <input type="hidden" name="product_id" value="<?php echo e($editingProduct['id'] ?? 0); ?>">
                <div class="form-grid">
                    <div>
                        <label>Product Name</label>
                        <input name="product_name" value="<?php echo e($editingProduct['product_name'] ?? old('product_name')); ?>" required>
                    </div>
                    <div>
                        <label>SKU</label>
                        <input name="sku" value="<?php echo e($editingProduct['sku'] ?? old('sku')); ?>" required>
                    </div>
                    <div class="grid-2">
                        <div>
                            <label>Cost Price</label>
                            <input type="number" step="0.01" min="0" name="cost_price" value="<?php echo e($editingProduct['cost_price'] ?? old('cost_price')); ?>" data-positive="true" required>
                        </div>
                        <div>
                            <label>Selling Price</label>
                            <input type="number" step="0.01" min="0" name="selling_price" value="<?php echo e($editingProduct['selling_price'] ?? old('selling_price')); ?>" data-positive="true" required>
                        </div>
                    </div>
                    <div>
                        <label>Stock Quantity</label>
                        <input type="number" min="0" name="stock_qty" value="<?php echo e($editingProduct['stock_qty'] ?? old('stock_qty', '0')); ?>" data-positive="true" required>
                    </div>
                </div>
                <div class="actions" style="margin-top: 1rem;">
                    <button type="submit">Save Product</button>
                    <?php if ($editingProduct): ?>
                        <a class="btn btn-secondary" href="products.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        <?php else: ?>
            <h2>Inventory</h2>
            <p class="muted">Browse available stock and selling prices.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Product List</h2>
        <div style="margin-bottom: 1rem;">
            <label for="inventory-search">Search inventory</label>
            <input id="inventory-search" type="search" placeholder="Search by product or SKU" data-inventory-search>
        </div>
        <div class="table-wrap">
            <table data-inventory-table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>SKU</th>
                    <?php if ($isOwner): ?>
                        <th>Cost</th>
                    <?php endif; ?>
                    <th>Selling</th>
                    <th>Stock</th>
                    <?php if ($isOwner): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr data-inventory-row data-searchable="<?php echo e(strtolower($product['product_name'] . ' ' . $product['sku'])); ?>">
                        <td><?php echo e($product['product_name']); ?></td>
                        <td><?php echo e($product['sku']); ?></td>
                        <?php if ($isOwner): ?>
                            <td>Rs <?php echo money($product['cost_price']); ?></td>
                        <?php endif; ?>
                        <td>Rs <?php echo money($product['selling_price']); ?></td>
                        <td><?php echo e($product['stock_qty']); ?></td>
                        <?php if ($isOwner): ?>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary" href="products.php?edit=<?php echo e($product['id']); ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo e($product['id']); ?>">
                                        <button type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <tr><td colspan="<?php echo $isOwner ? 6 : 4; ?>">No products found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
