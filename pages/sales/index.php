<?php
/**
 * Sales List (Multi-Company) with Cancellation
 */

require_once '../../includes/session.php';

requireLogin();
$page_title = 'Sales';

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_sale'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        try {
            $sale_id = $conn->real_escape_string($_POST['sale_id'] ?? '');
            $cancellation_reason = $conn->real_escape_string($_POST['cancellation_reason'] ?? '');
            $user = getCurrentUser();
            
            if (empty($sale_id)) throw new Exception('Sale ID is required.');
            
            // Get sale details
            $sale_check = "SELECT * FROM sales WHERE sale_id = '$sale_id' AND status = 'Completed'";
            $sale_result = $conn->query($sale_check);
            
            if (!$sale_result || $sale_result->num_rows === 0) {
                throw new Exception('Sale not found or already cancelled.');
            }
            
            $sale = $sale_result->fetch_assoc();
            
            // Get sale items
            $items_query = "SELECT * FROM sale_items WHERE sale_id = '$sale_id'";
            $items_result = $conn->query($items_query);
            $items = [];
            while ($row = $items_result->fetch_assoc()) {
                $items[] = $row;
            }
            
            // Start transaction
            $conn->begin_transaction();
            
            // Cancel the sale
            $cancel_query = "UPDATE sales SET 
                            status = 'Cancelled',
                            cancellation_reason = '$cancellation_reason',
                            cancelled_by = '{$user['username']}',
                            cancelled_at = NOW()
                            WHERE sale_id = '$sale_id'";
            
            if (!$conn->query($cancel_query)) {
                throw new Exception('Error cancelling sale: ' . $conn->error);
            }
            
            // Return products to stock
            foreach ($items as $item) {
                $product_id = $conn->real_escape_string($item['product_id']);
                $quantity = intval($item['quantity']);
                
                // Update stock
                $stock_update = "UPDATE products SET stock = stock + $quantity WHERE product_id = '$product_id'";
                if (!$conn->query($stock_update)) {
                    throw new Exception('Error returning stock: ' . $conn->error);
                }
                
                // Log stock movement (return/cancellation)
                $transaction_id = 'TXN' . date('YmdHis') . rand(1000, 9999);
                $movement_query = "INSERT INTO stock_movements 
                                  (transaction_id, product_id, product_name, type, quantity, remarks, performed_by) 
                                  VALUES 
                                  ('$transaction_id', '$product_id', '{$item['product_name']}', 'STOCK IN', 
                                   $quantity, 'Sale Cancellation: $sale_id', '{$user['username']}')";
                $conn->query($movement_query);
            }
            
            // Log activity
            logActivity(
                $user['username'],
                'CANCEL SALE',
                $sale_id,
                $sale['customer_name'],
                count($items),
                "Sale cancelled - Refund: ₱{$sale['amount_paid']} | Reason: $cancellation_reason"
            );
            
            // Commit transaction
            $conn->commit();
            
            $success = "Sale cancelled successfully. Refund: ₱" . formatCurrency($sale['amount_paid']) . " | Stock returned: " . count($items) . " items";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Handle payment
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
            
            // Get current sale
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
            
            // Start transaction
            $conn->begin_transaction();
            
            // Calculate new amounts
            $new_amount_paid = floatval($sale['amount_paid']) + $payment_amount;
            $new_balance = floatval($sale['total_amount']) - $new_amount_paid;
            
            // Update sales record
            $update_query = "UPDATE sales SET 
                            amount_paid = $new_amount_paid,
                            balance = $new_balance
                            WHERE sale_id = '$sale_id'";
            
            if (!$conn->query($update_query)) {
                throw new Exception('Error updating sale: ' . $conn->error);
            }
            
            // Create payment record
            $payment_id = 'PAY' . date('YmdHis') . rand(1000, 9999);
            $payment_query = "INSERT INTO payments 
                            (payment_id, sale_id, amount, payment_method, remarks, received_by, created_at) 
                            VALUES 
                            ('$payment_id', '$sale_id', $payment_amount, '$payment_method', '$remarks', '{$user['username']}', NOW())";
            
            if (!$conn->query($payment_query)) {
                throw new Exception('Error recording payment: ' . $conn->error);
            }
            
            // Log activity
            $payment_status = $new_balance == 0 ? 'FULLY PAID' : 'PARTIAL PAYMENT';
            logActivity(
                $user['username'],
                'RECORD PAYMENT',
                $sale_id,
                $sale['customer_name'],
                1,
                "$payment_status - Amount: ₱" . formatCurrency($payment_amount) . " | Remaining Balance: ₱" . formatCurrency($new_balance)
            );
            
            // Commit transaction
            $conn->commit();
            
            $balance_text = $new_balance > 0 ? " | Remaining Balance: ₱" . formatCurrency($new_balance) : " | SALE FULLY PAID ✓";
            $success = "Payment recorded successfully. Amount: ₱" . formatCurrency($payment_amount) . $balance_text;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';

