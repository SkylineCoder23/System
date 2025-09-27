<?php
require_once 'config/config.php';
requireTeamMember();

$current_page = 'invoices';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $client_id = $_POST['client_id'];
        $project_id = $_POST['project_id'] ?: null;
        $amount = $_POST['amount'];
        $due_date = $_POST['due_date'];
        $description = sanitizeInput($_POST['description']);
        
        // Generate invoice number
        $stmt = $db->query("SELECT COUNT(*) as count FROM invoices WHERE YEAR(created_at) = YEAR(NOW())");
        $count = $stmt->fetch()['count'] + 1;
        $invoice_number = 'INV-' . date('Y') . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
        
        try {
            $stmt = $db->prepare("INSERT INTO invoices (client_id, project_id, invoice_number, amount, due_date, issued_date, description) VALUES (?, ?, ?, ?, ?, CURDATE(), ?)");
            $stmt->execute([$client_id, $project_id, $invoice_number, $amount, $due_date, $description]);
            
            $invoice_id = $db->lastInsertId();
            
            // Create notification for client
            $stmt = $db->prepare("SELECT company_name FROM clients WHERE id = ?");
            $stmt->execute([$client_id]);
            $client = $stmt->fetch();
            
            $message = "New invoice $invoice_number has been created for " . $client['company_name'] . " (Amount: $" . number_format($amount, 2) . ")";
            
            // Get client user ID
            $stmt = $db->prepare("SELECT u.id FROM users u WHERE u.email = (SELECT email FROM clients WHERE id = ?)");
            $stmt->execute([$client_id]);
            $client_user = $stmt->fetch();
            
            if ($client_user) {
                $stmt = $db->prepare("INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, 'invoice_created', ?)");
                $stmt->execute([$client_user['id'], $message, $invoice_id]);
            }
            
            logActivity($db, 'CREATE', "Created invoice: $invoice_number", 'invoices', $invoice_id);
            flashMessage('Invoice created successfully!', 'success');
            redirect('invoices.php');
        } catch (Exception $e) {
            flashMessage('Error creating invoice: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'edit' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        $amount = $_POST['amount'];
        $due_date = $_POST['due_date'];
        $status = sanitizeInput($_POST['status']);
        $description = sanitizeInput($_POST['description']);
        
        try {
            $stmt = $db->prepare("UPDATE invoices SET amount=?, due_date=?, status=?, description=? WHERE id=?");
            $stmt->execute([$amount, $due_date, $status, $description, $id]);
            
            logActivity($db, 'UPDATE', "Updated invoice: ID $id", 'invoices', $id);
            flashMessage('Invoice updated successfully!', 'success');
            redirect('invoices.php');
        } catch (Exception $e) {
            flashMessage('Error updating invoice: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'delete' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        
        try {
            // Get invoice details for logging
            $stmt = $db->prepare("SELECT invoice_number FROM invoices WHERE id = ?");
            $stmt->execute([$id]);
            $invoice = $stmt->fetch();
            
            $stmt = $db->prepare("DELETE FROM invoices WHERE id = ?");
            $stmt->execute([$id]);
            
            logActivity($db, 'DELETE', "Deleted invoice: " . $invoice['invoice_number'], 'invoices', $id);
            flashMessage('Invoice deleted successfully!', 'success');
            redirect('invoices.php');
        } catch (Exception $e) {
            flashMessage('Error deleting invoice: ' . $e->getMessage(), 'error');
        }
    }
}

// Get invoices with filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(i.invoice_number LIKE ? OR i.description LIKE ? OR c.company_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status_filter)) {
    $where_conditions[] = "i.status = ?";
    $params[] = $status_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "i.issued_date >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "i.issued_date <= ?";
    $params[] = $date_to;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("
    SELECT i.*, c.company_name, c.contact_name, p.project_name
    FROM invoices i 
    LEFT JOIN clients c ON i.client_id = c.id
    LEFT JOIN projects p ON i.project_id = p.id
    $where_clause
    ORDER BY i.created_at DESC
");
$stmt->execute($params);
$invoices = $stmt->fetchAll();

// Get clients for dropdown
$stmt = $db->query("SELECT id, company_name FROM clients ORDER BY company_name");
$clients = $stmt->fetchAll();

// Get projects for dropdown
$stmt = $db->query("SELECT id, project_name FROM projects ORDER BY project_name");
$projects = $stmt->fetchAll();

// Calculate totals
$total_paid = 0;
$total_pending = 0;
$total_overdue = 0;

foreach ($invoices as $invoice) {
    switch ($invoice['status']) {
        case 'paid':
            $total_paid += $invoice['amount'];
            break;
        case 'pending':
            $total_pending += $invoice['amount'];
            break;
        case 'overdue':
            $total_overdue += $invoice['amount'];
            break;
    }
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Invoices</h1>
                <p class="text-muted">Manage client invoices and payments</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addInvoiceModal">
                <i class="bi bi-plus-circle me-2"></i>Create Invoice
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
                <h2 class="mb-1"><?php echo formatCurrency($total_paid); ?></h2>
                <h6 class="text-white-50">Paid</h6>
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
                <i class="bi bi-receipt fs-1 text-white-50 mb-3"></i>
                <h2 class="mb-1"><?php echo count($invoices); ?></h2>
                <h6 class="text-white-50">Total Invoices</h6>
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
                        <input type="text" class="form-control" name="search" placeholder="Search invoices..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="overdue" <?php echo $status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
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
                    <div class="col-md-2">
                        <a href="invoices.php" class="btn btn-outline-secondary w-100">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Invoices Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($invoices)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-receipt fs-1 text-muted"></i>
                        <h5 class="mt-3">No invoices found</h5>
                        <p class="text-muted">Get started by creating your first invoice.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Client</th>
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
                                        <td>
                                            <strong><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong>
                                            <?php if ($invoice['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($invoice['description']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($invoice['company_name']); ?></td>
                                        <td>
                                            <?php if ($invoice['project_name']): ?>
                                                <?php echo htmlspecialchars($invoice['project_name']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">No project</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo formatCurrency($invoice['amount']); ?></strong></td>
                                        <td><?php echo formatDate($invoice['issued_date']); ?></td>
                                        <td><?php echo formatDate($invoice['due_date']); ?></td>
                                        <td><?php echo getStatusBadge($invoice['status']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="invoice-pdf.php?id=<?php echo $invoice['id']; ?>" class="btn btn-outline-primary" target="_blank">
                                                    <i class="bi bi-file-pdf"></i>
                                                </a>
                                                <button class="btn btn-outline-secondary" onclick="editInvoice(<?php echo htmlspecialchars(json_encode($invoice)); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if (getUserRole() === 'admin'): ?>
                                                <button class="btn btn-outline-danger btn-delete" onclick="deleteInvoice(<?php echo $invoice['id']; ?>)">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                                <?php endif; ?>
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

<!-- Add Invoice Modal -->
<div class="modal fade" id="addInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Invoice</h5>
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
                            <label class="form-label">Due Date *</label>
                            <input type="date" class="form-control" name="due_date" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Invoice description or notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Invoice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Invoice Modal -->
<div class="modal fade" id="editInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editInvoiceForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_invoice_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Amount *</label>
                            <input type="number" class="form-control" name="amount" id="edit_amount" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Due Date *</label>
                            <input type="date" class="form-control" name="due_date" id="edit_due_date" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="overdue">Overdue</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Invoice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Invoice Modal -->
<div class="modal fade" id="deleteInvoiceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="deleteInvoiceForm">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_invoice_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <p>Are you sure you want to delete this invoice? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Invoice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editInvoice(invoice) {
    document.getElementById('edit_invoice_id').value = invoice.id;
    document.getElementById('edit_amount').value = invoice.amount;
    document.getElementById('edit_due_date').value = invoice.due_date;
    document.getElementById('edit_status').value = invoice.status;
    document.getElementById('edit_description').value = invoice.description || '';
    
    new bootstrap.Modal(document.getElementById('editInvoiceModal')).show();
}

function deleteInvoice(invoiceId) {
    document.getElementById('delete_invoice_id').value = invoiceId;
    new bootstrap.Modal(document.getElementById('deleteInvoiceModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
