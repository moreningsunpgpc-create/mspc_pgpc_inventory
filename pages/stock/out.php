<?php
/**
 * Stock OUT Page
 * Remove inventory from products
 */

require_once '../../includes/session.php';

requireLogin();
$page_title = 'Stock OUT';

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $product_id = trim($_POST['product_id'] ?? '');
        $quantity = trim($_POST['quantity'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');
        
        // Validation
        if (empty($product_id)) {
            $error = 'Please select a product.';
        } elseif (!is_numeric($quantity) || (int)$quantity <= 0) {
            $error = 'Quantity must be greater than 0.';
        } else {
            // Get product details
            $product_id_escaped = $conn->real_escape_string($product_id);
            $product_query = "SELECT * FROM products WHERE product_id = '$product_id_escaped' AND status = 'Active'";
            $product_result = $conn->query($product_query);
            
            if (!$product_result || $product_result->num_rows === 0) {
                $error = 'Product not found or inactive.';
            } else {
                $product = $product_result->fetch_assoc();
                $quantity = (int)$quantity;
                
                // Validation: Cannot remove more than available stock
                if ($quantity > $product['stock']) {
                    $error = "Insufficient stock. Available: {$product['stock']}, Requested: $quantity";
                } else {
                    $remarks = $conn->real_escape_string($remarks);
                    
                    // Generate transaction ID
                    $transaction_id = 'TXN' . date('YmdHis') . rand(1000, 9999);
                    
                    // Update product stock
                    $new_stock = $product['stock'] - $quantity;
                    $update_query = "UPDATE products SET stock = $new_stock WHERE product_id = '$product_id_escaped'";
                    
                    if ($conn->query($update_query)) {
                        // Insert stock movement with FROM/TO format
                        $movement_remarks = 'FROM ' . $product['stock'] . ' TO ' . $new_stock;
                        if (!empty($remarks)) {
                            $movement_remarks .= ' | ' . $remarks;
                        }
                        $movement_remarks_escaped = $conn->real_escape_string($movement_remarks);
                        
                        $movement_query = "INSERT INTO stock_movements 
                                          (transaction_id, product_id, product_name, type, quantity, remarks, performed_by, created_at)
                                          VALUES ('$transaction_id', '$product_id_escaped', '{$product['name']}', 'STOCK OUT', $quantity, '$movement_remarks_escaped', '{$_SESSION['username']}', NOW())";
                        
                        if ($conn->query($movement_query)) {
                            // Log activity
                            $user = getCurrentUser();
                            logActivity(
                                $user['username'],
                                'STOCK OUT',
                                $product_id,
                                $product['name'],
                                $quantity,
                                "FROM " . number_format($product['stock']) . "pcs TO " . number_format($new_stock) . "pcs | TXN: $transaction_id | Remarks: " . ($remarks ?: 'None')
                            );
                            
                            header('Location: movements.php?success=stock_out&txn=' . urlencode($transaction_id));
                            exit;
                        } else {
                            $error = 'Error recording stock movement: ' . $conn->error;
                            // Rollback stock update
                            $conn->query("UPDATE products SET stock = {$product['stock']} WHERE product_id = '$product_id_escaped'");
                        }
                    } else {
                        $error = 'Error updating stock: ' . $conn->error;
                    }
                }
            }
        }
    }
}

// NOW include header after form processing
require_once '../../includes/header.php';

