<?php
require_once 'config/config.php';
requireAdmin();

$current_page = 'targets';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $year = $_POST['year'];
        $month = $_POST['month'];
        $target_amount = $_POST['target_amount'];
        
        try {
            $stmt = $db->prepare("INSERT INTO monthly_targets (year, month, target_amount) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE target_amount = ?");
            $stmt->execute([$year, $month, $target_amount, $target_amount]);
            
            logActivity($db, 'CREATE', "Set monthly target for $year-$month: $" . number_format($target_amount), 'monthly_targets');
            flashMessage('Monthly target set successfully!', 'success');
            redirect('targets.php');
        } catch (Exception $e) {
            flashMessage('Error setting target: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'edit' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        $target_amount = $_POST['target_amount'];
        
        try {
            $stmt = $db->prepare("UPDATE monthly_targets SET target_amount = ? WHERE id = ?");
            $stmt->execute([$target_amount, $id]);
            
            logActivity($db, 'UPDATE', "Updated monthly target: $" . number_format($target_amount), 'monthly_targets', $id);
            flashMessage('Target updated successfully!', 'success');
            redirect('targets.php');
        } catch (Exception $e) {
            flashMessage('Error updating target: ' . $e->getMessage(), 'error');
        }
    }
}

// Get monthly targets
$stmt = $db->query("
    SELECT mt.*, 
           COALESCE(SUM(e.amount), 0) as achieved_amount
    FROM monthly_targets mt
    LEFT JOIN earnings e ON YEAR(e.payment_date) = mt.year 
                         AND MONTH(e.payment_date) = mt.month 
                         AND e.status = 'received'
    GROUP BY mt.id
    ORDER BY mt.year DESC, mt.month DESC
");
$targets = $stmt->fetchAll();

// Calculate performance metrics
$current_year = date('Y');
$current_month = date('n');

$stmt = $db->prepare("
    SELECT target_amount, COALESCE(SUM(e.amount), 0) as achieved_amount
    FROM monthly_targets mt
    LEFT JOIN earnings e ON YEAR(e.payment_date) = mt.year 
                         AND MONTH(e.payment_date) = mt.month 
                         AND e.status = 'received'
    WHERE mt.year = ? AND mt.month = ?
    GROUP BY mt.id
");
$stmt->execute([$current_year, $current_month]);
$current_target = $stmt->fetch();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Monthly Targets</h1>
                <p class="text-muted">Set and track monthly revenue targets</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTargetModal">
                <i class="bi bi-plus-circle me-2"></i>Set Target
            </button>
        </div>
    </div>
</div>

<!-- Current Month Performance -->
<?php if ($current_target): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Current Month Performance (<?php echo date('F Y'); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="text-center">
                            <h3 class="text-primary"><?php echo formatCurrency($current_target['achieved_amount']); ?></h3>
                            <p class="text-muted">Achieved</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h3 class="text-info"><?php echo formatCurrency($current_target['target_amount']); ?></h3>
                            <p class="text-muted">Target</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <?php 
                            $percentage = $current_target['target_amount'] > 0 ? ($current_target['achieved_amount'] / $current_target['target_amount']) * 100 : 0;
                            $color = $percentage >= 100 ? 'success' : ($percentage >= 75 ? 'warning' : 'danger');
                            ?>
                            <h3 class="text-<?php echo $color; ?>"><?php echo number_format($percentage, 1); ?>%</h3>
                            <p class="text-muted">Progress</p>
                        </div>
                    </div>
                </div>
                
                <div class="progress mt-3" style="height: 20px;">
                    <div class="progress-bar bg-<?php echo $color; ?>" role="progressbar" 
                         style="width: <?php echo min($percentage, 100); ?>%" 
                         aria-valuenow="<?php echo $percentage; ?>" 
                         aria-valuemin="0" aria-valuemax="100">
                        <?php echo number_format($percentage, 1); ?>%
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Targets Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($targets)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-target fs-1 text-muted"></i>
                        <h5 class="mt-3">No targets set</h5>
                        <p class="text-muted">Set your first monthly target to start tracking performance.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Month/Year</th>
                                    <th>Target Amount</th>
                                    <th>Achieved Amount</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($targets as $target): ?>
                                    <?php 
                                    $percentage = $target['target_amount'] > 0 ? ($target['achieved_amount'] / $target['target_amount']) * 100 : 0;
                                    $status = $percentage >= 100 ? 'success' : ($percentage >= 75 ? 'warning' : 'danger');
                                    $status_text = $percentage >= 100 ? 'Achieved' : ($percentage >= 75 ? 'On Track' : 'Behind');
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo date('F Y', mktime(0, 0, 0, $target['month'], 1, $target['year'])); ?></strong>
                                        </td>
                                        <td><?php echo formatCurrency($target['target_amount']); ?></td>
                                        <td><?php echo formatCurrency($target['achieved_amount']); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                                    <div class="progress-bar bg-<?php echo $status; ?>" 
                                                         style="width: <?php echo min($percentage, 100); ?>%"></div>
                                                </div>
                                                <small><?php echo number_format($percentage, 1); ?>%</small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $status; ?>"><?php echo $status_text; ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-outline-primary btn-sm" onclick="editTarget(<?php echo htmlspecialchars(json_encode($target)); ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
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

<!-- Add Target Modal -->
<div class="modal fade" id="addTargetModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Set Monthly Target</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Year *</label>
                            <select class="form-select" name="year" required>
                                <?php for ($i = date('Y') - 1; $i <= date('Y') + 2; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == date('Y') ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Month *</label>
                            <select class="form-select" name="month" required>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == date('n') ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Target Amount *</label>
                        <input type="number" class="form-control" name="target_amount" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Set Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Target Modal -->
<div class="modal fade" id="editTargetModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="editTargetForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Target</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_target_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Target Amount *</label>
                        <input type="number" class="form-control" name="target_amount" id="edit_target_amount" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editTarget(target) {
    document.getElementById('edit_target_id').value = target.id;
    document.getElementById('edit_target_amount').value = target.target_amount;
    
    new bootstrap.Modal(document.getElementById('editTargetModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
