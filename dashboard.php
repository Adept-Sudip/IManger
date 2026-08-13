<?php

require_once __DIR__ . '/config/functions.php';
require_owner();

$user = auth_user();
$totalProducts = fetch_value('SELECT COUNT(*) AS total FROM products', 'total', '', [], 0);
$lowStock = fetch_value('SELECT COUNT(*) AS total FROM products WHERE stock_qty < 5', 'total', '', [], 0);
$stockValue = fetch_value('SELECT COALESCE(SUM(stock_qty * cost_price), 0) AS total FROM products', 'total', '', [], 0);
$salesRevenue = fetch_value('SELECT COALESCE(SUM(total_amount), 0) AS total FROM inventory_transactions WHERE transaction_type = "sale"', 'total', '', [], 0);
$purchaseExpense = fetch_value('SELECT COALESCE(SUM(total_amount), 0) AS total FROM inventory_transactions WHERE transaction_type = "purchase"', 'total', '', [], 0);
$saleCost = fetch_value('SELECT COALESCE(SUM(quantity * unit_cost), 0) AS total FROM inventory_transactions WHERE transaction_type = "sale"', 'total', '', [], 0);
$grossProfit = $salesRevenue - $saleCost;
$netProfit = $grossProfit - $purchaseExpense;

$recentTransactions = fetch_all(
    'SELECT t.*, p.product_name, p.sku, u.name AS staff_name
     FROM inventory_transactions t
     LEFT JOIN products p ON p.id = t.product_id
     LEFT JOIN users u ON u.id = t.user_id
     ORDER BY t.id DESC
     LIMIT 8'
);

$lowStockProducts = fetch_all(
    'SELECT * FROM products ORDER BY stock_qty ASC, product_name ASC LIMIT 6'
);

$title = 'Dashboard | iManager';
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
            <span class="pill">Stock Value</span>
            <p class="value">Rs <?php echo money($stockValue); ?></p>
        </div>
        <div class="metric">
            <span class="pill">Net Profit</span>
            <p class="value">Rs <?php echo money($netProfit); ?></p>
        </div>
    </div>

    <div class="grid-3 section">
        <div class="card">
            <h3>Sales Revenue</h3>
            <p class="value">Rs <?php echo money($salesRevenue); ?></p>
            <p class="muted">All sale transactions recorded in the system.</p>
        </div>
        <div class="card">
            <h3>Purchase Expense</h3>
            <p class="value">Rs <?php echo money($purchaseExpense); ?></p>
            <p class="muted">Money spent on stock purchase entries.</p>
        </div>
        <div class="card">
            <h3>Gross Profit</h3>
            <p class="value">Rs <?php echo money($grossProfit); ?></p>
            <p class="muted">Revenue minus cost of sold items.</p>
        </div>
    </div>

    <div class="panel section">
        <h3>Recent Transactions</h3>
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
                <?php foreach ($recentTransactions as $transaction): ?>
                    <tr>
                        <td><span class="status <?php echo e($transaction['transaction_type']); ?>"><?php echo e($transaction['transaction_type']); ?></span></td>
                        <td><?php echo e($transaction['product_name'] ?? 'Unknown'); ?><br><span class="muted"><?php echo e($transaction['sku'] ?? ''); ?></span></td>
                        <td><?php echo e($transaction['quantity']); ?></td>
                        <td>Rs <?php echo money($transaction['total_amount']); ?></td>
                        <td><?php echo e($transaction['staff_name'] ?? ''); ?></td>
                        <td><?php echo e($transaction['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentTransactions): ?>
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
