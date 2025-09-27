<?php
require_once 'config/config.php';
requireLogin();

$current_page = 'activities';

// Get activities with pagination
$page = $_GET['page'] ?? 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$action_filter = $_GET['action'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(a.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($action_filter)) {
    $where_conditions[] = "a.action = ?";
    $params[] = $action_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_params = $params;
$stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM activities a 
    JOIN users u ON a.user_id = u.id
    $where_clause
");
$stmt->execute($count_params);
$total_activities = $stmt->fetch()['total'];
$total_pages = ceil($total_activities / $limit);

// Get activities
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare("
    SELECT a.*, u.first_name, u.last_name 
    FROM activities a 
    JOIN users u ON a.user_id = u.id
    $where_clause
    ORDER BY a.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->execute($params);
$activities = $stmt->fetchAll();

// Get unique actions for filter
$stmt = $db->query("SELECT DISTINCT action FROM activities ORDER BY action");
$actions = $stmt->fetchAll(PDO::FETCH_COLUMN);

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Activity Log</h1>
        <p class="text-muted">Track all system activities and user actions</p>
    </div>
</div>

<!-- Filters -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" placeholder="Search activities..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="action">
                            <option value="">All Actions</option>
                            <?php foreach ($actions as $action): ?>
                                <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $action_filter === $action ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($action); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2">
                        <a href="activities.php" class="btn btn-outline-secondary w-100">Clear</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Activities List -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($activities)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clock-history fs-1 text-muted"></i>
                        <h5 class="mt-3">No activities found</h5>
                        <p class="text-muted">Activities will appear here as users interact with the system.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($activities as $activity): ?>
                            <div class="list-group-item border-0 px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <h6 class="mb-0 me-3"><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></h6>
                                            <span class="badge bg-primary"><?php echo $activity['action']; ?></span>
                                        </div>
                                        <p class="mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <div class="d-flex gap-3">
                                            <small class="text-muted">
                                                <i class="bi bi-clock me-1"></i>
                                                <?php echo timeAgo($activity['created_at']); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="bi bi-calendar me-1"></i>
                                                <?php echo formatDateTime($activity['created_at']); ?>
                                            </small>
                                            <?php if ($activity['ip_address']): ?>
                                            <small class="text-muted">
                                                <i class="bi bi-geo-alt me-1"></i>
                                                <?php echo htmlspecialchars($activity['ip_address']); ?>
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Activities pagination" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($action_filter); ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($action_filter); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($action_filter); ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
