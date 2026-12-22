<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Student Management System';
$currentScript = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$flash = get_flash();
$adminUser = current_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | Student Management System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="navbar no-print">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <span class="brand-icon">SM</span>
                <span class="brand-text">Student Management</span>
            </a>

            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation" aria-expanded="false">
                &#9776;
            </button>

            <nav class="nav-links" id="navLinks">
                <a href="index.php" class="nav-item <?php echo $currentScript === 'index.php' ? 'active' : ''; ?>">Dashboard</a>
                <a href="attendance.php" class="nav-item <?php echo $currentScript === 'attendance.php' ? 'active' : ''; ?>">Attendance</a>
                <a href="marks.php" class="nav-item <?php echo $currentScript === 'marks.php' ? 'active' : ''; ?>">Marks</a>
                <a href="courses.php" class="nav-item <?php echo $currentScript === 'courses.php' ? 'active' : ''; ?>">Courses</a>
                <a href="add.php" class="btn btn-primary btn-sm">+ Add Student</a>
                <?php if ($adminUser): ?>
                    <div class="nav-divider"></div>
                    <a href="change_password.php" class="nav-item <?php echo $currentScript === 'change_password.php' ? 'active' : ''; ?>" title="Change Password">
                        <?php echo e($adminUser['username']); ?>
                    </a>
                    <form method="POST" action="logout.php" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                        <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo e($flash['type']); ?> auto-dismiss no-print" role="alert">
                <span><?php echo e($flash['message']); ?></span>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
        <?php endif; ?>
