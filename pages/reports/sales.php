<?php
/**
 * Sales Report with Company Filter
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
requireAdmin();
$page_title = 'Sales Report';

$filter_company = $_GET['company'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where_clauses = [];

if (!empty($filter_company)) {
    $filter_company = intval($filter_company);
    $where_clauses[] = "s.company_id = $filter_company";
}

if (!empty($date_from)) {
    $date_from = $conn->real_escape_string($date_from);
    $where_clauses[] = "DATE(s.created_at) >= '$date_from'";
}

if (!empty($date_to)) {
    $date_to = $conn->real_escape_string($date_to);
    $where_clauses[] = "DATE(s.created_at) <= '$date_to'";
}

$where = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get sales data
$sales_query = "SELECT s.sale_id, s.company_id, c.company_code, c.company_name, s.customer_name, 
                       s.total_amount, s.amount_paid, s.balance, s.payment_method, s.dr_number, 
                       s.sold_by, s.status, s.cancelled_by, s.cancelled_at, s.created_at, COUNT(si.id) as item_count
                FROM sales s
                JOIN companies c ON s.company_id = c.id
                LEFT JOIN sale_items si ON s.sale_id = si.sale_id
                $where
                GROUP BY s.id
                ORDER BY s.created_at DESC";

$sales_result = $conn->query($sales_query);
$sales = [];
$total_sales = 0;
$total_paid = 0;

if ($sales_result && $sales_result->num_rows > 0) {
    while ($row = $sales_result->fetch_assoc()) {
        $sales[] = $row;
        // Only count COMPLETED sales in totals, exclude CANCELLED
        if ($row['status'] === 'Completed') {
            $total_sales += $row['total_amount'];
            $total_paid += $row['amount_paid'];
        }
    }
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

// Calculate cancelled sales info
$cancelled_count = 0;
$cancelled_amount = 0;
$completed_count = 0;

foreach ($sales as $sale) {
    if ($sale['status'] === 'Cancelled') {
        $cancelled_count++;
        $cancelled_amount += $sale['total_amount'];
    } else {
        $completed_count++;
    }
}

?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="bi bi-file-earmark-text"></i> Sales Report</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="../sales.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Reports
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <!-- Company Filter -->
            <div class="col-md-3">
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
            
            <!-- Date From -->
            <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            
            <!-- Date To -->
            <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            
            <!-- Buttons -->
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
            <div class="col-md-3 text-end">
                <a href="?" class="btn btn-sm btn-secondary">
                    <i class="bi bi-arrow-clockwise"></i> Reset
                </a>
                <button type="button" class="btn btn-sm btn-info" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Completed Transactions</h6>
                <h3><?php echo $completed_count; ?></h3>
                <small class="text-muted">Active Sales</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Sales Amount</h6>
                <h3>₱<?php echo formatCurrency($total_sales); ?></h3>
                <small class="text-muted">Completed Sales Only</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Paid</h6>
                <h3>₱<?php echo formatCurrency($total_paid); ?></h3>
                <small class="text-muted">Amount Received</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger-light" style="background-color: #fff5f5;">
            <div class="card-body text-center">
                <h6 class="text-danger">Cancelled Transactions</h6>
                <h3 class="text-danger"><?php echo $cancelled_count; ?></h3>
                <small class="text-muted">₱<?php echo formatCurrency($cancelled_amount); ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Sales Table -->
<div class="card" id="printableReport">
    <div class="card-body">
        <!-- Print Header (only shown when printing) -->
        <div class="report-header" style="display: none;" id="printHeader">
            <h1>SALES REPORT</h1>
            <p>Generated on <?php echo date('M d, Y h:i A'); ?></p>
            <?php if (!empty($filter_company)): ?>
                <?php 
                    $company_name = '';
                    foreach ($companies as $c) {
                        if ($c['id'] == $filter_company) {
                            $company_name = $c['company_name'];
                            break;
                        }
                    }
                ?>
                <p>Company: <strong><?php echo htmlspecialchars($company_name); ?></strong></p>
            <?php endif; ?>
            <?php if (!empty($date_from) || !empty($date_to)): ?>
                <p>Period: <?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?></p>
            <?php endif; ?>
        </div>

        <!-- Summary Section (for print) -->
        <div class="summary-section" style="display: none;" id="printSummary">
            <div class="summary-item">
                <label>Completed Transactions:</label>
                <span class="value"><?php echo $completed_count; ?></span>
            </div>
            <div class="summary-item">
                <label>Total Sales Amount:</label>
                <span class="value">₱<?php echo formatCurrency($total_sales); ?></span>
            </div>
            <div class="summary-item">
                <label>Total Paid:</label>
                <span class="value">₱<?php echo formatCurrency($total_paid); ?></span>
            </div>
            <div class="summary-item">
                <label>Unpaid Balance:</label>
                <span class="value">₱<?php echo formatCurrency($total_sales - $total_paid); ?></span>
            </div>
            <?php if ($cancelled_count > 0): ?>
                <div class="summary-item">
                    <label>Cancelled Sales:</label>
                    <span class="value" style="color: red;">₱<?php echo formatCurrency($cancelled_amount); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($sales)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 10%;">Sale ID</th>
                            <th style="width: 8%;">Company</th>
                            <th style="width: 12%;">Customer</th>
                            <th style="width: 10%;">DR #</th>
                            <th style="width: 5%; text-align: center;">Items</th>
                            <th style="width: 10%; text-align: right;">Total Amount</th>
                            <th style="width: 10%; text-align: right;">Paid</th>
                            <th style="width: 10%; text-align: right;">Balance</th>
                            <th style="width: 8%;">Status</th>
                            <th style="width: 7%;">Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales as $sale): ?>
                            <tr<?php echo $sale['status'] === 'Cancelled' ? ' style="background-color: #fff5f5;"' : ''; ?>>
                                <td>
                                    <small><strong><?php echo htmlspecialchars($sale['sale_id']); ?></strong></small>
                                </td>
                                <td>
                                    <?php if ($sale['company_code'] === 'PGPC'): ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($sale['company_code']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success"><?php echo htmlspecialchars($sale['company_code']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['customer_name']); ?></small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['dr_number']); ?></small>
                                </td>
                                <td style="text-align: center;">
                                    <small class="badge bg-light text-dark"><?php echo $sale['item_count']; ?></small>
                                </td>
                                <td class="amount-column">
                                    <small><strong>₱<?php echo formatCurrency($sale['total_amount']); ?></strong></small>
                                </td>
                                <td class="amount-column">
                                    <small>₱<?php echo formatCurrency($sale['amount_paid']); ?></small>
                                </td>
                                <td class="amount-column">
                                    <small>
                                        <?php if ($sale['balance'] > 0): ?>
                                            <span class="badge bg-warning text-dark">₱<?php echo formatCurrency($sale['balance']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success">PAID</span>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($sale['status'] === 'Cancelled'): ?>
                                        <span class="badge bg-danger">CANCELLED</span>
                                        <br><small class="text-muted">by <?php echo htmlspecialchars($sale['cancelled_by']); ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-success">ACTIVE</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><span class="badge bg-info"><?php echo htmlspecialchars($sale['payment_method']); ?></span></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Print Footer -->
            <div class="print-footer" style="display: none;" id="printFooter">
                <p><strong>Report Summary</strong></p>
                <table style="width: 100%; font-size: 10pt;">
                    <tr>
                        <td style="text-align: left;">Completed Transactions: <strong><?php echo $completed_count; ?></strong></td>
                        <td style="text-align: center;">Total Sales (Active): <strong>₱<?php echo formatCurrency($total_sales); ?></strong></td>
                        <td style="text-align: right;">Total Paid: <strong>₱<?php echo formatCurrency($total_paid); ?></strong></td>
                    </tr>
                    <?php if ($cancelled_count > 0): ?>
                        <tr style="color: red;">
                            <td colspan="3" style="text-align: center; padding-top: 5px;">Cancelled Sales: <strong><?php echo $cancelled_count; ?> transactions - ₱<?php echo formatCurrency($cancelled_amount); ?></strong></td>
                        </tr>
                    <?php endif; ?>
                </table>
                <p style="margin-top: 10px;">Printed: <?php echo date('M d, Y h:i A'); ?></p>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No sales data found.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Print Styles -->
<style media="print">
    * {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
        font-size: 11pt;
        font-family: Arial, sans-serif;
        line-height: 1.4;
    }

    /* Hide everything except the report */
    .row.mb-3:first-of-type,
    .card:first-of-type,
    .row:first-of-type,
    .col-md-8,
    .btn-secondary,
    .form-control,
    .form-select,
    .btn,
    .btn-info,
    .btn-secondary,
    @media print {
        .row.mb-3:first-of-type { display: none; }
        .card:first-of-type { display: none; }
    }

    /* Report Header */
    .report-header {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #000;
        padding-bottom: 10px;
    }

    .report-header h1 {
        font-size: 18pt;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .report-header p {
        font-size: 10pt;
        color: #666;
    }

    /* Summary Section */
    .summary-section {
        margin: 15px 0;
        display: flex;
        justify-content: space-around;
        border-top: 1px solid #ddd;
        border-bottom: 1px solid #ddd;
        padding: 10px 0;
    }

    .summary-item {
        text-align: center;
        flex: 1;
    }

    .summary-item label {
        font-size: 9pt;
        display: block;
        color: #666;
        font-weight: normal;
    }

    .summary-item .value {
        font-size: 12pt;
        font-weight: bold;
        display: block;
    }

    /* Table Styles */
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0;
        font-size: 10pt;
    }

    table thead {
        background: #f5f5f5;
        border-top: 2px solid #000;
        border-bottom: 2px solid #000;
    }

    table thead th {
        padding: 8px 5px;
        text-align: left;
        font-weight: bold;
        font-size: 10pt;
    }

    table tbody tr {
        border-bottom: 1px solid #ddd;
        page-break-inside: avoid;
    }

    table tbody tr:nth-child(even) {
        background: #f9f9f9;
    }

    table tbody td {
        padding: 6px 5px;
        font-size: 10pt;
        vertical-align: middle;
    }

    /* Badge Styles */
    .badge {
        padding: 2px 6px;
        font-size: 8pt;
        border-radius: 3px;
        display: inline-block;
    }

    .badge.bg-primary { background: #0d6efd; color: white; }
    .badge.bg-success { background: #198754; color: white; }
    .badge.bg-warning { background: #ffc107; color: black; }
    .badge.bg-info { background: #0dcaf0; color: black; }
    .badge.bg-light { background: #f8f9fa; color: black; border: 1px solid #ddd; }

    /* Amount Columns */
    .amount-column {
        text-align: right;
        font-weight: 500;
    }

    /* Footer */
    .print-footer {
        margin-top: 20px;
        border-top: 1px solid #ddd;
        padding-top: 10px;
        text-align: center;
        font-size: 9pt;
        color: #666;
    }

    /* Page Breaks */
    @page {
        size: A4;
        margin: 10mm;
    }

    @media print {
        /* Hide interactive elements */
        .btn, button, .form-control, .form-select, a[class*="btn"] {
            display: none !important;
        }

        /* Hide filter and summary cards on print */
        .card:nth-of-type(-n+2) {
            display: none !important;
        }

        /* Ensure table prints correctly */
        .table-responsive {
            overflow: visible;
        }

        /* Better spacing for print */
        body {
            margin: 0;
            padding: 5mm;
        }

        /* Page break after each company group if needed */
        tr {
            page-break-inside: avoid;
        }

        thead {
            display: table-header-group;
            page-break-after: avoid;
        }

        tfoot {
            display: table-footer-group;
            page-break-before: avoid;
        }
    }
</style>

<?php require_once '../../includes/footer.php'; ?>
