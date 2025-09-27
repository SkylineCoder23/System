<?php
require_once 'config/config.php';
requireTeamMember();

$current_page = 'projects';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $client_id = $_POST['client_id'];
        $project_name = sanitizeInput($_POST['project_name']);
        $description = sanitizeInput($_POST['description']);
        $project_type = sanitizeInput($_POST['project_type']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $budget = $_POST['budget'];
        $earnings = $_POST['earnings'];
        $status = sanitizeInput($_POST['status']);
        
        try {
            $stmt = $db->prepare("INSERT INTO projects (client_id, project_name, description, project_type, start_date, end_date, budget, earnings, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$client_id, $project_name, $description, $project_type, $start_date, $end_date, $budget, $earnings, $status]);
            
            $project_id = $db->lastInsertId();
            
            // Create notification for assigned team member
            $stmt = $db->prepare("SELECT c.company_name, tm.user_id FROM clients c LEFT JOIN team_members tm ON c.assigned_team_member_id = tm.id WHERE c.id = ?");
            $stmt->execute([$client_id]);
            $client = $stmt->fetch();
            
            if ($client['user_id']) {
                $project_type_display = ucwords(str_replace('_', ' ', $project_type));
                $message = "New $project_type_display project assigned: $project_name for " . $client['company_name'] . " (Duration: " . date('M d', strtotime($start_date)) . " - " . date('M d, Y', strtotime($end_date)) . ")";
                
                $stmt = $db->prepare("INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, 'project_assigned', ?)");
                $stmt->execute([$client['user_id'], $message, $project_id]);
            }
            
            logActivity($db, 'CREATE', "Added new project: $project_name", 'projects', $project_id);
            flashMessage('Project added successfully!', 'success');
            redirect('projects.php');
        } catch (Exception $e) {
            flashMessage('Error adding project: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'edit' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        $client_id = $_POST['client_id'];
        $project_name = sanitizeInput($_POST['project_name']);
        $description = sanitizeInput($_POST['description']);
        $project_type = sanitizeInput($_POST['project_type']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $budget = $_POST['budget'];
        $earnings = $_POST['earnings'];
        $status = sanitizeInput($_POST['status']);
        
        try {
            $stmt = $db->prepare("UPDATE projects SET client_id=?, project_name=?, description=?, project_type=?, start_date=?, end_date=?, budget=?, earnings=?, status=? WHERE id=?");
            $stmt->execute([$client_id, $project_name, $description, $project_type, $start_date, $end_date, $budget, $earnings, $status, $id]);
            
            logActivity($db, 'UPDATE', "Updated project: $project_name", 'projects', $id);
            flashMessage('Project updated successfully!', 'success');
            redirect('projects.php');
        } catch (Exception $e) {
            flashMessage('Error updating project: ' . $e->getMessage(), 'error');
        }
    }
    
    if ($action == 'delete' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $id = $_POST['id'];
        
        try {
            // Get project name for logging
            $stmt = $db->prepare("SELECT project_name FROM projects WHERE id = ?");
            $stmt->execute([$id]);
            $project = $stmt->fetch();
            
            $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
            $stmt->execute([$id]);
            
            logActivity($db, 'DELETE', "Deleted project: " . $project['project_name'], 'projects', $id);
            flashMessage('Project deleted successfully!', 'success');
            redirect('projects.php');
        } catch (Exception $e) {
            flashMessage('Error deleting project: ' . $e->getMessage(), 'error');
        }
    }
}

// Get projects with filters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.project_name LIKE ? OR p.description LIKE ? OR c.company_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status_filter)) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

if (!empty($type_filter)) {
    $where_conditions[] = "p.project_type = ?";
    $params[] = $type_filter;
}

// If user is team member (not admin), only show their assigned projects
if (getUserRole() === 'team_member') {
    $stmt = $db->prepare("SELECT tm.id FROM team_members tm WHERE tm.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $team_member = $stmt->fetch();
    
    if ($team_member) {
        $where_conditions[] = "c.assigned_team_member_id = ?";
        $params[] = $team_member['id'];
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("
    SELECT p.*, c.company_name, c.contact_name
    FROM projects p 
    LEFT JOIN clients c ON p.client_id = c.id
    $where_clause
    ORDER BY p.created_at DESC
");
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Get clients for dropdown
$stmt = $db->query("SELECT id, company_name FROM clients ORDER BY company_name");
$clients = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Projects</h1>
                <p class="text-muted">Manage your projects and track progress</p>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                <i class="bi bi-plus-circle me-2"></i>Add Project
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
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="search" placeholder="Search projects..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="planning" <?php echo $status_filter === 'planning' ? 'selected' : ''; ?>>Planning</option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="on_hold" <?php echo $status_filter === 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="type">
                            <option value="">All Types</option>
                            <option value="web_development" <?php echo $type_filter === 'web_development' ? 'selected' : ''; ?>>Web Development</option>
                            <option value="graphic_design" <?php echo $type_filter === 'graphic_design' ? 'selected' : ''; ?>>Graphic Design</option>
                            <option value="it_support" <?php echo $type_filter === 'it_support' ? 'selected' : ''; ?>>IT Support</option>
                            <option value="digital_training" <?php echo $type_filter === 'digital_training' ? 'selected' : ''; ?>>Digital Training</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2">
                        <a href="projects.php" class="btn btn-outline-secondary w-100">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Projects Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($projects)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-folder fs-1 text-muted"></i>
                        <h5 class="mt-3">No projects found</h5>
                        <p class="text-muted">Get started by adding your first project.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Project</th>
                                    <th>Client</th>
                                    <th>Type</th>
                                    <th>Duration</th>
                                    <th>Budget</th>
                                    <th>Earnings</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $project): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($project['project_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($project['description']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($project['company_name']); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo ucwords(str_replace('_', ' ', $project['project_type'])); ?></span>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo date('M d', strtotime($project['start_date'])); ?> - 
                                                <?php echo date('M d, Y', strtotime($project['end_date'])); ?>
                                            </small>
                                        </td>
                                        <td><?php echo formatCurrency($project['budget']); ?></td>
                                        <td><?php echo formatCurrency($project['earnings']); ?></td>
                                        <td><?php echo getStatusBadge($project['status']); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="editProject(<?php echo htmlspecialchars(json_encode($project)); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <?php if (getUserRole() === 'admin'): ?>
                                                <button class="btn btn-outline-danger btn-delete" onclick="deleteProject(<?php echo $project['id']; ?>)">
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

<!-- Add Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Project</h5>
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
                            <label class="form-label">Project Type *</label>
                            <select class="form-select" name="project_type" required>
                                <option value="">Select Type</option>
                                <option value="web_development">Web Development</option>
                                <option value="graphic_design">Graphic Design</option>
                                <option value="it_support">IT Support</option>
                                <option value="digital_training">Digital Training</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Project Name *</label>
                        <input type="text" class="form-control" name="project_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Date *</label>
                            <input type="date" class="form-control" name="start_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Date *</label>
                            <input type="date" class="form-control" name="end_date" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Budget</label>
                            <input type="number" class="form-control" name="budget" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Earnings</label>
                            <input type="number" class="form-control" name="earnings" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="planning">Planning</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="on_hold">On Hold</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Project Modal -->
<div class="modal fade" id="editProjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editProjectForm">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_project_id">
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
                            <label class="form-label">Project Type *</label>
                            <select class="form-select" name="project_type" id="edit_project_type" required>
                                <option value="web_development">Web Development</option>
                                <option value="graphic_design">Graphic Design</option>
                                <option value="it_support">IT Support</option>
                                <option value="digital_training">Digital Training</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Project Name *</label>
                        <input type="text" class="form-control" name="project_name" id="edit_project_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Date *</label>
                            <input type="date" class="form-control" name="start_date" id="edit_start_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Date *</label>
                            <input type="date" class="form-control" name="end_date" id="edit_end_date" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Budget</label>
                            <input type="number" class="form-control" name="budget" id="edit_budget" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Earnings</label>
                            <input type="number" class="form-control" name="earnings" id="edit_earnings" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="planning">Planning</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="on_hold">On Hold</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Project Modal -->
<div class="modal fade" id="deleteProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="deleteProjectForm">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_project_id">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <p>Are you sure you want to delete this project? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editProject(project) {
    document.getElementById('edit_project_id').value = project.id;
    document.getElementById('edit_client_id').value = project.client_id;
    document.getElementById('edit_project_name').value = project.project_name;
    document.getElementById('edit_description').value = project.description || '';
    document.getElementById('edit_project_type').value = project.project_type;
    document.getElementById('edit_start_date').value = project.start_date;
    document.getElementById('edit_end_date').value = project.end_date;
    document.getElementById('edit_budget').value = project.budget;
    document.getElementById('edit_earnings').value = project.earnings;
    document.getElementById('edit_status').value = project.status;
    
    new bootstrap.Modal(document.getElementById('editProjectModal')).show();
}

function deleteProject(projectId) {
    document.getElementById('delete_project_id').value = projectId;
    new bootstrap.Modal(document.getElementById('deleteProjectModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
