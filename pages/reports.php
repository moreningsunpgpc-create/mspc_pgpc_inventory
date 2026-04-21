<?php
require_once '../includes/session.php';
require_once '../includes/header.php';

requireLogin();
requireAdmin();
$page_title = 'Reports';
?>

<h2><i class="bi bi-file-text"></i> Reports</h2>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-exclamation-triangle" style="font-size: 2rem; color: #ff6b6b;"></i>
                <h5 class="mt-2">Low Stock Report</h5>
                <p class="text-muted">Products with low stock levels</p>
                <a href="#" class="btn btn-sm btn-primary">View Report</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-cart-check" style="font-size: 2rem; color: #4ecdc4;"></i>
                <h5 class="mt-2">Sales Report</h5>
                <p class="text-muted">Sales by date range and company</p>
                <a href="reports/sales.php" class="btn btn-sm btn-primary">View Report</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-clock-history" style="font-size: 2rem; color: #95e1d3;"></i>
                <h5 class="mt-2">Activity Log</h5>
                <p class="text-muted">All system activities</p>
                <a href="activity-log.php" class="btn btn-sm btn-primary">View Report</a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
