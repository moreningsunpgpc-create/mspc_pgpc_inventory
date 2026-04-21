<?php
/**
 * New Sales Form - Create Sale Transaction
 * Multi-Company with Shopping Cart & Negotiated Pricing
 */

require_once '../../includes/session.php';

requireLogin();
$page_title = 'Create New Sale';

$error = '';
$success = '';

// Handle cart actions BEFORE any output
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'remove_item') {
        $idx = intval($_GET['idx'] ?? -1);
        if ($idx >= 0 && isset($_SESSION['sale_cart'][$idx])) {
            array_splice($_SESSION['sale_cart'], $idx, 1);
        }
        header('Location: create.php');
        exit;
    }
    
    if ($action === 'clear_cart') {
        unset($_SESSION['sale_cart']);
        header('Location: create.php');
        exit;
    }
}

// Handle AJAX add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $product_id = $_POST['product_id'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $quantity = intval($_POST['quantity'] ?? 0);
    $negotiated_price = floatval($_POST['negotiated_price'] ?? 0);
    
    if (!empty($product_id) && $quantity > 0 && $negotiated_price > 0) {
        if (!isset($_SESSION['sale_cart'])) {
            $_SESSION['sale_cart'] = [];
        }
        
        // Check if already in cart
        $found = false;
        foreach ($_SESSION['sale_cart'] as &$item) {
            if ($item['product_id'] === $product_id) {
                $item['quantity'] += $quantity;
                $item['subtotal'] = $item['quantity'] * $negotiated_price;
                $item['negotiated_price'] = $negotiated_price;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $_SESSION['sale_cart'][] = [
                'product_id' => $product_id,
                'product_name' => $product_name,
                'quantity' => $quantity,
                'negotiated_price' => $negotiated_price,
                'subtotal' => $quantity * $negotiated_price
            ];
        }
    }
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_sale'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            // Get form inputs
            $company_id = intval($_POST['company_id'] ?? 0);
            $customer_name = trim($conn->real_escape_string($_POST['customer_name'] ?? ''));
            $payment_method = $conn->real_escape_string($_POST['payment_method'] ?? '');
            $payment_terms = $conn->real_escape_string($_POST['payment_terms'] ?? '');
            $due_date = trim($_POST['due_date'] ?? '');
            $reference_number = $conn->real_escape_string($_POST['reference_number'] ?? '');
            $amount_paid = floatval($_POST['amount_paid'] ?? 0);
            $vat_percent = floatval($_POST['vat_percent'] ?? 0);
            
            // Validate inputs
            if ($company_id <= 0) throw new Exception('Company is required.');
            if (empty($customer_name)) throw new Exception('Customer name is required.');
            if (empty($payment_method)) throw new Exception('Payment method is required.');
            if (empty($payment_terms)) throw new Exception('Payment terms is required.');
            if ($payment_terms === 'Credit Terms' && empty($due_date)) {
                throw new Exception('Due date is required when Credit Terms is selected. Please select a date.');
            }
            if ($amount_paid < 0) throw new Exception('Amount paid cannot be negative.');
            
            // Verify company exists
            $company_check = "SELECT id FROM companies WHERE id = $company_id AND status = 'Active'";
            if (!$conn->query($company_check)->num_rows) {
                throw new Exception('Invalid company selected.');
            }
            
            // Get cart from session
            $cart = $_SESSION['sale_cart'] ?? [];
            if (empty($cart)) {
                throw new Exception('Cart is empty. Add at least one product.');
            }
            
            // Calculate totals
            $subtotal = 0;
            foreach ($cart as $item) {
                $subtotal += floatval($item['subtotal']);
            }
            
            // Calculate VAT
            $vat_amount = ($subtotal * $vat_percent) / 100;
            $total_amount = $subtotal + $vat_amount;
            
            $balance = $total_amount - $amount_paid;
            
            // Generate IDs
            $sale_id = generateID('sale');
            $dr_number = generateID('dr');
            $user = getCurrentUser();
            
            // Start transaction
            $conn->begin_transaction();
            
            // Insert sale
            $due_date_sql = !empty($due_date) ? "'$due_date'" : 'NULL';
            $sale_query = "INSERT INTO sales 
                          (sale_id, company_id, customer_name, payment_method, payment_terms, due_date,
                           reference_number, amount_paid, subtotal, vat_percent, vat_amount, total_amount, balance, dr_number, sold_by) 
                          VALUES 
                          ('$sale_id', $company_id, '$customer_name', '$payment_method', '$payment_terms', $due_date_sql,
                           '$reference_number', $amount_paid, $subtotal, $vat_percent, $vat_amount, $total_amount, $balance, '$dr_number', '{$user['username']}')";
            
            if (!$conn->query($sale_query)) {
                throw new Exception('Error creating sale: ' . $conn->error);
            }
            
            // Insert sale items and deduct stock
            foreach ($cart as $item) {
                $product_id = $conn->real_escape_string($item['product_id']);
                $product_name = $conn->real_escape_string($item['product_name']);
                $quantity = intval($item['quantity']);
                $negotiated_price = floatval($item['negotiated_price']);
                $subtotal = floatval($item['subtotal']);
                
                // Insert sale item
                $item_query = "INSERT INTO sale_items 
                              (sale_id, product_id, product_name, quantity, unit_price, subtotal) 
                              VALUES 
                              ('$sale_id', '$product_id', '$product_name', $quantity, $negotiated_price, $subtotal)";
                
                if (!$conn->query($item_query)) {
                    throw new Exception('Error inserting sale item: ' . $conn->error);
                }
                
                // Get current stock BEFORE update
                $stock_check = "SELECT stock FROM products WHERE product_id = '$product_id'";
                $stock_result = $conn->query($stock_check);
                $stock_row = $stock_result->fetch_assoc();
                $previous_stock = intval($stock_row['stock']);
                $new_stock = $previous_stock - $quantity;
                
                // Update stock (SHARED inventory)
                $stock_update = "UPDATE products SET stock = stock - $quantity WHERE product_id = '$product_id'";
                if (!$conn->query($stock_update)) {
                    throw new Exception('Error updating stock: ' . $conn->error);
                }
                
                // Log stock movement with FROM/TO details
                $transaction_id = 'TXN' . date('YmdHis') . rand(1000, 9999);
                $movement_remarks = 'FROM ' . $previous_stock . ' TO ' . $new_stock . ' | Sale: ' . $sale_id . ' - ' . $customer_name;
                $movement_remarks_escaped = $conn->real_escape_string($movement_remarks);
                
                $movement_query = "INSERT INTO stock_movements 
                                  (transaction_id, product_id, product_name, type, quantity, remarks, performed_by) 
                                  VALUES 
                                  ('$transaction_id', '$product_id', '$product_name', 'STOCK OUT', 
                                   $quantity, '$movement_remarks_escaped', '{$user['username']}')";
                $conn->query($movement_query);
                
                // Log individual product stock movement in activity log
                logActivity(
                    $user['username'],
                    'STOCK OUT',
                    $product_id,
                    $product_name,
                    $quantity,
                    "FROM " . number_format($previous_stock) . "pcs TO " . number_format($new_stock) . "pcs | Sale ID: $sale_id"
                );
            }
            
            // Log sale activity
            logActivity(
                $user['username'], 
                'CREATE SALE', 
                $sale_id, 
                $customer_name, 
                count($cart),
                "Sale completed - Total: ₱" . number_format($total_amount, 2) . " | DR: $dr_number"
            );
            
            // Commit transaction
            $conn->commit();
            
            // Clear cart
            unset($_SESSION['sale_cart']);
            
            // Redirect to receipt
            header('Location: receipt.php?sale_id=' . urlencode($sale_id));
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';

// Get companies
$companies_query = "SELECT id, company_code, company_name FROM companies WHERE status = 'Active' ORDER BY company_name";
$companies_result = $conn->query($companies_query);
$companies = [];
while ($row = $companies_result->fetch_assoc()) {
    $companies[] = $row;
}

// Get active products
$products_query = "SELECT product_id, name, category, stock FROM products 
                   WHERE status = 'Active' AND stock > 0 ORDER BY name";
$products_result = $conn->query($products_query);
$products = [];
while ($row = $products_result->fetch_assoc()) {
    $products[] = $row;
}

// Get cart
$cart = $_SESSION['sale_cart'] ?? [];
$cart_total = 0;
foreach ($cart as $item) {
    $cart_total += floatval($item['subtotal']);
}

?>

<div class="row mb-3">
    <div class="col-md-10">
        <h2><i class="bi bi-cart-plus"></i> Create New Sale</h2>
    </div>
    <div class="col-md-2 text-end">
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" id="saleForm">
    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
    
    <div class="row">
        <!-- LEFT: Sale Form -->
        <div class="col-lg-7">
            <!-- Sale Information Card -->
            <div class="card shadow mb-3">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Sale Information</h6>
                </div>
                <div class="card-body">
                    <!-- Company -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Company <span class="text-danger">*</span></strong></label>
                        <select name="company_id" class="form-select" required>
                            <option value="">-- Select Company --</option>
                            <?php foreach ($companies as $company): ?>
                                <option value="<?php echo $company['id']; ?>">
                                    [<?php echo htmlspecialchars($company['company_code']); ?>] 
                                    <?php echo htmlspecialchars($company['company_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Customer Name -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Customer Name <span class="text-danger">*</span></strong></label>
                        <input type="text" name="customer_name" class="form-control" placeholder="Full customer name" required maxlength="255">
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Payment Method <span class="text-danger">*</span></strong></label>
                        <select name="payment_method" class="form-select" required id="paymentMethod">
                            <option value="">-- Select Payment Method --</option>
                            <option value="Cash">💵 Cash</option>
                            <option value="GCash">📱 GCash</option>
                            <option value="Bank Transfer">🏦 Bank Transfer</option>
                        </select>
                    </div>
                    
                    <!-- Reference Number (for GCash/Bank Transfer) -->
                    <div class="mb-3" id="referenceField" style="display:none;">
                        <label class="form-label">Reference Number</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="GCash/Bank Transaction ID">
                    </div>
                    
                    <!-- Payment Terms -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Payment Terms <span class="text-danger">*</span></strong></label>
                        <select name="payment_terms" class="form-select" required id="paymentTerms" onchange="toggleDueDateField()">
                            <option value="">-- Select Payment Terms --</option>
                            <option value="Full Payment">✅ Full Payment</option>
                            <option value="Cash">💰 Cash (Due upon receipt)</option>
                            <option value="Partial Payment">Partial Payment</option>
                            <option value="Credit Terms">📅 Credit Terms</option>
                        </select>
                    </div>
                    
                    <!-- Due Date (appears when Credit Terms selected) -->
                    <div class="mb-3" id="dueDateField" style="display:none;">
                        <label class="form-label"><strong>Due Date <span class="text-danger">*</span></strong></label>
                        <input type="date" name="due_date" class="form-control" id="dueDate" onchange="calculateDaysDifference()">
                        <small class="text-muted" id="daysDifference"></small>
                    </div>
                </div>
            </div>
            
            <!-- Add Products Card -->
            <div class="card shadow">
                <div class="card-header bg-warning">
                    <h6 class="mb-0"><i class="bi bi-box"></i> Add Products</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Select Product <span class="text-danger">*</span></strong></label>
                        <select id="productSelect" class="form-select" onchange="loadProductDetails()">
                            <option value="">-- Choose Product --</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo htmlspecialchars($product['product_id']); ?>" 
                                        data-stock="<?php echo $product['stock']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?> 
                                    (Stock: <?php echo $product['stock']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <!-- Negotiated Price (Editable) -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><strong>Negotiated Price <span class="text-danger">*</span></strong></label>
                            <input type="number" class="form-control" id="negotiatedPrice" step="0.01" min="0" placeholder="0.00">
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Current Stock (Read-only) -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Current Stock</label>
                            <input type="number" class="form-control" id="currentStock" readonly>
                        </div>
                        
                        <!-- Quantity -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><strong>Quantity <span class="text-danger">*</span></strong></label>
                            <input type="number" class="form-control" id="quantity" step="1" min="1" placeholder="1">
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button type="button" class="btn btn-primary btn-lg" onclick="addToCart()">
                            <i class="bi bi-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- RIGHT: Cart & Summary -->
        <div class="col-lg-5">
            <!-- Shopping Cart -->
            <div class="card shadow mb-3">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-bag"></i> Shopping Cart (<?php echo count($cart); ?> items)</h6>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php if (!empty($cart)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Qty</th>
                                        <th>Price</th>
                                        <th>Subtotal</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart as $idx => $item): ?>
                                        <tr>
                                            <td>
                                                <small><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></small>
                                            </td>
                                            <td>
                                                <small><?php echo $item['quantity']; ?></small>
                                            </td>
                                            <td>
                                                <small>₱<?php echo formatCurrency($item['negotiated_price']); ?></small>
                                            </td>
                                            <td>
                                                <small><strong>₱<?php echo formatCurrency($item['subtotal']); ?></strong></small>
                                            </td>
                                            <td>
                                                <a href="?action=remove_item&idx=<?php echo $idx; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove item?');">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="?action=clear_cart" class="btn btn-sm btn-warning" onclick="return confirm('Clear entire cart?');">
                                <i class="bi bi-trash"></i> Clear Cart
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> Cart is empty. Add products above.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Payment Summary Card -->
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0"><i class="bi bi-wallet2"></i> Payment Summary</h6>
                </div>
                <div class="card-body">
                    <!-- Total Amount -->
                    <div class="row mb-2">
                        <div class="col-6">
                            <small class="text-muted">Subtotal</small>
                        </div>
                        <div class="col-6 text-end">
                            <h6 id="subtotal">₱<?php echo formatCurrency($cart_total); ?></h6>
                        </div>
                    </div>
                    
                    <!-- VAT -->
                    <div class="mb-3">
                        <div class="row">
                            <div class="col-6">
                                <label class="form-label"><strong>VAT (%)</strong></label>
                            </div>
                            <div class="col-6">
                                <div class="input-group input-group-sm">
                                    <input type="number" name="vat_percent" class="form-control" id="vatPercent" 
                                           step="0.01" min="0" max="100" value="0" onchange="calculateVAT()">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- VAT Amount -->
                    <div class="row mb-2">
                        <div class="col-6">
                            <small class="text-muted">VAT Amount</small>
                        </div>
                        <div class="col-6 text-end">
                            <h6 id="vatAmount">₱0.00</h6>
                        </div>
                    </div>
                    
                    <!-- Total Amount (with VAT) -->
                    <div class="row mb-2" style="border-top: 2px solid #dee2e6; padding-top: 10px;">
                        <div class="col-6">
                            <strong>Total Amount</strong>
                        </div>
                        <div class="col-6 text-end">
                            <h6 id="totalAmount" style="color: #007bff;">₱<?php echo formatCurrency($cart_total); ?></h6>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Amount Paid -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Amount Paid <span class="text-danger">*</span></strong></label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input type="number" name="amount_paid" class="form-control" id="amountPaid" 
                                   step="0.01" min="0" value="0" onchange="calculateBalance()" required>
                        </div>
                    </div>
                    
                    <!-- Balance -->
                    <div class="row mb-3">
                        <div class="col-6">
                            <small class="text-muted">Balance Due</small>
                        </div>
                        <div class="col-6 text-end">
                            <h5 id="balance">₱<?php echo formatCurrency($cart_total); ?></h5>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Payment Terms Display -->
                    <div class="alert alert-light">
                        <small class="text-muted">Payment Terms:</small><br>
                        <strong id="termsDisplay">-</strong>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" name="complete_sale" class="btn btn-success btn-lg w-100" 
                            onclick="return validateFormBeforeSubmit()"
                            <?php echo empty($cart) ? 'disabled' : ''; ?>>
                        <i class="bi bi-check-circle"></i> Complete Sale & Print Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
// Format currency
function formatCurrency(value) {
    return parseFloat(value).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

// Load product details
function loadProductDetails() {
    const select = document.getElementById('productSelect');
    const option = select.options[select.selectedIndex];
    
    if (!option.value) {
        document.getElementById('negotiatedPrice').value = '';
        document.getElementById('currentStock').value = '';
        document.getElementById('quantity').value = '1';
        return;
    }
    
    const stock = parseInt(option.dataset.stock);
    
    document.getElementById('negotiatedPrice').value = '';
    document.getElementById('currentStock').value = stock;
    document.getElementById('quantity').value = '1';
}

// Save form data to localStorage
function saveFormData() {
    const formData = {
        company_id: document.querySelector('select[name="company_id"]').value,
        customer_name: document.querySelector('input[name="customer_name"]').value,
        payment_method: document.querySelector('select[name="payment_method"]').value,
        payment_terms: document.querySelector('select[name="payment_terms"]').value,
        due_date: document.querySelector('input[name="due_date"]').value,
        reference_number: document.querySelector('input[name="reference_number"]').value,
        vat_percent: document.getElementById('vatPercent').value,
        amount_paid: document.getElementById('amountPaid').value
    };
    localStorage.setItem('saleFormData', JSON.stringify(formData));
}

// Restore form data from localStorage
function restoreFormData() {
    const saved = localStorage.getItem('saleFormData');
    if (saved) {
        const formData = JSON.parse(saved);
        document.querySelector('select[name="company_id"]').value = formData.company_id;
        document.querySelector('input[name="customer_name"]').value = formData.customer_name;
        document.querySelector('select[name="payment_method"]').value = formData.payment_method;
        document.querySelector('select[name="payment_terms"]').value = formData.payment_terms;
        document.querySelector('input[name="due_date"]').value = formData.due_date || '';
        document.querySelector('input[name="reference_number"]').value = formData.reference_number;
        document.getElementById('vatPercent').value = formData.vat_percent || 0;
        document.getElementById('amountPaid').value = formData.amount_paid;
        localStorage.removeItem('saleFormData');
        
        // Update payment terms display and recalculate VAT
        document.getElementById('termsDisplay').textContent = formData.payment_terms || '-';
        calculateVAT();
        
        // Restore payment method reference field visibility
        if (formData.payment_method === 'GCash' || formData.payment_method === 'Bank Transfer') {
            document.getElementById('referenceField').style.display = 'block';
        }
        
        // If due_date was set, make sure the field stays visible
        if (formData.due_date) {
            document.getElementById('dueDateField').style.display = 'block';
            calculateDaysDifference();
        }
    }
}

// Add to cart
function addToCart() {
    const productSelect = document.getElementById('productSelect');
    const productId = productSelect.value;
    const productName = productSelect.options[productSelect.selectedIndex].text;
    const negotiatedPrice = parseFloat(document.getElementById('negotiatedPrice').value);
    const quantity = parseInt(document.getElementById('quantity').value);
    const currentStock = parseInt(document.getElementById('currentStock').value);
    
    if (!productId) {
        alert('Please select a product');
        return;
    }
    
    if (negotiatedPrice <= 0) {
        alert('Price must be greater than 0');
        return;
    }
    
    if (quantity <= 0) {
        alert('Quantity must be at least 1');
        return;
    }
    
    if (quantity > currentStock) {
        alert('Quantity cannot exceed available stock (' + currentStock + ')');
        return;
    }
    
    // Save form data before reload
    saveFormData();
    
    // Submit via AJAX
    const formData = new FormData();
    formData.append('action', 'add_to_cart');
    formData.append('product_id', productId);
    formData.append('product_name', productName.split('(')[0].trim());
    formData.append('quantity', quantity);
    formData.append('negotiated_price', negotiatedPrice);
    
    fetch('?', {
        method: 'POST',
        body: formData
    }).then(() => {
        // Clear product selection fields only
        document.getElementById('productSelect').value = '';
        document.getElementById('negotiatedPrice').value = '';
        document.getElementById('currentStock').value = '';
        document.getElementById('quantity').value = '1';
        
        location.reload();
    }).catch(err => alert('Error: ' + err));
}

// Calculate VAT
function calculateVAT() {
    const subtotal = parseFloat('<?php echo $cart_total; ?>');
    const vatPercent = parseFloat(document.getElementById('vatPercent').value) || 0;
    const vatAmount = (subtotal * vatPercent) / 100;
    const totalAmount = subtotal + vatAmount;
    
    // Update VAT amount display
    document.getElementById('vatAmount').textContent = '₱' + formatCurrency(vatAmount);
    
    // Update total amount display
    document.getElementById('totalAmount').textContent = '₱' + formatCurrency(totalAmount);
    
    // Update balance
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const balance = totalAmount - amountPaid;
    document.getElementById('balance').textContent = '₱' + formatCurrency(balance);
}

// Calculate balance
function calculateBalance() {
    const subtotal = parseFloat('<?php echo $cart_total; ?>');
    const vatPercent = parseFloat(document.getElementById('vatPercent').value) || 0;
    const vatAmount = (subtotal * vatPercent) / 100;
    const totalAmount = subtotal + vatAmount;
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const balance = totalAmount - amountPaid;
    
    document.getElementById('balance').textContent = '₱' + formatCurrency(balance);
}

// Update payment terms display
document.getElementById('saleForm').addEventListener('change', function(e) {
    if (e.target.name === 'payment_terms') {
        document.getElementById('termsDisplay').textContent = e.target.value || '-';
    }
});

// Toggle reference field for GCash/Bank Transfer
document.getElementById('paymentMethod').addEventListener('change', function() {
    const refField = document.getElementById('referenceField');
    if (this.value === 'GCash' || this.value === 'Bank Transfer') {
        refField.style.display = 'block';
    } else {
        refField.style.display = 'none';
    }
});

// Toggle due date field when payment terms changes
function toggleDueDateField() {
    const paymentTerms = document.getElementById('paymentTerms').value;
    const dueDateField = document.getElementById('dueDateField');
    const dueDate = document.querySelector('input[name="due_date"]');
    
    if (paymentTerms === 'Credit Terms') {
        dueDateField.style.display = 'block';
        dueDate.required = true;
        
        // Only set default due date if currently empty (don't override user's selection)
        if (!dueDate.value) {
            const today = new Date();
            const thirtyDaysLater = new Date(today.getTime() + 30 * 24 * 60 * 60 * 1000);
            dueDate.value = thirtyDaysLater.toISOString().split('T')[0];
            calculateDaysDifference();
        }
    } else {
        dueDateField.style.display = 'none';
        dueDate.required = false;
        dueDate.value = '';
        document.getElementById('daysDifference').textContent = '';
    }
}

// Calculate days difference from today to due date
function calculateDaysDifference() {
    const dueDate = document.querySelector('input[name="due_date"]').value;
    if (!dueDate) {
        document.getElementById('daysDifference').textContent = '';
        return;
    }
    
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    const due = new Date(dueDate);
    due.setHours(0, 0, 0, 0);
    
    const diffTime = due - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    let message = '';
    if (diffDays < 0) {
        message = `⚠️ Due date is ${Math.abs(diffDays)} days in the past`;
    } else if (diffDays === 0) {
        message = '📅 Due date is today';
    } else if (diffDays === 1) {
        message = '📅 Due date is tomorrow';
    } else {
        message = `📅 Due in ${diffDays} days`;
    }
    
    document.getElementById('daysDifference').textContent = message;
}

// Validate form before submission
function validateFormBeforeSubmit() {
    const paymentTerms = document.getElementById('paymentTerms').value;
    const dueDate = document.querySelector('input[name="due_date"]').value;
    const company = document.querySelector('select[name="company_id"]').value;
    const customer = document.querySelector('input[name="customer_name"]').value;
    const paymentMethod = document.querySelector('select[name="payment_method"]').value;
    
    // Check required fields
    if (!company) {
        alert('❌ Please select a company.');
        return false;
    }
    if (!customer) {
        alert('❌ Please enter customer name.');
        return false;
    }
    if (!paymentMethod) {
        alert('❌ Please select a payment method.');
        return false;
    }
    if (!paymentTerms) {
        alert('❌ Please select payment terms.');
        return false;
    }
    
    // Check due date for Credit Terms
    if (paymentTerms === 'Credit Terms' && !dueDate) {
        alert('❌ Please select a due date for Credit Terms.\n\nNote: The system should have set a default date. If not, please select a date in the "Due Date" field above.');
        document.querySelector('input[name="due_date"]').focus();
        return false;
    }
    
    return true;
}

// Prevent negative amount paid
document.getElementById('amountPaid').addEventListener('change', function() {
    if (parseFloat(this.value) < 0) {
        this.value = '0';
    }
});

// Restore form data on page load
document.addEventListener('DOMContentLoaded', function() {
    restoreFormData();
    
    // Make sure due date field is shown if Credit Terms is already selected
    setTimeout(function() {
        const paymentTerms = document.getElementById('paymentTerms').value;
        if (paymentTerms === 'Credit Terms') {
            toggleDueDateField();
        }
    }, 50);
});
</script>

<?php require_once '../../includes/footer.php'; ?>
