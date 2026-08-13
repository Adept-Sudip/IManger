<?php

require_once __DIR__ . '/config/functions.php';
require_login();

if (!is_staff()) {
    redirect(is_owner() ? 'dashboard.php' : 'login.php');
}

$user = auth_user();
$totalProducts = fetch_value('SELECT COUNT(*) AS total FROM products', 'total', '', [], 0);
$lowStock = fetch_value('SELECT COUNT(*) AS total FROM products WHERE stock_qty < 5', 'total', '', [], 0);
$sharedTransactions = fetch_value('SELECT COUNT(*) AS total FROM inventory_transactions', 'total', '', [], 0);
$allTransactions = fetch_all(
    'SELECT t.*, p.product_name, p.sku, u.name AS staff_name
     FROM inventory_transactions t
     LEFT JOIN products p ON p.id = t.product_id
     LEFT JOIN users u ON u.id = t.user_id
    ORDER BY t.id DESC'
);

$lowStockProducts = fetch_all(
    'SELECT * FROM products ORDER BY stock_qty ASC, product_name ASC LIMIT 6'
);

$title = 'Staff Dashboard | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<section>
    <div class="panel">
        <h2>Welcome, <?php echo e($user['name']); ?></h2>
        <p class="muted">Role: <?php echo e($user['role']); ?></p>
    </div>

    <div class="grid-4 section">
        <div class="metric">
            <span class="pill">Products</span>
            <p class="value"><?php echo e($totalProducts); ?></p>
        </div>
        <div class="metric">
            <span class="pill">Low Stock</span>
            <p class="value"><?php echo e($lowStock); ?></p>
        </div>
        <div class="metric">
            <span class="pill">All Transactions</span>
            <p class="value"><?php echo e($sharedTransactions); ?></p>
        </div>
        <div class="metric">
            <span class="pill">My Role</span>
            <p class="value">Staff</p>
        </div>
    </div>

    <div class="panel section">
        <h3>All Transactions</h3>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Type</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Staff</th>
                    <th>Date</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($allTransactions as $transaction): ?>
                    <tr>
                        <td><span class="status <?php echo e($transaction['transaction_type']); ?>"><?php echo e($transaction['transaction_type']); ?></span></td>
                        <td><?php echo e($transaction['product_name'] ?? 'Unknown'); ?><br><span class="muted"><?php echo e($transaction['sku'] ?? ''); ?></span></td>
                        <td><?php echo e($transaction['quantity']); ?></td>
                        <td>Rs <?php echo money($transaction['total_amount']); ?></td>
                        <td><?php echo e($transaction['staff_name'] ?? ''); ?></td>
                        <td><?php echo e($transaction['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$allTransactions): ?>
                    <tr><td colspan="6">No transactions yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel section">
        <h3>Low Stock Products</h3>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Stock</th>
                    <th>Selling Price</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($lowStockProducts as $product): ?>
                    <tr>
                        <td><?php echo e($product['product_name']); ?></td>
                        <td><?php echo e($product['sku']); ?></td>
                        <td>
                            <span class="<?php echo ((int) $product['stock_qty'] < 5) ? 'stock-critical' : ''; ?>">
                                <?php echo e($product['stock_qty']); ?>
                            </span>
                        </td>
                        <td>Rs <?php echo money($product['selling_price']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lowStockProducts): ?>
                    <tr><td colspan="4">No low stock items.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>