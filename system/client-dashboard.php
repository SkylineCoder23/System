<?php
require_once 'config/config.php';
requireRole('client');

$current_page = 'client_dashboard';

// Get client information
$stmt = $db->prepare("
    SELECT c.*, u.first_name, u.last_name as team_member_name
    FROM clients c 
    LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id
    LEFT JOIN users u ON tm.user_id = u.id
    WHERE c.email = ?
");
$stmt->execute([$_SESSION['email']]);
$client = $stmt->fetch();

if (!$client) {
    flashMessage('Client information not found.', 'error');
    redirect('logout.php');
}

// Get client's projects
$stmt = $db->prepare("
    SELECT * FROM projects 
    WHERE client_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$client['id']]);
$projects = $stmt->fetchAll();

// Get client's invoices
$stmt = $db->prepare("
    SELECT * FROM invoices 
    WHERE client_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$client['id']]);
$invoices = $stmt->fetchAll();

// Get recent activities related to this client
$stmt = $db->prepare("
    SELECT a.*, u.first_name, u.last_name 
    FROM activities a 
    JOIN users u ON a.user_id = u.id 
    WHERE (a.table_name = 'clients' AND a.record_id = ?) 
    OR (a.table_name = 'projects' AND a.record_id IN (SELECT id FROM projects WHERE client_id = ?))
    ORDER BY a.created_at DESC 
    LIMIT 10
");
$stmt->execute([$client['id'], $client['id']]);
$recent_activities = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Welcome, <?php echo htmlspecialchars($client['contact_name']); ?>!</h1>
        <p class="text-muted">Here's an overview of your projects and account information</p>
    </div>
</div>

<!-- Client Information Card -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-building me-2"></i>Company Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Company Details</h6>
                        <p><strong>Company:</strong> <?php echo htmlspecialchars($client['company_name']); ?></p>
                        <p><strong>Contact:</strong> <?php echo htmlspecialchars($client['contact_name']); ?></p>
                        <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($client['email']); ?>"><?php echo htmlspecialchars($client['email']); ?></a></p>
                        <p><strong>Phone:</strong> <a href="tel:<?php echo htmlspecialchars($client['phone']); ?>"><?php echo htmlspecialchars($client['phone']); ?></a></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Address</h6>
                        <p><?php echo htmlspecialchars($client['address']); ?></p>
                        <p><?php echo htmlspecialchars($client['city'] . ', ' . $client['state'] . ' ' . $client['zip_code']); ?></p>
                        <p><?php echo htmlspecialchars($client['country']); ?></p>
                        
                        <?php if ($client['team_member_name']): ?>
                        <h6 class="mt-3">Your Account Manager</h6>
                        <p><strong><?php echo htmlspecialchars($client['first_name'] . ' ' . $client['team_member_name']); ?></strong></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Projects Overview -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-folder fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo count($projects); ?></h2>
                <h6 class="text-white-50">Total Projects</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-activity fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo count(array_filter($projects, function($p) { return $p['status'] === 'in_progress'; })); ?></h2>
                <h6 class="text-white-50">Active Projects</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-check-circle fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo count(array_filter($projects, function($p) { return $p['status'] === 'completed'; })); ?></h2>
                <h6 class="text-white-50">Completed</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-currency-dollar fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency(array_sum(array_column($projects, 'budget'))); ?></h2>
                <h6 class="text-white-50">Total Investment</h6>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Projects List -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-folder me-2"></i>Your Projects</h5>
            </div>
            <div class="card-body">
                <?php if (empty($projects)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-folder fs-1 text-muted"></i>
                        <h5 class="mt-3">No projects yet</h5>
                        <p class="text-muted">Your projects will appear here once they are created.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($projects as $project): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($project['project_name']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($project['description']); ?></p>
                                        <div class="d-flex gap-3">
                                            <small class="text-muted">
                                                <i class="bi bi-calendar me-1"></i>
                                                Start: <?php echo formatDate($project['start_date']); ?>
                                            </small>
                                            <?php if ($project['end_date']): ?>
                                            <small class="text-muted">
                                                <i class="bi bi-calendar-check me-1"></i>
                                                End: <?php echo formatDate($project['end_date']); ?>
                                            </small>
                                            <?php endif; ?>
                                            <?php if ($project['budget']): ?>
                                            <small class="text-muted">
                                                <i class="bi bi-currency-dollar me-1"></i>
                                                Budget: <?php echo formatCurrency($project['budget']); ?>
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <?php echo getStatusBadge($project['status']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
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
                        <?php foreach ($recent_activities as $activity): ?>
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

<!-- Invoices Section -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Your Invoices</h5>
            </div>
            <div class="card-body">
                <?php if (empty($invoices)): ?>
                    <p class="text-muted text-center py-3">No invoices found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Project</th>
                                    <th>Amount</th>
                                    <th>Issued Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong></td>
                                        <td>
                                            <?php if ($invoice['project_id']): ?>
                                                <?php 
                                                $stmt = $db->prepare("SELECT project_name FROM projects WHERE id = ?");
                                                $stmt->execute([$invoice['project_id']]);
                                                $project = $stmt->fetch();
                                                echo htmlspecialchars($project['project_name']);
                                                ?>
                                            <?php else: ?>
                                                <span class="text-muted">No project</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo formatCurrency($invoice['amount']); ?></strong></td>
                                        <td><?php echo formatDate($invoice['issued_date']); ?></td>
                                        <td><?php echo formatDate($invoice['due_date']); ?></td>
                                        <td><?php echo getStatusBadge($invoice['status']); ?></td>
                                        <td>
                                            <a href="invoice-pdf.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                                <i class="bi bi-file-pdf"></i> View PDF
                                            </a>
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
</div>

<?php include 'includes/footer.php'; ?>
