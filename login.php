<?php
require_once __DIR__ . '/config.php';

// Ensure the default admin account exists on first run
ensure_default_admin($pdo);

if (is_logged_in()) {
    redirect('index.php');
}

$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, username, full_name, email, password_hash
                 FROM admins
                 WHERE username = :username
                 LIMIT 1'
            );
            $stmt->execute([':username' => $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Prevent session fixation attacks
                session_regenerate_id(true);
                $_SESSION['admin'] = [
                    'id'        => (int) $admin['id'],
                    'username'  => $admin['username'],
                    'full_name' => $admin['full_name'],
                    'email'     => $admin['email'],
                ];

                set_flash('success', 'Welcome back, ' . $admin['full_name'] . '!');
                redirect('index.php');
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Student Management System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-brand">
            <span class="brand-icon brand-icon-lg">SM</span>
            <div>
                <h1>Student Management System</h1>
                <p>Admin Portal &middot; Core PHP &amp; MySQL</p>
            </div>
        </div>

        <div class="card auth-card">
            <div class="card-body">
                <h2 class="auth-title">Sign In</h2>
                <p class="auth-subtitle">Enter your administrator credentials to manage student records.</p>

                <?php if ($flash): ?>
                    <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert">
                        <?php echo e($flash['message']); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo e($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter username"
                            value="<?php echo e($username); ?>"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                                Show
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.35rem;">
                        Sign In to Dashboard
                    </button>
                </form>

                <div class="demo-credentials">
                    <strong>Demo Admin Credentials</strong>
                    <span>Username: <code>admin</code> &middot; Password: <code>Admin@123</code></span>
                </div>
            </div>
        </div>

        <p class="auth-footer">&copy; <?php echo date('Y'); ?> Student Management System</p>
    </div>

    <script src="assets/app.js"></script>
</body>
</html>
