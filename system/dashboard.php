<?php
require_once 'config/config.php';
requireLogin();

$current_page = 'dashboard';

// Get dashboard statistics
try {
    // Total clients
    $stmt = $db->query("SELECT COUNT(*) as total FROM clients");
    $total_clients = $stmt->fetch()['total'];
    
    // Total team members
    $stmt = $db->query("SELECT COUNT(*) as total FROM team_members");
    $total_team = $stmt->fetch()['total'];
    
    // Total projects
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects");
    $total_projects = $stmt->fetch()['total'];
    
    // Active projects
    $stmt = $db->query("SELECT COUNT(*) as total FROM projects WHERE status = 'in_progress'");
    $active_projects = $stmt->fetch()['total'];
    
    // Earnings statistics
    $stmt = $db->query("SELECT SUM(amount) as total FROM earnings WHERE status = 'received'");
    $total_earnings = $stmt->fetch()['total'] ?: 0;
    
    $stmt = $db->query("SELECT SUM(amount) as total FROM earnings WHERE status = 'pending'");
    $pending_earnings = $stmt->fetch()['total'] ?: 0;
    
    // Recent activities
    $stmt = $db->prepare("
        SELECT a.*, u.first_name, u.last_name 
        FROM activities a 
        JOIN users u ON a.user_id = u.id 
        ORDER BY a.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_activities = $stmt->fetchAll();
    
    // Recent clients
    $stmt = $db->prepare("
        SELECT c.*, u.first_name, u.last_name as team_member_name
        FROM clients c 
        LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id
        LEFT JOIN users u ON tm.user_id = u.id
        ORDER BY c.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recent_clients = $stmt->fetchAll();
    
    // Project type breakdown
    $stmt = $db->query("
        SELECT project_type, COUNT(*) as count, SUM(earnings) as total_earnings
        FROM projects 
        GROUP BY project_type
    ");
    $project_type_breakdown = $stmt->fetchAll();
    
    // Ongoing vs completed projects
    $stmt = $db->query("
        SELECT 
            SUM(CASE WHEN status IN ('planning', 'in_progress') THEN 1 ELSE 0 END) as ongoing,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM projects
    ");
    $project_status = $stmt->fetch();
    
    // Total earnings by project type
    $stmt = $db->query("
        SELECT project_type, SUM(earnings) as total_earnings
        FROM projects 
        WHERE earnings > 0
        GROUP BY project_type
    ");
    $earnings_by_type = $stmt->fetchAll();
    
} catch (Exception $e) {
    $total_clients = $total_team = $total_projects = $active_projects = 0;
    $recent_activities = $recent_clients = [];
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Dashboard</h1>
        <p class="text-muted">Welcome back, <?php echo getUserName(); ?>!</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title text-white-50">Total Clients</h6>
                        <h2 class="mb-0"><?php echo $total_clients; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-people fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title text-white-50">Team Members</h6>
                        <h2 class="mb-0"><?php echo $total_team; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-person-badge fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title text-white-50">Total Projects</h6>
                        <h2 class="mb-0"><?php echo $total_projects; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-folder fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title text-white-50">Active Projects</h6>
                        <h2 class="mb-0"><?php echo $active_projects; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-activity fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Earnings Overview -->
<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title text-white-50">Total Earnings</h6>
                        <h2 class="mb-0"><?php echo formatCurrency($total_earnings); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-currency-dollar fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title text-white-50">Pending Payments</h6>
                        <h2 class="mb-0"><?php echo formatCurrency($pending_earnings); ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-clock fs-1 text-white-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Activities -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activities</h5>
                <a href="activities.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activities)): ?>
                    <p class="text-muted text-center py-3">No recent activities</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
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
    
    <!-- Recent Clients -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-people me-2"></i>Recent Clients</h5>
                <?php if (canAccess('clients')): ?>
                <a href="clients.php" class="btn btn-sm btn-outline-primary">View All</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($recent_clients)): ?>
                    <p class="text-muted text-center py-3">No clients yet</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_clients as $client): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($client['company_name']); ?></h6>
                                        <p class="mb-1 text-muted"><?php echo htmlspecialchars($client['contact_name']); ?></p>
                                        <?php if ($client['team_member_name']): ?>
                                            <small class="text-muted">Assigned to: <?php echo htmlspecialchars($client['first_name'] . ' ' . $client['team_member_name']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <?php echo getStatusBadge($client['status']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Earnings by Project Type</h5>
            </div>
            <div class="card-body">
                <canvas id="earningsChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Project Status Overview</h5>
            </div>
            <div class="card-body">
                <canvas id="projectStatusChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Project Type Breakdown -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Project Type Breakdown</h5>
            </div>
            <div class="card-body">
                <?php if (empty($project_type_breakdown)): ?>
                    <p class="text-muted text-center py-3">No project data available</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($project_type_breakdown as $type): ?>
                            <div class="col-md-3 mb-3">
                                <div class="text-center">
                                    <h4 class="text-primary"><?php echo $type['count']; ?></h4>
                                    <h6><?php echo ucwords(str_replace('_', ' ', $type['project_type'])); ?></h6>
                                    <small class="text-muted"><?php echo formatCurrency($type['total_earnings']); ?> earned</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Earnings by Project Type Chart
const earningsCtx = document.getElementById('earningsChart').getContext('2d');
const earningsData = <?php echo json_encode($earnings_by_type); ?>;
const earningsLabels = earningsData.map(item => item.project_type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()));
const earningsValues = earningsData.map(item => parseFloat(item.total_earnings));

new Chart(earningsCtx, {
    type: 'doughnut',
    data: {
        labels: earningsLabels,
        datasets: [{
            data: earningsValues,
            backgroundColor: [
                '#667eea',
                '#764ba2',
                '#f093fb',
                '#f5576c'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Project Status Chart
const statusCtx = document.getElementById('projectStatusChart').getContext('2d');
const ongoing = <?php echo $project_status['ongoing'] ?? 0; ?>;
const completed = <?php echo $project_status['completed'] ?? 0; ?>;

new Chart(statusCtx, {
    type: 'bar',
    data: {
        labels: ['Ongoing Projects', 'Completed Projects'],
        datasets: [{
            label: 'Number of Projects',
            data: [ongoing, completed],
            backgroundColor: [
                '#667eea',
                '#28a745'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
