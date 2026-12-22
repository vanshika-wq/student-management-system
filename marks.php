<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Marks & Results';

$formData = [
    'student_id'     => (int) ($_GET['student_id'] ?? 0),
    'subject_code'   => '',
    'subject_name'   => '',
    'exam_type'      => 'Final',
    'marks_obtained' => '',
    'max_marks'      => '100',
    'exam_date'      => date('Y-m-d'),
];
$errors = [];

// Handle POST requests (Save mark OR Delete mark)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect('marks.php');
    }

    $action = trim((string) ($_POST['action'] ?? 'save'));

    if ($action === 'delete') {
        $markId = filter_input(INPUT_POST, 'mark_id', FILTER_VALIDATE_INT);
        if (!$markId || $markId <= 0) {
            set_flash('danger', 'Invalid mark record ID.');
        } else {
            $delStmt = $pdo->prepare('DELETE FROM marks WHERE id = :id');
            $delStmt->execute([':id' => $markId]);
            if ($delStmt->rowCount() > 0) {
                set_flash('success', 'Mark record deleted successfully.');
            } else {
                set_flash('danger', 'Mark record not found.');
            }
        }
        redirect('marks.php');
    }

    // Save / Update mark entry
    $formData = [
        'student_id'     => (int) ($_POST['student_id'] ?? 0),
        'subject_code'   => strtoupper(trim((string) ($_POST['subject_code'] ?? ''))),
        'subject_name'   => trim((string) ($_POST['subject_name'] ?? '')),
        'exam_type'      => trim((string) ($_POST['exam_type'] ?? 'Final')),
        'marks_obtained' => trim((string) ($_POST['marks_obtained'] ?? '')),
        'max_marks'      => trim((string) ($_POST['max_marks'] ?? '100')),
        'exam_date'      => trim((string) ($_POST['exam_date'] ?? '')),
    ];

    if ($formData['student_id'] <= 0) {
        $errors['student_id'] = 'Please select a student.';
    } else {
        $checkStudent = $pdo->prepare('SELECT id FROM students WHERE id = :id LIMIT 1');
        $checkStudent->execute([':id' => $formData['student_id']]);
        if (!$checkStudent->fetchColumn()) {
            $errors['student_id'] = 'Selected student does not exist.';
        }
    }

    if ($formData['subject_code'] === '' || !preg_match('/^[A-Z0-9_-]{2,20}$/', $formData['subject_code'])) {
        $errors['subject_code'] = 'Subject code must be 2-20 characters (letters, numbers, - or _).';
    }

    if ($formData['subject_name'] === '' || strlen($formData['subject_name']) > 100) {
        $errors['subject_name'] = 'Subject name is required (max 100 characters).';
    }

    if (!in_array($formData['exam_type'], get_exam_types(), true)) {
        $errors['exam_type'] = 'Please select a valid exam type.';
    }

    if (!is_numeric($formData['max_marks']) || (float) $formData['max_marks'] <= 0 || (float) $formData['max_marks'] > 999) {
        $errors['max_marks'] = 'Max marks must be greater than 0 and at most 999.';
    }

    if (!is_numeric($formData['marks_obtained']) || (float) $formData['marks_obtained'] < 0) {
        $errors['marks_obtained'] = 'Marks obtained must be 0 or greater.';
    } elseif (empty($errors['max_marks']) && (float) $formData['marks_obtained'] > (float) $formData['max_marks']) {
        $errors['marks_obtained'] = 'Marks obtained cannot exceed max marks.';
    }

    if ($formData['exam_date'] !== '' && !is_valid_date($formData['exam_date'])) {
        $errors['exam_date'] = 'Please enter a valid exam date.';
    }

    if (empty($errors)) {
        try {
            $saveStmt = $pdo->prepare(
                'INSERT INTO marks
                    (student_id, subject_code, subject_name, exam_type, marks_obtained, max_marks, exam_date)
                 VALUES
                    (:student_id, :subject_code, :subject_name, :exam_type, :marks_obtained, :max_marks, :exam_date)
                 ON DUPLICATE KEY UPDATE
                    subject_name = VALUES(subject_name),
                    marks_obtained = VALUES(marks_obtained),
                    max_marks = VALUES(max_marks),
                    exam_date = VALUES(exam_date)'
            );
            $saveStmt->execute([
                ':student_id'     => $formData['student_id'],
                ':subject_code'   => $formData['subject_code'],
                ':subject_name'   => $formData['subject_name'],
                ':exam_type'      => $formData['exam_type'],
                ':marks_obtained' => (float) $formData['marks_obtained'],
                ':max_marks'      => (float) $formData['max_marks'],
                ':exam_date'      => $formData['exam_date'] !== '' ? $formData['exam_date'] : null,
            ]);

            set_flash('success', 'Marks saved for ' . $formData['subject_code'] . ' (' . $formData['exam_type'] . ').');
            redirect('marks.php');
        } catch (PDOException $e) {
            $errors['general'] = 'Could not save marks entry. Please try again.';
        }
    }
}

