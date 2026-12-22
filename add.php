<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Add Student';

$formData = [
    'roll_no'   => '',
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
    'course'    => 'BCA',
    'semester'  => 1,
    'status'    => 'Active',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Invalid form token. Please try again.';
    } else {
        $result = validate_student_input($_POST);
        $formData = $result['data'];
        $errors = $result['errors'];

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO students (roll_no, full_name, email, phone, course, semester, status)
                     VALUES (:roll_no, :full_name, :email, :phone, :course, :semester, :status)'
                );
                $stmt->execute([
                    ':roll_no'   => $formData['roll_no'],
                    ':full_name' => $formData['full_name'],
                    ':email'     => $formData['email'],
                    ':phone'     => $formData['phone'],
                    ':course'    => $formData['course'],
                    ':semester'  => $formData['semester'],
                    ':status'    => $formData['status'],
                ]);

                set_flash('success', 'Student "' . $formData['full_name'] . '" was added successfully.');
                redirect('index.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['general'] = 'A student with this Roll Number or Email already exists.';
                } else {
                    $errors['general'] = 'Could not save the student record. Please try again.';
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Add New Student</h1>
        <p class="page-subtitle">Fill in the student details to create a new record.</p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
</div>

<section class="card form-card">
    <div class="card-body">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo e($errors['general']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="add.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="roll_no">Roll Number *</label>
                    <input type="text" id="roll_no" name="roll_no" maxlength="20" placeholder="e.g. STU2026006" value="<?php echo e($formData['roll_no']); ?>" required>
                    <?php if (!empty($errors['roll_no'])): ?>
                        <span class="field-error"><?php echo e($errors['roll_no']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" maxlength="100" placeholder="e.g. Ananya Verma" value="<?php echo e($formData['full_name']); ?>" required>
                    <?php if (!empty($errors['full_name'])): ?>
                        <span class="field-error"><?php echo e($errors['full_name']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" maxlength="120" placeholder="e.g. ananya@example.com" value="<?php echo e($formData['email']); ?>" required>
                    <?php if (!empty($errors['email'])): ?>
                        <span class="field-error"><?php echo e($errors['email']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" maxlength="20" placeholder="e.g. 9876543210" value="<?php echo e($formData['phone']); ?>" required>
                    <?php if (!empty($errors['phone'])): ?>
                        <span class="field-error"><?php echo e($errors['phone']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="course">Course *</label>
                    <select id="course" name="course" required>
                        <?php foreach (get_courses() as $course): ?>
                            <option value="<?php echo e($course); ?>" <?php echo $formData['course'] === $course ? 'selected' : ''; ?>>
                                <?php echo e($course); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['course'])): ?>
                        <span class="field-error"><?php echo e($errors['course']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="semester">Semester *</label>
                    <select id="semester" name="semester" required>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo (int) $formData['semester'] === $i ? 'selected' : ''; ?>>
                                Semester <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <?php if (!empty($errors['semester'])): ?>
                        <span class="field-error"><?php echo e($errors['semester']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group full-width">
                    <label for="status">Enrollment Status *</label>
                    <select id="status" name="status" required>
                        <?php foreach (get_statuses() as $status): ?>
                            <option value="<?php echo e($status); ?>" <?php echo $formData['status'] === $status ? 'selected' : ''; ?>>
                                <?php echo e($status); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['status'])): ?>
                        <span class="field-error"><?php echo e($errors['status']); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Student</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
