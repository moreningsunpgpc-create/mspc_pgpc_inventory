<?php
/**
 * Delivery Receipt (Printable)
 */

require_once '../../includes/session.php';

requireLogin();
$page_title = 'Delivery Receipt';

$sale_id = $_GET['sale_id'] ?? '';

if (empty($sale_id)) {
    echo '<div class="alert alert-danger">No sale ID provided.</div>';
    exit;
}

// Get sale details
$sale_query = "SELECT s.*, c.company_name, c.company_code, c.address, c.contact_person, c.contact_number
               FROM sales s
               JOIN companies c ON s.company_id = c.id
               WHERE s.sale_id = ?";

$stmt = $conn->prepare($sale_query);
$stmt->bind_param('s', $sale_id);
$stmt->execute();
$sale_result = $stmt->get_result();

if (!$sale_result || $sale_result->num_rows === 0) {
    echo '<div class="alert alert-danger">Sale not found.</div>';
    exit;
}

$sale = $sale_result->fetch_assoc();

// Get sale items
$items_query = "SELECT * FROM sale_items WHERE sale_id = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param('s', $sale_id);
$stmt->execute();
$items_result = $stmt->get_result();

$items = [];
while ($row = $items_result->fetch_assoc()) {
    $items[] = $row;
}

require_once '../../includes/header.php';

?>

