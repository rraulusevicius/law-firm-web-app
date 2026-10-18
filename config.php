<?php
// Database configuration — values come from the environment (see .env.example / docker-compose.yml)
define('DB_SERVER', getenv('DB_SERVER') ?: 'mysql');
define('DB_USERNAME', getenv('DB_USERNAME') ?: '');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');
define('DB_NAME', 'advokatu_tinklas');
define('DB_CHARSET', 'utf8mb4');

// Error reporting (for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session FIRST, before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// User roles hierarchy
$user_roles = array(
    'klientas' => 1,
    'advokatas' => 2,
    'administratorius' => 3
);

function getDBConnection() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        die("Prisijungimo klaida: " . $conn->connect_error);
    }
    
    if (!$conn->set_charset(DB_CHARSET)) {
        die("Klaida nustatant UTF-8: " . $conn->error);
    }
    
    return $conn;
}

function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function hasMinimumRole($required_role) {
    global $user_roles;
    
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    $user_level = $user_roles[$_SESSION['role']] ?? 0;
    $required_level = $user_roles[$required_role] ?? 0;
    
    return $user_level >= $required_level;
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

function getCurrentLawyerId() {
    return $_SESSION['advokato_id'] ?? null;
}

function formatLtDate($date) {
    $timestamp = strtotime($date);
    $days = array('Sekmadienis', 'Pirmadienis', 'Antradienis', 'Trečiadienis', 'Ketvirtadienis', 'Penktadienis', 'Šeštadienis');
    $day_name = $days[date('w', $timestamp)];
    return date('Y-m-d', $timestamp) . ' (' . $day_name . ')';
}

function formatTime($time) {
    return date('H:i', strtotime($time));
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone($phone) {
    $pattern = '/^(\+370|8)[0-9]{8}$/';
    return preg_match($pattern, str_replace(' ', '', $phone));
}

function isValidFutureDate($date) {
    return strtotime($date) >= strtotime(date('Y-m-d'));
}

function showError($message) {
    return '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
}

function showSuccess($message) {
    return '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

function showInfo($message) {
    return '<div class="alert alert-info">' . htmlspecialchars($message) . '</div>';
}

function getStatusLabel($status) {
    $labels = array(
        'laukiama' => '<span class="label label-warning">LAUKIAMA</span>',
        'patvirtinta' => '<span class="label label-success">PATVIRTINTA</span>',
        'atsaukta' => '<span class="label label-danger">ATŠAUKTA</span>',
        'ivykdyta' => '<span class="label label-info">ĮVYKDYTA</span>'
    );
    
    return $labels[$status] ?? $status;
}

function redirect($url, $delay = 0) {
    if ($delay > 0) {
        header("refresh:$delay;url=$url");
    } else {
        header("Location: $url");
        exit();
    }
}