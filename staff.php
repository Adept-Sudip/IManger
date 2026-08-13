<?php

require_once __DIR__ . '/config/functions.php';
require_owner();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_staff_id'])) {
    $staffId = (int) ($_POST['delete_staff_id'] ?? 0);

    $staff = fetch_one('SELECT id, role FROM users WHERE id = ? LIMIT 1', 'i', [$staffId]);

    if (!$staff || ($staff['role'] ?? '') !== 'staff') {
        $errors[] = 'Staff account not found.';
    }

    if (!$errors) {
        db_run('DELETE FROM users WHERE id = ? AND role = "staff"', 'i', [$staffId])->close();
        set_flash('success', 'Staff account deleted successfully.');
        redirect('staff.php');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = 'Staff name is required.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $name)) {
        $errors[] = 'Name must contain only letters and numbers.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }

    if ($phone === '') {
        $errors[] = 'Phone is required.';
    } elseif (!preg_match('/^(98|97)\d{8}$/', $phone)) {
        $errors[] = 'Phone number must start with 98 or 97 and contain exactly 10 digits.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if (fetch_one('SELECT id FROM users WHERE email = ?', 's', [$email])) {
        $errors[] = 'This email is already in use.';
    }

    if (!$errors) {
        $plainPassword = $password;
        db_run(
            'INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, "staff")',
            'ssss',
            [$name, $email, $phone, $plainPassword]
        )->close();

        set_flash('success', 'Staff account created successfully.');
        redirect('staff.php');
    }
}

$staffMembers = fetch_all('SELECT id, name, email, phone, created_at FROM users WHERE role = "staff" ORDER BY id DESC');

$title = 'Staff | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<div class="grid-2">
    <section class="card">
        <h2>Create Staff Account</h2>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" data-validate>
            <div class="form-grid">
                <div>
                    <label>Name</label>
                    <input name="name" required pattern="[A-Za-z0-9]+" title="Name must contain only letters and numbers.">
                </div>
                <div>
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div>
                    <label>Phone</label>
                    <input name="phone" required pattern="(98|97)\d{8}" title="Phone number must start with 98 or 97 and contain exactly 10 digits.">
                </div>
                <div>
                    <label>Password</label>
                    <input type="password" name="password" minlength="6" required>
                </div>
            </div>
            <div class="actions" style="margin-top: 1rem;">
                <button type="submit">Create Staff</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2>Staff List</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($staffMembers as $staff): ?>
                    <tr>
                        <td><?php echo e($staff['name']); ?></td>
                        <td><?php echo e($staff['email']); ?></td>
                        <td><?php echo e($staff['phone']); ?></td>
                        <td><?php echo e($staff['created_at']); ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Delete this staff account?');" style="display:inline;">
                                <input type="hidden" name="delete_staff_id" value="<?php echo e($staff['id']); ?>">
                                <button type="submit" class="danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$staffMembers): ?>
                    <tr><td colspan="5">No staff members created yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