<div class="row mb-3">
    <div class="col-md-10">
        <h2><i class="bi bi-receipt"></i> Delivery Receipt</h2>
    </div>
    <div class="col-md-2 text-end">
        <button class="btn btn-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="card" id="printContent" style="max-width: 800px;">
    <div class="card-body" style="padding: 40px;">
        
        <!-- Header -->
        <div class="text-center mb-4" style="border-bottom: 2px solid #333; padding-bottom: 20px;">
            <h3 style="margin: 0;">DELIVERY RECEIPT</h3>
            <small style="color: #666;">Official Receipt of Sale</small>
        </div>
        
        <!-- Company & Receipt Info -->
        <div class="row mb-4">
            <div class="col-6">
                <h5 style="margin: 0;">
                    <?php echo htmlspecialchars($sale['company_name']); ?>
                </h5>
                <small style="color: #666;">
                    <?php echo htmlspecialchars($sale['address']); ?><br>
                    Contact: <?php echo htmlspecialchars($sale['contact_person']); ?> 
                    (<?php echo htmlspecialchars($sale['contact_number']); ?>)
                </small>
            </div>
            <div class="col-6 text-end">
                <div style="margin-bottom: 10px;">
                    <strong>DR Number:</strong> <?php echo htmlspecialchars($sale['dr_number']); ?>
                </div>
                <div style="margin-bottom: 10px;">
                    <strong>Sale ID:</strong> <?php echo htmlspecialchars($sale['sale_id']); ?>
                </div>
                <div>
                    <strong>Date:</strong> <?php echo formatDateTime($sale['created_at']); ?>
                </div>
            </div>
        </div>
        
        <hr>
        
        <!-- Customer Info -->
        <div class="row mb-4">
            <div class="col-6">
                <strong>Bill To:</strong><br>
                <div style="margin-top: 10px;">
                    <?php echo htmlspecialchars($sale['customer_name']); ?>
                </div>
            </div>
            <div class="col-6 text-end">
                <strong>Sold By:</strong><br>
                <div style="margin-top: 10px;">
                    <?php echo htmlspecialchars($sale['sold_by']); ?>
                </div>
            </div>
        </div>
        
        <!-- Items Table -->
        <table style="width: 100%; margin-bottom: 20px; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f0f0f0; border-bottom: 2px solid #333;">
                    <th style="text-align: left; padding: 10px;">Product Description</th>
                    <th style="text-align: center; padding: 10px; width: 80px;">Quantity</th>
                    <th style="text-align: right; padding: 10px; width: 100px;">Unit Price</th>
                    <th style="text-align: right; padding: 10px; width: 120px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 10px;">
                            <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                        </td>
                        <td style="text-align: center; padding: 10px;">
                            <?php echo $item['quantity']; ?>
                        </td>
                        <td style="text-align: right; padding: 10px;">
                            ₱<?php echo formatCurrency($item['unit_price']); ?>
                        </td>
                        <td style="text-align: right; padding: 10px;">
                            ₱<?php echo formatCurrency($item['subtotal']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Summary -->
        <div class="row" style="margin-top: 30px;">
            <div class="col-6"></div>
            <div class="col-6">
                <table style="width: 100%;">
                    <tr>
                        <td style="padding: 10px; text-align: right;"><strong>Subtotal:</strong></td>
                        <td style="padding: 10px; text-align: right; width: 150px;">
                            ₱<?php echo formatCurrency($sale['subtotal'] ?? $sale['total_amount']); ?>
                        </td>
                    </tr>
                    <?php if (isset($sale['vat_percent']) && $sale['vat_percent'] > 0): ?>
                    <tr>
                        <td style="padding: 10px; text-align: right;"><strong>VAT (<?php echo $sale['vat_percent']; ?>%):</strong></td>
                        <td style="padding: 10px; text-align: right;">
                            ₱<?php echo formatCurrency($sale['vat_amount'] ?? 0); ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr style="border-top: 2px solid #333;">
                        <td style="padding: 10px; text-align: right;"><strong>Total Amount:</strong></td>
                        <td style="padding: 10px; text-align: right; width: 150px;">
                            <h5 style="margin: 0;">₱<?php echo formatCurrency($sale['total_amount']); ?></h5>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; text-align: right;"><strong>Amount Paid:</strong></td>
                        <td style="padding: 10px; text-align: right;">
                            ₱<?php echo formatCurrency($sale['amount_paid']); ?>
                        </td>
                    </tr>
                    <?php if ($sale['balance'] > 0): ?>
                        <tr style="background-color: #fff3cd; border-top: 1px solid #ffc107; border-bottom: 1px solid #ffc107;">
                            <td style="padding: 10px; text-align: right;"><strong>Balance Due:</strong></td>
                            <td style="padding: 10px; text-align: right;">
                                <h5 style="margin: 0; color: #ff6b6b;">₱<?php echo formatCurrency($sale['balance']); ?></h5>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr style="background-color: #d4edda; border-top: 1px solid #28a745; border-bottom: 1px solid #28a745;">
                            <td style="padding: 10px; text-align: right;"><strong>Status:</strong></td>
                            <td style="padding: 10px; text-align: right;">
                                <span style="color: #28a745; font-weight: bold;">✓ PAID IN FULL</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        
        <!-- Payment Terms -->
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd;">
            <strong>Payment Terms:</strong> <?php echo htmlspecialchars($sale['payment_terms']); ?><br>
            <?php if (!empty($sale['due_date'])): ?>
                <strong>Due Date:</strong> <?php echo formatDate($sale['due_date']); ?>
                <?php 
                    $today = new DateTime();
                    $due = new DateTime($sale['due_date']);
                    $diff = $due->diff($today);
                    $days_until = $today <= $due ? $diff->days : -$diff->days;
                ?>
                <span style="color: <?php echo $days_until >= 0 ? '#666' : '#d32f2f'; ?>;">
                    (<?php echo $days_until >= 0 ? 'Due in ' . $days_until . ' days' : 'Overdue by ' . abs($days_until) . ' days'; ?>)
                </span>
            <?php endif; ?><br>
            <strong>Payment Method:</strong> <?php echo htmlspecialchars($sale['payment_method']); ?>
            <?php if (!empty($sale['reference_number'])): ?>
                | <strong>Reference:</strong> <?php echo htmlspecialchars($sale['reference_number']); ?>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div style="margin-top: 50px; text-align: center; color: #666; font-size: 12px;">
            <p style="margin: 10px 0;">Thank you for your business!</p>
            <p style="margin: 10px 0;">This is a system-generated receipt. No signature required.</p>
            <p style="margin: 10px 0; border-top: 1px dotted #ddd; padding-top: 10px;">
                Generated: <?php echo date('Y-m-d H:i:s'); ?>
            </p>
        </div>
        
    </div>
</div>

<!-- Print Styles -->
<style media="print">
    body {
        background: white;
        margin: 0;
        padding: 0;
    }
    .card {
        box-shadow: none;
        border: none;
    }
    .row.mb-3 {
        display: none;
    }
    #printContent {
        max-width: 100% !important;
    }
</style>

<?php require_once '../../includes/footer.php'; ?>
