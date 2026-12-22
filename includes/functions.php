<?php
/**
 * Shared Helper Functions
 */

/**
 * Safely escape output for HTML context to prevent XSS.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return available course options.
 */
function get_courses(): array
{
    return [
        'BCA',
        'MCA',
        'B.Tech CSE',
        'B.Sc IT',
        'M.Sc IT',
        'BBA',
        'MBA',
        'B.Com',
    ];
}

/**
 * Return allowed student statuses.
 */
function get_statuses(): array
{
    return ['Active', 'Inactive', 'Graduated'];
}

/**
 * Return allowed gender options.
 */
function get_genders(): array
{
    return ['Male', 'Female', 'Other'];
}

/**
 * Return allowed attendance statuses.
 */
function get_attendance_statuses(): array
{
    return ['Present', 'Absent', 'Late'];
}

/**
 * Return allowed exam types for marks module.
 */
function get_exam_types(): array
{
    return ['Midterm', 'Final', 'Practical', 'Assignment'];
}

/**
 * Map a percentage (0-100) to a letter grade and badge class.
 */
function calculate_grade(float $percentage): array
{
    if ($percentage >= 90) {
        return ['grade' => 'A+', 'class' => 'badge-active'];
    }
    if ($percentage >= 80) {
        return ['grade' => 'A', 'class' => 'badge-active'];
    }
    if ($percentage >= 70) {
        return ['grade' => 'B', 'class' => 'badge-graduated'];
    }
    if ($percentage >= 60) {
        return ['grade' => 'C', 'class' => 'badge-graduated'];
    }
    if ($percentage >= 40) {
        return ['grade' => 'D', 'class' => 'badge-inactive'];
    }
    return ['grade' => 'F', 'class' => 'badge-absent'];
}

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify submitted CSRF token using timing-safe comparison.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a one-time flash message in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect to a given URL and terminate script execution.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Extract up to two uppercase initials from a full name.
 */
function name_initials(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName));
    if (empty($parts) || $parts[0] === '') {
        return 'ST';
    }
    $initials = substr($parts[0], 0, 1);
    if (count($parts) > 1) {
        $initials .= substr($parts[count($parts) - 1], 0, 1);
    }
    return strtoupper($initials);
}

/**
 * Validate YYYY-MM-DD date string.
 */
function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Format a date string nicely for display.
 */
function format_date(?string $date, string $format = 'd M Y'): string
{
    if (empty($date)) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp !== false ? date($format, $timestamp) : '—';
}

/**
 * Protect CSV cells against spreadsheet formula injection.
 */
function csv_safe($value): string
{
    $str = (string) $value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Build URL query string while preserving existing filters.
 */
function build_query_url(string $base, array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $filtered = [];
    foreach ($params as $key => $val) {
        if ($val !== '' && $val !== null) {
            $filtered[$key] = $val;
        }
    }
    return $base . (!empty($filtered) ? '?' . http_build_query($filtered) : '');
}

/**
 * Validate student form input and return sanitized data + validation errors.
 */
function validate_student_input(array $input): array
{
    $data = [
        'roll_no'         => strtoupper(trim((string) ($input['roll_no'] ?? ''))),
        'full_name'       => trim((string) ($input['full_name'] ?? '')),
        'email'           => strtolower(trim((string) ($input['email'] ?? ''))),
        'phone'           => trim((string) ($input['phone'] ?? '')),
        'gender'          => trim((string) ($input['gender'] ?? 'Male')),
        'dob'             => trim((string) ($input['dob'] ?? '')),
        'course'          => trim((string) ($input['course'] ?? '')),
        'semester'        => (int) ($input['semester'] ?? 0),
        'enrollment_date' => trim((string) ($input['enrollment_date'] ?? date('Y-m-d'))),
        'address'         => trim((string) ($input['address'] ?? '')),
        'status'          => trim((string) ($input['status'] ?? 'Active')),
    ];

    $errors = [];

    if ($data['roll_no'] === '') {
        $errors['roll_no'] = 'Roll number is required.';
    } elseif (!preg_match('/^[A-Z0-9_-]{3,20}$/', $data['roll_no'])) {
        $errors['roll_no'] = 'Roll number must be 3-20 characters (letters, numbers, - or _).';
    }

    if ($data['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($data['full_name']) < 2 || strlen($data['full_name']) > 100) {
        $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
    }

    if ($data['email'] === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 120) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($data['phone'] === '') {
        $errors['phone'] = 'Phone number is required.';
    } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number (7-20 digits).';
    }

    if (!in_array($data['gender'], get_genders(), true)) {
        $errors['gender'] = 'Please select a valid gender.';
    }

    if ($data['dob'] !== '') {
        if (!is_valid_date($data['dob'])) {
            $errors['dob'] = 'Please enter a valid date of birth.';
        } elseif ($data['dob'] > date('Y-m-d')) {
            $errors['dob'] = 'Date of birth cannot be in the future.';
        }
    }

    if (!in_array($data['course'], get_courses(), true)) {
        $errors['course'] = 'Please select a valid course.';
    }

    if ($data['semester'] < 1 || $data['semester'] > 8) {
        $errors['semester'] = 'Semester must be between 1 and 8.';
    }

    if (!is_valid_date($data['enrollment_date'])) {
        $errors['enrollment_date'] = 'Please enter a valid enrollment date.';
    }

    if (strlen($data['address']) > 255) {
        $errors['address'] = 'Address must be 255 characters or fewer.';
    }

    if (!in_array($data['status'], get_statuses(), true)) {
        $errors['status'] = 'Please select a valid status.';
    }

    return ['data' => $data, 'errors' => $errors];
}
