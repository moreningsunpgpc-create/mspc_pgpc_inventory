<?php
/**
 * Sales Analytics & Statistics Dashboard
 */

require_once '../includes/session.php';
require_once '../includes/header.php';

requireLogin();
$page_title = 'Sales Analytics & Statistics';

// Get year filter
$selected_year = intval($_GET['year'] ?? date('Y'));
$current_month = date('m');
$current_year = date('Y');

// ===== 1. BEST SELLING PRODUCTS (ALL TIME) =====
$best_sellers_query = "
    SELECT 
        p.product_id,
        p.name,
        SUM(si.quantity) as total_quantity,
        SUM(si.subtotal) as total_sales,
        COUNT(DISTINCT si.sale_id) as num_transactions,
        ROUND((SUM(si.subtotal) / (SELECT COALESCE(SUM(total_amount), 1) FROM sales WHERE status = 'Completed')) * 100, 2) as sales_percentage
    FROM sale_items si
    INNER JOIN products p ON si.product_id = p.product_id
    INNER JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.status = 'Completed'
    GROUP BY p.product_id, p.name
    ORDER BY total_sales DESC
    LIMIT 10
";
$best_sellers_result = $conn->query($best_sellers_query);
$best_sellers = [];
if ($best_sellers_result && $best_sellers_result->num_rows > 0) {
    $rank = 1;
    while ($row = $best_sellers_result->fetch_assoc()) {
        $row['rank'] = $rank++;
        $best_sellers[] = $row;
    }
}

// ===== 2. MONTHLY ORDERS STATISTICS (Current Year) =====
$monthly_orders_query = "
    SELECT 
        MONTH(s.created_at) as month,
        MONTHNAME(s.created_at) as month_name,
        COUNT(DISTINCT s.sale_id) as order_count,
        SUM(s.total_amount) as total_sales
    FROM sales s
    WHERE YEAR(s.created_at) = $selected_year AND s.status = 'Completed'
    GROUP BY MONTH(s.created_at), MONTHNAME(s.created_at)
    ORDER BY MONTH(s.created_at)
";
$monthly_orders_result = $conn->query($monthly_orders_query);
$monthly_orders = [];
$monthly_orders_labels = [];
$monthly_orders_data = [];
$monthly_sales_data = [];

// Initialize all months
for ($i = 1; $i <= 12; $i++) {
    $monthly_orders_labels[] = date('M', mktime(0, 0, 0, $i, 1));
    $monthly_orders_data[] = 0;
    $monthly_sales_data[] = 0;
}

if ($monthly_orders_result && $monthly_orders_result->num_rows > 0) {
    while ($row = $monthly_orders_result->fetch_assoc()) {
        $monthly_orders[] = $row;
        $month_idx = intval($row['month']) - 1;
        $monthly_orders_data[$month_idx] = intval($row['order_count']);
        $monthly_sales_data[$month_idx] = floatval($row['total_sales']);
    }
}

// ===== 3. BEST SELLING PRODUCTS (THIS MONTH) =====
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
$this_month_query = "
    SELECT 
        p.product_id,
        p.name,
        SUM(si.quantity) as total_quantity,
        SUM(si.subtotal) as total_sales,
        COUNT(DISTINCT si.sale_id) as num_transactions
    FROM sale_items si
    INNER JOIN products p ON si.product_id = p.product_id
    INNER JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.status = 'Completed' 
    AND DATE(s.created_at) >= '$month_start' 
    AND DATE(s.created_at) <= '$month_end'
    GROUP BY p.product_id, p.name
    ORDER BY total_sales DESC
    LIMIT 5
";
$this_month_result = $conn->query($this_month_query);
$this_month_products = [];
if ($this_month_result && $this_month_result->num_rows > 0) {
    while ($row = $this_month_result->fetch_assoc()) {
        $this_month_products[] = $row;
    }
}

// ===== 4. TOP CUSTOMERS =====
$top_customers_query = "
    SELECT 
        s.customer_name,
        COUNT(DISTINCT s.sale_id) as order_count,
        SUM(s.total_amount) as total_spent,
        MAX(s.created_at) as last_purchase
    FROM sales s
    WHERE s.status = 'Completed'
    GROUP BY s.customer_name
    ORDER BY order_count DESC
    LIMIT 10
";
$top_customers_result = $conn->query($top_customers_query);
$top_customers = [];
if ($top_customers_result && $top_customers_result->num_rows > 0) {
    while ($row = $top_customers_result->fetch_assoc()) {
        $top_customers[] = $row;
    }
}

