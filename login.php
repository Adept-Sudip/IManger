<?php

require_once __DIR__ . '/config/functions.php';

if (is_logged_in()) {
    redirect(is_owner() ? 'dashboard.php' : 'staff_dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (!$errors) {
        $user = fetch_one(
            'SELECT id, name, email, phone, password, role FROM users WHERE email = ? LIMIT 1',
            's',
            [$email]
        );

        if ($user && hash_equals((string) $user['password'], $password)) {
            unset($user['password']);
            $_SESSION['user'] = $user;
            set_flash('success', 'Welcome back, ' . $user['name'] . '.');
            redirect(($user['role'] ?? '') === 'owner' ? 'dashboard.php' : 'staff_dashboard.php');
        }

        $errors[] = 'Invalid login credentials.';
    }
}

$title = 'Login | iManager';
require_once __DIR__ . '/partials/header.php';
?>
<section class="card auth-card">
    <h2>Login</h2>
    <p class="muted">Use the account details provided by the owner to access the system.</p>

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
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="<?php echo old('email'); ?>" required>
            </div>
            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" minlength="6" required>
            </div>
        </div>
        <div class="actions" style="margin-top: 1rem;">
            <button type="submit">Login</button>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
