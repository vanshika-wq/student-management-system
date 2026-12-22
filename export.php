<?php
require_once __DIR__ . '/config.php';
require_login();

// Apply the same filters as index.php
$search       = trim((string) ($_GET['search'] ?? ''));
$courseFilter = trim((string) ($_GET['course'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));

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
}

if ($statusFilter !== '' && in_array($statusFilter, get_statuses(), true)) {
    $conditions[] = 'status = :status';
    $params[':status'] = $statusFilter;
}

$sql = 'SELECT roll_no, full_name, email, phone, gender, dob, course, semester, enrollment_date, address, status
        FROM students';
if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY roll_no ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'students_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Roll No',
    'Full Name',
    'Email',
    'Phone',
    'Gender',
    'Date of Birth',
    'Course',
    'Semester',
    'Enrollment Date',
    'Address',
    'Status',
]);

foreach ($rows as $row) {
    fputcsv($output, [
        csv_safe($row['roll_no']),
        csv_safe($row['full_name']),
        csv_safe($row['email']),
        csv_safe($row['phone']),
        csv_safe($row['gender']),
        csv_safe($row['dob'] ?? ''),
        csv_safe($row['course']),
        (int) $row['semester'],
        csv_safe($row['enrollment_date']),
        csv_safe($row['address'] ?? ''),
        csv_safe($row['status']),
    ]);
}

fclose($output);
exit;
