<?php
// Application configuration
session_start();

// Define constants
define('APP_NAME', 'Skyline Techworks');
define('APP_TAGLINE', 'Innovating Beyond Limits');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/skyline-techworks/');

// Include database configuration
require_once 'database.php';

// Include utility functions
require_once 'functions.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Authentication helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireRole($required_role) {
    requireLogin();
    if ($_SESSION['user_role'] !== $required_role) {
        header('Location: unauthorized.php');
        exit();
    }
}

function requireAdmin() {
    requireRole('admin');
}

function requireTeamMember() {
    requireLogin();
    if (!in_array($_SESSION['user_role'], ['admin', 'team_member'])) {
        header('Location: unauthorized.php');
        exit();
    }
}

function logActivity($db, $action, $description, $table_name = null, $record_id = null) {
    try {
        $stmt = $db->prepare("INSERT INTO activities (user_id, action, description, table_name, record_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $action,
            $description,
            $table_name,
            $record_id,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        // Log error but don't break the main functionality
        error_log("Activity logging failed: " . $e->getMessage());
    }
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('M d, Y H:i', strtotime($datetime));
}
?>
