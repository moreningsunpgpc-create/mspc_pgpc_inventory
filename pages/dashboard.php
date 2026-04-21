 <?php
/**
 * Dashboard Page
 */

require_once '../includes/session.php';
require_once '../includes/header.php';

requireLogin();

$page_title = 'Dashboard';
$stats = getDashboardStats();
$today_sales = getTodaysSales();
$week_sales = getWeekSales();
$month_sales = getMonthSales();

// Get sales by company for today
$today = date('Y-m-d');
$today_pgpc_query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales 
                     WHERE company_id = 1 AND DATE(created_at) = '$today' AND status = 'Completed'";
$today_pgpc_result = $conn->query($today_pgpc_query);
$today_pgpc_sales = $today_pgpc_result->fetch_assoc()['total'] ?? 0;

$today_mspc_query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM sales 
                     WHERE company_id = 2 AND DATE(created_at) = '$today' AND status = 'Completed'";
$today_mspc_result = $conn->query($today_mspc_query);
$today_mspc_sales = $today_mspc_result->fetch_assoc()['total'] ?? 0;

// Get recent activities
$activity_query = "SELECT * FROM activity_log ORDER BY timestamp DESC LIMIT 10";
$activity_result = $conn->query($activity_query);
$activities = [];
if ($activity_result && $activity_result->num_rows > 0) {
    while ($row = $activity_result->fetch_assoc()) {
        $activities[] = $row;
    }
}
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card primary">
            <div class="card-body">
                <h6 class="card-title">Total Products</h6>
                <h3><?php echo $stats['total_products']; ?></h3>
            </div>
        </div>
    </div>
    
    <!--<div class="col-md-3">
        <div class="card stat-card success">
            <div class="card-body">
                <h6 class="card-title">Total Stock Value</h6>
                <h3>₱<?php echo formatCurrency($stats['total_stock_value']); ?></h3>
            </div>
        </div>
    </div> -->
    
    <div class="col-md-3">
        <div class="card stat-card warning">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title">Low Stock Items</h6>
                    <h3><?php echo $stats['low_stock_items']; ?></h3>
                </div>
                <?php if ($stats['low_stock_items'] > 0): ?>
                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#lowStockModal">View All</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card stat-card danger">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title">Out of Stock</h6>
                    <h3><?php echo $stats['out_of_stock']; ?></h3>
                </div>
                <?php if ($stats['out_of_stock'] > 0): ?>
                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#outOfStockModal">View All</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Sales & Collection Summary</h5>
            </div>
            <div class="card-body">
                <?php
                // Get detailed sales metrics
                $sales_summary = "
                    SELECT 
                        SUM(total_amount) as total_invoiced,
                        SUM(amount_paid) as total_collected,
                        SUM(balance) as total_outstanding
                    FROM sales
                    WHERE status = 'Completed'
                ";
                $summary_result = $conn->query($sales_summary);
                $summary = $summary_result->fetch_assoc();
                
                $total_invoiced = floatval($summary['total_invoiced']) ?? 0;
                $total_collected = floatval($summary['total_collected']) ?? 0;
                $total_outstanding = floatval($summary['total_outstanding']) ?? 0;
                $collection_rate = $total_invoiced > 0 ? ($total_collected / $total_invoiced) * 100 : 0;
                ?>
                
                <div class="row text-center">
                    <div class="col-md-3">
                        <div class="border-end">
                            <small class="text-muted">Total Invoiced (All Time)</small>
                            <h4 style="color: #0d6efd;">₱<?php echo formatCurrency($total_invoiced); ?></h4>
                            <small>All completed sales</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border-end">
                            <small class="text-muted">Amount Collected ✓</small>
                            <h4 style="color: #28a745;">₱<?php echo formatCurrency($total_collected); ?></h4>
                            <small><?php echo number_format($collection_rate, 1); ?>% collected</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="border-end">
                            <small class="text-muted">Outstanding Balance</small>
                            <h4 style="color: #dc3545;">₱<?php echo formatCurrency($total_outstanding); ?></h4>
                            <small><?php echo number_format(100 - $collection_rate, 1); ?>% pending</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div>
                            <small class="text-muted">This Month's Activity</small>
                            <h6><?php echo date('F Y'); ?></h6>
                            <small class="text-muted">Today: ₱<?php echo formatCurrency($today_sales); ?></small><br>
                            <small class="text-muted">This Month: ₱<?php echo formatCurrency($month_sales); ?></small>
                        </div>
                    </div>
                </div>
                
                <!-- Progress Bar -->
                <hr>
                <div class="mt-3">
                    <small class="text-muted">Collection Progress</small>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $collection_rate; ?>%" aria-valuenow="<?php echo $collection_rate; ?>" aria-valuemin="0" aria-valuemax="100">
                            <small style="font-weight: bold;"><?php echo number_format($collection_rate, 1); ?>% Collected</small>
                        </div>
                        <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo 100 - $collection_rate; ?>%" aria-valuenow="<?php echo 100 - $collection_rate; ?>" aria-valuemin="0" aria-valuemax="100">
                            <small style="font-weight: bold;"><?php echo number_format(100 - $collection_rate, 1); ?>% Pending</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sales by Company 
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-building"></i> PGPC Today's Sales</h6>
                <a href="sales/company_dashboard.php?company_id=1" class="btn btn-sm btn-light">View</a>
            </div>
            <div class="card-body">
                <h3>₱<?php echo formatCurrency($today_pgpc_sales); ?></h3>
                <small class="text-muted">Philgreen Plastics Corp.</small>
                <br><br>
                <a href="sales/index.php?company=1" class="btn btn-sm btn-primary">
                    <i class="bi bi-list"></i> View All Sales
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-building"></i> MSPC Today's Sales</h6>
                <a href="sales/company_dashboard.php?company_id=2" class="btn btn-sm btn-light">View</a>
            </div>
            <div class="card-body">
                <h3>₱<?php echo formatCurrency($today_mspc_sales); ?></h3>
                <small class="text-muted">More-ning Sun Packaging Corp.</small>
                <br><br>
                <a href="sales/index.php?company=2" class="btn btn-sm btn-success">
                    <i class="bi bi-list"></i> View All Sales
                </a>
            </div>
        </div>
    </div>
