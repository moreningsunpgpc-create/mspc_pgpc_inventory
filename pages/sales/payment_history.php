<?php
/**
 * Sales Payment History
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Payment History';

$sale_id = $_GET['sale_id'] ?? '';

if (empty($sale_id)) {
    echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Sale ID is required.</div>';
    require_once '../../includes/footer.php';
    exit;
}

// Get sale details
$sale_query = "SELECT s.*, c.company_code, c.company_name 
               FROM sales s
               JOIN companies c ON s.company_id = c.id
               WHERE s.sale_id = '{$conn->real_escape_string($sale_id)}'";

$sale_result = $conn->query($sale_query);

if (!$sale_result || $sale_result->num_rows === 0) {
    echo '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Sale not found.</div>';
    require_once '../../includes/footer.php';
    exit;
}

$sale = $sale_result->fetch_assoc();

// Get all payments for this sale
$payments_query = "SELECT * FROM payments 
                   WHERE sale_id = '{$conn->real_escape_string($sale_id)}'
                   ORDER BY created_at ASC";

$payments_result = $conn->query($payments_query);
$payments = [];
$total_payments = 0;

if ($payments_result && $payments_result->num_rows > 0) {
    while ($row = $payments_result->fetch_assoc()) {
        $payments[] = $row;
        $total_payments += $row['amount'];
    }
}

// Get sale items for reference
$items_query = "SELECT * FROM sale_items WHERE sale_id = '{$conn->real_escape_string($sale_id)}'";
$items_result = $conn->query($items_query);
$items = [];
if ($items_result && $items_result->num_rows > 0) {
    while ($row = $items_result->fetch_assoc()) {
        $items[] = $row;
    }
}

$company_badge = $sale['company_code'] === 'PGPC' ? 'primary' : 'success';
?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2>
            <i class="bi bi-receipt"></i> Payment History
            <span class="badge bg-<?php echo $company_badge; ?>"><?php echo htmlspecialchars($sale['company_code']); ?></span>
        </h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Sales
        </a>
    </div>
</div>

<!-- Sale Summary -->
<div class="card mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0 text-dark">Sale Information</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <small class="text-muted">Sale ID</small>
                <p class="text-dark"><strong><?php echo htmlspecialchars($sale['sale_id']); ?></strong></p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Customer</small>
                <p class="text-dark"><strong><?php echo htmlspecialchars($sale['customer_name']); ?></strong></p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">DR Number</small>
                <p class="text-dark"><strong><?php echo htmlspecialchars($sale['dr_number']); ?></strong></p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Company</small>
                <p class="text-dark"><strong><?php echo htmlspecialchars($sale['company_name']); ?></strong></p>
            </div>
        </div>
    </div>
</div>

<!-- Payment Summary Cards -->
<?php if ($sale['status'] === 'Completed'): ?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Sale Total</h6>
                <h3>₱<?php echo formatCurrency($sale['total_amount']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Paid</h6>
                <h3>₱<?php echo formatCurrency($sale['amount_paid']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Remaining Balance</h6>
                <h3 style="color: <?php echo $sale['balance'] > 0 ? '#ff6b6b' : '#28a745'; ?>">
                    ₱<?php echo formatCurrency($sale['balance']); ?>
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Total Payments</h6>
                <h3><?php echo count($payments); ?></h3>
                <small class="text-muted"><?php echo count($payments) === 1 ? 'payment' : 'payments'; ?></small>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="alert alert-danger alert-dismissible">
    <i class="bi bi-x-circle"></i> <strong>TRANSACTION CANCELLED</strong>
    <br><small>This sale has been cancelled and is no longer active.</small>
</div>
<?php endif; ?>

<!-- Payment Status -->
<?php if ($sale['status'] === 'Completed'): ?>
    <?php if ($sale['balance'] == 0): ?>
        <div class="alert alert-success alert-dismissible">
            <i class="bi bi-check-circle"></i> <strong>✓ SALE FULLY PAID</strong>
            <br><small>This sale has been completely paid. Total of ₱<?php echo formatCurrency($sale['amount_paid']); ?> received in <?php echo count($payments); ?> <?php echo count($payments) === 1 ? 'payment' : 'payments'; ?>.</small>
        </div>
    <?php else: ?>
        <div class="alert alert-warning alert-dismissible">
            <i class="bi bi-exclamation-triangle"></i> <strong>⚠️ OUTSTANDING BALANCE</strong>
            <br><small>Remaining: ₱<?php echo formatCurrency($sale['balance']); ?>. Click "Record Payment" in the sales list to add a new payment.</small>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Payments Table -->
<div class="card mb-3">
    <div class="card-header bg-light">
        <h5 class="mb-0 text-dark"><i class="bi bi-cash-coin"></i> Payment Records</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($payments)): ?>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Payment ID</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Received By</th>
                            <th>Date & Time</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $index => $payment): ?>
                            <tr>
                                <td>
                                    <small><strong><?php echo htmlspecialchars($payment['payment_id']); ?></strong></small>
                                </td>
                                <td>
                                    <strong>₱<?php echo formatCurrency($payment['amount']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($payment['payment_method']); ?></span>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($payment['received_by']); ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo formatDateTime($payment['created_at']); ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($payment['remarks'])): ?>
                                        <small><?php echo htmlspecialchars($payment['remarks']); ?></small>
                                    <?php else: ?>
                                        <small class="text-muted">-</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <!-- Summary Row -->
                        <tr class="table-light fw-bold">
                            <td colspan="2">TOTAL PAYMENTS</td>
                            <td class="text-end" colspan="4">
                                <strong>₱<?php echo formatCurrency($total_payments); ?></strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> No payment records found. 
                <br><small>To record a payment, go back to Sales List and click the payment button.</small>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Sale Items Reference -->
<div class="card">
    <div class="card-header bg-light">
        <h5 class="mb-0 text-dark"><i class="bi bi-box-seam"></i> Sale Items</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($items)): ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <small><?php echo htmlspecialchars($item['product_name']); ?></small>
                                </td>
                                <td>
                                    <small><?php echo $item['quantity']; ?></small>
                                </td>
                                <td>
                                    <small>₱<?php echo formatCurrency($item['unit_price']); ?></small>
                                </td>
                                <td>
                                    <small><strong>₱<?php echo formatCurrency($item['quantity'] * $item['unit_price']); ?></strong></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
