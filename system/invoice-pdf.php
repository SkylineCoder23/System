<?php
require_once 'config/config.php';
requireLogin();

// Get invoice ID
$invoice_id = $_GET['id'] ?? 0;

if (!$invoice_id) {
    die('Invoice ID required');
}

// Get invoice details
$stmt = $db->prepare("
    SELECT i.*, c.company_name, c.contact_name, c.email, c.phone, c.address, c.city, c.state, c.zip_code,
           p.project_name, p.project_type, p.start_date, p.end_date
    FROM invoices i 
    LEFT JOIN clients c ON i.client_id = c.id
    LEFT JOIN projects p ON i.project_id = p.id
    WHERE i.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die('Invoice not found');
}

// Check if user has access to this invoice
if (getUserRole() === 'client') {
    // Check if this client owns this invoice
    $stmt = $db->prepare("SELECT id FROM clients WHERE email = ?");
    $stmt->execute([$_SESSION['email']]);
    $client = $stmt->fetch();
    
    if (!$client || $invoice['client_id'] != $client['id']) {
        die('Access denied');
    }
}

// Simple PDF generation (using basic HTML to PDF)
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice <?php echo htmlspecialchars($invoice['invoice_number']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
        }
        .invoice-header {
            border-bottom: 2px solid #667eea;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-info {
            float: left;
        }
        .invoice-info {
            float: right;
            text-align: right;
        }
        .invoice-details {
            clear: both;
            margin: 30px 0;
        }
        .client-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .project-info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .amount-section {
            background: #667eea;
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin: 30px 0;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-paid { background: #4caf50; color: white; }
        .status-pending { background: #ff9800; color: white; }
        .status-overdue { background: #f44336; color: white; }
        .status-cancelled { background: #9e9e9e; color: white; }
    </style>
</head>
<body>
    <div class="invoice-header">
        <div class="company-info">
            <h1 style="color: #667eea; margin: 0;"><?php echo APP_NAME; ?></h1>
            <p style="color: #666; margin: 5px 0;"><?php echo APP_TAGLINE; ?></p>
            <p style="margin: 5px 0;">Westlands Business Centre, Nairobi, Kenya</p>
            <p style="margin: 5px 0;">Phone: +254-700-SKYLINE | Email: info@skyline-techworks.com</p>
        </div>
        <div class="invoice-info">
            <h2 style="color: #667eea; margin: 0;">INVOICE</h2>
            <p style="margin: 5px 0;"><strong>Invoice #:</strong> <?php echo htmlspecialchars($invoice['invoice_number']); ?></p>
            <p style="margin: 5px 0;"><strong>Issued:</strong> <?php echo formatDate($invoice['issued_date']); ?></p>
            <p style="margin: 5px 0;"><strong>Due:</strong> <?php echo formatDate($invoice['due_date']); ?></p>
            <p style="margin: 5px 0;">
                <strong>Status:</strong> 
                <span class="status-badge status-<?php echo $invoice['status']; ?>">
                    <?php echo ucfirst($invoice['status']); ?>
                </span>
            </p>
        </div>
    </div>

    <div class="client-info">
        <h3 style="color: #667eea; margin-top: 0;">Bill To:</h3>
        <p style="margin: 5px 0;"><strong><?php echo htmlspecialchars($invoice['company_name']); ?></strong></p>
        <p style="margin: 5px 0;">Contact: <?php echo htmlspecialchars($invoice['contact_name']); ?></p>
        <p style="margin: 5px 0;">Email: <?php echo htmlspecialchars($invoice['email']); ?></p>
        <?php if ($invoice['phone']): ?>
        <p style="margin: 5px 0;">Phone: <?php echo htmlspecialchars($invoice['phone']); ?></p>
        <?php endif; ?>
        <?php if ($invoice['address']): ?>
        <p style="margin: 5px 0;">
            <?php echo htmlspecialchars($invoice['address']); ?><br>
            <?php echo htmlspecialchars($invoice['city'] . ', ' . $invoice['state'] . ' ' . $invoice['zip_code']); ?>
        </p>
        <?php endif; ?>
    </div>

    <?php if ($invoice['project_name']): ?>
    <div class="project-info">
        <h3 style="color: #1976d2; margin-top: 0;">Project Details:</h3>
        <p style="margin: 5px 0;"><strong>Project:</strong> <?php echo htmlspecialchars($invoice['project_name']); ?></p>
        <p style="margin: 5px 0;"><strong>Type:</strong> <?php echo ucwords(str_replace('_', ' ', $invoice['project_type'])); ?></p>
        <p style="margin: 5px 0;"><strong>Duration:</strong> <?php echo formatDate($invoice['start_date']); ?> - <?php echo formatDate($invoice['end_date']); ?></p>
    </div>
    <?php endif; ?>

    <div class="amount-section">
        <h1 style="margin: 0; font-size: 2.5em;"><?php echo formatCurrency($invoice['amount']); ?></h1>
        <p style="margin: 10px 0 0 0; font-size: 1.2em;">Total Amount Due</p>
    </div>

    <?php if ($invoice['description']): ?>
    <div style="margin: 30px 0;">
        <h3 style="color: #667eea;">Description:</h3>
        <p><?php echo nl2br(htmlspecialchars($invoice['description'])); ?></p>
    </div>
    <?php endif; ?>

    <div style="margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 8px;">
        <h3 style="color: #667eea; margin-top: 0;">Payment Instructions:</h3>
        <p><strong>Payment Methods:</strong></p>
        <ul>
            <li>Bank Transfer: Account #1234567890 (KCB Bank)</li>
            <li>M-Pesa: Paybill 123456, Account: Invoice Number</li>
            <li>Check: Payable to <?php echo APP_NAME; ?></li>
        </ul>
        <p><strong>Due Date:</strong> <?php echo formatDate($invoice['due_date']); ?></p>
        <p><strong>Late Payment:</strong> 1.5% monthly interest on overdue amounts</p>
    </div>

    <div class="footer">
        <p>Thank you for your business!</p>
        <p><strong><?php echo APP_NAME; ?></strong> - <?php echo APP_TAGLINE; ?></p>
        <p>For questions about this invoice, please contact us at info@skyline-techworks.com</p>
    </div>

    <script>
        // Auto-print when page loads
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
