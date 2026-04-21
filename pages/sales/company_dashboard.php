<?php
/**
 * Company Sales Dashboard
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Company Sales Dashboard';

$company_id = intval($_GET['company_id'] ?? 0);

if ($company_id <= 0) {
    echo '<div class="alert alert-danger">Invalid company selected.</div>';
    require_once '../../includes/footer.php';
    exit;
}

// Get company info
$company_query = "SELECT id, company_code, company_name, address, contact_person, contact_number 
                  FROM companies 
                  WHERE id = $company_id AND status = 'Active'";
$company_result = $conn->query($company_query);
if (!$company_result || $company_result->num_rows === 0) {
    echo '<div class="alert alert-danger">Company not found.</div>';
    require_once '../../includes/footer.php';
    exit;
}
$company = $company_result->fetch_assoc();

// Get sales stats for this company
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$month_start = date('Y-m-01');

// Today's sales
$today_query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales 
                WHERE company_id = $company_id AND DATE(created_at) = '$today' AND status = 'Completed'";
$today_result = $conn->query($today_query);
$today_sales = $today_result->fetch_assoc()['total'] ?? 0;

// This week's sales
$week_query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales 
               WHERE company_id = $company_id AND created_at >= '$week_start' AND created_at < DATE_ADD('$week_start', INTERVAL 7 DAY) AND status = 'Completed'";
$week_result = $conn->query($week_query);
$week_sales = $week_result->fetch_assoc()['total'] ?? 0;

// This month's sales
$month_query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales 
                WHERE company_id = $company_id AND created_at >= '$month_start' AND status = 'Completed'";
$month_result = $conn->query($month_query);
$month_sales = $month_result->fetch_assoc()['total'] ?? 0;

// Recent sales (last 10)
$recent_query = "SELECT s.sale_id, s.customer_name, s.total_amount, s.amount_paid, s.balance, 
                        s.dr_number, s.payment_method, s.sold_by, s.created_at
                 FROM sales s
                 WHERE s.company_id = $company_id
                 ORDER BY s.created_at DESC
                 LIMIT 10";
$recent_result = $conn->query($recent_query);
$recent_sales = [];
if ($recent_result && $recent_result->num_rows > 0) {
    while ($row = $recent_result->fetch_assoc()) {
        $recent_sales[] = $row;
    }
}

$company_badge = $company['company_code'] === 'PGPC' ? 'primary' : 'success';
?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>
            <i class="bi bi-building"></i> 
            <?php echo htmlspecialchars($company['company_name']); ?>
            <span class="badge bg-<?php echo $company_badge; ?>"><?php echo htmlspecialchars($company['company_code']); ?></span>
        </h2>
        <small class="text-muted"><?php echo htmlspecialchars($company['address']); ?></small>
    </div>
    <div class="col-md-4 text-end">
        <a href="../sales.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<!-- Company Info -->
<div class="card mb-3">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <small class="text-muted">Contact Person</small>
                <p><?php echo htmlspecialchars($company['contact_person']); ?></p>
                
                <small class="text-muted">Contact Number</small>
                <p><?php echo htmlspecialchars($company['contact_number']); ?></p>
            </div>
            <div class="col-md-6">
                <small class="text-muted">Address</small>
                <p><?php echo htmlspecialchars($company['address']); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Sales Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card stat-card primary">
            <div class="card-body">
                <h6 class="card-title">Today's Sales</h6>
                <h3>₱<?php echo formatCurrency($today_sales); ?></h3>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card stat-card info">
            <div class="card-body">
                <h6 class="card-title">This Week's Sales</h6>
                <h3>₱<?php echo formatCurrency($week_sales); ?></h3>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card stat-card success">
            <div class="card-body">
                <h6 class="card-title">This Month's Sales</h6>
                <h3>₱<?php echo formatCurrency($month_sales); ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Recent Sales Transactions -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-list-check"></i> Recent Sales Transactions (Last 10)</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($recent_sales)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Sale ID</th>
                            <th>Customer</th>
                            <th>DR #</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Balance</th>
                            <th>Sold By</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_sales as $sale): ?>
                            <tr>
                                <td>
                                    <small><strong><?php echo htmlspecialchars($sale['sale_id']); ?></strong></small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['customer_name']); ?></small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['dr_number']); ?></small>
                                </td>
                                <td>
                                    <small><strong>₱<?php echo formatCurrency($sale['total_amount']); ?></strong></small>
                                </td>
                                <td>
                                    <small>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($sale['payment_method']); ?></span>
                                        ₱<?php echo formatCurrency($sale['amount_paid']); ?>
                                    </small>
                                </td>
                                <td>
                                    <small>
                                        <?php if ($sale['balance'] > 0): ?>
                                            <span class="badge bg-warning text-dark">₱<?php echo formatCurrency($sale['balance']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success">PAID</span>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['sold_by']); ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo formatDateTime($sale['created_at']); ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No sales transactions for this company.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
