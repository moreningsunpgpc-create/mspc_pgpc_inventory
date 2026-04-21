<?php
require_once '../includes/session.php';
require_once '../includes/header.php';

requireLogin();
$page_title = 'Stock Movements';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="bi bi-arrow-left-right"></i> Stock Movements</h2>
        <p class="text-muted">Manage your inventory movements</p>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card text-center">
            <div class="card-body p-5">
                <i class="bi bi-plus-square" style="font-size: 3rem; color: #28a745;"></i>
                <h4 class="mt-3">Stock IN</h4>
                <p class="text-muted">Add inventory to your products</p>
                <a href="stock/in.php" class="btn btn-success btn-lg">
                    <i class="bi bi-plus"></i> Stock IN
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card text-center">
            <div class="card-body p-5">
                <i class="bi bi-dash-square" style="font-size: 3rem; color: #ffc107;"></i>
                <h4 class="mt-3">Stock OUT</h4>
                <p class="text-muted">Remove inventory from your products</p>
                <a href="stock/out.php" class="btn btn-warning btn-lg">
                    <i class="bi bi-dash"></i> Stock OUT
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body text-center p-5">
                <i class="bi bi-list" style="font-size: 2rem; color: #0d6efd;"></i>
                <h5 class="mt-3">View All Transactions</h5>
                <p class="text-muted">See complete history of all stock movements</p>
                <a href="stock/movements.php" class="btn btn-primary">
                    <i class="bi bi-list"></i> View History
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

