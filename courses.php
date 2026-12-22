<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Courses Summary';

// Aggregate enrollment counts and attendance rate per course using LEFT JOIN + GROUP BY
$stmt = $pdo->query(
    "SELECT
        s.course,
        COUNT(DISTINCT s.id) AS total_students,
        COUNT(DISTINCT CASE WHEN s.status = 'Active' THEN s.id END) AS active_students,
        COUNT(DISTINCT CASE WHEN s.status = 'Inactive' THEN s.id END) AS inactive_students,
        COUNT(DISTINCT CASE WHEN s.status = 'Graduated' THEN s.id END) AS graduated_students,
        COUNT(a.id) AS total_att_logs,
        SUM(CASE WHEN a.status IN ('Present', 'Late') THEN 1 ELSE 0 END) AS attended_logs
     FROM students s
     LEFT JOIN attendance a ON a.student_id = s.id
     GROUP BY s.course
     ORDER BY total_students DESC, s.course ASC"
);
$courseRows = $stmt->fetchAll();

// Map existing rows by course name so every available course can be displayed
$courseMap = [];
foreach ($courseRows as $row) {
    $courseMap[$row['course']] = $row;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Courses Summary</h1>
        <p class="page-subtitle">Enrollment breakdown and average attendance rate across all programs.</p>
    </div>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
</div>

<section class="card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Total Students</th>
                    <th>Active</th>
                    <th>Inactive</th>
                    <th>Graduated</th>
                    <th>Avg Attendance</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (get_courses() as $courseName): ?>
                    <?php
                        $row = $courseMap[$courseName] ?? null;
                        $total = (int) ($row['total_students'] ?? 0);
                        $active = (int) ($row['active_students'] ?? 0);
                        $inactive = (int) ($row['inactive_students'] ?? 0);
                        $graduated = (int) ($row['graduated_students'] ?? 0);
                        $attTotal = (int) ($row['total_att_logs'] ?? 0);
                        $attended = (int) ($row['attended_logs'] ?? 0);
                        $attRate = $attTotal > 0 ? round(($attended / $attTotal) * 100) : null;
                    ?>
                    <tr>
                        <td><strong><?php echo e($courseName); ?></strong></td>
                        <td><?php echo $total; ?></td>
                        <td><span class="badge badge-active"><?php echo $active; ?></span></td>
                        <td><span class="badge badge-inactive"><?php echo $inactive; ?></span></td>
                        <td><span class="badge badge-graduated"><?php echo $graduated; ?></span></td>
                        <td>
                            <?php if ($attRate === null): ?>
                                <span class="text-muted text-sm">No logs</span>
                            <?php else: ?>
                                <div class="inline-progress">
                                    <div class="chart-track" style="width: 90px; height: 8px;">
                                        <div
                                            class="chart-fill <?php echo $attRate < 75 ? 'fill-danger' : 'fill-success'; ?>"
                                            style="width: <?php echo (int) $attRate; ?>%;"
                                        ></div>
                                    </div>
                                    <span class="text-sm"><strong><?php echo (int) $attRate; ?>%</strong></span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($total > 0): ?>
                                <a href="index.php?course=<?php echo urlencode($courseName); ?>" class="btn btn-secondary btn-sm">
                                    View Students
                                </a>
                            <?php else: ?>
                                <a href="add.php" class="btn btn-secondary btn-sm">Add First</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
