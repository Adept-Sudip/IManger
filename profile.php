<?php

require_once __DIR__ . '/config/functions.php';
require_login();

$errors = [];
$user = auth_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $name)) {
        $errors[] = 'Name must contain only letters and numbers.';
    }

    if ($phone === '') {
        $errors[] = 'Phone is required.';
    } elseif (!preg_match('/^(98|97)\d{8}$/', $phone)) {
        $errors[] = 'Phone number must start with 98 or 97 and contain exactly 10 digits.';
    }

    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'New password must be at least 6 characters long.';
    }

    if (!$errors) {
        if ($password !== '') {
           $plainPassword = $password;
            db_run(
                'UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?',
                'sssi',
                [$name, $phone, $plainPassword, $user['id']]
            )->close();
        } else {
            db_run(
                'UPDATE users SET name = ?, phone = ? WHERE id = ?',
                'ssi',
                [$name, $phone, $user['id']]
            )->close();
        }

        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['phone'] = $phone;

        set_flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
}

$title = 'Profile | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<section class="card auth-card">
    <h2>My Profile</h2>
    <p class="muted">Update your account details and password.</p>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?php echo e($error); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" data-validate>
        <div class="form-grid cols-2">
            <div>
                <label>Name</label>
                <input name="name" value="<?php echo e($user['name']); ?>" required pattern="[A-Za-z0-9]+" title="Name must contain only letters and numbers.">
            </div>
            <div>
                <label>Email</label>
                <input value="<?php echo e($user['email']); ?>" disabled>
            </div>
            <div>
                <label>Phone</label>
                <input name="phone" value="<?php echo e($user['phone']); ?>" required pattern="(98|97)\d{8}" title="Phone number must start with 98 or 97 and contain exactly 10 digits.">
            </div>
            <div>
                <label>Role</label>
                <input value="<?php echo e($user['role']); ?>" disabled>
            </div>
            <div style="grid-column: 1 / -1;">
                <label>New Password</label>
                <input type="password" name="password" minlength="6" placeholder="Leave blank to keep current password">
            </div>
        </div>
        <div class="actions" style="margin-top: 1rem;">
            <button type="submit">Save Profile</button>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
