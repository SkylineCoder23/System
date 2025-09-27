<?php
require_once 'config/config.php';

// Redirect based on login status and role
if (isLoggedIn()) {
    switch ($_SESSION['user_role']) {
        case 'admin':
        case 'team_member':
            redirect('dashboard.php');
            break;
        case 'client':
            redirect('client-dashboard.php');
            break;
        default:
            redirect('login.php');
    }
} else {
    redirect('login.php');
}
?>
