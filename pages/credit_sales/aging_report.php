<?php
/**
 * Aging Report - Accounts Receivable Analysis by Age
 * Shows sales grouped by: Current, 30 days, 60 days, 90+ days overdue
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Aging Report';

$filter_company = $_GET['company'] ?? '';

// Build WHERE clause
$where_clauses = ["s.balance > 0", "s.status = 'Completed'"];

if (!empty($filter_company)) {
    $filter_company = intval($filter_company);
    $where_clauses[] = "s.company_id = $filter_company";
}

$where = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get all credit sales
$query = "SELECT s.*, c.company_code, c.company_name 
          FROM sales s
          JOIN companies c ON s.company_id = c.id
          $where
          ORDER BY s.due_date ASC";

$result = $conn->query($query);
$sales = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
}

// Categorize sales by aging
$today = new DateTime();
$aging = [
    'current' => ['label' => 'Current (Not Yet Due)', 'sales' => [], 'total' => 0],
    '30_days' => ['label' => '1-30 Days Overdue', 'sales' => [], 'total' => 0],
    '60_days' => ['label' => '31-60 Days Overdue', 'sales' => [], 'total' => 0],
    '90_days' => ['label' => '61-90 Days Overdue', 'sales' => [], 'total' => 0],
    '90plus' => ['label' => '90+ Days Overdue', 'sales' => [], 'total' => 0]
];

foreach ($sales as $sale) {
    $due_date = new DateTime($sale['due_date']);
    $days_diff = 0;
    
    if ($today > $due_date) {
        $days_diff = $today->diff($due_date)->days;
        
        if ($days_diff <= 30) {
            $aging['30_days']['sales'][] = $sale;
            $aging['30_days']['total'] += floatval($sale['balance']);
        } elseif ($days_diff <= 60) {
            $aging['60_days']['sales'][] = $sale;
            $aging['60_days']['total'] += floatval($sale['balance']);
        } elseif ($days_diff <= 90) {
            $aging['90_days']['sales'][] = $sale;
            $aging['90_days']['total'] += floatval($sale['balance']);
        } else {
            $aging['90plus']['sales'][] = $sale;
            $aging['90plus']['total'] += floatval($sale['balance']);
        }
    } else {
        $aging['current']['sales'][] = $sale;
        $aging['current']['total'] += floatval($sale['balance']);
    }
}

// Calculate totals
$grand_total = array_sum(array_column($aging, 'total'));

// Get companies for filter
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
        <h2><i class="bi bi-graph-up"></i> Aging Report</h2>
        <small class="text-muted">Accounts Receivable analysis by age | As of <?php echo date('M d, Y'); ?></small>
    </div>
    <div class="col-md-4 text-end">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer"></i> Print Report
        </button>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Company</label>
                <select name="company" class="form-select form-select-sm">
                    <option value="">All Companies</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>" <?php echo $filter_company == $company['id'] ? 'selected' : ''; ?>>
                            [<?php echo htmlspecialchars($company['company_code']); ?>] <?php echo htmlspecialchars($company['company_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 text-end">
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                <a href="aging_report.php" class="btn btn-sm btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card border-success">
            <div class="card-body text-center">
                <h6 class="text-muted">Current</h6>
                <h3 style="color: #198754;">₱<?php echo formatCurrency($aging['current']['total']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <h6 class="text-muted">1-30 Days</h6>
                <h3 style="color: #ffc107;">₱<?php echo formatCurrency($aging['30_days']['total']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-danger">
            <div class="card-body text-center">
                <h6 class="text-muted">31-90 Days</h6>
                <h3 style="color: #dc3545;">₱<?php echo formatCurrency($aging['60_days']['total'] + $aging['90_days']['total']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-dark">
            <div class="card-body text-center">
                <h6 class="text-muted">90+ Days</h6>
                <h3 style="color: #212529;">₱<?php echo formatCurrency($aging['90plus']['total']); ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Aging Details -->
<?php foreach ($aging as $key => $category): ?>
    <div class="card mb-3">
        <div class="card-header bg-light">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-0">
                        <?php echo $category['label']; ?>
                        <span class="badge bg-secondary"><?php echo count($category['sales']); ?> items</span>
                    </h5>
                </div>
                <div class="col-md-4 text-end">
                    <strong>Total: ₱<?php echo formatCurrency($category['total']); ?></strong>
                </div>
            </div>
        </div>
        
        <div class="card-body">
            <?php if (!empty($category['sales'])): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Sale ID</th>
                                <th>Customer</th>
                                <th>Company</th>
                                <th>Due Date</th>
                                <th class="text-end">Balance</th>
                                <th class="text-end">Days Overdue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($category['sales'] as $sale): ?>
                                <?php
                                $due_date = new DateTime($sale['due_date']);
                                $days_overdue = $today->diff($due_date)->days;
                                ?>
                                <tr>
                                    <td>
                                        <small><strong><?php echo htmlspecialchars($sale['sale_id']); ?></strong></small>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($sale['customer_name']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $sale['company_code'] === 'PGPC' ? 'bg-primary' : 'bg-success'; ?>">
                                            <?php echo htmlspecialchars($sale['company_code']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo formatDate($sale['due_date']); ?></small>
                                    </td>
                                    <td class="text-end">
                                        <small><strong>₱<?php echo formatCurrency($sale['balance']); ?></strong></small>
                                    </td>
                                    <td class="text-end">
                                        <small class="text-danger"><strong><?php echo $days_overdue; ?> days</strong></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle"></i> No items in this category.
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<!-- Grand Total -->
<div class="card bg-light">
    <div class="card-body text-center">
        <h5>Grand Total Outstanding Balance</h5>
        <h2 style="color: #dc3545; font-weight: bold;">₱<?php echo formatCurrency($grand_total); ?></h2>
        <small class="text-muted"><?php echo count($sales); ?> credit sales</small>
    </div>
</div>

<style>
@media print {
    .btn, .card-header .row, form {
        display: none;
    }
    body {
        background-color: white;
    }
    .card {
        page-break-inside: avoid;
        border: 1px solid #ddd;
    }
}
</style>

<?php require_once '../../includes/footer.php'; ?>
