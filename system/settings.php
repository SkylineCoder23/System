<?php
require_once 'config/config.php';
requireAdmin();

$current_page = 'settings';

// Handle settings updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $company_name = sanitizeInput($_POST['company_name']);
    $company_tagline = sanitizeInput($_POST['company_tagline']);
    $company_email = sanitizeInput($_POST['company_email']);
    $company_phone = sanitizeInput($_POST['company_phone']);
    $company_address = sanitizeInput($_POST['company_address']);
    
    try {
        // Update settings
        $settings = [
            'company_name' => $company_name,
            'company_tagline' => $company_tagline,
            'company_email' => $company_email,
            'company_phone' => $company_phone,
            'company_address' => $company_address
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        }
        
        logActivity($db, 'UPDATE', 'Updated system settings');
        flashMessage('Settings updated successfully!', 'success');
        redirect('settings.php');
    } catch (Exception $e) {
        flashMessage('Error updating settings: ' . $e->getMessage(), 'error');
    }
}

// Get current settings
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settings_data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0">Settings</h1>
        <p class="text-muted">Manage your system configuration</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Company Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Name *</label>
                            <input type="text" class="form-control" name="company_name" 
                                   value="<?php echo htmlspecialchars($settings_data['company_name'] ?? APP_NAME); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Tagline *</label>
                            <input type="text" class="form-control" name="company_tagline" 
                                   value="<?php echo htmlspecialchars($settings_data['company_tagline'] ?? APP_TAGLINE); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Email *</label>
                            <input type="email" class="form-control" name="company_email" 
                                   value="<?php echo htmlspecialchars($settings_data['company_email'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Phone</label>
                            <input type="tel" class="form-control" name="company_phone" 
                                   value="<?php echo htmlspecialchars($settings_data['company_phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Company Address</label>
                        <textarea class="form-control" name="company_address" rows="3"><?php echo htmlspecialchars($settings_data['company_address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Update Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Application Version:</strong><br>
                    <span class="text-muted"><?php echo APP_VERSION; ?></span>
                </div>
                
                <div class="mb-3">
                    <strong>PHP Version:</strong><br>
                    <span class="text-muted"><?php echo PHP_VERSION; ?></span>
                </div>
                
                <div class="mb-3">
                    <strong>Database:</strong><br>
                    <span class="text-muted">MySQL</span>
                </div>
                
                <div class="mb-3">
                    <strong>Server Time:</strong><br>
                    <span class="text-muted"><?php echo date('Y-m-d H:i:s'); ?></span>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Security</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Session Security:</strong><br>
                    <span class="badge bg-success">Enabled</span>
                </div>
                
                <div class="mb-3">
                    <strong>CSRF Protection:</strong><br>
                    <span class="badge bg-success">Enabled</span>
                </div>
                
                <div class="mb-3">
                    <strong>Password Hashing:</strong><br>
                    <span class="badge bg-success">bcrypt</span>
                </div>
                
                <div class="mb-3">
                    <strong>Input Sanitization:</strong><br>
                    <span class="badge bg-success">Enabled</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
