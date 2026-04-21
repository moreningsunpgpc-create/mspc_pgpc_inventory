<?php
/**
 * Credit Sales / Accounts Receivable Dashboard
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Credit Sales / Accounts Receivable';

// Handle payment recording
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        try {
            $sale_id = $conn->real_escape_string($_POST['sale_id'] ?? '');
            $payment_amount = floatval($_POST['payment_amount'] ?? 0);
            $payment_method = $conn->real_escape_string($_POST['payment_method'] ?? '');
            $remarks = $conn->real_escape_string($_POST['remarks'] ?? '');
            $user = getCurrentUser();
            
            if (empty($sale_id)) throw new Exception('Sale ID is required.');
            if ($payment_amount <= 0) throw new Exception('Payment amount must be greater than 0.');
            
            $sale_check = "SELECT * FROM sales WHERE sale_id = '$sale_id' AND status = 'Completed'";
            $sale_result = $conn->query($sale_check);
            
            if (!$sale_result || $sale_result->num_rows === 0) {
                throw new Exception('Sale not found or already cancelled.');
            }
            
            $sale = $sale_result->fetch_assoc();
            $current_balance = floatval($sale['balance']);
            
            if ($payment_amount > $current_balance) {
                throw new Exception("Payment amount cannot exceed remaining balance of ₱" . formatCurrency($current_balance));
            }
            
            $conn->begin_transaction();
            
            $new_amount_paid = floatval($sale['amount_paid']) + $payment_amount;
            $new_balance = floatval($sale['total_amount']) - $new_amount_paid;
            
            $update_query = "UPDATE sales SET 
                            amount_paid = $new_amount_paid,
                            balance = $new_balance
                            WHERE sale_id = '$sale_id'";
            
            if (!$conn->query($update_query)) {
                throw new Exception('Error updating sale: ' . $conn->error);
            }
            
            $payment_id = 'PAY' . date('YmdHis') . rand(1000, 9999);
            $payment_query = "INSERT INTO payments 
                            (payment_id, sale_id, amount, payment_method, remarks, received_by, created_at) 
                            VALUES 
                            ('$payment_id', '$sale_id', $payment_amount, '$payment_method', '$remarks', '{$user['username']}', NOW())";
            
            if (!$conn->query($payment_query)) {
                throw new Exception('Error recording payment: ' . $conn->error);
            }
            
            $payment_status = $new_balance == 0 ? 'FULLY PAID' : 'PARTIAL PAYMENT';
            logActivity(
                $user['username'],
                'RECORD PAYMENT (AR)',
                $sale_id,
                $sale['customer_name'],
                1,
                "$payment_status - Amount: ₱" . formatCurrency($payment_amount) . " | Remaining Balance: ₱" . formatCurrency($new_balance)
            );
            
            $conn->commit();
            
            $balance_text = $new_balance > 0 ? " | Remaining Balance: ₱" . formatCurrency($new_balance) : " | SALE FULLY PAID ✓";
            $success = "Payment recorded successfully. Amount: ₱" . formatCurrency($payment_amount) . $balance_text;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

$error = $error ?? '';
$success = $success ?? '';

// Get filter values
$filter_status = $_GET['status'] ?? 'all';
$filter_company = $_GET['company'] ?? '';
$filter_customer = trim($_GET['customer'] ?? '');
$date_range = $_GET['date_range'] ?? 'all';

// Build WHERE clause for credit sales (balance > 0 and not cancelled)
$where_clauses = ["s.balance > 0", "s.status = 'Completed'"];

if (!empty($filter_company)) {
    $filter_company = intval($filter_company);
    $where_clauses[] = "s.company_id = $filter_company";
}

if (!empty($filter_customer)) {
    $filter_customer = $conn->real_escape_string($filter_customer);
    $where_clauses[] = "s.customer_name LIKE '%$filter_customer%'";
}

// Add status filter
if ($filter_status !== 'all') {
    $today = date('Y-m-d');
    if ($filter_status === 'overdue') {
        $where_clauses[] = "s.due_date < '$today'";
    } elseif ($filter_status === 'due_soon') {
        $where_clauses[] = "s.due_date BETWEEN '$today' AND DATE_ADD('$today', INTERVAL 7 DAY)";
    } elseif ($filter_status === 'on_time') {
        $where_clauses[] = "s.due_date > DATE_ADD('$today', INTERVAL 7 DAY)";
    }
}

// Add date range filter
if ($date_range !== 'all') {
    $today = date('Y-m-d');
    if ($date_range === 'this_week') {
        $week_end = date('Y-m-d', strtotime('+ 7 days'));
        $where_clauses[] = "s.due_date <= '$week_end'";
    } elseif ($date_range === 'this_month') {
        $month_end = date('Y-m-t');
        $where_clauses[] = "s.due_date <= '$month_end'";
    } elseif ($date_range === 'overdue') {
        $where_clauses[] = "s.due_date < '$today'";
    }
}

$where = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get credit sales data
$credit_sales_query = "SELECT s.*, c.company_code, c.company_name 
                       FROM sales s
                       JOIN companies c ON s.company_id = c.id
                       $where
                       ORDER BY s.due_date ASC, s.created_at DESC";

$credit_sales_result = $conn->query($credit_sales_query);
$credit_sales = [];
if ($credit_sales_result && $credit_sales_result->num_rows > 0) {
    while ($row = $credit_sales_result->fetch_assoc()) {
        $credit_sales[] = $row;
    }
}

// Calculate dashboard metrics
$today = new DateTime();
$metrics = [
    'total_outstanding' => 0,
    'overdue_amount' => 0,
    'due_this_week' => 0,
    'total_customers' => 0,
    'avg_days_overdue' => 0,
    'overdue_count' => 0
];

$customers = [];
$overdue_days_array = [];

foreach ($credit_sales as $sale) {
    $metrics['total_outstanding'] += floatval($sale['balance']);
    
    // Only process dates if due_date exists (null for immediate/COD payment)
    if (!empty($sale['due_date'])) {
        $due_date = new DateTime($sale['due_date']);
        $days_diff = $today->diff($due_date)->days;
        
        if ($today > $due_date) {
            $metrics['overdue_amount'] += floatval($sale['balance']);
            $metrics['overdue_count']++;
            $overdue_days_array[] = $days_diff;
        }
        
        $week_end = clone $today;
        $week_end->modify('+7 days');
        
        if ($due_date <= $week_end && $due_date >= $today) {
            $metrics['due_this_week'] += floatval($sale['balance']);
        }
    }
    
    if (!in_array($sale['customer_name'], $customers)) {
        $customers[] = $sale['customer_name'];
    }
}

$metrics['total_customers'] = count($customers);
if (!empty($overdue_days_array)) {
    $metrics['avg_days_overdue'] = round(array_sum($overdue_days_array) / count($overdue_days_array));
}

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
    <div class="col-md-10">
        <h2><i class="bi bi-credit-card"></i> Collectibles</h2>
        <small class="text-muted">Track outstanding balances, due dates, and payment collection</small>
    </div>
    <div class="col-md-2 text-end">
        <a href="aging_report.php" class="btn btn-info btn-sm">
            <i class="bi bi-file-earmark-text"></i> Aging Report
        </a>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Dashboard Metrics -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card border-primary">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Outstanding</h6>
                <h3 style="color: #0d6efd;">₱<?php echo formatCurrency($metrics['total_outstanding']); ?></h3>
                <small>All credit sales</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-danger">
            <div class="card-body text-center">
                <h6 class="text-muted">Overdue Amount</h6>
                <h3 style="color: #dc3545;">₱<?php echo formatCurrency($metrics['overdue_amount']); ?></h3>
                <small><?php echo $metrics['overdue_count']; ?> transactions</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-warning">
            <div class="card-body text-center">
                <h6 class="text-muted">Due This Week</h6>
                <h3 style="color: #ffc107;">₱<?php echo formatCurrency($metrics['due_this_week']); ?></h3>
                <small>Next 7 days</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-info">
            <div class="card-body text-center">
                <h6 class="text-muted">Customers with Balance</h6>
                <h3 style="color: #17a2b8;"><?php echo $metrics['total_customers']; ?></h3>
                <small><?php echo $metrics['avg_days_overdue'] > 0 ? 'Avg ' . $metrics['avg_days_overdue'] . ' days overdue' : 'No overdue'; ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <!-- Status Filter -->
            <div class="col-md-2">
                <label class="form-label text-dark">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="on_time" <?php echo $filter_status === 'on_time' ? 'selected' : ''; ?>>🟢 On Time</option>
                    <option value="due_soon" <?php echo $filter_status === 'due_soon' ? 'selected' : ''; ?>>🟡 Due Soon</option>
                    <option value="overdue" <?php echo $filter_status === 'overdue' ? 'selected' : ''; ?>>🔴 Overdue</option>
                </select>
            </div>
            
            <!-- Company Filter -->
            <div class="col-md-2">
                <label class="form-label text-dark">Company</label>
                <select name="company" class="form-select form-select-sm">
                    <option value="">All Companies</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>" <?php echo $filter_company == $company['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($company['company_code']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Date Range Filter -->
            <div class="col-md-2">
                <label class="form-label text-dark">Date Range</label>
                <select name="date_range" class="form-select form-select-sm">
                    <option value="all" <?php echo $date_range === 'all' ? 'selected' : ''; ?>>All Dates</option>
                    <option value="this_week" <?php echo $date_range === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                    <option value="this_month" <?php echo $date_range === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                    <option value="overdue" <?php echo $date_range === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                </select>
            </div>
            
            <!-- Customer Search -->
            <div class="col-md-3">
                <label class="form-label text-dark">Customer Name</label>
                <input type="text" name="customer" class="form-control form-control-sm" placeholder="Search customer..." value="<?php echo htmlspecialchars($filter_customer); ?>">
            </div>
            
            <!-- Buttons -->
            <div class="col-md-3 text-end">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-search"></i> Filter
                </button>
                <a href="?" class="btn btn-sm btn-secondary">
                    <i class="bi bi-arrow-clockwise"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Credit Sales Table -->
<div class="card">
    <div class="card-header bg-light">
        <h5 class="mb-0 text-dark">Credit Sales List (<?php echo count($credit_sales); ?> records)</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($credit_sales)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Sale ID</th>
                            <th>Customer</th>
                            <th>Company</th>
                            <th>Total</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Terms</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($credit_sales as $sale): ?>
                            <?php
                            // Determine status based on due date (null for immediate/COD payment)
                            if (empty($sale['due_date'])) {
                                $status = 'Immediate';
                                $badge_class = 'bg-info';
                                $days_text = 'No due date';
                            } else {
                                $due_date = new DateTime($sale['due_date']);
                                $days_diff = $today->diff($due_date)->days;
                                
                                if ($today > $due_date) {
                                    $status = 'Overdue';
                                    $badge_class = 'bg-danger';
                                    $days_text = $days_diff . ' days overdue';
                                } elseif ($days_diff <= 7) {
                                    $status = 'Due Soon';
                                    $badge_class = 'bg-warning text-dark';
                                    $days_text = $days_diff . ' days left';
                                } else {
                                    $status = 'On Time';
                                    $badge_class = 'bg-success';
                                    $days_text = $days_diff . ' days left';
                                }
                            }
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
                                    <small>₱<?php echo formatCurrency($sale['total_amount']); ?></small>
                                </td>
                                <td>
                                    <small>₱<?php echo formatCurrency($sale['amount_paid']); ?></small>
                                </td>
                                <td>
                                    <small><strong>₱<?php echo formatCurrency($sale['balance']); ?></strong></small>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['payment_terms']); ?></small>
                                </td>
                                <td>
                                    <small><?php echo formatDate($sale['due_date']); ?></small>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $status; ?></span><br>
                                    <small class="text-muted"><?php echo $days_text; ?></small>
                                </td>
                                <td>
                                    <a href="/pages/sales/receipt.php?sale_id=<?php echo urlencode($sale['sale_id']); ?>" class="btn btn-sm btn-info" title="View Receipt">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success" onclick="showPaymentModal('<?php echo htmlspecialchars($sale['sale_id']); ?>', '<?php echo htmlspecialchars($sale['customer_name']); ?>', <?php echo $sale['balance']; ?>)" title="Record Payment">
                                        <i class="bi bi-cash-coin"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary" onclick="sendReminder('<?php echo htmlspecialchars($sale['customer_name']); ?>')" title="Send Reminder">
                                        <i class="bi bi-bell"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No credit sales found matching your filters.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Payment Modal (reused from sales/index.php) -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <input type="hidden" name="record_payment" value="1">
                <input type="hidden" name="sale_id" id="paymentSaleId" value="">
                
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-cash-coin"></i> Record Payment
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Customer</strong></label>
                        <input type="text" class="form-control" id="paymentCustomer" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Remaining Balance</strong></label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input type="text" class="form-control" id="paymentBalance" readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Payment Amount <span class="text-danger">*</span></strong></label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input type="number" name="payment_amount" class="form-control" id="paymentAmount" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                        <small class="text-muted">Must not exceed remaining balance</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Payment Method <span class="text-danger">*</span></strong></label>
                        <select name="payment_method" class="form-select" required>
                            <option value="">-- Select Payment Method --</option>
                            <option value="Cash">💵 Cash</option>
                            <option value="GCash">📱 GCash</option>
                            <option value="Bank Transfer">🏦 Bank Transfer</option>
                            <option value="Check">✔️ Check</option>
                            <option value="Other">📋 Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Remarks/Notes</label>
                        <textarea name="remarks" class="form-control" rows="3" placeholder="Optional - any notes about this payment"></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showPaymentModal(saleId, customerName, balance) {
    document.getElementById('paymentSaleId').value = saleId;
    document.getElementById('paymentCustomer').value = customerName;
    document.getElementById('paymentBalance').value = balance.toFixed(2);
    document.getElementById('paymentAmount').max = balance;
    document.getElementById('paymentAmount').value = '';
    new bootstrap.Modal(document.getElementById('paymentModal')).show();
}

function sendReminder(customerName) {
    alert('📧 Reminder for ' + customerName + '\n\nFeature coming soon: Auto-email and SMS reminders');
}
</script>

<?php require_once '../../includes/footer.php'; ?>
