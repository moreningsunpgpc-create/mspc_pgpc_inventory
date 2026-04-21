<?php
/**
 * Database Functions
 */

// Generate unique IDs with format
function generateID($type) {
    global $conn;
    
    $year = date('Y');
    
    switch($type) {
        case 'product':
            $prefix = 'PRD';
            $table = 'products';
            $column = 'product_id';
            $format = 'PRD%04d';
            break;
        case 'sale':
            $prefix = 'SALE';
            $table = 'sales';
            $column = 'sale_id';
            $format = 'SALE%06d';
            break;
        case 'transaction':
            $prefix = 'TXN';
            $table = 'stock_movements';
            $column = 'transaction_id';
            $format = 'TXN%06d';
            break;
        case 'dr':
            $prefix = 'DR-' . $year;
            $table = 'sales';
            $column = 'dr_number';
            $format = 'DR-' . $year . '-%04d';
            break;
        default:
            return null;
    }
    
    // Get the latest ID for this type
    $query = "SELECT $column FROM $table WHERE $column LIKE '$prefix%' ORDER BY id DESC LIMIT 1";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastID = $row[$column];
        
        // Extract number from last ID
        if ($type === 'dr') {
            preg_match('/DR-\d+-(\d+)/', $lastID, $matches);
            $number = (int)$matches[1] + 1;
        } else {
            preg_match('/\d+/', substr($lastID, strlen($prefix)), $matches);
            $number = (int)$matches[0] + 1;
        }
    } else {
        $number = 1;
    }
    
    return sprintf($format, $number);
}

// Log activity
function logActivity($user, $action_type, $item_id = null, $item_name = null, $quantity = null, $details = null) {
    global $conn;
    
    $user = $conn->real_escape_string($user);
    $action_type = $conn->real_escape_string($action_type);
    $item_id = $conn->real_escape_string($item_id ?? '');
    $item_name = $conn->real_escape_string($item_name ?? '');
    $quantity = $quantity ?? 0;
    $details = $conn->real_escape_string($details ?? '');
    
    $query = "INSERT INTO activity_log (user, action_type, item_id, item_name, quantity, details, timestamp) 
              VALUES ('$user', '$action_type', '$item_id', '$item_name', $quantity, '$details', NOW())";
    
    return $conn->query($query);
}

// Get current user session
function getCurrentUser() {
    if (isset($_SESSION['user_id'])) {
        global $conn;
        $user_id = (int)$_SESSION['user_id'];
        $query = "SELECT * FROM users WHERE id = $user_id";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
    }
    return null;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . 'login.php');
        exit;
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!hasRole('Admin')) {
        header('Location: ' . SITE_URL . 'pages/dashboard.php');
        exit;
    }
}

// Format currency
function formatCurrency($amount) {
    if ($amount === null || $amount === '') {
        $amount = 0;
    }
    return number_format(floatval($amount), 2, '.', ',');
}

// Format datetime
function formatDateTime($datetime) {
    if (empty($datetime)) {
        return '-';
    }
    return date('M d, Y h:i A', strtotime($datetime));
}

// Format date
function formatDate($date) {
    if (empty($date)) {
        return '-';
    }
    return date('M d, Y', strtotime($date));
}

// Get low stock products
function getLowStockProducts($limit = null) {
    global $conn;
    
    $query = "SELECT * FROM products WHERE stock <= reorder_level AND status = 'Active' ORDER BY stock ASC";
    if ($limit) {
        $query .= " LIMIT $limit";
    }
    
    $result = $conn->query($query);
    $products = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    
    return $products;
}

// Get total stock value
function getTotalStockValue() {
    global $conn;
    
    $query = "SELECT SUM(stock * unit_price) as total_value FROM products WHERE status = 'Active'";
    $result = $conn->query($query);
    
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['total_value'] ?? 0;
    }
    
    return 0;
}

// Get dashboard statistics
function getDashboardStats() {
    global $conn;
    
    $stats = [];
    
    // Total products
    $result = $conn->query("SELECT COUNT(*) as count FROM products WHERE status = 'Active'");
    $stats['total_products'] = $result->fetch_assoc()['count'];
    
    // Total stock value
    $stats['total_stock_value'] = getTotalStockValue();
    
    // Low stock items
    $stats['low_stock_items'] = count(getLowStockProducts());
    
    // Out of stock items
    $result = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock = 0 AND status = 'Active'");
    $stats['out_of_stock'] = $result->fetch_assoc()['count'];
    
    return $stats;
}

// Get today's sales
function getTodaysSales() {
    global $conn;
    
    $query = "SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = CURDATE() AND status = 'Completed'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    
    return $row['total'] ?? 0;
}

// Get this week's sales
function getWeekSales() {
    global $conn;
    
    $query = "SELECT SUM(total_amount) as total FROM sales 
              WHERE WEEK(created_at) = WEEK(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'Completed'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    
    return $row['total'] ?? 0;
}

// Get this month's sales
function getMonthSales() {
    global $conn;
    
    $query = "SELECT SUM(total_amount) as total FROM sales 
              WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND status = 'Completed'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    
    return $row['total'] ?? 0;
}
