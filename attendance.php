<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Attendance Tracker';
$admin = current_admin();

// Selected date (defaults to today) & optional course filter
$selectedDate = trim((string) ($_GET['date'] ?? date('Y-m-d')));
if (!is_valid_date($selectedDate)) {
    $selectedDate = date('Y-m-d');
}

$courseFilter = trim((string) ($_GET['course'] ?? ''));
if ($courseFilter !== '' && !in_array($courseFilter, get_courses(), true)) {
    $courseFilter = '';
}

// Save attendance records inside a PDO transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect('attendance.php?date=' . urlencode($selectedDate));
    }

    $postDate = trim((string) ($_POST['attendance_date'] ?? ''));
    $postCourse = trim((string) ($_POST['course'] ?? ''));
    if (!is_valid_date($postDate)) {
        set_flash('danger', 'Please select a valid attendance date.');
        redirect('attendance.php');
    }

    $statusesInput = isset($_POST['status']) && is_array($_POST['status']) ? $_POST['status'] : [];
    $remarksInput  = isset($_POST['remarks']) && is_array($_POST['remarks']) ? $_POST['remarks'] : [];
    $allowedStatuses = get_attendance_statuses();

    if (!empty($statusesInput)) {
        try {
            $pdo->beginTransaction();

            $saveStmt = $pdo->prepare(
                'INSERT INTO attendance (student_id, attendance_date, status, remarks, marked_by)
                 VALUES (:student_id, :attendance_date, :status, :remarks, :marked_by)
                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    remarks = VALUES(remarks),
                    marked_by = VALUES(marked_by)'
            );

            $savedCount = 0;
            foreach ($statusesInput as $studentIdRaw => $statusValue) {
                $studentId = filter_var($studentIdRaw, FILTER_VALIDATE_INT);
                $statusValue = trim((string) $statusValue);
                if (!$studentId || $studentId <= 0 || !in_array($statusValue, $allowedStatuses, true)) {
                    continue;
                }

                $remark = trim((string) ($remarksInput[$studentId] ?? ''));
                if (strlen($remark) > 150) {
                    $remark = substr($remark, 0, 150);
                }

                $saveStmt->execute([
                    ':student_id'      => $studentId,
                    ':attendance_date' => $postDate,
                    ':status'          => $statusValue,
                    ':remarks'         => $remark !== '' ? $remark : null,
                    ':marked_by'       => (int) $admin['id'],
                ]);
                $savedCount++;
            }

            $pdo->commit();
            set_flash('success', 'Attendance saved for ' . $savedCount . ' student(s) on ' . format_date($postDate) . '.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('danger', 'Failed to save attendance. Please try again.');
        }
    } else {
        set_flash('danger', 'No attendance selections were submitted.');
    }

    $redirectParams = ['date' => $postDate];
    if ($postCourse !== '' && in_array($postCourse, get_courses(), true)) {
        $redirectParams['course'] = $postCourse;
    }
    redirect('attendance.php?' . http_build_query($redirectParams));
}

// Fetch active students joined with existing attendance for the selected date
$sql = "SELECT
            s.id,
            s.roll_no,
            s.full_name,
            s.course,
            s.semester,
            a.status AS att_status,
            a.remarks AS att_remarks
        FROM students s
        LEFT JOIN attendance a
            ON a.student_id = s.id AND a.attendance_date = :att_date
        WHERE s.status = 'Active'";
$params = [':att_date' => $selectedDate];

if ($courseFilter !== '') {
    $sql .= ' AND s.course = :course';
    $params[':course'] = $courseFilter;
}

$sql .= ' ORDER BY s.roll_no ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Calculate counts for the selected date & filter
$presentCount = 0;
$absentCount = 0;
$lateCount = 0;
$unmarkedCount = 0;

foreach ($students as $row) {
    if ($row['att_status'] === 'Present') {
        $presentCount++;
    } elseif ($row['att_status'] === 'Absent') {
        $absentCount++;
    } elseif ($row['att_status'] === 'Late') {
        $lateCount++;
    } else {
        $unmarkedCount++;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Attendance Tracker</h1>
        <p class="page-subtitle">Mark daily attendance for active students &middot; <?php echo e(format_date($selectedDate)); ?></p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
</div>

<div class="att-summary-row" style="margin-bottom: 1.25rem;">
    <div class="att-pill"><strong><?php echo count($students); ?></strong> Active Students</div>
    <div class="att-pill att-present"><strong><?php echo $presentCount; ?></strong> Present</div>
    <div class="att-pill att-late"><strong><?php echo $lateCount; ?></strong> Late</div>
    <div class="att-pill att-absent"><strong><?php echo $absentCount; ?></strong> Absent</div>
    <div class="att-pill"><strong><?php echo $unmarkedCount; ?></strong> Unmarked</div>
</div>

<section class="card">
    <form method="GET" action="attendance.php" class="toolbar">
        <div class="inline-field">
            <label for="att_date" class="sr-only">Attendance Date</label>
            <input type="date" id="att_date" name="date" value="<?php echo e($selectedDate); ?>" required>
        </div>
        <select name="course">
            <option value="">All Courses</option>
            <?php foreach (get_courses() as $course): ?>
                <option value="<?php echo e($course); ?>" <?php echo $courseFilter === $course ? 'selected' : ''; ?>>
                    <?php echo e($course); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Load Date</button>
        <button type="button" class="btn btn-secondary" id="markAllPresentBtn">Mark All Present</button>
    </form>

    <?php if (empty($students)): ?>
        <div class="empty-state">
            <p><strong>No active students found for this filter.</strong></p>
            <p>Try selecting another course or add active students first.</p>
        </div>
    <?php else: ?>
        <form method="POST" action="attendance.php?date=<?php echo urlencode($selectedDate); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="attendance_date" value="<?php echo e($selectedDate); ?>">
            <input type="hidden" name="course" value="<?php echo e($courseFilter); ?>">

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php $currentStatus = $student['att_status'] ?: 'Present'; ?>
                            <tr>
                                <td><strong><?php echo e($student['roll_no']); ?></strong></td>
                                <td>
                                    <a href="view.php?id=<?php echo (int) $student['id']; ?>" class="student-name">
                                        <?php echo e($student['full_name']); ?>
                                    </a>
                                    <?php if ($student['att_status'] === null): ?>
                                        <span class="tag-unmarked">Not saved yet</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($student['course']); ?> (Sem <?php echo (int) $student['semester']; ?>)</td>
                                <td>
                                    <div class="radio-group">
                                        <?php foreach (get_attendance_statuses() as $option): ?>
                                            <label class="radio-pill radio-<?php echo e(strtolower($option)); ?>">
                                                <input
                                                    type="radio"
                                                    name="status[<?php echo (int) $student['id']; ?>]"
                                                    value="<?php echo e($option); ?>"
                                                    <?php echo $currentStatus === $option ? 'checked' : ''; ?>
                                                >
                                                <span><?php echo e($option); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        class="remarks-input"
                                        name="remarks[<?php echo (int) $student['id']; ?>]"
                                        maxlength="150"
                                        placeholder="Optional note..."
                                        value="<?php echo e($student['att_remarks'] ?? ''); ?>"
                                    >
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span class="text-muted text-sm">Saving updates existing records for <?php echo e(format_date($selectedDate)); ?> inside a database transaction.</span>
                <button type="submit" class="btn btn-primary">Save Attendance</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
