<?php
/**
 * New Sale Form (Multi-Company)
 */

require_once '../../includes/session.php';

requireLogin();
$page_title = 'New Sale';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_sale'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        try {
            // Get inputs
            $company_id = intval($_POST['company_id']);
            $customer_name = $conn->real_escape_string($_POST['customer_name'] ?? 'Walk-in Customer');
            $payment_method = $conn->real_escape_string($_POST['payment_method']);
            $amount_paid = floatval($_POST['amount_paid'] ?? 0);
            $payment_terms = $conn->real_escape_string($_POST['payment_terms']);
            
            // Validate
            if (empty($company_id) || $company_id <= 0) {
                throw new Exception('Company is required.');
            }
            if (empty($payment_method)) {
                throw new Exception('Payment method is required.');
            }
            if ($amount_paid <= 0) {
                throw new Exception('Amount paid must be greater than 0.');
            }
            
            // Check if company exists
            $company_check = "SELECT id FROM companies WHERE id = $company_id AND status = 'Active'";
            $company_result = $conn->query($company_check);
            if (!$company_result || $company_result->num_rows === 0) {
                throw new Exception('Invalid company selected.');
            }
            
            // Get cart items from session
            $cart = $_SESSION['sale_cart'] ?? [];
            if (empty($cart)) {
                throw new Exception('Cart is empty. Add products first.');
            }
            
            // Calculate totals
            $total_amount = 0;
            foreach ($cart as $item) {
                $total_amount += $item['subtotal'];
            }
            
            $balance = $total_amount - $amount_paid;
            $sale_id = generateID('sale');
            $dr_number = generateID('dr');
            $user = getCurrentUser();
            
            // Start transaction
            $conn->begin_transaction();
            
            // Insert sale
            $sale_query = "INSERT INTO sales (sale_id, company_id, customer_name, payment_method, amount_paid, payment_terms, total_amount, balance, dr_number, sold_by) 
                          VALUES ('$sale_id', $company_id, '$customer_name', '$payment_method', $amount_paid, $payment_terms, $total_amount, $balance, '$dr_number', '{$user['username']}')";
            
            if (!$conn->query($sale_query)) {
                throw new Exception('Error creating sale: ' . $conn->error);
            }
            
            // Insert sale items and deduct stock
            foreach ($cart as $item) {
                $product_id = $conn->real_escape_string($item['product_id']);
                $product_name = $conn->real_escape_string($item['product_name']);
                $quantity = intval($item['quantity']);
                $unit_price = floatval($item['unit_price']);
                $subtotal = floatval($item['subtotal']);
                
                // Insert sale item
                $item_query = "INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, subtotal) 
                              VALUES ('$sale_id', '$product_id', '$product_name', $quantity, $unit_price, $subtotal)";
                
                if (!$conn->query($item_query)) {
                    throw new Exception('Error inserting sale item: ' . $conn->error);
                }
                
                // Deduct stock from products
                $stock_update = "UPDATE products SET stock = stock - $quantity WHERE product_id = '$product_id'";
                if (!$conn->query($stock_update)) {
                    throw new Exception('Error updating stock: ' . $conn->error);
                }
                
                // Log stock movement as SALE
                $transaction_id = 'TXN' . date('YmdHis') . rand(1000, 9999);
                $movement_query = "INSERT INTO stock_movements (transaction_id, product_id, product_name, type, quantity, remarks, performed_by) 
                                  VALUES ('$transaction_id', '$product_id', '$product_name', 'STOCK OUT', $quantity, 'Sale: $sale_id', '{$user['username']}')";
                $conn->query($movement_query);
            }
            
            // Log activity
            logActivity($user['username'], 'CREATE SALE', $sale_id, $customer_name, count($cart), "Sale completed - Total: ₱$total_amount");
            
            // Commit transaction
            $conn->commit();
            
            // Clear cart
            unset($_SESSION['sale_cart']);
            
            // Success - redirect to sale details or receipt
            header('Location: index.php?success=sale_created&sale_id=' . urlencode($sale_id));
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
if ($companies_result && $companies_result->num_rows > 0) {
    while ($row = $companies_result->fetch_assoc()) {
        $companies[] = $row;
    }
}

// Get active products for cart
$products_query = "SELECT product_id, name, category, stock, unit_price FROM products WHERE status = 'Active' AND stock > 0 ORDER BY name";
$products_result = $conn->query($products_query);
$products = [];
if ($products_result && $products_result->num_rows > 0) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}