$error = $error ?? '';
$success = $success ?? '';
$filter_company = $_GET['company'] ?? '';
$search = trim($_GET['search'] ?? '');

// Build query
$where_clauses = [];

if (!empty($filter_company)) {
    $filter_company = intval($filter_company);
    $where_clauses[] = "s.company_id = $filter_company";
}

if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $where_clauses[] = "(s.sale_id LIKE '%$search%' OR s.dr_number LIKE '%$search%' OR s.customer_name LIKE '%$search%')";
}

$where = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get sales with company info
$sales_query = "SELECT s.sale_id, s.company_id, c.company_code, c.company_name, s.customer_name, 
                       s.total_amount, s.amount_paid, s.balance, s.payment_method, s.dr_number, 
                       s.sold_by, s.status, s.cancelled_by, s.cancelled_at, s.created_at
                FROM sales s
                JOIN companies c ON s.company_id = c.id
                $where
                ORDER BY s.created_at DESC
                LIMIT 100";

$sales_result = $conn->query($sales_query);
$sales = [];
if ($sales_result && $sales_result->num_rows > 0) {
    while ($row = $sales_result->fetch_assoc()) {
        $sales[] = $row;
    }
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

<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="bi bi-cart-check"></i> Sales Management</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> New Sale
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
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
            
            <!-- Search -->
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Sale ID, DR #, Customer..." value="<?php echo htmlspecialchars($search); ?>">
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
            </div>
        </form>
    </div>
</div>

<!-- Sales Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($sales)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Sale ID</th>
                            <th>Company</th>
                            <th>Customer</th>
                            <th>DR #</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Sold By</th>
                            <th>Date</th>
                            <th>Action</th>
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
                                    <?php if ($sale['status'] === 'Cancelled'): ?>
                                        <span class="badge bg-danger">CANCELLED</span>
                                        <br><small class="text-muted">By: <?php echo htmlspecialchars($sale['cancelled_by']); ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-success">ACTIVE</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($sale['sold_by']); ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo formatDateTime($sale['created_at']); ?></small>
                                </td>
                                <td>
                                    <a href="receipt.php?sale_id=<?php echo urlencode($sale['sale_id']); ?>" class="btn btn-sm btn-info" title="View Receipt">
                                        <i class="bi bi-receipt"></i>
                                    </a>
                                    <a href="payment_history.php?sale_id=<?php echo urlencode($sale['sale_id']); ?>" class="btn btn-sm btn-secondary" title="Payment History">
                                        <i class="bi bi-clock-history"></i>
                                    </a>
                                    <?php if ($sale['status'] === 'Completed'): ?>
                                        <?php if ($sale['balance'] > 0): ?>
                                            <button type="button" class="btn btn-sm btn-success" onclick="showPaymentModal('<?php echo htmlspecialchars($sale['sale_id']); ?>', '<?php echo htmlspecialchars($sale['customer_name']); ?>', <?php echo $sale['balance']; ?>)" title="Record Payment">
                                                <i class="bi bi-cash-coin"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="showCancelModal('<?php echo htmlspecialchars($sale['sale_id']); ?>')" title="Cancel Sale">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No sales found.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cancel Sale Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                <input type="hidden" name="cancel_sale" value="1">
                <input type="hidden" name="sale_id" id="cancelSaleId" value="">
                
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle"></i> Cancel Sale
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="alert alert-warning mb-3">
                        <strong>⚠️ Warning:</strong> This action will:
                        <ul class="mb-0">
                            <li>Cancel the sale transaction</li>
                            <li>Return products to stock inventory</li>
                            <li>Process refund</li>
                            <li>Be recorded in audit log</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Cancellation Reason <span class="text-danger">*</span></strong></label>
                        <textarea name="cancellation_reason" class="form-control" rows="4" placeholder="Why is this sale being cancelled?" required></textarea>
                        <small class="text-muted">This will be recorded for audit purposes</small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle"></i> Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payment Modal -->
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
function showCancelModal(saleId) {
    document.getElementById('cancelSaleId').value = saleId;
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}

function showPaymentModal(saleId, customerName, balance) {
    document.getElementById('paymentSaleId').value = saleId;
    document.getElementById('paymentCustomer').value = customerName;
    document.getElementById('paymentBalance').value = balance.toFixed(2);
    document.getElementById('paymentAmount').max = balance;
    document.getElementById('paymentAmount').value = '';
    new bootstrap.Modal(document.getElementById('paymentModal')).show();
}
</script>

<?php require_once '../../includes/footer.php'; ?>
