<?php
/**
 * Collection Report - Performance metrics for payment collection
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Collection Report';

$filter_company = $_GET['company'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Build WHERE clauses for sales
$where_clauses = ["s.status = 'Completed'"];

if (!empty($filter_company)) {
    $filter_company = intval($filter_company);
    $where_clauses[] = "s.company_id = $filter_company";
}

$where = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get all completed sales for period analysis
$sales_query = "SELECT s.*, c.company_code 
                FROM sales s
                JOIN companies c ON s.company_id = c.id
                $where
                ORDER BY s.created_at DESC";

$sales_result = $conn->query($sales_query);
$all_sales = [];
if ($sales_result && $sales_result->num_rows > 0) {
    while ($row = $sales_result->fetch_assoc()) {
        $all_sales[] = $row;
    }
}

// Get payments for period
$payments_where = ["DATE(p.created_at) >= '$date_from'", "DATE(p.created_at) <= '$date_to'"];
$payments_where_str = 'WHERE ' . implode(' AND ', $payments_where);

$payments_query = "SELECT p.*, s.customer_name, c.company_code
                   FROM payments p
                   JOIN sales s ON p.sale_id = s.sale_id
                   JOIN companies c ON s.company_id = c.id
                   $payments_where_str
                   ORDER BY p.created_at DESC";

$payments_result = $conn->query($payments_query);
$payments = [];
if ($payments_result && $payments_result->num_rows > 0) {
    while ($row = $payments_result->fetch_assoc()) {
        $payments[] = $row;
    }
}

// Calculate metrics
$metrics = [
    'total_credit_sales' => 0,
    'total_paid' => 0,
    'total_outstanding' => 0,
    'collection_rate' => 0,
    'avg_payment_days' => 0,
    'paid_sales' => 0,
    'partially_paid' => 0,
    'unpaid' => 0
];

$today = new DateTime();
$payment_delays = [];

foreach ($all_sales as $sale) {
    if (floatval($sale['balance']) > 0) {
        $metrics['total_credit_sales'] += floatval($sale['total_amount']);
        $metrics['total_paid'] += floatval($sale['amount_paid']);
        $metrics['total_outstanding'] += floatval($sale['balance']);
        
        if ($sale['balance'] == 0) {
            $metrics['paid_sales']++;
        } elseif ($sale['amount_paid'] > 0) {
            $metrics['partially_paid']++;
        } else {
            $metrics['unpaid']++;
        }
        
        // Calculate payment delay
        $created_date = new DateTime($sale['created_at']);
        $due_date = new DateTime($sale['due_date'] ?? $sale['created_at']);
        
        // If sale is paid, calculate delay from creation to payment
        if ($sale['balance'] == 0) {
            $last_payment_query = "SELECT MAX(created_at) as last_payment FROM payments WHERE sale_id = '{$sale['sale_id']}'";
            $payment_check = $conn->query($last_payment_query);
            if ($payment_check && $payment_check->num_rows > 0) {
                $payment_row = $payment_check->fetch_assoc();
                $payment_date = new DateTime($payment_row['last_payment']);
                $delay = $created_date->diff($payment_date)->days;
                $payment_delays[] = $delay;
            }
        }
    }
}

if ($metrics['total_credit_sales'] > 0) {
    $metrics['collection_rate'] = ($metrics['total_paid'] / $metrics['total_credit_sales']) * 100;
}

if (!empty($payment_delays)) {
    $metrics['avg_payment_days'] = round(array_sum($payment_delays) / count($payment_delays));
}

// Get companies
$companies_query = "SELECT id, company_code, company_name FROM companies WHERE status = 'Active' ORDER BY company_name";
$companies_result = $conn->query($companies_query);
$companies = [];
if ($companies_result && $companies_result->num_rows > 0) {
    while ($row = $companies_result->fetch_assoc()) {
        $companies[] = $row;
    }
}

?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="bi bi-bar-chart"></i> Collection Report</h2>
        <small class="text-muted">Payment collection performance and metrics</small>
    </div>
    <div class="col-md-4 text-end">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Company</label>
                <select name="company" class="form-select form-select-sm">
                    <option value="">All Companies</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>" <?php echo $filter_company == $company['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($company['company_code']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo $date_from; ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo $date_to; ?>">
            </div>
            
            <div class="col-md-6 text-end">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-search"></i> Generate Report
                </button>
                <a href="collection_report.php" class="btn btn-sm btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Key Metrics -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Credit Sales</h6>
                <h3 style="color: #0d6efd;">₱<?php echo formatCurrency($metrics['total_credit_sales']); ?></h3>
                <small class="text-muted">Total amount billed</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Collected</h6>
                <h3 style="color: #198754;">₱<?php echo formatCurrency($metrics['total_paid']); ?></h3>
                <small class="text-muted">Amount received</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <h6 class="text-muted">Collection Rate</h6>
                <h3 style="color: #ffc107;"><?php echo round($metrics['collection_rate']); ?>%</h3>
                <small class="text-muted">Outstanding: ₱<?php echo formatCurrency($metrics['total_outstanding']); ?></small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <h6 class="text-muted">Avg Payment Days</h6>
                <h3 style="color: #17a2b8;"><?php echo $metrics['avg_payment_days']; ?> days</h3>
                <small class="text-muted">Days to collect payment</small>
            </div>
        </div>
    </div>
</div>

<!-- Sales Status Breakdown -->
<div class="row mb-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-3">Sales Status</h6>
                <div class="mb-2">
                    <div class="d-flex justify-content-between mb-1">
                        <small>Fully Paid</small>
                        <small class="text-success"><strong><?php echo $metrics['paid_sales']; ?></strong></small>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between mb-1">
                        <small>Partially Paid</small>
                        <small class="text-warning"><strong><?php echo $metrics['partially_paid']; ?></strong></small>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between mb-1">
                        <small>Unpaid</small>
                        <small class="text-danger"><strong><?php echo $metrics['unpaid']; ?></strong></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0">Recent Payments (<?php echo count($payments); ?> payments)</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($payments)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Payment ID</th>
                                    <th>Customer</th>
                                    <th>Company</th>
                                    <th class="text-end">Amount</th>
                                    <th>Method</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><small><?php echo htmlspecialchars($payment['payment_id']); ?></small></td>
                                        <td><small><?php echo htmlspecialchars($payment['customer_name']); ?></small></td>
                                        <td>
                                            <span class="badge <?php echo $payment['company_code'] === 'PGPC' ? 'bg-primary' : 'bg-success'; ?>">
                                                <?php echo htmlspecialchars($payment['company_code']); ?>
                                            </span>
                                        </td>
                                        <td class="text-end"><small><strong>₱<?php echo formatCurrency($payment['amount']); ?></strong></small></td>
                                        <td><small><?php echo htmlspecialchars($payment['payment_method']); ?></small></td>
                                        <td><small class="text-muted"><?php echo formatDateTime($payment['created_at']); ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No payments recorded for the selected period.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Outstanding Sales -->
<div class="card">
    <div class="card-header bg-light">
        <h5 class="mb-0">Outstanding Transactions</h5>
    </div>
    <div class="card-body">
        <?php
        $outstanding = array_filter($all_sales, function($sale) {
            return floatval($sale['balance']) > 0;
        });
        ?>
        <?php if (!empty($outstanding)): ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Sale ID</th>
                            <th>Customer</th>
                            <th>Company</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Outstanding</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outstanding as $sale): ?>
                            <?php
                            $today = new DateTime();
                            $due_date = new DateTime($sale['due_date']);
                            $status = $today > $due_date ? 'Overdue' : 'Pending';
                            $badge = $today > $due_date ? 'bg-danger' : 'bg-warning';
                            ?>
                            <tr>
                                <td><small><?php echo htmlspecialchars($sale['sale_id']); ?></small></td>
                                <td><small><?php echo htmlspecialchars($sale['customer_name']); ?></small></td>
                                <td><span class="badge <?php echo $sale['company_code'] === 'PGPC' ? 'bg-primary' : 'bg-success'; ?>"><?php echo $sale['company_code']; ?></span></td>
                                <td class="text-end"><small>₱<?php echo formatCurrency($sale['total_amount']); ?></small></td>
                                <td class="text-end"><small>₱<?php echo formatCurrency($sale['amount_paid']); ?></small></td>
                                <td class="text-end"><small><strong>₱<?php echo formatCurrency($sale['balance']); ?></strong></small></td>
                                <td><small><?php echo formatDate($sale['due_date']); ?></small></td>
                                <td><span class="badge <?php echo $badge; ?>"><?php echo $status; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-success mb-0">
                <i class="bi bi-check-circle"></i> All sales are fully paid!
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
@media print {
    .btn, form, a.btn {
        display: none;
    }
    body {
        background-color: white;
    }
}
</style>

<?php require_once '../../includes/footer.php'; ?>