$cart = $_SESSION['sale_cart'] ?? [];
$cart_total = 0;
foreach ($cart as $item) {
    $cart_total += $item['subtotal'];
}
?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="bi bi-cart-plus"></i> Create New Sale</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Sales
        </a>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <strong>Error!</strong> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- LEFT: Sale Form -->
    <div class="col-md-7">
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Sale Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="saleForm">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    
                    <!-- Company Selection -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Company <span class="text-danger">*</span></strong></label>
                        <select name="company_id" class="form-select" required>
                            <option value="">-- Select Company --</option>
                            <?php foreach ($companies as $company): ?>
                                <option value="<?php echo $company['id']; ?>">
                                    [<?php echo htmlspecialchars($company['company_code']); ?>] <?php echo htmlspecialchars($company['company_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Customer Name -->
                    <div class="mb-3">
                        <label class="form-label">Customer Name (Optional)</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="Walk-in Customer" maxlength="255">
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Payment Method <span class="text-danger">*</span></strong></label>
                        <select name="payment_method" class="form-select" required>
                            <option value="">-- Select Payment Method --</option>
                            <option value="Cash">💵 Cash</option>
                            <option value="GCash">📱 GCash</option>
                            <option value="Bank Transfer">🏦 Bank Transfer</option>
                        </select>
                    </div>
                    
                    <!-- Payment Terms -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Payment Terms <span class="text-danger">*</span></strong></label>
                        <select name="payment_terms" class="form-select" required>
                            <option value="">-- Select Payment Terms --</option>
                            <option value="Full Payment">Full Payment</option>
                            <option value="Partial Payment">Partial Payment</option>
                        </select>
                    </div>
                    
                    <!-- Amount Paid -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Amount Paid <span class="text-danger">*</span></strong></label>
                        <div class="input-group">
                            <span class="input-group-text">₱</span>
                            <input type="number" name="amount_paid" class="form-control" placeholder="0.00" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Cart Summary -->
                    <div class="mb-3">
                        <h6>Sale Summary</h6>
                        <div class="alert alert-info mb-0">
                            <strong>Total Amount:</strong> <span class="float-end">₱<?php echo formatCurrency($cart_total); ?></span><br>
                            <strong>Items in Cart:</strong> <span class="float-end"><?php echo count($cart); ?> items</span>
                        </div>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-grid gap-2">
                        <button type="submit" name="save_sale" class="btn btn-success btn-lg" <?php echo empty($cart) ? 'disabled' : ''; ?>>
                            <i class="bi bi-check-circle"></i> Complete Sale
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- RIGHT: Shopping Cart -->
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-bag"></i> Shopping Cart (<?php echo count($cart); ?>)</h5>
            </div>
            <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                <?php if (!empty($cart)): ?>
                    <table class="table table-sm">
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
                                        <small><?php echo htmlspecialchars($item['product_name']); ?></small>
                                    </td>
                                    <td>
                                        <small><?php echo $item['quantity']; ?></small>
                                    </td>
                                    <td>
                                        <small>₱<?php echo formatCurrency($item['unit_price']); ?></small>
                                    </td>
                                    <td>
                                        <small><strong>₱<?php echo formatCurrency($item['subtotal']); ?></strong></small>
                                    </td>
                                    <td>
                                        <a href="?action=remove_item&idx=<?php echo $idx; ?>" class="btn btn-sm btn-danger" title="Remove">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <td colspan="3"><strong>TOTAL</strong></td>
                                <td><strong>₱<?php echo formatCurrency($cart_total); ?></strong></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                    <a href="?action=clear_cart" class="btn btn-sm btn-warning w-100" onclick="return confirm('Clear cart?');">
                        <i class="bi bi-trash"></i> Clear Cart
                    </a>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> Cart is empty. Add products below.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Add Products -->
        <div class="card shadow mt-3">
            <div class="card-header bg-warning">
                <h6 class="mb-0"><i class="bi bi-box"></i> Add Products</h6>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (!empty($products)): ?>
                    <table class="table table-sm table-hover">
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <small>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                            Stock: <?php echo $product['stock']; ?> | Price: ₱<?php echo formatCurrency($product['unit_price']); ?>
                                        </small>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-primary" onclick="addToCart('<?php echo htmlspecialchars($product['product_id']); ?>', '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['unit_price']; ?>, <?php echo $product['stock']; ?>)">
                                            Add
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        No products available for sale.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function addToCart(productId, productName, price, stock) {
    const quantity = prompt(`How many ${productName} to add? (Available: ${stock})`, '1');
    
    if (quantity === null) return;
    
    const qty = parseInt(quantity);
    if (isNaN(qty) || qty <= 0) {
        alert('Invalid quantity');
        return;
    }
    
    if (qty > stock) {
        alert(`Only ${stock} available`);
        return;
    }
    
    // Add to cart via AJAX
    fetch('?action=add_to_cart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `product_id=${productId}&quantity=${qty}&unit_price=${price}`
    })
    .then(response => response.text())
    .then(data => {
        window.location.reload();
    });
}
</script>

<?php 

// Handle cart actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'add_to_cart' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $product_id = $_POST['product_id'] ?? '';
        $quantity = intval($_POST['quantity'] ?? 0);
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        
        if (!empty($product_id) && $quantity > 0) {
            // Get product name
            $prod_query = "SELECT name FROM products WHERE product_id = '$product_id' AND status = 'Active'";
            $prod_result = $conn->query($prod_query);
            if ($prod_result && $prod_result->num_rows > 0) {
                $product = $prod_result->fetch_assoc();
                
                // Check if already in cart
                if (!isset($_SESSION['sale_cart'])) {
                    $_SESSION['sale_cart'] = [];
                }
                
                $found = false;
                foreach ($_SESSION['sale_cart'] as &$item) {
                    if ($item['product_id'] === $product_id) {
                        $item['quantity'] += $quantity;
                        $item['subtotal'] = $item['quantity'] * $item['unit_price'];
                        $found = true;
                        break;
                    }
                }
                
                if (!$found) {
                    $_SESSION['sale_cart'][] = [
                        'product_id' => $product_id,
                        'product_name' => $product['name'],
                        'quantity' => $quantity,
                        'unit_price' => $unit_price,
                        'subtotal' => $quantity * $unit_price
                    ];
                }
            }
        }
        exit;
    }
    
    if ($action === 'remove_item') {
        $idx = intval($_GET['idx'] ?? -1);
        if ($idx >= 0 && isset($_SESSION['sale_cart'][$idx])) {
            array_splice($_SESSION['sale_cart'], $idx, 1);
        }
        header('Location: ?');
        exit;
    }
    
    if ($action === 'clear_cart') {
        unset($_SESSION['sale_cart']);
        header('Location: ?');
        exit;
    }
}

require_once '../../includes/footer.php'; 
?>
