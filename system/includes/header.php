<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Dashboard'; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 4px 0;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            margin-left: 250px;
            background-color: #f8f9fa;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        .navbar-brand {
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .stats-card .card-body {
            padding: 2rem;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .badge {
            border-radius: 20px;
            padding: 6px 12px;
        }
        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
            }
            .sidebar.show {
                left: 0;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Fixed Sidebar -->
        <div class="sidebar">
                    <div class="p-3">
                        <h4 class="text-white mb-0">
                            <i class="bi bi-building me-2"></i>
                            <?php echo APP_NAME; ?>
                        </h4>
                        <small class="text-white-50"><?php echo APP_TAGLINE; ?></small>
                    </div>
                    
                    <nav class="nav flex-column p-3">
                        <a class="nav-link <?php echo $current_page == 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i>Dashboard
                        </a>
                        
                        <?php if (canAccess('clients')): ?>
                        <a class="nav-link <?php echo $current_page == 'clients' ? 'active' : ''; ?>" href="clients.php">
                            <i class="bi bi-people"></i>Clients
                        </a>
                        <a class="nav-link <?php echo $current_page == 'projects' ? 'active' : ''; ?>" href="projects.php">
                            <i class="bi bi-folder"></i>Projects
                        </a>
                        <a class="nav-link <?php echo $current_page == 'invoices' ? 'active' : ''; ?>" href="invoices.php">
                            <i class="bi bi-receipt"></i>Invoices
                        </a>
                        <?php endif; ?>
                        
                        <?php if (canAccess('team_members')): ?>
                        <a class="nav-link <?php echo $current_page == 'team' ? 'active' : ''; ?>" href="team.php">
                            <i class="bi bi-person-badge"></i>Team Members
                        </a>
                        <?php endif; ?>
                        
                        <a class="nav-link <?php echo $current_page == 'profile' ? 'active' : ''; ?>" href="profile.php">
                            <i class="bi bi-person"></i>Profile
                        </a>
                        
                        <a class="nav-link <?php echo $current_page == 'notifications' ? 'active' : ''; ?>" href="notifications.php">
                            <i class="bi bi-bell"></i>Notifications
                            <?php
                            // Get unread count for current user
                            if (isLoggedIn()) {
                                try {
                                    $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND status = 'unread'");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $unread_count = $stmt->fetch()['count'];
                                    if ($unread_count > 0) {
                                        echo '<span class="badge bg-danger ms-2">' . $unread_count . '</span>';
                                    }
                                } catch (Exception $e) {
                                    // Ignore errors
                                }
                            }
                            ?>
                        </a>
                        
                        <?php if (canAccess('reports')): ?>
                        <a class="nav-link <?php echo $current_page == 'reports' ? 'active' : ''; ?>" href="reports.php">
                            <i class="bi bi-graph-up"></i>Reports
                        </a>
                        <?php endif; ?>
                        
                        <?php if (canAccess('earnings')): ?>
                        <a class="nav-link <?php echo $current_page == 'earnings' ? 'active' : ''; ?>" href="earnings.php">
                            <i class="bi bi-currency-dollar"></i>Earnings
                        </a>
                        <a class="nav-link <?php echo $current_page == 'targets' ? 'active' : ''; ?>" href="targets.php">
                            <i class="bi bi-target"></i>Targets
                        </a>
                        <?php endif; ?>
                        
                        <?php if (canAccess('settings')): ?>
                        <a class="nav-link <?php echo $current_page == 'settings' ? 'active' : ''; ?>" href="settings.php">
                            <i class="bi bi-gear"></i>Settings
                        </a>
                        <?php endif; ?>
                        
                        <hr class="text-white-50">
                        
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i>Logout
                        </a>
                    </nav>
                </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
                <!-- Top Navigation -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                    <div class="container-fluid">
                        <button class="btn btn-outline-secondary d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar">
                            <i class="bi bi-list"></i>
                        </button>
                        
                        <div class="navbar-nav ms-auto">
                            <div class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-2"></i>
                                    <?php echo getUserName(); ?>
                                    <span class="badge bg-primary ms-2"><?php echo ucfirst(getUserRole()); ?></span>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </nav>
                
                <!-- Page Content -->
                <div class="container-fluid p-4">
                    <?php displayFlashMessage(); ?>