// Fetch all students for dropdowns
$allStudents = $pdo->query(
    'SELECT id, roll_no, full_name, course FROM students ORDER BY roll_no ASC'
)->fetchAll();

// Read filters
$studentFilter = (int) ($_GET['student_id'] ?? 0);
$courseFilter  = trim((string) ($_GET['course'] ?? ''));
$examFilter    = trim((string) ($_GET['exam_type'] ?? ''));

$conditions = [];
$params = [];

if ($studentFilter > 0) {
    $conditions[] = 'm.student_id = :student_id';
    $params[':student_id'] = $studentFilter;
}

if ($courseFilter !== '' && in_array($courseFilter, get_courses(), true)) {
    $conditions[] = 's.course = :course';
    $params[':course'] = $courseFilter;
} else {
    $courseFilter = '';
}

if ($examFilter !== '' && in_array($examFilter, get_exam_types(), true)) {
    $conditions[] = 'm.exam_type = :exam_type';
    $params[':exam_type'] = $examFilter;
} else {
    $examFilter = '';
}

$sql = 'SELECT m.*, s.roll_no, s.full_name, s.course
        FROM marks m
        INNER JOIN students s ON s.id = m.student_id';
if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY m.exam_date DESC, m.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$markRows = $stmt->fetchAll();

// Calculate summary statistics for the displayed marks
$totalEntries = count($markRows);
$sumPct = 0.0;
$highestPct = 0.0;
$passedCount = 0;

foreach ($markRows as $row) {
    $pct = (float) $row['max_marks'] > 0
        ? ((float) $row['marks_obtained'] / (float) $row['max_marks']) * 100
        : 0.0;
    $sumPct += $pct;
    if ($pct > $highestPct) {
        $highestPct = $pct;
    }
    if ($pct >= 40) {
        $passedCount++;
    }
}

$avgPct = $totalEntries > 0 ? round($sumPct / $totalEntries, 1) : 0.0;
$passRate = $totalEntries > 0 ? round(($passedCount / $totalEntries) * 100) : 0;

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Marks &amp; Exam Results</h1>
        <p class="page-subtitle">Record subject-wise scores, compute grades automatically, and track academic performance.</p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Entries</div>
        <div class="stat-value"><?php echo $totalEntries; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Average Score</div>
        <div class="stat-value"><?php echo $totalEntries > 0 ? e($avgPct . '%') : '—'; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Highest Score</div>
        <div class="stat-value stat-success"><?php echo $totalEntries > 0 ? e(round($highestPct, 1) . '%') : '—'; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pass Rate (&ge;40%)</div>
        <div class="stat-value stat-info"><?php echo $totalEntries > 0 ? e($passRate . '%') : '—'; ?></div>
    </div>
</section>

