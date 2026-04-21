<?php
require_once '../includes/session.php';
require_once '../includes/header.php';

requireLogin();
requireAdmin();
$page_title = 'Activity Log';

// Get filter parameters
$filter_user = $_GET['filter_user'] ?? '';
$filter_action = $_GET['filter_action'] ?? '';
$filter_from_date = $_GET['filter_from_date'] ?? '';
$filter_to_date = $_GET['filter_to_date'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'timestamp';
$sort_order = $_GET['sort_order'] ?? 'DESC';
$page = intval($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where_conditions = [];

if (!empty($filter_user)) {
    $filter_user_escaped = $conn->real_escape_string($filter_user);
    $where_conditions[] = "user = '$filter_user_escaped'";
}

if (!empty($filter_action)) {
    $filter_action_escaped = $conn->real_escape_string($filter_action);
    $where_conditions[] = "action_type = '$filter_action_escaped'";
}

if (!empty($filter_from_date)) {
    $where_conditions[] = "DATE(timestamp) >= '$filter_from_date'";
}

if (!empty($filter_to_date)) {
    $where_conditions[] = "DATE(timestamp) <= '$filter_to_date'";
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM activity_log $where_clause";
$count_result = $conn->query($count_query);
$total_records = $count_result->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total_records / $limit);

// Get activity logs
$allowed_sorts = ['timestamp', 'user', 'action_type'];
$sort_by = in_array($sort_by, $allowed_sorts) ? $sort_by : 'timestamp';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

$query = "SELECT id, user, action_type, item_id, item_name, quantity, details, timestamp 
          FROM activity_log 
          $where_clause
          ORDER BY $sort_by $sort_order
          LIMIT $limit OFFSET $offset";

$result = $conn->query($query);
$activities = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
}

// Get unique users for filter
$users_query = "SELECT DISTINCT user FROM activity_log ORDER BY user";
$users_result = $conn->query($users_query);
$users_list = [];
if ($users_result && $users_result->num_rows > 0) {
    while ($row = $users_result->fetch_assoc()) {
        $users_list[] = $row['user'];
    }
}

// Get unique action types for filter
$actions_query = "SELECT DISTINCT action_type FROM activity_log ORDER BY action_type";
$actions_result = $conn->query($actions_query);
$actions_list = [];
if ($actions_result && $actions_result->num_rows > 0) {
    while ($row = $actions_result->fetch_assoc()) {
        $actions_list[] = $row['action_type'];
    }
}

// Get summary statistics
$today_query = "SELECT COUNT(*) as total FROM activity_log WHERE DATE(timestamp) = CURDATE()";
$today_result = $conn->query($today_query);
$today_count = $today_result->fetch_assoc()['total'] ?? 0;

$week_query = "SELECT COUNT(*) as total FROM activity_log WHERE DATE(timestamp) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
$week_result = $conn->query($week_query);
$week_count = $week_result->fetch_assoc()['total'] ?? 0;

// Get action type breakdown
$breakdown_query = "SELECT action_type, COUNT(*) as count FROM activity_log GROUP BY action_type ORDER BY count DESC";
$breakdown_result = $conn->query($breakdown_query);
$action_breakdown = [];
if ($breakdown_result && $breakdown_result->num_rows > 0) {
    while ($row = $breakdown_result->fetch_assoc()) {
        $action_breakdown[] = $row;
    }
}

// Helper function to get action badge color
function getActionBadgeColor($action) {
    switch($action) {
        case 'ADD':
            return 'success';
        case 'EDIT':
            return 'info';
        case 'DELETE':
            return 'danger';
        case 'STOCK IN':
            return 'primary';
        case 'STOCK OUT':
            return 'warning';
        case 'SALE':
            return 'success';
        case 'CANCEL SALE':
            return 'danger';
        case 'PAYMENT':
            return 'info';
        case 'LOGIN':
            return 'secondary';
        case 'LOGOUT':
            return 'secondary';
        default:
            return 'secondary';
    }
}

// Helper function to get action icon
function getActionIcon($action) {
    switch($action) {
        case 'ADD':
            return 'plus-circle';
        case 'EDIT':
            return 'pencil-square';
        case 'DELETE':
            return 'trash';
        case 'STOCK IN':
            return 'arrow-down-circle';
        case 'STOCK OUT':
            return 'arrow-up-circle';
        case 'SALE':
            return 'cart-check';
        case 'CANCEL SALE':
            return 'x-circle';
        case 'PAYMENT':
            return 'credit-card';
        case 'LOGIN':
            return 'box-arrow-in-right';
        case 'LOGOUT':
            return 'box-arrow-right';
        default:
            return 'record-circle';
    }
}
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-clock-history"></i> Activity Log</h2>
    </div>
</div>

<!-- Summary Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card primary">
            <div class="card-body">
                <h6 class="card-title">Today's Activities</h6>
                <h3><?php echo $today_count; ?></h3>
                <small class="text-white-50">Current day</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card info">
            <div class="card-body">
                <h6 class="card-title">This Week</h6>
                <h3><?php echo $week_count; ?></h3>
                <small class="text-white-50">Last 7 days</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card success">
            <div class="card-body">
                <h6 class="card-title">Total Activities</h6>
                <h3><?php echo $total_records; ?></h3>
                <small class="text-white-50">All time</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card warning">
            <div class="card-body">
                <h6 class="card-title">Active Users</h6>
                <h3><?php echo count($users_list); ?></h3>
                <small class="text-white-50">Unique users</small>
            </div>
        </div>
    </div>
</div>

<!-- Filter Section -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">User</label>
                <select class="form-select form-select-sm" name="filter_user">
                    <option value="">All Users</option>
                    <?php foreach ($users_list as $user): ?>
                        <option value="<?php echo htmlspecialchars($user); ?>" <?php echo $filter_user === $user ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Action Type</label>
                <select class="form-select form-select-sm" name="filter_action">
                    <option value="">All Actions</option>
                    <?php foreach ($actions_list as $action): ?>
                        <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $filter_action === $action ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($action); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" class="form-control form-control-sm" name="filter_from_date" value="<?php echo htmlspecialchars($filter_from_date); ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" class="form-control form-control-sm" name="filter_to_date" value="<?php echo htmlspecialchars($filter_to_date); ?>">
            </div>
            
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-search"></i> Search
                </button>
                <a href="activity-log.php" class="btn btn-sm btn-secondary">
                    <i class="bi bi-arrow-clockwise"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Activity Breakdown -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Action Type Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($action_breakdown as $action): ?>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="text-center">
                            <h6><?php echo htmlspecialchars($action['action_type']); ?></h6>
                            <h3 class="mb-0"><?php echo $action['count']; ?></h3>
                            <small class="text-muted">activities</small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Activity Log Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-list-check"></i> Activity Records
            <?php if ($total_records > 0): ?>
                <span class="badge bg-secondary ms-2"><?php echo $total_records; ?></span>
            <?php endif; ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (!empty($activities)): ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Item</th>
                        <th>Details</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td>
                            <small class="text-muted"><?php echo formatDateTime($activity['timestamp']); ?></small>
                        </td>
                        <td>
                            <small><strong><?php echo htmlspecialchars($activity['user']); ?></strong></small>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo getActionBadgeColor($activity['action_type']); ?>">
                                <i class="bi bi-<?php echo getActionIcon($activity['action_type']); ?>"></i>
                                <?php echo htmlspecialchars($activity['action_type']); ?>
                            </span>
                        </td>
                        <td>
                            <small>
                                <?php if (!empty($activity['item_id'])): ?>
                                    <strong><?php echo htmlspecialchars($activity['item_id']); ?></strong>
                                    <br>
                                    <?php echo htmlspecialchars($activity['item_name']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </small>
                        </td>
                        <td>
                            <small>
                                <?php 
                                    if (!empty($activity['details'])) {
                                        $details = htmlspecialchars($activity['details']);
                                        // Parse FROM X TO Y format
                                        if (preg_match('/FROM\s*([\d,]+)\s*TO\s*([\d,]+)/i', $details, $matches)) {
                                            $from = $matches[1];
                                            $to = $matches[2];
                                            echo '<strong class="text-primary">' . $from . '</strong> <i class="bi bi-arrow-right" style="font-size: 0.8rem;"></i> <strong class="text-danger">' . $to . '</strong>';
                                            // Show the rest of details if any
                                            $rest = trim(preg_replace('/FROM\s*([\d,]+)\s*TO\s*([\d,]+)/i', '', $details));
                                            if (!empty($rest)) {
                                                echo '<br><small class="text-muted">' . $rest . '</small>';
                                            }
                                        } else {
                                            echo $details;
                                        }
                                    } else {
                                        echo '-';
                                    }
                                ?>
                            </small>
                        </td>
                        <td>
                            <small>
                                <?php if ($activity['quantity'] > 0): ?>
                                    <strong><?php echo number_format($activity['quantity']); ?> pcs</strong>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="activity-log.php?page=1<?php echo !empty($filter_user) ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo !empty($filter_action) ? '&filter_action=' . urlencode($filter_action) : ''; ?>">First</a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="activity-log.php?page=<?php echo $page - 1; ?><?php echo !empty($filter_user) ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo !empty($filter_action) ? '&filter_action=' . urlencode($filter_action) : ''; ?>">Previous</a>
                    </li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <li class="page-item active">
                            <span class="page-link"><?php echo $i; ?></span>
                        </li>
                    <?php elseif ($i >= $page - 2 && $i <= $page + 2): ?>
                        <li class="page-item">
                            <a class="page-link" href="activity-log.php?page=<?php echo $i; ?><?php echo !empty($filter_user) ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo !empty($filter_action) ? '&filter_action=' . urlencode($filter_action) : ''; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="activity-log.php?page=<?php echo $page + 1; ?><?php echo !empty($filter_user) ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo !empty($filter_action) ? '&filter_action=' . urlencode($filter_action) : ''; ?>">Next</a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="activity-log.php?page=<?php echo $total_pages; ?><?php echo !empty($filter_user) ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo !empty($filter_action) ? '&filter_action=' . urlencode($filter_action) : ''; ?>">Last</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>

        <?php else: ?>
        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle"></i> No activity records found.
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

