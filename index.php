<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Dashboard';

// Read search and filter parameters
$search = trim((string) ($_GET['search'] ?? ''));
$courseFilter = trim((string) ($_GET['course'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

// Fetch dashboard statistics
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN status = 'Graduated' THEN 1 ELSE 0 END) AS graduated_count,
        COUNT(DISTINCT course) AS course_count
     FROM students"
)->fetch();

// Build dynamic prepared query for listing students
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(roll_no LIKE :q1 OR full_name LIKE :q2 OR email LIKE :q3 OR phone LIKE :q4)';
    $likeValue = '%' . $search . '%';
    $params[':q1'] = $likeValue;
    $params[':q2'] = $likeValue;
    $params[':q3'] = $likeValue;
    $params[':q4'] = $likeValue;
}

if ($courseFilter !== '' && in_array($courseFilter, get_courses(), true)) {
    $conditions[] = 'course = :course';
    $params[':course'] = $courseFilter;
} else {
    $courseFilter = '';
}

if ($statusFilter !== '' && in_array($statusFilter, get_statuses(), true)) {
    $conditions[] = 'status = :status';
    $params[':status'] = $statusFilter;
} else {
    $statusFilter = '';
}

$sql = 'SELECT * FROM students';
if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY created_at DESC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Student Records</h1>
        <p class="page-subtitle">Manage student admissions, courses, and enrollment status.</p>
    </div>
    <a href="add.php" class="btn btn-primary">+ Add New Student</a>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Students</div>
        <div class="stat-value"><?php echo (int) ($stats['total'] ?? 0); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Students</div>
        <div class="stat-value"><?php echo (int) ($stats['active_count'] ?? 0); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Graduated</div>
        <div class="stat-value"><?php echo (int) ($stats['graduated_count'] ?? 0); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Courses Offered</div>
        <div class="stat-value"><?php echo (int) ($stats['course_count'] ?? 0); ?></div>
    </div>
</section>

<section class="card">
    <form method="GET" action="index.php" class="toolbar">
        <input
            type="text"
            name="search"
            placeholder="Search by roll no, name, email, or phone..."
            value="<?php echo e($search); ?>"
        >
        <select name="course">
            <option value="">All Courses</option>
            <?php foreach (get_courses() as $course): ?>
                <option value="<?php echo e($course); ?>" <?php echo $courseFilter === $course ? 'selected' : ''; ?>>
                    <?php echo e($course); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">All Statuses</option>
            <?php foreach (get_statuses() as $status): ?>
                <option value="<?php echo e($status); ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>>
                    <?php echo e($status); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($search !== '' || $courseFilter !== '' || $statusFilter !== ''): ?>
            <a href="index.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($students)): ?>
        <div class="empty-state">
            <p><strong>No students found.</strong></p>
            <p>Try clearing your filters or add a new student record.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student</th>
                        <th>Phone</th>
                        <th>Course</th>
                        <th>Semester</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php $badgeClass = 'badge-' . strtolower($student['status']); ?>
                        <tr>
                            <td><strong><?php echo e($student['roll_no']); ?></strong></td>
                            <td>
                                <div class="student-name"><?php echo e($student['full_name']); ?></div>
                                <div class="student-email"><?php echo e($student['email']); ?></div>
                            </td>
                            <td><?php echo e($student['phone']); ?></td>
                            <td><?php echo e($student['course']); ?></td>
                            <td>Sem <?php echo (int) $student['semester']; ?></td>
                            <td>
                                <span class="badge <?php echo e($badgeClass); ?>">
                                    <?php echo e($student['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <a href="view.php?id=<?php echo (int) $student['id']; ?>" class="btn btn-secondary btn-sm">View</a>
                                    <a href="edit.php?id=<?php echo (int) $student['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="delete.php" class="inline-form" onsubmit="return confirm('Delete this student record?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int) $student['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
