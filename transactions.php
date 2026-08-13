<?php

require_once __DIR__ . '/config/functions.php';
require_login();

$user = auth_user();
$isOwner = is_owner();
$isStaff = is_staff();
$errors = [];

$products = fetch_all('SELECT id, product_name, sku, stock_qty, cost_price, selling_price FROM products ORDER BY product_name ASC');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $transactionType = $_POST['transaction_type'] ?? 'sale';
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $referenceNo = trim($_POST['reference_no'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $product = fetch_one('SELECT * FROM products WHERE id = ?', 'i', [$productId]);

    if (!$product) {
        $errors[] = 'Please select a valid product.';
    }

    if ($isStaff) {
        $transactionType = 'sale';
    }

    if (!in_array($transactionType, ['purchase', 'sale'], true)) {
        $errors[] = 'Invalid transaction type.';
    }

    if ($quantity <= 0) {
        $errors[] = 'Quantity must be greater than zero.';
    }

    if ($isOwner) {
        $unitCost = (float) ($_POST['unit_cost'] ?? 0);
        $unitPrice = (float) ($_POST['unit_price'] ?? 0);

        if ($unitCost < 0 || $unitPrice < 0) {
            $errors[] = 'Prices cannot be negative.';
        }
    } else {
        $unitCost = (float) ($product['cost_price'] ?? 0);
        $unitPrice = (float) ($product['selling_price'] ?? 0);
    }

    if ($transactionType === 'sale' && $product && $quantity > (int) $product['stock_qty']) {
        $errors[] = 'Sale quantity cannot be greater than available stock.';
    }

    if (!$errors) {
        $connection = db_connection();
        $connection->begin_transaction();

        try {
            $totalAmount = $transactionType === 'sale'
                ? $quantity * $unitPrice
                : $quantity * $unitCost;

            $stmt = $connection->prepare(
                'INSERT INTO inventory_transactions (product_id, user_id, transaction_type, quantity, unit_cost, unit_price, total_amount, reference_no, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'iisidddss',
                $productId,
                $user['id'],
                $transactionType,
                $quantity,
                $unitCost,
                $unitPrice,
                $totalAmount,
                $referenceNo,
                $notes
            );
            $stmt->execute();
            $stmt->close();

            if ($transactionType === 'sale') {
                $newStock = (int) $product['stock_qty'] - $quantity;
            } else {
                $newStock = (int) $product['stock_qty'] + $quantity;
            }

            $stmt = $connection->prepare('UPDATE products SET stock_qty = ?, updated_at = NOW() WHERE id = ?');
            $stmt->bind_param('ii', $newStock, $productId);
            $stmt->execute();
            $stmt->close();

            $connection->commit();
            set_flash('success', 'Transaction saved successfully.');
            redirect('transactions.php');
        } catch (Throwable $exception) {
            $connection->rollback();
            $errors[] = 'Unable to save transaction: ' . $exception->getMessage();
        }
    }
}

if ($isStaff) {
    $transactions = fetch_all(
        'SELECT t.*, p.product_name, p.sku
         FROM inventory_transactions t
         LEFT JOIN products p ON p.id = t.product_id
         WHERE t.user_id = ? AND t.transaction_type = "sale"
         ORDER BY t.id DESC',
        'i',
        [$user['id']]
    );
} else {
    $transactions = fetch_all(
        'SELECT t.*, p.product_name, p.sku, u.name AS staff_name
         FROM inventory_transactions t
         LEFT JOIN products p ON p.id = t.product_id
         LEFT JOIN users u ON u.id = t.user_id
         ORDER BY t.id DESC'
    );
}

$title = 'Transactions | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<div class="grid-2">
    <section class="card">
        <h2><?php echo $isStaff ? 'Record Sale' : 'Record Transaction'; ?></h2>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" data-validate data-transaction-role="<?php echo e($isStaff ? 'staff' : 'owner'); ?>">
            <div class="form-grid">
                <div>
                    <label>Product</label>
                    <select name="product_id" required data-transaction-product>
                        <option value="">Choose product</option>
                        <?php foreach ($products as $product): ?>
                            <option
                                value="<?php echo e($product['id']); ?>"
                                <?php if ($isOwner): ?>data-cost="<?php echo e($product['cost_price']); ?>"<?php endif; ?>
                                data-price="<?php echo e($product['selling_price']); ?>"
                                data-stock="<?php echo e($product['stock_qty']); ?>"
                            ><?php echo e($product['product_name']); ?> (Stock: <?php echo e($product['stock_qty']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid-2">
                    <?php if ($isOwner): ?>
                        <div>
                            <label>Transaction Type</label>
                            <select name="transaction_type" required data-transaction-type>
                                <option value="sale">Sale</option>
                                <option value="purchase">Purchase</option>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="transaction_type" value="sale">
                    <?php endif; ?>
                    <div>
                        <label>Quantity</label>
                        <input type="number" min="1" name="quantity" data-positive="true" required>
                    </div>
                </div>
                <?php if ($isOwner): ?>
                    <div class="grid-2">
                        <div>
                            <label>Unit Cost</label>
                            <input type="number" step="0.01" min="0" name="unit_cost" data-positive="true" required>
                        </div>
                        <div>
                            <label>Unit Price</label>
                            <input type="number" step="0.01" min="0" name="unit_price" data-positive="true" required>
                        </div>
                    </div>
                <?php else: ?>
                    <div>
                        <label>Selling Price</label>
                        <input type="number" step="0.01" min="0" name="unit_price" data-positive="true" readonly required>
                    </div>
                    <input type="hidden" name="unit_cost" value="0">
                <?php endif; ?>
                <div>
                    <label>Reference No</label>
                    <input name="reference_no">
                </div>
                <div>
                    <label>Notes</label>
                    <textarea name="notes"></textarea>
                </div>
            </div>
            <div class="actions" style="margin-top: 1rem;">
                <button type="submit">Save Transaction</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2><?php echo $isStaff ? 'My Sales Records' : 'All Transactions'; ?></h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Type</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                    <?php if ($isOwner): ?>
                        <th>Staff</th>
                    <?php endif; ?>
                    <th>Date</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><span class="status <?php echo e($transaction['transaction_type']); ?>"><?php echo e($transaction['transaction_type']); ?></span></td>
                        <td><?php echo e($transaction['product_name'] ?? ''); ?><br><span class="muted"><?php echo e($transaction['sku'] ?? ''); ?></span></td>
                        <td><?php echo e($transaction['quantity']); ?></td>
                        <td>Rs <?php echo money($transaction['unit_price']); ?></td>
                        <td>Rs <?php echo money($transaction['total_amount']); ?></td>
                        <?php if ($isOwner): ?>
                            <td><?php echo e($transaction['staff_name'] ?? ''); ?></td>
                        <?php endif; ?>
                        <td><?php echo e($transaction['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$transactions): ?>
                    <tr><td colspan="<?php echo $isOwner ? 7 : 6; ?>">No transactions recorded yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
