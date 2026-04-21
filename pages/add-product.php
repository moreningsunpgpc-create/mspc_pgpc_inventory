<?php
/**
 * Add Product Page
 */

require_once '../includes/session.php';

requireLogin();
$page_title = 'Add Product';

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Get form data
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $reorder_level = trim($_POST['reorder_level'] ?? '');
        $reorder_qty = trim($_POST['reorder_qty'] ?? '');
        $supplier = trim($_POST['supplier'] ?? '');
        $status = $_POST['status'] ?? 'Active';
        
        // Validation
        if (empty($name)) {
            $error = 'Product name is required.';
        } elseif (empty($category)) {
            $error = 'Category is required.';
        } elseif (!is_numeric($reorder_level) || $reorder_level < 0) {
            $error = 'Reorder level must be a valid number.';
        } elseif (!is_numeric($reorder_qty) || $reorder_qty < 0) {
            $error = 'Reorder quantity must be a valid number.';
        } else {
            // Generate product ID
            $product_id = generateID('product');
            
            // Escape inputs
            $name = $conn->real_escape_string($name);
            $category = $conn->real_escape_string($category);
            $supplier = $conn->real_escape_string($supplier);
            
            // Insert product
            $query = "INSERT INTO products (product_id, name, category, stock, reorder_level, reorder_qty, supplier, status) 
                      VALUES ('$product_id', '$name', '$category', 0, $reorder_level, $reorder_qty, '$supplier', '$status')";
            
            if ($conn->query($query)) {
                // Log activity
                $user = getCurrentUser();
                logActivity(
                    $user['username'],
                    'ADD PRODUCT',
                    $product_id,
                    $name,
                    0,
                    "Product added - Category: $category, Supplier: $supplier"
                );
                
                header('Location: products.php?success=1&product=' . urlencode($product_id));
                exit;
            } else {
                $error = 'Error adding product: ' . $conn->error;
            }
        }
    }
}

// NOW include header after all redirects
require_once '../includes/header.php';

// Get categories for dropdown
$categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
if ($categories_result && $categories_result->num_rows > 0) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-plus-circle"></i> Add New Product</h2>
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
                <h5 class="mb-0">Product Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    
                    <!-- Product Name -->
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="Enter product name" required 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        <small class="text-muted">e.g., Laptop Computer, Wireless Mouse</small>
                    </div>
                    
                    <!-- Category -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       placeholder="Enter or select category" required list="categories"
                                       value="<?php echo isset($_POST['category']) ? htmlspecialchars($_POST['category']) : ''; ?>">
                                <datalist id="categories">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                                <small class="text-muted">e.g., Electronics, Accessories, Furniture</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Supplier -->
                    <div class="mb-3">
                        <label for="supplier" class="form-label">Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier" 
                               placeholder="Enter supplier name"
                               value="<?php echo isset($_POST['supplier']) ? htmlspecialchars($_POST['supplier']) : ''; ?>">
                    </div>
                    
                    <!-- Stock Management -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reorder_level" class="form-label">Reorder Level</label>
                                <input type="number" class="form-control" id="reorder_level" name="reorder_level" 
                                       placeholder="0" min="0" value="<?php echo isset($_POST['reorder_level']) ? htmlspecialchars($_POST['reorder_level']) : '0'; ?>">
                                <small class="text-muted">Alert when stock falls below this level</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reorder_qty" class="form-label">Reorder Quantity</label>
                                <input type="number" class="form-control" id="reorder_qty" name="reorder_qty" 
                                       placeholder="0" min="0" value="<?php echo isset($_POST['reorder_qty']) ? htmlspecialchars($_POST['reorder_qty']) : '0'; ?>">
                                <small class="text-muted">Suggested quantity to reorder</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="Active" <?php echo (isset($_POST['status']) && $_POST['status'] === 'Active') ? 'selected' : ''; ?>>
                                Active
                            </option>
                            <option value="Inactive" <?php echo (isset($_POST['status']) && $_POST['status'] === 'Inactive') ? 'selected' : ''; ?>>
                                Inactive
                            </option>
                        </select>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Add Product
                        </button>
                        <a href="products.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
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
                <p><strong>Product ID:</strong></p>
                <p class="text-muted small">Will be auto-generated (e.g., PRD0001)</p>
                
                <hr>
                
                <p><strong>Initial Stock:</strong></p>
                <p class="text-muted small">New products start with 0 stock. Use Stock IN to add inventory.</p>
                
                <hr>
                
                <p><strong>Reorder Level:</strong></p>
                <p class="text-muted small">When stock reaches this level, it will trigger a low stock alert on the dashboard.</p>
                
                <hr>
                
                <p><strong>Status:</strong></p>
                <p class="text-muted small">Inactive products won't appear in sales transactions.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
