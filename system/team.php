<?php
require_once 'config/config.php';
requireAdmin();

$current_page = 'team';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $first_name = sanitizeInput($_POST['first_name']);
        $last_name = sanitizeInput($_POST['last_name']);
        $phone = sanitizeInput($_POST['phone']);
        $position = sanitizeInput($_POST['position']);
        $department = sanitizeInput($_POST['department']);
        $hire_date = $_POST['hire_date'];
        $salary = $_POST['salary'];
        
        try {
            // Create user account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password, role, first_name, last_name, phone) VALUES (?, ?, ?, 'team_member', ?, ?, ?)");
            $stmt->execute([$username, $email, $hashed_password, $first_name, $last_name, $phone]);
            
            $user_id = $db->lastInsertId();
            
            // Create team member record
            $stmt = $db->prepare("INSERT INTO team_members (user_id, position, department, hire_date, salary) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $position, $department, $hire_date, $salary]);
            
            logActivity($db, 'CREATE', "Added new team member: $first_name $last_name", 'team_members', $user_id);
            flashMessage('Team member added successfully!', 'success');
            redirect('team.php');
        } catch (Exception $e) {
            flashMessage('Error adding team member: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'edit' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        $username = sanitizeInput($_POST['username']);
        $email = sanitizeInput($_POST['email']);
        $first_name = sanitizeInput($_POST['first_name']);
        $last_name = sanitizeInput($_POST['last_name']);
        $phone = sanitizeInput($_POST['phone']);
        $position = sanitizeInput($_POST['position']);
        $department = sanitizeInput($_POST['department']);
        $hire_date = $_POST['hire_date'];
        $salary = $_POST['salary'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        try {
            // Update user account
            $stmt = $db->prepare("UPDATE users SET username=?, email=?, first_name=?, last_name=?, phone=?, is_active=? WHERE id=?");
            $stmt->execute([$username, $email, $first_name, $last_name, $phone, $is_active, $id]);
            
            // Update team member record
            $stmt = $db->prepare("UPDATE team_members SET position=?, department=?, hire_date=?, salary=? WHERE user_id=?");
            $stmt->execute([$position, $department, $hire_date, $salary, $id]);
            
            logActivity($db, 'UPDATE', "Updated team member: $first_name $last_name", 'team_members', $id);
            flashMessage('Team member updated successfully!', 'success');
            redirect('team.php');
        } catch (Exception $e) {
            flashMessage('Error updating team member: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'delete' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        
        try {
            // Get team member name for logging
            $stmt = $db->prepare("SELECT u.first_name, u.last_name FROM users u WHERE u.id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
            // Delete team member (this will cascade to users due to foreign key)
            $stmt = $db->prepare("DELETE FROM team_members WHERE user_id = ?");
            $stmt->execute([$id]);
            
            logActivity($db, 'DELETE', "Deleted team member: " . $user['first_name'] . ' ' . $user['last_name'], 'team_members', $id);
            flashMessage('Team member deleted successfully!', 'success');
            redirect('team.php');
        } catch (Exception $e) {
            flashMessage('Error deleting team member: ' . $e->getMessage(), 'error');
        }
    }
}

// Get team members
$search = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR tm.position LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($department_filter)) {
    $where_conditions[] = "tm.department = ?";
    $params[] = $department_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("
    SELECT tm.*, u.username, u.email, u.first_name, u.last_name, u.phone, u.is_active, u.created_at
    FROM team_members tm 
    JOIN users u ON tm.user_id = u.id
    $where_clause
    ORDER BY u.first_name, u.last_name
");
$stmt->execute($params);
$team_members = $stmt->fetchAll();

// Get unique departments
$stmt = $db->query("SELECT DISTINCT department FROM team_members WHERE department IS NOT NULL ORDER BY department");
$departments = $stmt->fetchAll(PDO::FETCH_COLUMN);

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Team Members</h1>
                <p class="text-muted">Manage your team members and their roles</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamMemberModal">
                <i class="bi bi-person-plus me-2"></i>Add Team Member
            </button>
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
                        <input type="text" class="form-control" name="search" placeholder="Search team members..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $department_filter === $dept ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2">
                        <a href="team.php" class="btn btn-outline-secondary w-100">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Team Members Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($team_members)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-person-badge fs-1 text-muted"></i>
                        <h5 class="mt-3">No team members found</h5>
                        <p class="text-muted">Get started by adding your first team member.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Department</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Hire Date</th>
                                    <th>Salary</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($team_members as $member): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></strong>
                                            <br><small class="text-muted">@<?php echo htmlspecialchars($member['username']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($member['position']); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($member['department']); ?></span>
                                        </td>
                                        <td>
                                            <a href="mailto:<?php echo htmlspecialchars($member['email']); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($member['email']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <a href="tel:<?php echo htmlspecialchars($member['phone']); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($member['phone']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo formatDate($member['hire_date']); ?></td>
                                        <td><?php echo formatCurrency($member['salary']); ?></td>
                                        <td>
                                            <?php if ($member['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="editTeamMember(<?php echo htmlspecialchars(json_encode($member)); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-outline-danger btn-delete" onclick="deleteTeamMember(<?php echo $member['user_id']; ?>)">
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

<!-- Add Team Member Modal -->
<div class="modal fade" id="addTeamMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Team Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Position *</label>
                            <input type="text" class="form-control" name="position" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department *</label>
                            <input type="text" class="form-control" name="department" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hire Date *</label>
                            <input type="date" class="form-control" name="hire_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Salary</label>
                            <input type="number" class="form-control" name="salary" step="0.01" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Team Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Team Member Modal -->
<div class="modal fade" id="editTeamMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editTeamMemberForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Team Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_team_member_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" id="edit_username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" id="edit_phone">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active" value="1">
                                <label class="form-check-label" for="edit_is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Position *</label>
                            <input type="text" class="form-control" name="position" id="edit_position" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department *</label>
                            <input type="text" class="form-control" name="department" id="edit_department" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hire Date *</label>
                            <input type="date" class="form-control" name="hire_date" id="edit_hire_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Salary</label>
                            <input type="number" class="form-control" name="salary" id="edit_salary" step="0.01" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Team Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Team Member Modal -->
<div class="modal fade" id="deleteTeamMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="deleteTeamMemberForm">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Team Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_team_member_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <p>Are you sure you want to delete this team member? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Team Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editTeamMember(member) {
    document.getElementById('edit_team_member_id').value = member.user_id;
    document.getElementById('edit_first_name').value = member.first_name;
    document.getElementById('edit_last_name').value = member.last_name;
    document.getElementById('edit_username').value = member.username;
    document.getElementById('edit_email').value = member.email;
    document.getElementById('edit_phone').value = member.phone;
    document.getElementById('edit_position').value = member.position;
    document.getElementById('edit_department').value = member.department;
    document.getElementById('edit_hire_date').value = member.hire_date;
    document.getElementById('edit_salary').value = member.salary;
    document.getElementById('edit_is_active').checked = member.is_active == 1;
    
    new bootstrap.Modal(document.getElementById('editTeamMemberModal')).show();
}

function deleteTeamMember(memberId) {
    document.getElementById('delete_team_member_id').value = memberId;
    new bootstrap.Modal(document.getElementById('deleteTeamMemberModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