<section class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        <h2 class="card-title">Add / Update Marks</h2>
        <span class="text-muted text-sm">Re-entering the same Student + Subject Code + Exam Type updates the record.</span>
    </div>
    <div class="card-body">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger" role="alert"><?php echo e($errors['general']); ?></div>
        <?php endif; ?>

        <form method="POST" action="marks.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save">

            <div class="form-grid-3">
                <div class="form-group">
                    <label for="student_id">Student *</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Select student...</option>
                        <?php foreach ($allStudents as $st): ?>
                            <option value="<?php echo (int) $st['id']; ?>" <?php echo $formData['student_id'] === (int) $st['id'] ? 'selected' : ''; ?>>
                                <?php echo e($st['roll_no'] . ' — ' . $st['full_name'] . ' (' . $st['course'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['student_id'])): ?>
                        <span class="field-error"><?php echo e($errors['student_id']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="subject_code">Subject Code *</label>
                    <input type="text" id="subject_code" name="subject_code" maxlength="20" placeholder="e.g. BCA401" value="<?php echo e($formData['subject_code']); ?>" required>
                    <?php if (!empty($errors['subject_code'])): ?>
                        <span class="field-error"><?php echo e($errors['subject_code']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="subject_name">Subject Name *</label>
                    <input type="text" id="subject_name" name="subject_name" maxlength="100" placeholder="e.g. Core PHP & MySQL" value="<?php echo e($formData['subject_name']); ?>" required>
                    <?php if (!empty($errors['subject_name'])): ?>
                        <span class="field-error"><?php echo e($errors['subject_name']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="exam_type">Exam Type *</label>
                    <select id="exam_type" name="exam_type" required>
                        <?php foreach (get_exam_types() as $type): ?>
                            <option value="<?php echo e($type); ?>" <?php echo $formData['exam_type'] === $type ? 'selected' : ''; ?>>
                                <?php echo e($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['exam_type'])): ?>
                        <span class="field-error"><?php echo e($errors['exam_type']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="marks_obtained">Marks Obtained *</label>
                    <input type="number" step="0.5" min="0" id="marks_obtained" name="marks_obtained" placeholder="e.g. 84" value="<?php echo e($formData['marks_obtained']); ?>" required>
                    <?php if (!empty($errors['marks_obtained'])): ?>
                        <span class="field-error"><?php echo e($errors['marks_obtained']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="max_marks">Max Marks *</label>
                    <input type="number" step="0.5" min="1" id="max_marks" name="max_marks" value="<?php echo e($formData['max_marks']); ?>" required>
                    <?php if (!empty($errors['max_marks'])): ?>
                        <span class="field-error"><?php echo e($errors['max_marks']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="exam_date">Exam Date</label>
                    <input type="date" id="exam_date" name="exam_date" value="<?php echo e($formData['exam_date']); ?>">
                    <?php if (!empty($errors['exam_date'])): ?>
                        <span class="field-error"><?php echo e($errors['exam_date']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group" style="justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary">Save Marks</button>
                </div>
            </div>
        </form>
    </div>
</section>

<section class="card">
    <form method="GET" action="marks.php" class="toolbar">
        <select name="student_id">
            <option value="">All Students</option>
            <?php foreach ($allStudents as $st): ?>
                <option value="<?php echo (int) $st['id']; ?>" <?php echo $studentFilter === (int) $st['id'] ? 'selected' : ''; ?>>
                    <?php echo e($st['roll_no'] . ' — ' . $st['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="course">
            <option value="">All Courses</option>
            <?php foreach (get_courses() as $course): ?>
                <option value="<?php echo e($course); ?>" <?php echo $courseFilter === $course ? 'selected' : ''; ?>>
                    <?php echo e($course); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="exam_type">
            <option value="">All Exam Types</option>
            <?php foreach (get_exam_types() as $type): ?>
                <option value="<?php echo e($type); ?>" <?php echo $examFilter === $type ? 'selected' : ''; ?>>
                    <?php echo e($type); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($studentFilter > 0 || $courseFilter !== '' || $examFilter !== ''): ?>
            <a href="marks.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($markRows)): ?>
        <div class="empty-state">
            <p><strong>No marks entries found.</strong></p>
            <p>Add an exam score above or clear your filters.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Exam Type</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                        <th>Exam Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($markRows as $row): ?>
                        <?php
                            $pct = (float) $row['max_marks'] > 0
                                ? round(((float) $row['marks_obtained'] / (float) $row['max_marks']) * 100, 1)
                                : 0.0;
                            $gradeInfo = calculate_grade($pct);
                        ?>
                        <tr>
                            <td>
                                <a href="view.php?id=<?php echo (int) $row['student_id']; ?>" class="student-name">
                                    <?php echo e($row['full_name']); ?>
                                </a>
                                <div class="student-email"><?php echo e($row['roll_no'] . ' · ' . $row['course']); ?></div>
                            </td>
                            <td>
                                <div class="student-name"><?php echo e($row['subject_name']); ?></div>
                                <div class="student-email"><?php echo e($row['subject_code']); ?></div>
                            </td>
                            <td><?php echo e($row['exam_type']); ?></td>
                            <td><strong><?php echo e((float) $row['marks_obtained']); ?></strong> / <?php echo e((float) $row['max_marks']); ?></td>
                            <td><?php echo e($pct . '%'); ?></td>
                            <td><span class="badge <?php echo e($gradeInfo['class']); ?>"><?php echo e($gradeInfo['grade']); ?></span></td>
                            <td><?php echo e(format_date($row['exam_date'])); ?></td>
                            <td>
                                <form
                                    method="POST"
                                    action="marks.php"
                                    class="inline-form confirm-delete"
                                    data-message="Delete mark entry for <?php echo e($row['subject_code'] . ' (' . $row['full_name'] . ')'); ?>?"
                                >
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="mark_id" value="<?php echo (int) $row['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
