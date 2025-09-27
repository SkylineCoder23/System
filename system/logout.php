<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    // Log logout activity
    logActivity($db, 'LOGOUT', 'User logged out successfully');
    
    // Destroy session
    session_destroy();
}

redirect('login.php');
?>
