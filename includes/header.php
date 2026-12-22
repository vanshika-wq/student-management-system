<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Student Management System';
$flash = get_flash();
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
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <span class="brand-icon">SM</span>
                <span>Student Management System</span>
            </a>
            <nav class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="add.php" class="btn btn-primary btn-sm">+ Add Student</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo e($flash['type']); ?>" role="alert">
                <?php echo e($flash['message']); ?>
            </div>
        <?php endif; ?>