// ===== 5. PAYMENT TERMS STATISTICS =====
$payment_terms_query = "
    SELECT 
        payment_terms,
        COUNT(*) as count,
        SUM(total_amount) as total_amount
    FROM sales
    WHERE status = 'Completed'
    GROUP BY payment_terms
";
$payment_terms_result = $conn->query($payment_terms_query);
$payment_terms = [];

if ($payment_terms_result && $payment_terms_result->num_rows > 0) {
    while ($row = $payment_terms_result->fetch_assoc()) {
        $payment_terms[] = $row;
    }
}

// ===== 6. COMPANY COMPARISON =====
$company_comparison_query = "
    SELECT 
        c.company_code,
        c.company_name,
        COUNT(DISTINCT s.sale_id) as total_orders,
        SUM(s.total_amount) as total_sales,
        SUM(s.amount_paid) as total_paid,
        SUM(s.balance) as total_balance
    FROM companies c
    LEFT JOIN sales s ON c.id = s.company_id AND s.status = 'Completed'
    WHERE c.status = 'Active'
    GROUP BY c.id, c.company_code, c.company_name
    ORDER BY total_sales DESC
";
$company_comparison_result = $conn->query($company_comparison_query);
$company_comparison = [];
$company_sales_data = [];

if ($company_comparison_result && $company_comparison_result->num_rows > 0) {
    while ($row = $company_comparison_result->fetch_assoc()) {
        $company_comparison[] = $row;
        $company_sales_data[] = floatval($row['total_sales']);
    }
}

// ===== 7. OVERALL STATISTICS =====
$total_sales_query = "
    SELECT 
        COALESCE(SUM(total_amount), 0) as total_invoiced,
        COALESCE(SUM(amount_paid), 0) as total_collected,
        COALESCE(SUM(balance), 0) as total_outstanding
    FROM sales 
    WHERE status = 'Completed'
";
$total_sales_result = $conn->query($total_sales_query);
$sales_stats = $total_sales_result->fetch_assoc();
$total_invoiced = floatval($sales_stats['total_invoiced']) ?? 0;
$total_collected = floatval($sales_stats['total_collected']) ?? 0;
$total_outstanding = floatval($sales_stats['total_outstanding']) ?? 0;
$collection_rate = $total_invoiced > 0 ? ($total_collected / $total_invoiced) * 100 : 0;

$total_orders_query = "SELECT COUNT(*) as total FROM sales WHERE status = 'Completed'";
$total_orders_result = $conn->query($total_orders_query);
$total_orders = $total_orders_result->fetch_assoc()['total'] ?? 0;
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-graph-up"></i> Sales Analytics & Statistics</h2>
    </div>
    <div class="col-md-4">
        <div class="d-flex gap-2">
            <select class="form-select form-select-sm" id="yearFilter" style="max-width: 150px;">
                <option value="2024" <?php echo $selected_year == 2024 ? 'selected' : ''; ?>>2024</option>
                <option value="2025" <?php echo $selected_year == 2025 ? 'selected' : ''; ?>>2025</option>
                <option value="2026" <?php echo $selected_year == 2026 ? 'selected' : ''; ?>>2026</option>
            </select>
            <button class="btn btn-sm btn-primary" onclick="filterByYear()">
                <i class="bi bi-funnel"></i> Filter
            </button>
        </div>
    </div>
</div>

<!-- Key Metrics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card primary">
            <div class="card-body">
                <h6 class="card-title">Total Invoiced</h6>
                <h3>₱<?php echo formatCurrency($total_invoiced); ?></h3>
                <small class="text-white-50">All completed sales</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card success">
            <div class="card-body">
                <h6 class="card-title">Amount Collected ✓</h6>
                <h3>₱<?php echo formatCurrency($total_collected); ?></h3>
                <small class="text-white-50"><?php echo number_format($collection_rate, 1); ?>% collected</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card warning">
            <div class="card-body">
                <h6 class="card-title">Outstanding Balance</h6>
                <h3>₱<?php echo formatCurrency($total_outstanding); ?></h3>
                <small class="text-white-50"><?php echo number_format(100 - $collection_rate, 1); ?>% pending</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card info">
            <div class="card-body">
                <h6 class="card-title">Total Orders</h6>
                <h3><?php echo $total_orders; ?></h3>
                <small class="text-white-50">All time</small>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mb-4">
    <!-- Monthly Orders Chart -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Monthly Orders - <?php echo $selected_year; ?></h5>
            </div>
            <div class="card-body">
                <canvas id="monthlyOrdersChart" height="80"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Collection Status Chart 
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Collection Status (All Time)</h5>
            </div>
            <div class="card-body">
                <canvas id="collectionStatusChart" height="80"></canvas>
                <div class="mt-3 text-center">
                    <small class="text-muted">
                        Collected: <strong class="text-success">₱<?php echo formatCurrency($total_collected); ?></strong> | 
                        Pending: <strong class="text-warning">₱<?php echo formatCurrency($total_outstanding); ?></strong>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>-->

