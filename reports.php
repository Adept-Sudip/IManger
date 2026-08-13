<?php

require_once __DIR__ . '/config/functions.php';
require_login();
require_owner();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$summary = fetch_one(
    'SELECT
        COALESCE(SUM(CASE WHEN transaction_type = "sale" THEN total_amount ELSE 0 END), 0) AS sales_revenue,
        COALESCE(SUM(CASE WHEN transaction_type = "sale" THEN quantity * unit_cost ELSE 0 END), 0) AS sale_cost,
        COALESCE(SUM(CASE WHEN transaction_type = "purchase" THEN total_amount ELSE 0 END), 0) AS purchase_expense
     FROM inventory_transactions
      WHERE DATE(created_at) BETWEEN ? AND ?',
     'ss',
     [$from, $to]
);

$summary = $summary ?: [];

$salesRevenue = (float) ($summary['sales_revenue'] ?? 0);
$saleCost = (float) ($summary['sale_cost'] ?? 0);
$purchaseExpense = (float) ($summary['purchase_expense'] ?? 0);
$grossProfit = $salesRevenue - $saleCost;
$netProfit = $grossProfit - $purchaseExpense;

$rows = fetch_all(
    'SELECT t.*, p.product_name, p.sku
     FROM inventory_transactions t
     LEFT JOIN products p ON p.id = t.product_id
     WHERE DATE(t.created_at) BETWEEN ? AND ?
     ORDER BY t.id DESC',
    'ss',
    [$from, $to]
);

$title = 'Reports | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<section class="panel">
    <h2>Profit and Loss Report</h2>
    <form method="get" class="grid-3">
        <div>
            <label>From</label>
            <input type="date" name="from" value="<?php echo e($from); ?>">
        </div>
        <div>
            <label>To</label>
            <input type="date" name="to" value="<?php echo e($to); ?>">
        </div>
        <div style="align-self: end;">
            <button type="submit">Filter Report</button>
        </div>
    </form>
</section>

<div class="grid-4 section">
    <div class="metric">
        <span class="pill">Sales Revenue</span>
        <p class="value">Rs <?php echo money($salesRevenue); ?></p>
    </div>
    <div class="metric">
        <span class="pill">Cost of Sales</span>
        <p class="value">Rs <?php echo money($saleCost); ?></p>
    </div>
    <div class="metric">
        <span class="pill">Gross Profit</span>
        <p class="value">Rs <?php echo money($grossProfit); ?></p>
    </div>
    <div class="metric">
        <span class="pill">Net Profit</span>
        <p class="value">Rs <?php echo money($netProfit); ?></p>
    </div>
</div>

<section class="panel section">
    <h3>Transactions in Period</h3>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Notes</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo e($row['created_at']); ?></td>
                    <td><span class="status <?php echo e($row['transaction_type']); ?>"><?php echo e($row['transaction_type']); ?></span></td>
                    <td><?php echo e($row['product_name'] ?? ''); ?><br><span class="muted"><?php echo e($row['sku'] ?? ''); ?></span></td>
                    <td><?php echo e($row['quantity']); ?></td>
                    <td>Rs <?php echo money($row['total_amount']); ?></td>
                    <td><?php echo e($row['notes'] ?? ''); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6">No transactions found for the selected period.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
