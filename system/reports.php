<?php
require_once 'config/config.php';
requireAdmin();

$current_page = 'reports';

// Get report data
try {
    // Basic statistics
    $stats = [];
    
    // Total clients
    $stmt = $db->query("SELECT COUNT(*) as total FROM clients");
    $stats['total_clients'] = $stmt->fetch()['total'];
    
    // Active clients
    $stmt = $db->query("SELECT COUNT(*) as total FROM clients WHERE status = 'active'");
    $stats['active_clients'] = $stmt->fetch()['total'];
    
    // Total team members
    $stmt = $db->query("SELECT COUNT(*) as total FROM team_members");
    $stats['total_team'] = $stmt->fetch()['total'];
    
    // Total projects
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects");
    $stats['total_projects'] = $stmt->fetch()['total'];
    
    // Active projects
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'in_progress'");
    $stats['active_projects'] = $stmt->fetch()['total'];
    
    // Completed projects
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'completed'");
    $stats['completed_projects'] = $stmt->fetch()['total'];
    
    // Total project value
    $stmt = $db->query("SELECT SUM(budget) as total FROM projects WHERE budget IS NOT NULL");
    $stats['total_project_value'] = $stmt->fetch()['total'] ?: 0;
    
    // Earnings statistics
    $stmt = $db->query("SELECT SUM(amount) as total FROM earnings WHERE status = 'received'");
    $stats['total_earnings'] = $stmt->fetch()['total'] ?: 0;
    
    $stmt = $db->query("SELECT SUM(amount) as total FROM earnings WHERE status = 'pending'");
    $stats['pending_earnings'] = $stmt->fetch()['total'] ?: 0;
    
    $stmt = $db->query("SELECT SUM(amount) as total FROM earnings WHERE status = 'overdue'");
    $stats['overdue_earnings'] = $stmt->fetch()['total'] ?: 0;
    
    // Client status breakdown
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM clients GROUP BY status");
    $client_status_breakdown = $stmt->fetchAll();
    
    // Project status breakdown
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM projects GROUP BY status");
    $project_status_breakdown = $stmt->fetchAll();
    
    // Team member assignments
    $stmt = $db->query("
        SELECT u.first_name, u.last_name, COUNT(c.id) as client_count
        FROM team_members tm
        JOIN users u ON tm.user_id = u.id
        LEFT JOIN clients c ON tm.id = c.assigned_team_member_id
        GROUP BY tm.id, u.first_name, u.last_name
        ORDER BY client_count DESC
    ");
    $team_assignments = $stmt->fetchAll();
    
    // Recent activities
    $stmt = $db->query("
        SELECT a.*, u.first_name, u.last_name 
        FROM activities a 
        JOIN users u ON a.user_id = u.id 
        ORDER BY a.created_at DESC 
        LIMIT 20
    ");
    $recent_activities = $stmt->fetchAll();
    
    // Monthly client registrations (last 12 months)
    $stmt = $db->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as count
        FROM clients 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month
    ");
    $monthly_clients = $stmt->fetchAll();
    
} catch (Exception $e) {
    $stats = [];
    $client_status_breakdown = $project_status_breakdown = $team_assignments = [];
    $recent_activities = $monthly_clients = [];
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Reports & Analytics</h1>
        <p class="text-muted">Comprehensive overview of your agency's performance</p>
    </div>
</div>

<!-- Key Metrics -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-people fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo $stats['total_clients'] ?? 0; ?></h2>
                <h6 class="text-white-50">Total Clients</h6>
                <small class="text-white-50"><?php echo $stats['active_clients'] ?? 0; ?> active</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-person-badge fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo $stats['total_team'] ?? 0; ?></h2>
                <h6 class="text-white-50">Team Members</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-folder fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo $stats['total_projects'] ?? 0; ?></h2>
                <h6 class="text-white-50">Total Projects</h6>
                <small class="text-white-50"><?php echo $stats['active_projects'] ?? 0; ?> active</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-currency-dollar fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($stats['total_project_value'] ?? 0); ?></h2>
                <h6 class="text-white-50">Total Value</h6>
            </div>
        </div>
    </div>
</div>

<!-- Earnings Overview -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-check-circle fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($stats['total_earnings'] ?? 0); ?></h2>
                <h6 class="text-white-50">Total Earnings</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-clock fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($stats['pending_earnings'] ?? 0); ?></h2>
                <h6 class="text-white-50">Pending Payments</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-exclamation-triangle fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($stats['overdue_earnings'] ?? 0); ?></h2>
                <h6 class="text-white-50">Overdue Payments</h6>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Client Status Breakdown -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Client Status Breakdown</h5>
            </div>
            <div class="card-body">
                <?php if (empty($client_status_breakdown)): ?>
                    <p class="text-muted text-center py-3">No data available</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($client_status_breakdown as $status): ?>
                            <div class="col-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><?php echo ucfirst($status['status']); ?></span>
                                    <span class="badge bg-primary"><?php echo $status['count']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Project Status Breakdown -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Project Status Breakdown</h5>
            </div>
            <div class="card-body">
                <?php if (empty($project_status_breakdown)): ?>
                    <p class="text-muted text-center py-3">No data available</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($project_status_breakdown as $status): ?>
                            <div class="col-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><?php echo ucfirst(str_replace('_', ' ', $status['status'])); ?></span>
                                    <span class="badge bg-info"><?php echo $status['count']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Team Assignments -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i>Team Member Assignments</h5>
            </div>
            <div class="card-body">
                <?php if (empty($team_assignments)): ?>
                    <p class="text-muted text-center py-3">No team assignments found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Team Member</th>
                                    <th>Assigned Clients</th>
                                    <th>Workload</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($team_assignments as $assignment): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($assignment['first_name'] . ' ' . $assignment['last_name']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $assignment['client_count']; ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            $workload = $assignment['client_count'];
                                            if ($workload == 0) {
                                                echo '<span class="badge bg-secondary">No clients</span>';
                                            } elseif ($workload <= 3) {
                                                echo '<span class="badge bg-success">Light</span>';
                                            } elseif ($workload <= 6) {
                                                echo '<span class="badge bg-warning">Moderate</span>';
                                            } else {
                                                echo '<span class="badge bg-danger">Heavy</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Activities -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activities</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activities)): ?>
                    <p class="text-muted text-center py-3">No recent activities</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($recent_activities, 0, 10) as $activity): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></h6>
                                        <p class="mb-1 small"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <small class="text-muted"><?php echo timeAgo($activity['created_at']); ?></small>
                                    </div>
                                    <span class="badge bg-primary"><?php echo $activity['action']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Client Growth -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Monthly Client Growth (Last 12 Months)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($monthly_clients)): ?>
                    <p class="text-muted text-center py-3">No data available</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($monthly_clients as $month): ?>
                            <div class="col-md-2 col-sm-4 col-6 mb-3">
                                <div class="text-center">
                                    <div class="h4 mb-1"><?php echo $month['count']; ?></div>
                                    <small class="text-muted"><?php echo date('M Y', strtotime($month['month'] . '-01')); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
