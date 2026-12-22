<?php
require_once __DIR__ . '/config.php';
require_login();

$pageTitle = 'Dashboard';
$admin = current_admin();

// Read search, filter, sort, and pagination parameters
$search       = trim((string) ($_GET['search'] ?? ''));
$courseFilter = trim((string) ($_GET['course'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$sort         = trim((string) ($_GET['sort'] ?? 'newest'));
$page         = max(1, (int) ($_GET['page'] ?? 1));

$allowedSorts = [
    'newest'   => 'created_at DESC, id DESC',
    'name_asc' => 'full_name ASC, id ASC',
    'roll_asc' => 'roll_no ASC, id ASC',
    'sem_desc' => 'semester DESC, full_name ASC',
];
if (!array_key_exists($sort, $allowedSorts)) {
    $sort = 'newest';
}

// Fetch dashboard statistics
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN status = 'Graduated' THEN 1 ELSE 0 END) AS graduated_count,
        COUNT(DISTINCT course) AS course_count
     FROM students"
)->fetch();

$totalOverall = (int) ($stats['total'] ?? 0);

// Course distribution for mini bar chart
$courseDist = $pdo->query(
    'SELECT course, COUNT(*) AS total
     FROM students
     GROUP BY course
     ORDER BY total DESC, course ASC'
)->fetchAll();

// Find active students with attendance below 75% (requires at least 1 attendance log)
$lowAttendance = $pdo->query(
    "SELECT
        s.id,
        s.roll_no,
        s.full_name,
        ROUND((SUM(CASE WHEN a.status IN ('Present', 'Late') THEN 1 ELSE 0 END) / COUNT(a.id)) * 100) AS att_pct
     FROM students s
     INNER JOIN attendance a ON a.student_id = s.id
     WHERE s.status = 'Active'
     GROUP BY s.id, s.roll_no, s.full_name
     HAVING att_pct < 75
     ORDER BY att_pct ASC"
)->fetchAll();

// Build dynamic prepared WHERE clause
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

$whereSql = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';

// Count matching records for pagination
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM students' . $whereSql);
foreach ($params as $key => $val) {
    $countStmt->bindValue($key, $val, PDO::PARAM_STR);
}
$countStmt->execute();
$totalMatching = (int) $countStmt->fetchColumn();

$perPage = ITEMS_PER_PAGE;
$totalPages = max(1, (int) ceil($totalMatching / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch current page of students
$sql = 'SELECT * FROM students' . $whereSql . ' ORDER BY ' . $allowedSorts[$sort] . ' LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll();

// Build export URL preserving active filters
$exportUrl = build_query_url('export.php', ['page' => null]);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Student Records</h1>
        <p class="page-subtitle">Signed in as <strong><?php echo e($admin['full_name']); ?></strong> &middot; Manage admissions, profiles, and enrollment status.</p>
    </div>
    <div class="header-actions">
        <a href="<?php echo e($exportUrl); ?>" class="btn btn-secondary">Export CSV</a>
        <a href="attendance.php" class="btn btn-secondary">Mark Attendance</a>
        <a href="add.php" class="btn btn-primary">+ Add Student</a>
    </div>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Students</div>
        <div class="stat-value"><?php echo $totalOverall; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Students</div>
        <div class="stat-value stat-success"><?php echo (int) ($stats['active_count'] ?? 0); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Graduated</div>
        <div class="stat-value stat-info"><?php echo (int) ($stats['graduated_count'] ?? 0); ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Courses Offered</div>
        <div class="stat-value"><?php echo (int) ($stats['course_count'] ?? 0); ?></div>
    </div>
</section>

<?php if (!empty($lowAttendance)): ?>
    <div class="alert alert-warning" role="alert">
        <div>
            <strong>Low Attendance Alert (&lt;75%):</strong>
            <?php foreach ($lowAttendance as $idx => $la): ?>
                <?php if ($idx > 0) { echo ', '; } ?>
                <a href="view.php?id=<?php echo (int) $la['id']; ?>"><?php echo e($la['full_name']); ?></a>
                (<?php echo (int) $la['att_pct']; ?>%)
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($courseDist) && $totalOverall > 0): ?>
<section class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        <h2 class="card-title">Course Distribution</h2>
        <a href="courses.php" class="text-sm">View Course Summary &rarr;</a>
    </div>
    <div class="card-body chart-grid">
        <?php foreach ($courseDist as $item): ?>
            <?php $pct = round(((int) $item['total'] / $totalOverall) * 100); ?>
            <div class="chart-row">
                <a href="index.php?course=<?php echo urlencode($item['course']); ?>" class="chart-label">
                    <?php echo e($item['course']); ?>
                </a>
                <div class="chart-track">
                    <div class="chart-fill" style="width: <?php echo (int) $pct; ?>%;"></div>
                </div>
                <span class="chart-value"><?php echo (int) $item['total']; ?> (<?php echo (int) $pct; ?>%)</span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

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
        <select name="sort" aria-label="Sort students">
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Sort: Newest</option>
            <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Sort: Name (A-Z)</option>
            <option value="roll_asc" <?php echo $sort === 'roll_asc' ? 'selected' : ''; ?>>Sort: Roll No</option>
            <option value="sem_desc" <?php echo $sort === 'sem_desc' ? 'selected' : ''; ?>>Sort: Semester</option>
        </select>
        <button type="submit" class="btn btn-primary">Apply</button>
        <?php if ($search !== '' || $courseFilter !== '' || $statusFilter !== '' || $sort !== 'newest'): ?>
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
                                <div class="student-cell">
                                    <span class="avatar"><?php echo e(name_initials($student['full_name'])); ?></span>
                                    <div>
                                        <div class="student-name"><?php echo e($student['full_name']); ?></div>
                                        <div class="student-email"><?php echo e($student['email']); ?></div>
                                    </div>
                                </div>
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
                                    <form method="POST" action="delete.php" class="inline-form confirm-delete" data-name="<?php echo e($student['full_name']); ?>">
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

        <div class="table-footer">
            <div class="text-muted text-sm">
                Showing <?php echo $offset + 1; ?>&ndash;<?php echo min($offset + $perPage, $totalMatching); ?> of <?php echo $totalMatching; ?> students
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo e(build_query_url('index.php', ['page' => $page - 1])); ?>" class="page-link">&laquo; Prev</a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a
                            href="<?php echo e(build_query_url('index.php', ['page' => $p])); ?>"
                            class="page-link <?php echo $p === $page ? 'active' : ''; ?>"
                        >
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo e(build_query_url('index.php', ['page' => $page + 1])); ?>" class="page-link">Next &raquo;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