<!-- Tables Section -->
<div class="row mb-4">
    <!-- Best Selling Products (All Time) -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-star-fill"></i> Best Selling Products (All Time)</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($best_sellers)): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Rank</th>
                                <th>Product Name</th>
                                <th>Total Qty Sold</th>
                                <th>Total Sales</th>
                                <th>Transactions</th>
                                <th>% of Total Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($best_sellers as $product): ?>
                            <tr>
                                <td><strong>#<?php echo $product['rank']; ?></strong></td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><strong><?php echo $product['total_quantity']; ?></strong></td>
                                <td>₱<?php echo formatCurrency($product['total_sales']); ?></td>
                                <td><?php echo $product['num_transactions']; ?></td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $product['sales_percentage']; ?>%</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0">No sales data available.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <!-- Best Selling Products This Month -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning-fill"></i> Top Products This Month</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($this_month_products)): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this_month_products as $product): ?>
                            <tr>
                                <td><small><?php echo htmlspecialchars($product['name']); ?></small></td>
                                <td><small><strong><?php echo $product['total_quantity']; ?></strong></small></td>
                                <td><small>₱<?php echo formatCurrency($product['total_sales']); ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0">No sales data for this month.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Top Customers -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-people-fill"></i> Top 10 Customers</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($top_customers)): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_customers as $customer): ?>
                            <tr>
                                <td><small><?php echo htmlspecialchars($customer['customer_name']); ?></small></td>
                                <td><small><strong><?php echo $customer['order_count']; ?></strong></small></td>
                                <td><small>₱<?php echo formatCurrency($customer['total_spent']); ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0">No customer data available.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Company Comparison Table -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-building"></i> Company Performance Comparison</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($company_comparison)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Company</th>
                                <th>Total Orders</th>
                                <th>Total Sales</th>
                                <th>Total Paid</th>
                                <th>Outstanding Balance</th>
                                <th>% of Total Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_company_sales = array_sum($company_sales_data);
                            foreach ($company_comparison as $company): 
                                $percentage = $total_company_sales > 0 ? ($company['total_sales'] / $total_company_sales) * 100 : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($company['company_code']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($company['company_name']); ?></small>
                                </td>
                                <td><?php echo $company['total_orders']; ?></td>
                                <td><strong>₱<?php echo formatCurrency($company['total_sales']); ?></strong></td>
                                <td>₱<?php echo formatCurrency($company['total_paid']); ?></td>
                                <td>
                                    <?php if ($company['total_balance'] > 0): ?>
                                        <span class="badge bg-warning text-dark">₱<?php echo formatCurrency($company['total_balance']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success">₱0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo number_format($percentage, 2); ?>%</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0">No company data available.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
<script>
// Color schemes
const primaryColor = '#667eea';
const successColor = '#f5576c';
const infoColor = '#3498db';
const warningColor = '#f39c12';

// Monthly Orders Chart
const monthlyOrdersCtx = document.getElementById('monthlyOrdersChart').getContext('2d');
new Chart(monthlyOrdersCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($monthly_orders_labels); ?>,
        datasets: [{
            label: 'Orders',
            data: <?php echo json_encode($monthly_orders_data); ?>,
            backgroundColor: primaryColor,
            borderColor: primaryColor,
            borderWidth: 1,
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Collection Status Chart (Doughnut/Pie)
const collectionStatusCtx = document.getElementById('collectionStatusChart').getContext('2d');
new Chart(collectionStatusCtx, {
    type: 'doughnut',
    data: {
        labels: ['Amount Collected', 'Outstanding Balance'],
        datasets: [{
            data: [<?php echo $total_collected; ?>, <?php echo $total_outstanding; ?>],
            backgroundColor: [successColor, warningColor],
            borderColor: ['#fff', '#fff'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 15,
                    font: { size: 12 }
                }
            }
        }
    }
});

// Filter by year
function filterByYear() {
    const year = document.getElementById('yearFilter').value;
    window.location.href = '?year=' + year;
}
</script>

<?php require_once '../includes/footer.php'; ?>
