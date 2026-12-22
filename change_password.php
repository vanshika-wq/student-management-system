<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Change Password';
$admin = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Invalid security token. Please try again.';
    } else {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '') {
            $errors['current_password'] = 'Please enter your current password.';
        }

        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters long.';
        }

        if ($confirmPassword !== $newPassword) {
            $errors['confirm_password'] = 'Password confirmation does not match.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $admin['id']]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
                $errors['current_password'] = 'Your current password is incorrect.';
            } else {
                $update = $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
                $update->execute([
                    ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    ':id'   => $admin['id'],
                ]);

                set_flash('success', 'Your password has been updated successfully.');
                redirect('index.php');
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Change Password</h1>
        <p class="page-subtitle">Update your password for account <strong><?php echo e($admin['username']); ?></strong>.</p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
</div>

<section class="card form-card" style="max-width: 520px;">
    <div class="card-body">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo e($errors['general']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="change_password.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

            <div class="form-group">
                <label for="current_password">Current Password *</label>
                <div class="password-field">
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" data-target="current_password">Show</button>
                </div>
                <?php if (!empty($errors['current_password'])): ?>
                    <span class="field-error"><?php echo e($errors['current_password']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label for="new_password">New Password * (min 8 characters)</label>
                <div class="password-field">
                    <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
                    <button type="button" class="toggle-password" data-target="new_password">Show</button>
                </div>
                <?php if (!empty($errors['new_password'])): ?>
                    <span class="field-error"><?php echo e($errors['new_password']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label for="confirm_password">Confirm New Password *</label>
                <div class="password-field">
                    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                    <button type="button" class="toggle-password" data-target="confirm_password">Show</button>
                </div>
                <?php if (!empty($errors['confirm_password'])): ?>
                    <span class="field-error"><?php echo e($errors['confirm_password']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Password</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
