<?php
require_once 'config/config.php';
requireLogin();

$current_page = 'notifications';

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_read'])) {
    $notification_id = $_POST['notification_id'];
    
    try {
        $stmt = $db->prepare("UPDATE notifications SET status = 'read' WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
        
        flashMessage('Notification marked as read', 'success');
        redirect('notifications.php');
    } catch (Exception $e) {
        flashMessage('Error updating notification: ' . $e->getMessage(), 'error');
    }
}

// Handle mark all as read
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $stmt = $db->prepare("UPDATE notifications SET status = 'read' WHERE user_id = ? AND status = 'unread'");
        $stmt->execute([$_SESSION['user_id']]);
        
        flashMessage('All notifications marked as read', 'success');
        redirect('notifications.php');
    } catch (Exception $e) {
        flashMessage('Error updating notifications: ' . $e->getMessage(), 'error');
    }
}

// Get notifications
$filter = $_GET['filter'] ?? 'all';

$where_conditions = ["user_id = ?"];
$params = [$_SESSION['user_id']];

if ($filter === 'unread') {
    $where_conditions[] = "status = 'unread'";
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

$stmt = $db->prepare("
    SELECT * FROM notifications 
    $where_clause
    ORDER BY created_at DESC
");
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Get unread count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND status = 'unread'");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetch()['count'];

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-0">Notifications</h1>
                <p class="text-muted">Stay updated with your latest activities</p>
            </div>
            <div>
                <?php if ($unread_count > 0): ?>
                <form method="POST" class="d-inline">
                    <button type="submit" name="mark_all_read" class="btn btn-outline-primary me-2">
                        <i class="bi bi-check-all me-2"></i>Mark All Read
                    </button>
                </form>
                <?php endif; ?>
                <span class="badge bg-primary fs-6"><?php echo $unread_count; ?> unread</span>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="notifications.php" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        All Notifications
                    </a>
                    <a href="notifications.php?filter=unread" class="btn <?php echo $filter === 'unread' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        Unread Only
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Notifications List -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-bell fs-1 text-muted"></i>
                        <h5 class="mt-3">No notifications</h5>
                        <p class="text-muted">You're all caught up! New notifications will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="list-group-item border-0 px-0 <?php echo $notification['status'] === 'unread' ? 'bg-light' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <?php
                                            $icon = '';
                                            $color = '';
                                            switch ($notification['type']) {
                                                case 'project_assigned':
                                                    $icon = 'bi-briefcase';
                                                    $color = 'text-primary';
                                                    break;
                                                case 'invoice_created':
                                                    $icon = 'bi-receipt';
                                                    $color = 'text-success';
                                                    break;
                                                case 'payment_received':
                                                    $icon = 'bi-currency-dollar';
                                                    $color = 'text-success';
                                                    break;
                                                case 'project_completed':
                                                    $icon = 'bi-check-circle';
                                                    $color = 'text-success';
                                                    break;
                                                default:
                                                    $icon = 'bi-bell';
                                                    $color = 'text-info';
                                            }
                                            ?>
                                            <i class="bi <?php echo $icon; ?> <?php echo $color; ?> me-2"></i>
                                            <h6 class="mb-0 <?php echo $notification['status'] === 'unread' ? 'fw-bold' : ''; ?>">
                                                <?php echo htmlspecialchars($notification['message']); ?>
                                            </h6>
                                        </div>
                                        <small class="text-muted">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo timeAgo($notification['created_at']); ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <?php if ($notification['status'] === 'unread'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                <button type="submit" name="mark_read" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-check"></i> Mark Read
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-success">Read</span>
                                        <?php endif; ?>
                                    </div>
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