</div>-->

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activities</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>Item</th>
                                <th>Details</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['user']); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo htmlspecialchars($activity['action_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($activity['item_name'] ?? $activity['item_id'] ?? '-'); ?></td>
                                    <td>
                                        <small><?php echo htmlspecialchars(substr($activity['details'], 0, 50)); ?></small>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo formatDateTime($activity['timestamp']); ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Listahan ng lahat ng low stock products -->
<div class="modal fade" id="lowStockModal" tabindex="-1" aria-labelledby="lowStockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="lowStockModalLabel">
                    ⚠️ Low Stock Products (<?php echo $stats['low_stock_items']; ?> items)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Product ID</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Reorder Level</th>
                                <th>Suggested Order</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Query para sa LAHAT ng low stock products
                            $all_low_stock_query = "SELECT product_id, name, category, stock, reorder_level, reorder_qty 
                                                    FROM products 
                                                    WHERE status = 'Active' AND stock <= reorder_level 
                                                    ORDER BY stock ASC";
                            $all_low_stock_result = $conn->query($all_low_stock_query);
                            ?>
                            <?php if ($all_low_stock_result && $all_low_stock_result->num_rows > 0): ?>
                                <?php while ($item = $all_low_stock_result->fetch_assoc()): ?>
                                <tr class="table-danger">
                                    <td><?php echo $item['product_id']; ?></td>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td><?php echo $item['category']; ?></td>
                                    <td class="text-center fw-bold"><?php echo $item['stock']; ?></td>
                                    <td class="text-center"><?php echo $item['reorder_level']; ?></td>
                                    <td class="text-center"><?php echo $item['reorder_qty']; ?></td>
                                    <td>
                                        <a href="stock/in.php?product_id=<?php echo $item['product_id']; ?>" class="btn btn-sm btn-success">
                                            📥 Stock IN
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No low stock products</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" onclick="window.print()">🖨️ Print List</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Listahan ng lahat ng out of stock products -->
<div class="modal fade" id="outOfStockModal" tabindex="-1" aria-labelledby="outOfStockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="outOfStockModalLabel">
                    🚫 Out of Stock Products (<?php echo $stats['out_of_stock']; ?> items)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Product ID</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Reorder Level</th>
                                <th>Suggested Order</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Query para sa lahat ng out of stock products
                            $out_of_stock_query = "SELECT product_id, name, category, stock, reorder_level, reorder_qty 
                                                  FROM products 
                                                  WHERE status = 'Active' AND stock = 0 
                                                  ORDER BY name ASC";
                            $out_of_stock_result = $conn->query($out_of_stock_query);
                            ?>
                            <?php if ($out_of_stock_result && $out_of_stock_result->num_rows > 0): ?>
                                <?php while ($item = $out_of_stock_result->fetch_assoc()): ?>
                                <tr class="table-danger">
                                    <td><?php echo $item['product_id']; ?></td>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td><?php echo $item['category']; ?></td>
                                    <td class="text-center fw-bold">0</td>
                                    <td class="text-center"><?php echo $item['reorder_level']; ?></td>
                                    <td class="text-center"><?php echo $item['reorder_qty']; ?></td>
                                    <td>
                                        <a href="stock/in.php?product_id=<?php echo $item['product_id']; ?>" class="btn btn-sm btn-success">
                                            📥 Stock IN
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No out of stock products</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" onclick="window.print()">🖨️ Print List</button>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>