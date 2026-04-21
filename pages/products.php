<?php
/**
 * Products List Page
 */

require_once '../includes/session.php';

requireLogin();
$page_title = 'Products';

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$status_filter = $_GET['status'] ?? '';

// Handle delete
$delete_error = '';
$delete_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $delete_error = 'Invalid request.';
    } else {
        $product_id = $conn->real_escape_string($_POST['product_id']);
        
        // Check if product has stock
        $check_query = "SELECT stock FROM products WHERE product_id = '$product_id'";
        $check_result = $conn->query($check_query);
        $product = $check_result->fetch_assoc();
        
        if ($product['stock'] > 0) {
            $delete_error = 'Cannot delete product with existing stock. Clear stock first.';
        } else {
            // Check if product has stock movements (transaction history)
            $movement_check = "SELECT COUNT(*) as count FROM stock_movements WHERE product_id = '$product_id'";
            $movement_result = $conn->query($movement_check);
            $movement_data = $movement_result->fetch_assoc();
            
            if ($movement_data['count'] > 0) {
                $delete_error = 'Cannot delete product with transaction history. Archive it instead by setting status to Inactive.';
            } else {
                // Delete product
                $delete_query = "DELETE FROM products WHERE product_id = '$product_id'";
                if ($conn->query($delete_query)) {
                    $user = getCurrentUser();
                    logActivity($user['username'], 'DELETE PRODUCT', $product_id, '', 0, 'Product deleted');
                    header('Location: products.php?success=deleted');
                    exit;
                } else {
                    $delete_error = 'Error deleting product.';
                }
            }
        }
    }
}

// NOW include header after all redirects and POST processing
require_once '../includes/header.php';

// Check for success message
$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === '1') {
        $success_message = 'Product added successfully.';
    } elseif ($_GET['success'] === 'deleted') {
        $success_message = 'Product deleted successfully.';
    }
}

// Build query
$query = "SELECT * FROM products WHERE 1=1";

if (!empty($search)) {
    $search_escaped = $conn->real_escape_string($search);
    $query .= " AND (name LIKE '%$search_escaped%' OR product_id LIKE '%$search_escaped%' OR supplier LIKE '%$search_escaped%')";
}

if (!empty($category_filter)) {
    $category_escaped = $conn->real_escape_string($category_filter);
    $query .= " AND category = '$category_escaped'";
}

if (!empty($status_filter)) {
    $status_escaped = $conn->real_escape_string($status_filter);
    $query .= " AND status = '$status_escaped'";
}

$query .= " ORDER BY category ASC, name ASC";

$result = $conn->query($query);
$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Get categories for filter dropdown
$categories_query = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC";
$categories_result = $conn->query($categories_query);
$categories = [];
if ($categories_result && $categories_result->num_rows > 0) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}

// Get stats
$stats_query = "SELECT COUNT(*) as total, SUM(stock) as total_stock 
                FROM products WHERE status = 'Active'";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get low stock count
$low_stock_query = "SELECT COUNT(*) as count FROM products WHERE stock <= reorder_level AND status = 'Active'";
$low_stock_result = $conn->query($low_stock_query);
$low_stock_count = $low_stock_result->fetch_assoc()['count'];
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-box"></i> Products</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="add-product.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New Product
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Total Products</small>
                <h4><?php echo $stats['total']; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Total Stock</small>
                <h4><?php echo $stats['total_stock'] ?? 0; ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Low Stock</small>
                <h4 class="text-warning"><?php echo $low_stock_count; ?></h4>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($delete_error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($delete_error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search product name, ID, or supplier..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                <?php echo $category_filter === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                    <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-body">
        <?php if (count($products) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Product ID</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Supplier</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($product['product_id']); ?></code>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    <?php if ($product['stock'] <= $product['reorder_level'] && $product['stock'] > 0): ?>
                                        <br><span class="badge bg-warning">Low Stock</span>
                                    <?php elseif ($product['stock'] == 0): ?>
                                        <br><span class="badge bg-danger">Out of Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo $product['stock']; ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($product['supplier'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($product['status'] === 'Active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="edit-product.php?id=<?php echo htmlspecialchars($product['product_id']); ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal" 
                                            onclick="setDeleteProduct('<?php echo htmlspecialchars($product['product_id']); ?>', '<?php echo htmlspecialchars($product['name']); ?>')">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No products found. 
                <a href="add-product.php">Add your first product</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteProductName"></strong>?</p>
                <p class="text-muted"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                    <input type="hidden" name="product_id" id="deleteProductId" value="">
                    <input type="hidden" name="delete_product" value="1">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Delete Product
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function setDeleteProduct(productId, productName) {
    document.getElementById('deleteProductId').value = productId;
    document.getElementById('deleteProductName').textContent = productName;
}
</script>

<?php require_once '../includes/footer.php'; ?>
