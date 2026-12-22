<?php
/**
 * Authentication Helper Functions
 */

/**
 * Automatically seed the default admin account when the admins table is empty.
 * Default credentials: username "admin" / password "Admin@123"
 */
function ensure_default_admin(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO admins (username, full_name, email, password_hash)
             VALUES (:username, :full_name, :email, :password_hash)'
        );
        $stmt->execute([
            ':username'      => 'admin',
            ':full_name'     => 'System Administrator',
            ':email'         => 'admin@example.com',
            ':password_hash' => password_hash('Admin@123', PASSWORD_DEFAULT),
        ]);
    }
}

/**
 * Check whether an admin is currently logged in.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['admin']['id']);
}

/**
 * Get the logged-in admin details from session.
 */
function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

/**
 * Protect a page so only authenticated admins can access it.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('danger', 'Please sign in to continue.');
        redirect('login.php');
    }
}
