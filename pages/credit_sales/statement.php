<?php
/**
 * Statement of Account per Customer
 * Shows all sales and payments for a specific customer
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Statement of Account';

$filter_customer = $_GET['customer'] ?? '';

// Get list of customers with outstanding balance
$customers_query = "SELECT DISTINCT customer_name 
                    FROM sales 
                    WHERE balance > 0 AND status = 'Completed'
                    ORDER BY customer_name";

$customers_result = $conn->query($customers_query);
$customers = [];
if ($customers_result && $customers_result->num_rows > 0) {
    while ($row = $customers_result->fetch_assoc()) {
        $customers[] = $row['customer_name'];
    }
}

$customer_data = null;
$customer_sales = [];
$customer_payments = [];
$running_balance = 0;

if (!empty($filter_customer)) {
    $filter_customer = $conn->real_escape_string($filter_customer);
    
    // Get customer sales
    $sales_query = "SELECT s.*, c.company_code 
                    FROM sales s
                    JOIN companies c ON s.company_id = c.id
                    WHERE s.customer_name = '$filter_customer' 
                    AND s.status = 'Completed'
                    ORDER BY s.created_at ASC";
    
    $sales_result = $conn->query($sales_query);
    if ($sales_result && $sales_result->num_rows > 0) {
        while ($row = $sales_result->fetch_assoc()) {
            $customer_sales[] = $row;
        }
    }
    
    // Get customer payments
    $payments_query = "SELECT p.*, s.customer_name 
                       FROM payments p
                       JOIN sales s ON p.sale_id = s.sale_id
                       WHERE s.customer_name = '$filter_customer'
                       ORDER BY p.created_at ASC";
    
    $payments_result = $conn->query($payments_query);
    if ($payments_result && $payments_result->num_rows > 0) {
        while ($row = $payments_result->fetch_assoc()) {
            $customer_payments[] = $row;
        }
    }
    
    // Get current outstanding balance
    $balance_query = "SELECT SUM(balance) as total_balance 
                      FROM sales 
                      WHERE customer_name = '$filter_customer' 
                      AND balance > 0 
                      AND status = 'Completed'";
    
    $balance_result = $conn->query($balance_query);
    if ($balance_result && $balance_result->num_rows > 0) {
        $balance_row = $balance_result->fetch_assoc();
        $running_balance = floatval($balance_row['total_balance'] ?? 0);
    }
}

?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="bi bi-file-earmark-text"></i> Statement of Account</h2>
        <small class="text-muted">Customer transaction history and balance</small>
    </div>
    <div class="col-md-4 text-end">
        <?php if (!empty($filter_customer)): ?>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer"></i> Print
            </button>
        <?php endif; ?>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<!-- Customer Selection -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-8">
                <label class="form-label"><strong>Select Customer <span class="text-danger">*</span></strong></label>
                <datalist id="customerList">
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?php echo htmlspecialchars($customer); ?>">
                    <?php endforeach; ?>
                </datalist>
                <input type="text" name="customer" class="form-control" list="customerList" 
                       placeholder="Search and select customer..." 
                       value="<?php echo htmlspecialchars($filter_customer); ?>" required>
            </div>
            <div class="col-md-4 text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> View Statement
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($filter_customer)): ?>
    
    <!-- Customer Header -->
    <div class="card mb-3 bg-light">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo htmlspecialchars($filter_customer); ?></h5>
                    <small class="text-muted">Statement as of: <?php echo date('M d, Y'); ?></small>
                </div>
                <div class="col-md-6 text-end">
                    <h6 class="text-muted">Current Outstanding Balance</h6>
                    <h3 style="color: #dc3545; font-weight: bold;">₱<?php echo formatCurrency($running_balance); ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sales and Payments -->
    <div class="card">
        <div class="card-header bg-light">
            <h5 class="mb-0">Transaction History</h5>
        </div>
        <div class="card-body">
            <?php
            // Merge sales and payments, then sort by date
            $transactions = [];
            
            foreach ($customer_sales as $sale) {
                $transactions[] = [
                    'type' => 'sale',
                    'date' => $sale['created_at'],
                    'data' => $sale
                ];
            }
            
            foreach ($customer_payments as $payment) {
                $transactions[] = [
                    'type' => 'payment',
                    'date' => $payment['created_at'],
                    'data' => $payment
                ];
            }
            
            usort($transactions, function($a, $b) {
                return strtotime($a['date']) - strtotime($b['date']);
            });
            
            if (!empty($transactions)):
            ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Reference</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Credit</th>
                                <th class="text-end">Running Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $running = 0;
                            foreach ($transactions as $txn):
                                if ($txn['type'] === 'sale'):
                                    $amount = floatval($txn['data']['total_amount']);
                                    $running += $amount;
                            ?>
                                <tr>
                                    <td><small><?php echo formatDateTime($txn['data']['created_at']); ?></small></td>
                                    <td><span class="badge bg-primary">SALE</span></td>
                                    <td><small><?php echo htmlspecialchars($txn['data']['sale_id']); ?></small></td>
                                    <td class="text-end"><small><strong>₱<?php echo formatCurrency($amount); ?></strong></small></td>
                                    <td class="text-end">-</td>
                                    <td class="text-end"><small>₱<?php echo formatCurrency($running); ?></small></td>
                                </tr>
                            <?php
                                else: // payment
                                    $amount = floatval($txn['data']['amount']);
                                    $running -= $amount;
                            ?>
                                <tr style="background-color: #f0f8ff;">
                                    <td><small><?php echo formatDateTime($txn['data']['created_at']); ?></small></td>
                                    <td><span class="badge bg-success">PAYMENT</span></td>
                                    <td><small><?php echo htmlspecialchars($txn['data']['payment_id']); ?></small></td>
                                    <td class="text-end">-</td>
                                    <td class="text-end"><small><strong>₱<?php echo formatCurrency($amount); ?></strong></small></td>
                                    <td class="text-end"><small>₱<?php echo formatCurrency($running); ?></small></td>
                                </tr>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle"></i> No transactions found for this customer.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Sales Details -->
    <?php if (!empty($customer_sales)): ?>
        <div class="card mt-3">
            <div class="card-header bg-light">
                <h5 class="mb-0">Credit Sales Details (<?php echo count($customer_sales); ?> sales)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Sale ID</th>
                                <th>Company</th>
                                <th>DR #</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Balance</th>
                                <th>Due Date</th>
                                <th>Terms</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customer_sales as $sale): ?>
                                <?php
                                $today = new DateTime();
                                $due_date = new DateTime($sale['due_date']);
                                
                                if ($today > $due_date) {
                                    $status_badge = '<span class="badge bg-danger">OVERDUE</span>';
                                } elseif ($sale['balance'] == 0) {
                                    $status_badge = '<span class="badge bg-success">PAID</span>';
                                } else {
                                    $status_badge = '<span class="badge bg-warning text-dark">PENDING</span>';
                                }
                                ?>
                                <tr>
                                    <td><small><strong><?php echo htmlspecialchars($sale['sale_id']); ?></strong></small></td>
                                    <td><small><?php echo htmlspecialchars($sale['company_code']); ?></small></td>
                                    <td><small><?php echo htmlspecialchars($sale['dr_number']); ?></small></td>
                                    <td class="text-end"><small>₱<?php echo formatCurrency($sale['total_amount']); ?></small></td>
                                    <td class="text-end"><small>₱<?php echo formatCurrency($sale['amount_paid']); ?></small></td>
                                    <td class="text-end"><small><strong>₱<?php echo formatCurrency($sale['balance']); ?></strong></small></td>
                                    <td><small><?php echo formatDate($sale['due_date']); ?></small></td>
                                    <td><small><?php echo htmlspecialchars($sale['payment_terms']); ?></small></td>
                                    <td><?php echo $status_badge; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Summary -->
    <div class="card mt-3 bg-light">
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-3">
                    <h6 class="text-muted">Total Sales</h6>
                    <h4>₱<?php echo formatCurrency(array_sum(array_column($customer_sales, 'total_amount'))); ?></h4>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted">Total Payments</h6>
                    <h4>₱<?php echo formatCurrency(array_sum(array_column($customer_payments, 'amount'))); ?></h4>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted">Number of Sales</h6>
                    <h4><?php echo count($customer_sales); ?></h4>
                </div>
                <div class="col-md-3">
                    <h6 class="text-muted">Outstanding Balance</h6>
                    <h4 style="color: #dc3545;">₱<?php echo formatCurrency($running_balance); ?></h4>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Select a customer to view their statement of account.
    </div>
<?php endif; ?>

<style>
@media print {
    .btn, form, .card-header h5, .btn-secondary {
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
