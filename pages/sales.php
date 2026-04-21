<?php
require_once '../includes/session.php';
require_once '../includes/header.php';

requireLogin();
$page_title = 'Sales';
?>

<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="bi bi-cart-check"></i> Sales Management Hub</h2>
    </div>
</div>

<div class="row">
    <!-- New Sale -->
    <div class="col-md-4 mb-3">
        <div class="card shadow">
            <div class="card-body text-center">
                <div style="font-size: 3rem; color: #4ecdc4; margin-bottom: 1rem;">
                    <i class="bi bi-cart-plus"></i>
                </div>
                <h5>Create New Sale</h5>
                <p class="text-muted small">Add new sale transaction for any company</p>
                <a href="sales/create.php" class="btn btn-lg btn-primary w-100">
                    <i class="bi bi-plus-circle"></i> Start Sale
                </a>
            </div>
        </div>
    </div>
    
    <!-- Sales List -->
    <div class="col-md-4 mb-3">
        <div class="card shadow">
            <div class="card-body text-center">
                <div style="font-size: 3rem; color: #95e1d3; margin-bottom: 1rem;">
                    <i class="bi bi-list-check"></i>
                </div>
                <h5>All Sales</h5>
                <p class="text-muted small">View all sales with company filter</p>
                <a href="sales/index.php" class="btn btn-lg btn-info w-100">
                    <i class="bi bi-list"></i> View Sales
                </a>
            </div>
        </div>
    </div>
    
    <!-- Sales Report -->
    <div class="col-md-4 mb-3">
        <div class="card shadow">
            <div class="card-body text-center">
                <div style="font-size: 3rem; color: #f38181; margin-bottom: 1rem;">
                    <i class="bi bi-file-text"></i>
                </div>
                <h5>Sales Report</h5>
                <p class="text-muted small">Generate sales report with filters</p>
                <a href="reports/sales.php" class="btn btn-lg btn-warning w-100">
                    <i class="bi bi-file-earmark-text"></i> View Report
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Company Dashboards -->
<div class="row mt-4">
    <div class="col-md-12">
        <h4 class="mb-3"><i class="bi bi-building"></i> Company Sales Dashboards</h4>
    </div>
</div>

<div class="row">
    <!-- PGPC Dashboard -->
    <div class="col-md-6 mb-3">
        <div class="card shadow border-primary">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> PGPC - Philgreen Plastics Corp.</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">107 Marcos Alvarez Ave., Talon I, Las Pinas City</p>
                <a href="sales/company_dashboard.php?company_id=1" class="btn btn-primary w-100">
                    <i class="bi bi-graph-up"></i> View Dashboard
                </a>
            </div>
        </div>
    </div>
    
    <!-- MSPC Dashboard -->
    <div class="col-md-6 mb-3">
        <div class="card shadow border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> MSPC - More-ning Sun Packaging Corp.</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">San Pablo City, Laguna</p>
                <a href="sales/company_dashboard.php?company_id=2" class="btn btn-success w-100">
                    <i class="bi bi-graph-up"></i> View Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
