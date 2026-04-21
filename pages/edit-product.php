<?php
/**
 * Edit Product Page
 */

require_once '../includes/session.php';

requireLogin();
$page_title = 'Edit Product';

$error = '';
$success = '';
$product = null;

// Get product ID
$product_id = $_GET['id'] ?? '';

if (empty($product_id)) {
    header('Location: products.php');
    exit;
}

// Fetch product
$product_id_escaped = $conn->real_escape_string($product_id);
$fetch_query = "SELECT * FROM products WHERE product_id = '$product_id_escaped'";
$fetch_result = $conn->query($fetch_query);

if (!$fetch_result || $fetch_result->num_rows === 0) {
    header('Location: products.php?error=not_found');
    exit;
}

$product = $fetch_result->fetch_assoc();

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
            // Escape inputs
            $name = $conn->real_escape_string($name);
            $category = $conn->real_escape_string($category);
            $supplier = $conn->real_escape_string($supplier);
            
            // Update product
            $update_query = "UPDATE products 
                            SET name = '$name', 
                                category = '$category', 
                                reorder_level = $reorder_level, 
                                reorder_qty = $reorder_qty, 
                                supplier = '$supplier', 
                                status = '$status'
                            WHERE product_id = '$product_id_escaped'";
            
            if ($conn->query($update_query)) {
                // Log activity
                $user = getCurrentUser();
                logActivity(
                    $user['username'],
                    'EDIT PRODUCT',
                    $product_id,
                    $name,
                    0,
                    "Product updated - Name: $name, Category: $category"
                );
                
                header('Location: products.php?success=edited');
                exit;
            } else {
                $error = 'Error updating product: ' . $conn->error;
            }
        }
    }
}

// NOW include header after all redirects and processing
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
        <h2><i class="bi bi-pencil-square"></i> Edit Product</h2>
        <small class="text-muted">
            Product ID: <code><?php echo htmlspecialchars($product['product_id']); ?></code>
        </small>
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
                               value="<?php echo htmlspecialchars($product['name']); ?>">
                    </div>
                    
                    <!-- Category -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       placeholder="Enter or select category" required list="categories"
                                       value="<?php echo htmlspecialchars($product['category']); ?>">
                                <datalist id="categories">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Supplier -->
                    <div class="mb-3">
                        <label for="supplier" class="form-label">Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier" 
                               placeholder="Enter supplier name"
                               value="<?php echo htmlspecialchars($product['supplier']); ?>">
                    </div>
                    
                    <!-- Stock Management -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reorder_level" class="form-label">Reorder Level</label>
                                <input type="number" class="form-control" id="reorder_level" name="reorder_level" 
                                       placeholder="0" min="0" value="<?php echo htmlspecialchars($product['reorder_level']); ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reorder_qty" class="form-label">Reorder Quantity</label>
                                <input type="number" class="form-control" id="reorder_qty" name="reorder_qty" 
                                       placeholder="0" min="0" value="<?php echo htmlspecialchars($product['reorder_qty']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="Active" <?php echo $product['status'] === 'Active' ? 'selected' : ''; ?>>
                                Active
                            </option>
                            <option value="Inactive" <?php echo $product['status'] === 'Inactive' ? 'selected' : ''; ?>>
                                Inactive
                            </option>
                        </select>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Save Changes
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
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Product Details</h5>
            </div>
            <div class="card-body">
                <p><strong>Current Stock:</strong></p>
                <p>
                    <span class="badge bg-info" style="font-size: 1rem;">
                        <?php echo $product['stock']; ?> units
                    </span>
                </p>
                
                
                <hr>
                
                <p><strong>Created:</strong></p>
                <p class="text-muted small"><?php echo formatDateTime($product['created_at']); ?></p>
                
                <p><strong>Last Updated:</strong></p>
                <p class="text-muted small"><?php echo formatDateTime($product['updated_at']); ?></p>
                
                <hr>
                
                <div class="alert alert-info">
                    <small>To manage stock, use Stock IN/OUT transactions instead of editing this directly.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
