<?php
/**
 * Stock Movements History
 * View all stock transactions
 */

require_once '../../includes/session.php';
require_once '../../includes/header.php';

requireLogin();
$page_title = 'Stock Movements';

// Get filters
$type_filter = $_GET['type'] ?? '';
$product_filter = $_GET['product'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Check for success message
$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'stock_in') {
        $success_message = '✅ Stock IN recorded successfully. Transaction ID: ' . htmlspecialchars($_GET['txn'] ?? '');
    } elseif ($_GET['success'] === 'stock_out') {
        $success_message = '✅ Stock OUT recorded successfully. Transaction ID: ' . htmlspecialchars($_GET['txn'] ?? '');
    }
}

// Build query
$query = "SELECT * FROM stock_movements WHERE 1=1";

if (!empty($type_filter)) {
    $type_escaped = $conn->real_escape_string($type_filter);
    $query .= " AND type = '$type_escaped'";
}

if (!empty($product_filter)) {
    $product_escaped = $conn->real_escape_string($product_filter);
    $query .= " AND product_id LIKE '%$product_escaped%'";
}

if (!empty($date_from)) {
    $date_from_escaped = $conn->real_escape_string($date_from);
    $query .= " AND DATE(created_at) >= '$date_from_escaped'";
}

if (!empty($date_to)) {
    $date_to_escaped = $conn->real_escape_string($date_to);
    $query .= " AND DATE(created_at) <= '$date_to_escaped'";
}

$query .= " ORDER BY created_at DESC";

$result = $conn->query($query);
$movements = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $movements[] = $row;
    }
}

// Get statistics
$stock_in_query = "SELECT SUM(quantity) as total FROM stock_movements WHERE type = 'STOCK IN'";
$stock_out_query = "SELECT SUM(quantity) as total FROM stock_movements WHERE type = 'STOCK OUT'";

$stock_in_result = $conn->query($stock_in_query);
$stock_out_result = $conn->query($stock_out_query);

$total_in = $stock_in_result->fetch_assoc()['total'] ?? 0;
$total_out = $stock_out_result->fetch_assoc()['total'] ?? 0;

// Get unique products for filter
$products_query = "SELECT DISTINCT product_id, product_name FROM stock_movements ORDER BY product_name ASC";
$products_result = $conn->query($products_query);
$unique_products = [];
if ($products_result && $products_result->num_rows > 0) {
    while ($row = $products_result->fetch_assoc()) {
        $unique_products[] = $row;
    }
}
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-arrow-left-right"></i> Stock Movements</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="in.php" class="btn btn-success btn-sm">
            <i class="bi bi-plus"></i> Stock IN
        </a>
        <a href="out.php" class="btn btn-warning btn-sm">
            <i class="bi bi-dash"></i> Stock OUT
        </a>
    </div>
</div>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo $success_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Total Stock IN</small>
                <h4 class="text-success"><?php echo number_format($total_in); ?> units</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Total Stock OUT</small>
                <h4 class="text-warning"><?php echo number_format($total_out); ?> units</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Net Movement</small>
                <h4><?php echo number_format($total_in - $total_out); ?> units</h4>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body">
                <small class="text-muted">Total Transactions</small>
                <h4><?php echo count($movements); ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select class="form-select" name="type">
                    <option value="">All Types</option>
                    <option value="STOCK IN" <?php echo $type_filter === 'STOCK IN' ? 'selected' : ''; ?>>Stock IN</option>
                    <option value="STOCK OUT" <?php echo $type_filter === 'STOCK OUT' ? 'selected' : ''; ?>>Stock OUT</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Product</label>
                <select class="form-select" name="product">
                    <option value="">All Products</option>
                    <?php foreach ($unique_products as $prod): ?>
                        <option value="<?php echo htmlspecialchars($prod['product_id']); ?>"
                                <?php echo $product_filter === $prod['product_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($prod['product_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" class="form-control" name="date_from" 
                       value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" class="form-control" name="date_to" 
                       value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
                <a href="movements.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Movements Table -->
<div class="card">
    <div class="card-body">
        <?php if (count($movements) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Type</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Performed By</th>
                            <th>Remarks</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $movement): ?>
                            <tr>
                                <td>
                                    <code><?php echo htmlspecialchars($movement['transaction_id']); ?></code>
                                </td>
                                <td>
                                    <?php if ($movement['type'] === 'STOCK IN'): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-plus"></i> Stock IN
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">
                                            <i class="bi bi-dash"></i> Stock OUT
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($movement['product_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($movement['product_id']); ?></small>
                                </td>
                                <td>
                                    <?php if ($movement['type'] === 'STOCK IN'): ?>
                                        <span class="badge bg-success">+<?php echo $movement['quantity']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">-<?php echo $movement['quantity']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($movement['performed_by']); ?></td>
                                <td>
                                    <small>
                                        <?php 
                                            if (!empty($movement['remarks'])) {
                                                $remarks = htmlspecialchars($movement['remarks']);
                                                // Parse FROM X TO Y format
                                                if (preg_match('/FROM\s*([\d,]+)\s*TO\s*([\d,]+)/i', $remarks, $matches)) {
                                                    $from = $matches[1];
                                                    $to = $matches[2];
                                                    echo '<strong class="text-primary">' . $from . '</strong> <i class="bi bi-arrow-right" style="font-size: 0.9rem;"></i> <strong class="text-danger">' . $to . '</strong> pcs';
                                                    // Show the rest of remarks if any
                                                    $rest = trim(preg_replace('/FROM\s*([\d,]+)\s*TO\s*([\d,]+)/i', '', $remarks));
                                                    if (!empty($rest)) {
                                                        echo '<br><small class="text-muted">' . $rest . '</small>';
                                                    }
                                                } else {
                                                    echo $remarks;
                                                }
                                            } else {
                                                echo 'N/A';
                                            }
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo formatDateTime($movement['created_at']); ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No stock movements found.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
