<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Student Profile';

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

// Fetch attendance summary for this student
$attSummaryStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_days,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_days,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_days,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) AS late_days
     FROM attendance
     WHERE student_id = :id"
);
$attSummaryStmt->execute([':id' => $id]);
$attSummary = $attSummaryStmt->fetch();

$totalDays   = (int) ($attSummary['total_days'] ?? 0);
$presentDays = (int) ($attSummary['present_days'] ?? 0);
$absentDays  = (int) ($attSummary['absent_days'] ?? 0);
$lateDays    = (int) ($attSummary['late_days'] ?? 0);
$attendancePct = $totalDays > 0 ? round((($presentDays + $lateDays) / $totalDays) * 100) : 0;

// Fetch latest 10 attendance records
$recentAttStmt = $pdo->prepare(
    'SELECT attendance_date, status, remarks
     FROM attendance
     WHERE student_id = :id
     ORDER BY attendance_date DESC
     LIMIT 10'
);
$recentAttStmt->execute([':id' => $id]);
$recentAttendance = $recentAttStmt->fetchAll();

$badgeClass = 'badge-' . strtolower($student['status']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header no-print">
    <div>
        <h1>Student Profile</h1>
        <p class="page-subtitle">Roll No: <?php echo e($student['roll_no']); ?></p>
    </div>
    <div class="header-actions">
        <button type="button" class="btn btn-secondary" onclick="window.print();">Print Profile</button>
        <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="btn btn-primary">Edit Student</a>
        <a href="index.php" class="btn btn-secondary">&larr; Back</a>
    </div>
</div>

<section class="card profile-card">
    <div class="profile-banner">
        <span class="avatar avatar-lg"><?php echo e(name_initials($student['full_name'])); ?></span>
        <div>
            <h2 class="profile-name"><?php echo e($student['full_name']); ?></h2>
            <p class="profile-meta">
                <?php echo e($student['roll_no']); ?> &middot; <?php echo e($student['course']); ?> &middot; Semester <?php echo (int) $student['semester']; ?>
            </p>
            <span class="badge <?php echo e($badgeClass); ?>"><?php echo e($student['status']); ?></span>
        </div>
    </div>

    <div class="card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Email Address</div>
                <div class="detail-value"><?php echo e($student['email']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Phone Number</div>
                <div class="detail-value"><?php echo e($student['phone']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Gender</div>
                <div class="detail-value"><?php echo e($student['gender']); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Date of Birth</div>
                <div class="detail-value"><?php echo e(format_date($student['dob'])); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Enrollment Date</div>
                <div class="detail-value"><?php echo e(format_date($student['enrollment_date'])); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Address / City</div>
                <div class="detail-value"><?php echo e($student['address'] ?: '—'); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Added On</div>
                <div class="detail-value"><?php echo e(format_date($student['created_at'], 'd M Y, h:i A')); ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Last Updated</div>
                <div class="detail-value"><?php echo e(format_date($student['updated_at'], 'd M Y, h:i A')); ?></div>
            </div>
        </div>

        <div class="form-actions no-print">
            <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="btn btn-primary">Edit Student</a>
            <form method="POST" action="delete.php" class="inline-form confirm-delete" data-name="<?php echo e($student['full_name']); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="id" value="<?php echo (int) $student['id']; ?>">
                <button type="submit" class="btn btn-danger">Delete Student</button>
            </form>
        </div>
    </div>
</section>

<section class="card" style="margin-top: 1.5rem;">
    <div class="card-header">
        <h2 class="card-title">Attendance Overview</h2>
        <a href="attendance.php" class="text-sm no-print">Mark Attendance &rarr;</a>
    </div>
    <div class="card-body">
        <?php if ($totalDays === 0): ?>
            <p class="text-muted" style="margin: 0;">No attendance records logged for this student yet.</p>
        <?php else: ?>
            <div class="att-summary-row">
                <div class="att-pill"><strong><?php echo $totalDays; ?></strong> Total</div>
                <div class="att-pill att-present"><strong><?php echo $presentDays; ?></strong> Present</div>
                <div class="att-pill att-late"><strong><?php echo $lateDays; ?></strong> Late</div>
                <div class="att-pill att-absent"><strong><?php echo $absentDays; ?></strong> Absent</div>
                <div class="att-pill"><strong><?php echo $attendancePct; ?>%</strong> Rate</div>
            </div>

            <div class="chart-track" style="margin: 1rem 0 1.25rem; height: 12px;">
                <div
                    class="chart-fill <?php echo $attendancePct < 75 ? 'fill-danger' : 'fill-success'; ?>"
                    style="width: <?php echo (int) $attendancePct; ?>%;"
                ></div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttendance as $rec): ?>
                            <tr>
                                <td><?php echo e(format_date($rec['attendance_date'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo e(strtolower($rec['status'])); ?>">
                                        <?php echo e($rec['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo e($rec['remarks'] ?: '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