// Get active products for dropdown
$products_query = "SELECT product_id, name, stock FROM products WHERE status = 'Active' ORDER BY name ASC";
$products_result = $conn->query($products_query);
$products = [];
if ($products_result && $products_result->num_rows > 0) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-dash-square"></i> Stock OUT</h2>
        <p class="text-muted">Remove inventory from your products</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Stock OUT Form</h5>
            </div>
            <div class="card-body">
                <form method="POST" id="stockOutForm">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    
                    <!-- Product Search -->
                    <div class="mb-3" style="position: relative;">
                        <label for="product_search" class="form-label">Search Product <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="product_search" placeholder="Click or type to search..." autocomplete="off">
                        <div id="product_search_results" style="display: none;"></div>
                        
                        <!-- Hidden input to store selected product_id -->
                        <input type="hidden" id="product_id" name="product_id" required>
                        
                        <!-- Selected Product Display -->
                        <div id="selected_product_display" class="alert alert-info mt-3" style="display: none;">
                            <small><strong>Selected:</strong> <span id="selected_product_name"></span></small>
                        </div>
                    </div>
                    
                    <!-- Current Stock and Quantity -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="current_stock" class="form-label">Current Stock</label>
                            <input type="number" class="form-control" id="current_stock" 
                                   placeholder="0" disabled readonly>
                            <small class="text-muted">Maximum quantity you can remove</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="quantity" class="form-label">Quantity to Remove <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   placeholder="0" min="1" required value="<?php echo isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : ''; ?>">
                        </div>
                    </div>
                    
                    <!-- Remarks -->
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks / Reason</label>
                        <textarea class="form-control" id="remarks" name="remarks" 
                                  rows="3" placeholder="Enter reason for stock removal (e.g., damaged, sold, return to supplier)"><?php echo isset($_POST['remarks']) ? htmlspecialchars($_POST['remarks']) : ''; ?></textarea>
                        <small class="text-muted">Required - for audit trail</small>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-dash-circle"></i> Remove Stock
                        </button>
                        <a href="movements.php" class="btn btn-secondary">
                            <i class="bi bi-list"></i> View History
                        </a>
                        <a href="../stock-movements.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Info Card -->
    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Stock OUT</strong> removes inventory when:</p>
                <ul class="small">
                    <li>Selling products</li>
                    <li>Damaged goods</li>
                    <li>Return to supplier</li>
                    <li>Stock adjustment</li>
                </ul>
                
                <hr>
                
                <p class="text-danger small"><strong>⚠ Cannot remove more than available stock</strong></p>
                
                <hr>
                
                <p><strong>All transactions are logged</strong> for complete audit trail.</p>
            </div>
        </div>
    </div>
</div>

<style>
.search-result-item {
    padding: 12px;
    border-bottom: 1px solid #e9ecef;
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.search-result-item:last-child {
    border-bottom: none;
}

.search-result-item:hover {
    background-color: #f8f9fa;
}

.search-result-item strong {
    display: block;
    color: #333;
    margin-bottom: 4px;
}

.search-result-item small {
    color: #666;
    font-size: 0.85rem;
}

#product_search_results {
    border: 1px solid #dee2e6;
    border-radius: 4px;
    background: white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    max-height: 350px;
    overflow-y: auto;
    margin-top: 5px;
    z-index: 1050;
}
</style>

<script>
// Wait for jQuery to load
function initProductSearch() {
    if (typeof $ === 'undefined') {
        setTimeout(initProductSearch, 100);
        return;
    }
    
    const productsData = <?php echo json_encode($products); ?>;
    
    console.log('Total products:', productsData.length);
    console.log('Products data:', productsData);
    
    // Initialize - show products on focus
    $('#product_search').on('focus', function() {
        showResults(productsData);
    });
    
    // Handle input
    $('#product_search').on('input', function() {
        const term = $(this).val().toLowerCase().trim();
        
        if (term === '') {
            showResults(productsData);
            return;
        }
        
        const filtered = productsData.filter(p => 
            p.name.toLowerCase().includes(term) || 
            p.product_id.toLowerCase().includes(term)
        );
        
        showResults(filtered);
    });
    
    function showResults(products) {
        const container = $('#product_search_results');
        
        if (products.length === 0) {
            container.html('<div style="padding: 10px; color: #999;">No products found</div>');
            container.show();
            return;
        }
        
        let html = '';
        products.slice(0, 50).forEach(p => {
            html += `
                <div class="search-result-item" data-id="${p.product_id}" data-stock="${p.stock}">
                    <strong>${p.name}</strong><br>
                    <small>ID: ${p.product_id} | Stock: ${p.stock} pcs</small>
                </div>
            `;
        });
        
        container.html(html);
        container.show();
        
        container.find('.search-result-item').on('click', function() {
            selectProduct($(this));
        });
    }
    
    function selectProduct($item) {
        const id = $item.data('id');
        const name = $item.find('strong').text();
        const stock = $item.data('stock');
        
        $('#product_id').val(id);
        $('#product_search').val(name);
        $('#current_stock').val(stock);
        $('#quantity').attr('max', stock);
        $('#selected_product_name').text(`${name} (${id}) - Stock: ${stock} pcs`);
        $('#selected_product_display').show();
        
        $('#product_search_results').hide();
    }
    
    // Hide on outside click
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#product_search, #product_search_results').length) {
            $('#product_search_results').hide();
        }
    });
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProductSearch);
} else {
    initProductSearch();
}
</script>

<?php require_once '../../includes/footer.php'; ?>
