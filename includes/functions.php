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
 * Verify submitted CSRF token.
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
 * Validate student form input and return sanitized data + validation errors.
 */
function validate_student_input(array $input): array
{
    $data = [
        'roll_no'   => strtoupper(trim((string) ($input['roll_no'] ?? ''))),
        'full_name' => trim((string) ($input['full_name'] ?? '')),
        'email'     => strtolower(trim((string) ($input['email'] ?? ''))),
        'phone'     => trim((string) ($input['phone'] ?? '')),
        'course'    => trim((string) ($input['course'] ?? '')),
        'semester'  => (int) ($input['semester'] ?? 0),
        'status'    => trim((string) ($input['status'] ?? 'Active')),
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

    if (!in_array($data['course'], get_courses(), true)) {
        $errors['course'] = 'Please select a valid course.';
    }

    if ($data['semester'] < 1 || $data['semester'] > 8) {
        $errors['semester'] = 'Semester must be between 1 and 8.';
    }

    if (!in_array($data['status'], get_statuses(), true)) {
        $errors['status'] = 'Please select a valid status.';
    }

    return ['data' => $data, 'errors' => $errors];
}
