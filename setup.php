<!DOCTYPE html>
<html>
<head>
    <title>Setup - Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
        }
        code {
            background-color: #ecf0f1;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-weight: 500;
        }
        .setup-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container text-center">
        <div class="setup-icon">
            <i class="bi bi-gear-fill" style="color: #667eea;"></i>
        </div>
        <h2 class="mb-4">Inventory System Setup</h2>
        
        <?php
        require_once 'includes/config.php';

        // Check if any admin user exists
        $query = "SELECT COUNT(*) as admin_count FROM users WHERE role = 'Admin'";
        $result = $conn->query($query);
        $admin_count = $result->fetch_assoc()['admin_count'] ?? 0;

        if ($admin_count > 0) {
            echo '<div class="alert alert-success" role="alert">';
            echo '<i class="bi bi-check-circle"></i> <strong>System Ready!</strong>';
            echo '</div>';
            
            echo '<div class="text-start mt-4 mb-4">';
            echo '<p><strong>✅ Database has been initialized.</strong></p>';
            echo '<hr>';
            echo '<p class="text-muted small mb-3">Log in with your admin credentials to get started.</p>';
            echo '<ul class="text-muted small">';
            echo '<li>Manage users and staff accounts</li>';
            echo '<li>Track inventory and sales</li>';
            echo '<li>Generate reports and analytics</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '<p class="text-warning small mb-3"><i class="bi bi-exclamation-triangle"></i> Remember to delete this setup.php file for security.</p>';
            echo '<a href="login.php" class="btn btn-primary btn-lg">';
            echo '<i class="bi bi-box-arrow-right"></i> Go to Login';
            echo '</a>';
        } else {
            echo '<div class="alert alert-danger">';
            echo '<i class="bi bi-exclamation-circle"></i> <strong>Setup Required</strong>';
            echo '</div>';
            echo '<p class="text-muted small">Please import the database schema first:</p>';
            echo '<p><code style="display: block; padding: 10px; background: #f0f0f0; border-radius: 5px; margin-top: 10px;">mysql -u root &lt; database.sql</code></p>';
            echo '<p class="text-muted small mt-3">Then create your first admin account through the Users Management page.</p>';
        }
        ?>
    </div>
</body>
</html>
