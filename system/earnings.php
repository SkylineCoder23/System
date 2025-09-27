<?php
require_once 'config/config.php';
requireAdmin();

$current_page = 'earnings';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $project_id = $_POST['project_id'] ?: null;
        $client_id = $_POST['client_id'];
        $amount = $_POST['amount'];
        $currency = sanitizeInput($_POST['currency']);
        $payment_type = sanitizeInput($_POST['payment_type']);
        $payment_method = sanitizeInput($_POST['payment_method']);
        $payment_date = $_POST['payment_date'];
        $description = sanitizeInput($_POST['description']);
        $invoice_number = sanitizeInput($_POST['invoice_number']);
        $status = sanitizeInput($_POST['status']);
        
        try {
            $stmt = $db->prepare("INSERT INTO earnings (project_id, client_id, amount, currency, payment_type, payment_method, payment_date, description, invoice_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$project_id, $client_id, $amount, $currency, $payment_type, $payment_method, $payment_date, $description, $invoice_number, $status]);
            
            $earning_id = $db->lastInsertId();
            logActivity($db, 'CREATE', "Added new earning: $currency $amount", 'earnings', $earning_id);
            flashMessage('Earning added successfully!', 'success');
            redirect('earnings.php');
        } catch (Exception $e) {
            flashMessage('Error adding earning: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'edit' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        $project_id = $_POST['project_id'] ?: null;
        $client_id = $_POST['client_id'];
        $amount = $_POST['amount'];
        $currency = sanitizeInput($_POST['currency']);
        $payment_type = sanitizeInput($_POST['payment_type']);
        $payment_method = sanitizeInput($_POST['payment_method']);
        $payment_date = $_POST['payment_date'];
        $description = sanitizeInput($_POST['description']);
        $invoice_number = sanitizeInput($_POST['invoice_number']);
        $status = sanitizeInput($_POST['status']);
        
        try {
            $stmt = $db->prepare("UPDATE earnings SET project_id=?, client_id=?, amount=?, currency=?, payment_type=?, payment_method=?, payment_date=?, description=?, invoice_number=?, status=? WHERE id=?");
            $stmt->execute([$project_id, $client_id, $amount, $currency, $payment_type, $payment_method, $payment_date, $description, $invoice_number, $status, $id]);
            
            logActivity($db, 'UPDATE', "Updated earning: $currency $amount", 'earnings', $id);
            flashMessage('Earning updated successfully!', 'success');
            redirect('earnings.php');
        } catch (Exception $e) {
            flashMessage('Error updating earning: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'delete' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        
        try {
            // Get earning details for logging
            $stmt = $db->prepare("SELECT amount, currency FROM earnings WHERE id = ?");
            $stmt->execute([$id]);
            $earning = $stmt->fetch();
            
            $stmt = $db->prepare("DELETE FROM earnings WHERE id = ?");
            $stmt->execute([$id]);
            
            logActivity($db, 'DELETE', "Deleted earning: " . $earning['currency'] . " " . $earning['amount'], 'earnings', $id);
            flashMessage('Earning deleted successfully!', 'success');
            redirect('earnings.php');
        } catch (Exception $e) {
            flashMessage('Error deleting earning: ' . $e->getMessage(), 'error');
        }
    }
}

// Get earnings with filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$payment_type_filter = $_GET['payment_type'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(e.description LIKE ? OR e.invoice_number LIKE ? OR c.company_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status_filter)) {
    $where_conditions[] = "e.status = ?";
    $params[] = $status_filter;
}

if (!empty($payment_type_filter)) {
    $where_conditions[] = "e.payment_type = ?";
    $params[] = $payment_type_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "e.payment_date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "e.payment_date <= ?";
    $params[] = $date_to;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("
    SELECT e.*, c.company_name, p.project_name
    FROM earnings e 
    LEFT JOIN clients c ON e.client_id = c.id
    LEFT JOIN projects p ON e.project_id = p.id
    $where_clause
    ORDER BY e.payment_date DESC, e.created_at DESC
");
$stmt->execute($params);
$earnings = $stmt->fetchAll();

// Get clients for dropdown
$stmt = $db->query("SELECT id, company_name FROM clients ORDER BY company_name");
$clients = $stmt->fetchAll();

// Get projects for dropdown
$stmt = $db->query("SELECT id, project_name FROM projects ORDER BY project_name");
$projects = $stmt->fetchAll();

// Calculate totals
$total_received = 0;
$total_pending = 0;
$total_overdue = 0;

foreach ($earnings as $earning) {
    switch ($earning['status']) {
        case 'received':
            $total_received += $earning['amount'];
            break;
        case 'pending':
            $total_pending += $earning['amount'];
            break;
        case 'overdue':
            $total_overdue += $earning['amount'];
            break;
    }
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Earnings Management</h1>
                <p class="text-muted">Track revenue, payments, and financial performance</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEarningModal">
                <i class="bi bi-plus-circle me-2"></i>Add Earning
            </button>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-check-circle fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($total_received); ?></h2>
                <h6 class="text-white-50">Received</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-clock fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($total_pending); ?></h2>
                <h6 class="text-white-50">Pending</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-exclamation-triangle fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($total_overdue); ?></h2>
                <h6 class="text-white-50">Overdue</h6>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <i class="bi bi-currency-dollar fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo formatCurrency($total_received + $total_pending + $total_overdue); ?></h2>
                <h6 class="text-white-50">Total</h6>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="search" placeholder="Search earnings..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="received" <?php echo $status_filter === 'received' ? 'selected' : ''; ?>>Received</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="overdue" <?php echo $status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="payment_type">
                            <option value="">All Types</option>
                            <option value="payment" <?php echo $payment_type_filter === 'payment' ? 'selected' : ''; ?>>Payment</option>
                            <option value="invoice" <?php echo $payment_type_filter === 'invoice' ? 'selected' : ''; ?>>Invoice</option>
                            <option value="refund" <?php echo $payment_type_filter === 'refund' ? 'selected' : ''; ?>>Refund</option>
                            <option value="adjustment" <?php echo $payment_type_filter === 'adjustment' ? 'selected' : ''; ?>>Adjustment</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From Date">
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To Date">
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Earnings Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($earnings)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-currency-dollar fs-1 text-muted"></i>
                        <h5 class="mt-3">No earnings found</h5>
                        <p class="text-muted">Get started by adding your first earning record.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Client</th>
                                    <th>Project</th>
                                    <th>Amount</th>
                                    <th>Type</th>
                                    <th>Method</th>
                                    <th>Invoice</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($earnings as $earning): ?>
                                    <tr>
                                        <td><?php echo formatDate($earning['payment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($earning['company_name']); ?></td>
                                        <td>
                                            <?php if ($earning['project_name']): ?>
                                                <?php echo htmlspecialchars($earning['project_name']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">No project</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo formatCurrency($earning['amount']); ?></strong>
                                            <br><small class="text-muted"><?php echo $earning['currency']; ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo ucfirst($earning['payment_type']); ?></span>
                                        </td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $earning['payment_method'])); ?></td>
                                        <td>
                                            <?php if ($earning['invoice_number']): ?>
                                                <code><?php echo htmlspecialchars($earning['invoice_number']); ?></code>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo getStatusBadge($earning['status']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="editEarning(<?php echo htmlspecialchars(json_encode($earning)); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-outline-danger btn-delete" onclick="deleteEarning(<?php echo $earning['id']; ?>)">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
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

<!-- Add Earning Modal -->
<div class="modal fade" id="addEarningModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Earning</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Client *</label>
                            <select class="form-select" name="client_id" required>
                                <option value="">Select Client</option>
                                <?php foreach ($clients as $client): ?>
                                    <option value="<?php echo $client['id']; ?>">
                                        <?php echo htmlspecialchars($client['company_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Project</label>
                            <select class="form-select" name="project_id">
                                <option value="">Select Project (Optional)</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?php echo $project['id']; ?>">
                                        <?php echo htmlspecialchars($project['project_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Amount *</label>
                            <input type="number" class="form-control" name="amount" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Currency</label>
                            <select class="form-select" name="currency">
                                <option value="KSH">KSH</option>
                                <option value="USD">USD</option>
                                <option value="EUR">EUR</option>
                                <option value="GBP">GBP</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Type *</label>
                            <select class="form-select" name="payment_type" required>
                                <option value="payment">Payment</option>
                                <option value="invoice">Invoice</option>
                                <option value="refund">Refund</option>
                                <option value="adjustment">Adjustment</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Method</label>
                            <select class="form-select" name="payment_method">
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="credit_card">Credit Card</option>
                                <option value="check">Check</option>
                                <option value="cash">Cash</option>
                                <option value="paypal">PayPal</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Date *</label>
                            <input type="date" class="form-control" name="payment_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="received">Received</option>
                                <option value="pending">Pending</option>
                                <option value="overdue">Overdue</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Invoice Number</label>
                        <input type="text" class="form-control" name="invoice_number">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Earning</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Earning Modal -->
<div class="modal fade" id="editEarningModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editEarningForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Earning</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_earning_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Client *</label>
                            <select class="form-select" name="client_id" id="edit_client_id" required>
                                <option value="">Select Client</option>
                                <?php foreach ($clients as $client): ?>
                                    <option value="<?php echo $client['id']; ?>">
                                        <?php echo htmlspecialchars($client['company_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Project</label>
                            <select class="form-select" name="project_id" id="edit_project_id">
                                <option value="">Select Project (Optional)</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?php echo $project['id']; ?>">
                                        <?php echo htmlspecialchars($project['project_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Amount *</label>
                            <input type="number" class="form-control" name="amount" id="edit_amount" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Currency</label>
                            <select class="form-select" name="currency" id="edit_currency">
                                <option value="KSH">KSH</option>
                                <option value="USD">USD</option>
                                <option value="EUR">EUR</option>
                                <option value="GBP">GBP</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Type *</label>
                            <select class="form-select" name="payment_type" id="edit_payment_type" required>
                                <option value="payment">Payment</option>
                                <option value="invoice">Invoice</option>
                                <option value="refund">Refund</option>
                                <option value="adjustment">Adjustment</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Method</label>
                            <select class="form-select" name="payment_method" id="edit_payment_method">
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="credit_card">Credit Card</option>
                                <option value="check">Check</option>
                                <option value="cash">Cash</option>
                                <option value="paypal">PayPal</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Date *</label>
                            <input type="date" class="form-control" name="payment_date" id="edit_payment_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="received">Received</option>
                                <option value="pending">Pending</option>
                                <option value="overdue">Overdue</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Invoice Number</label>
                        <input type="text" class="form-control" name="invoice_number" id="edit_invoice_number">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Earning</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Earning Modal -->
<div class="modal fade" id="deleteEarningModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="deleteEarningForm">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Earning</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_earning_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <p>Are you sure you want to delete this earning record? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Earning</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editEarning(earning) {
    document.getElementById('edit_earning_id').value = earning.id;
    document.getElementById('edit_client_id').value = earning.client_id;
    document.getElementById('edit_project_id').value = earning.project_id || '';
    document.getElementById('edit_amount').value = earning.amount;
    document.getElementById('edit_currency').value = earning.currency;
    document.getElementById('edit_payment_type').value = earning.payment_type;
    document.getElementById('edit_payment_method').value = earning.payment_method;
    document.getElementById('edit_payment_date').value = earning.payment_date;
    document.getElementById('edit_status').value = earning.status;
    document.getElementById('edit_description').value = earning.description || '';
    document.getElementById('edit_invoice_number').value = earning.invoice_number || '';
    
    new bootstrap.Modal(document.getElementById('editEarningModal')).show();
}

function deleteEarning(earningId) {
    document.getElementById('delete_earning_id').value = earningId;
    new bootstrap.Modal(document.getElementById('deleteEarningModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
