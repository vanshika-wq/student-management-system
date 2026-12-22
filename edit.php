<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Edit Student';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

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

$formData = [
    'roll_no'         => $student['roll_no'],
    'full_name'       => $student['full_name'],
    'email'           => $student['email'],
    'phone'           => $student['phone'],
    'gender'          => $student['gender'],
    'dob'             => $student['dob'] ?? '',
    'course'          => $student['course'],
    'semester'        => (int) $student['semester'],
    'enrollment_date' => $student['enrollment_date'],
    'address'         => $student['address'] ?? '',
    'status'          => $student['status'],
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
                $update = $pdo->prepare(
                    'UPDATE students
                     SET roll_no = :roll_no,
                         full_name = :full_name,
                         email = :email,
                         phone = :phone,
                         gender = :gender,
                         dob = :dob,
                         course = :course,
                         semester = :semester,
                         enrollment_date = :enrollment_date,
                         address = :address,
                         status = :status
                     WHERE id = :id'
                );
                $update->execute([
                    ':roll_no'         => $formData['roll_no'],
                    ':full_name'       => $formData['full_name'],
                    ':email'           => $formData['email'],
                    ':phone'           => $formData['phone'],
                    ':gender'          => $formData['gender'],
                    ':dob'             => $formData['dob'] !== '' ? $formData['dob'] : null,
                    ':course'          => $formData['course'],
                    ':semester'        => $formData['semester'],
                    ':enrollment_date' => $formData['enrollment_date'],
                    ':address'         => $formData['address'] !== '' ? $formData['address'] : null,
                    ':status'          => $formData['status'],
                    ':id'              => $id,
                ]);

                set_flash('success', 'Student "' . $formData['full_name'] . '" was updated successfully.');
                redirect('view.php?id=' . $id);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['general'] = 'Another student already uses this Roll Number or Email.';
                } else {
                    $errors['general'] = 'Could not update the student record. Please try again.';
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Edit Student</h1>
        <p class="page-subtitle">Update details for <?php echo e($student['full_name']); ?> (<?php echo e($student['roll_no']); ?>).</p>
    </div>
    <a href="view.php?id=<?php echo (int) $id; ?>" class="btn btn-secondary">&larr; Back to Profile</a>
</div>

<section class="card form-card">
    <div class="card-body">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo e($errors['general']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit.php?id=<?php echo (int) $id; ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $id; ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="roll_no">Roll Number *</label>
                    <input type="text" id="roll_no" name="roll_no" maxlength="20" value="<?php echo e($formData['roll_no']); ?>" required>
                    <?php if (!empty($errors['roll_no'])): ?>
                        <span class="field-error"><?php echo e($errors['roll_no']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" maxlength="100" value="<?php echo e($formData['full_name']); ?>" required>
                    <?php if (!empty($errors['full_name'])): ?>
                        <span class="field-error"><?php echo e($errors['full_name']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" maxlength="120" value="<?php echo e($formData['email']); ?>" required>
                    <?php if (!empty($errors['email'])): ?>
                        <span class="field-error"><?php echo e($errors['email']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" maxlength="20" value="<?php echo e($formData['phone']); ?>" required>
                    <?php if (!empty($errors['phone'])): ?>
                        <span class="field-error"><?php echo e($errors['phone']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="gender">Gender *</label>
                    <select id="gender" name="gender" required>
                        <?php foreach (get_genders() as $gender): ?>
                            <option value="<?php echo e($gender); ?>" <?php echo $formData['gender'] === $gender ? 'selected' : ''; ?>>
                                <?php echo e($gender); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['gender'])): ?>
                        <span class="field-error"><?php echo e($errors['gender']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="dob">Date of Birth</label>
                    <input type="date" id="dob" name="dob" value="<?php echo e($formData['dob']); ?>" max="<?php echo date('Y-m-d'); ?>">
                    <?php if (!empty($errors['dob'])): ?>
                        <span class="field-error"><?php echo e($errors['dob']); ?></span>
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

                <div class="form-group">
                    <label for="enrollment_date">Enrollment Date *</label>
                    <input type="date" id="enrollment_date" name="enrollment_date" value="<?php echo e($formData['enrollment_date']); ?>" required>
                    <?php if (!empty($errors['enrollment_date'])): ?>
                        <span class="field-error"><?php echo e($errors['enrollment_date']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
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

                <div class="form-group full-width">
                    <label for="address">Address / City</label>
                    <input type="text" id="address" name="address" maxlength="255" value="<?php echo e($formData['address']); ?>">
                    <?php if (!empty($errors['address'])): ?>
                        <span class="field-error"><?php echo e($errors['address']); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Student</button>
                <a href="view.php?id=<?php echo (int) $id; ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
