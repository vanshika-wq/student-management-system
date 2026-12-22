<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Student Details';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('danger', 'Invalid student ID.');
    redirect('index.php');
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id');
$stmt->execute([':id' => $id]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('danger', 'Student record not found.');
    redirect('index.php');
}

$badgeClass = 'badge-' . strtolower($student['status']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><?php echo e($student['full_name']); ?></h1>
        <p class="page-subtitle">Roll No: <?php echo e($student['roll_no']); ?></p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
</div>

<section class="card form-card">
    <div class="card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Roll Number</div>
                <div class="detail-value"><?php echo e($student['roll_no']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Enrollment Status</div>
                <div class="detail-value">
                    <span class="badge <?php echo e($badgeClass); ?>">
                        <?php echo e($student['status']); ?>
                    </span>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Email Address</div>
                <div class="detail-value"><?php echo e($student['email']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Phone Number</div>
                <div class="detail-value"><?php echo e($student['phone']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Course</div>
                <div class="detail-value"><?php echo e($student['course']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Semester</div>
                <div class="detail-value">Semester <?php echo (int) $student['semester']; ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Added On</div>
                <div class="detail-value"><?php echo e(date('d M Y, h:i A', strtotime($student['created_at']))); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Last Updated</div>
                <div class="detail-value"><?php echo e(date('d M Y, h:i A', strtotime($student['updated_at']))); ?></div>
            </div>
        </div>

        <div class="form-actions">
            <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="btn btn-primary">Edit Student</a>
            <form method="POST" action="delete.php" class="inline-form" onsubmit="return confirm('Delete this student record?');">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="id" value="<?php echo (int) $student['id']; ?>">
                <button type="submit" class="btn btn-danger">Delete Student</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
