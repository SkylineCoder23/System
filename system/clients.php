<?php
require_once 'config/config.php';
requireTeamMember();

$current_page = 'clients';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $company_name = sanitizeInput($_POST['company_name']);
        $contact_name = sanitizeInput($_POST['contact_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $state = sanitizeInput($_POST['state']);
        $zip_code = sanitizeInput($_POST['zip_code']);
        $country = sanitizeInput($_POST['country']);
        $assigned_team_member_id = $_POST['assigned_team_member_id'] ?: null;
        $status = sanitizeInput($_POST['status']);
        
        try {
            $stmt = $db->prepare("INSERT INTO clients (company_name, contact_name, email, phone, address, city, state, zip_code, country, assigned_team_member_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$company_name, $contact_name, $email, $phone, $address, $city, $state, $zip_code, $country, $assigned_team_member_id, $status]);
            
            $client_id = $db->lastInsertId();
            logActivity($db, 'CREATE', "Added new client: $company_name", 'clients', $client_id);
            flashMessage('Client added successfully!', 'success');
            redirect('clients.php');
        } catch (Exception $e) {
            flashMessage('Error adding client: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'edit' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        $company_name = sanitizeInput($_POST['company_name']);
        $contact_name = sanitizeInput($_POST['contact_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $state = sanitizeInput($_POST['state']);
        $zip_code = sanitizeInput($_POST['zip_code']);
        $country = sanitizeInput($_POST['country']);
        $assigned_team_member_id = $_POST['assigned_team_member_id'] ?: null;
        $status = sanitizeInput($_POST['status']);
        
        try {
            $stmt = $db->prepare("UPDATE clients SET company_name=?, contact_name=?, email=?, phone=?, address=?, city=?, state=?, zip_code=?, country=?, assigned_team_member_id=?, status=? WHERE id=?");
            $stmt->execute([$company_name, $contact_name, $email, $phone, $address, $city, $state, $zip_code, $country, $assigned_team_member_id, $status, $id]);
            
            logActivity($db, 'UPDATE', "Updated client: $company_name", 'clients', $id);
            flashMessage('Client updated successfully!', 'success');
            redirect('clients.php');
        } catch (Exception $e) {
            flashMessage('Error updating client: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'delete' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        
        try {
            // Get client name for logging
            $stmt = $db->prepare("SELECT company_name FROM clients WHERE id = ?");
            $stmt->execute([$id]);
            $client = $stmt->fetch();
            
            $stmt = $db->prepare("DELETE FROM clients WHERE id = ?");
            $stmt->execute([$id]);
            
            logActivity($db, 'DELETE', "Deleted client: " . $client['company_name'], 'clients', $id);
            flashMessage('Client deleted successfully!', 'success');
            redirect('clients.php');
        } catch (Exception $e) {
            flashMessage('Error deleting client: ' . $e->getMessage(), 'error');
        }
    }
}

// Get clients with team member info
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(company_name LIKE ? OR contact_name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

// If user is team member (not admin), only show their assigned clients
if (getUserRole() === 'team_member') {
    $stmt = $db->prepare("SELECT tm.id FROM team_members tm WHERE tm.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $team_member = $stmt->fetch();
    
    if ($team_member) {
        $where_conditions[] = "assigned_team_member_id = ?";
        $params[] = $team_member['id'];
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("
    SELECT c.*, u.first_name, u.last_name as team_member_name
    FROM clients c 
    LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id
    LEFT JOIN users u ON tm.user_id = u.id
    $where_clause
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$clients = $stmt->fetchAll();

// Get team members for assignment
$stmt = $db->query("
    SELECT tm.id, u.first_name, u.last_name 
    FROM team_members tm 
    JOIN users u ON tm.user_id = u.id 
    ORDER BY u.first_name, u.last_name
");
$team_members = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Clients</h1>
                <p class="text-muted">Manage your client relationships</p>
            </div>
            <?php if (getUserRole() === 'admin'): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClientModal">
                <i class="bi bi-plus-circle me-2"></i>Add Client
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" placeholder="Search clients..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="prospect" <?php echo $status_filter === 'prospect' ? 'selected' : ''; ?>>Prospect</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2">
                        <a href="clients.php" class="btn btn-outline-secondary w-100">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Clients Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($clients)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people fs-1 text-muted"></i>
                        <h5 class="mt-3">No clients found</h5>
                        <p class="text-muted">Get started by adding your first client.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th>Contact</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Assigned To</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clients as $client): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($client['company_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($client['city'] . ', ' . $client['state']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($client['contact_name']); ?></td>
                                        <td>
                                            <a href="mailto:<?php echo htmlspecialchars($client['email']); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($client['email']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <a href="tel:<?php echo htmlspecialchars($client['phone']); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($client['phone']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($client['team_member_name']): ?>
                                                <?php echo htmlspecialchars($client['first_name'] . ' ' . $client['team_member_name']); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Unassigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo getStatusBadge($client['status']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="editClient(<?php echo htmlspecialchars(json_encode($client)); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if (getUserRole() === 'admin'): ?>
                                                <button class="btn btn-outline-danger btn-delete" onclick="deleteClient(<?php echo $client['id']; ?>)">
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

<!-- Add Client Modal -->
<?php if (getUserRole() === 'admin'): ?>
<div class="modal fade" id="addClientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Name *</label>
                            <input type="text" class="form-control" name="company_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Name *</label>
                            <input type="text" class="form-control" name="contact_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">State</label>
                            <input type="text" class="form-control" name="state">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" class="form-control" name="zip_code">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" class="form-control" name="country" value="USA">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="prospect">Prospect</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Assign to Team Member</label>
                        <select class="form-select" name="assigned_team_member_id">
                            <option value="">Select Team Member</option>
                            <?php foreach ($team_members as $member): ?>
                                <option value="<?php echo $member['id']; ?>">
                                    <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Client</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Client Modal -->
<div class="modal fade" id="editClientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editClientForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_client_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Name *</label>
                            <input type="text" class="form-control" name="company_name" id="edit_company_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Contact Name *</label>
                            <input type="text" class="form-control" name="contact_name" id="edit_contact_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" id="edit_phone">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" id="edit_address" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" id="edit_city">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">State</label>
                            <input type="text" class="form-control" name="state" id="edit_state">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" class="form-control" name="zip_code" id="edit_zip_code">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" class="form-control" name="country" id="edit_country">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="prospect">Prospect</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Assign to Team Member</label>
                        <select class="form-select" name="assigned_team_member_id" id="edit_assigned_team_member_id">
                            <option value="">Select Team Member</option>
                            <?php foreach ($team_members as $member): ?>
                                <option value="<?php echo $member['id']; ?>">
                                    <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Client</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Client Modal -->
<div class="modal fade" id="deleteClientModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="deleteClientForm">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_client_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <p>Are you sure you want to delete this client? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Client</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function editClient(client) {
    document.getElementById('edit_client_id').value = client.id;
    document.getElementById('edit_company_name').value = client.company_name;
    document.getElementById('edit_contact_name').value = client.contact_name;
    document.getElementById('edit_email').value = client.email;
    document.getElementById('edit_phone').value = client.phone;
    document.getElementById('edit_address').value = client.address;
    document.getElementById('edit_city').value = client.city;
    document.getElementById('edit_state').value = client.state;
    document.getElementById('edit_zip_code').value = client.zip_code;
    document.getElementById('edit_country').value = client.country;
    document.getElementById('edit_status').value = client.status;
    document.getElementById('edit_assigned_team_member_id').value = client.assigned_team_member_id;
    
    new bootstrap.Modal(document.getElementById('editClientModal')).show();
}

function deleteClient(clientId) {
    document.getElementById('delete_client_id').value = clientId;
    new bootstrap.Modal(document.getElementById('deleteClientModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
