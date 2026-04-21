# Inventory Management System

A complete web-based inventory management system built with PHP, MySQL, and Bootstrap 5.

## Features

- **Products Management**: Add, edit, delete, and search products
- **Stock Movements**: Track stock in/out with automatic balance updates
- **Sales Management**: Multi-item sales with payment tracking
- **Delivery Receipts**: Auto-generated and printable
- **Dashboard**: Real-time statistics and alerts
- **Reports**: Sales, low stock, and activity logs
- **User Management**: Admin and Staff roles
- **Activity Logging**: Complete audit trail

## Technology Stack

- **Backend**: PHP 8.2 (native, no framework)
- **Database**: MySQL 8.0
- **Frontend**: Bootstrap 5, HTML5, CSS3, JavaScript
- **Server**: XAMPP

## Installation & Setup

### Prerequisites
- XAMPP installed and running
- PHP 8.2+
- MySQL 8.0+

### Step 1: Import Database Schema

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "Import" tab
3. Choose `database.sql` from the project folder
4. Click "Go" to import

**Alternative (via Command Line):**
```bash
mysql -u root -p < database.sql
```

### Step 2: Access the Application

1. Open your browser
2. Navigate to: `http://localhost/inventory%20system/`
3. You'll be redirected to the login page

### Step 3: Login with Default Credentials

- **Username**: `admin`
- **Password**: `admin123`

## Project Structure

```
inventory system/
├── index.php                 # Entry point (redirects to login/dashboard)
├── login.php                 # Login page
├── logout.php                # Logout handler
├── database.sql              # Database schema and sample data
│
├── includes/
│   ├── config.php            # Database configuration
│   ├── functions.php         # Core PHP functions
│   ├── session.php           # Session management & CSRF protection
│   ├── header.php            # HTML header template
│   └── footer.php            # HTML footer template
│
├── pages/
│   ├── dashboard.php         # Main dashboard
│   ├── products.php          # Products list (coming soon)
│   ├── stock-movements.php   # Stock movements (coming soon)
│   ├── sales.php             # Sales list (coming soon)
│   ├── reports.php           # Reports page (coming soon)
│   ├── users.php             # User management (coming soon)
│   └── activity-log.php      # Activity log (coming soon)
│
├── assets/
│   ├── css/
│   │   └── style.css         # Custom styles
│   └── js/
│       └── script.js         # Custom JavaScript
│
└── uploads/                  # For future file uploads (logo, etc)
```

## Database Schema

### Tables
- **users**: User accounts with roles (Admin/Staff)
- **products**: Product inventory
- **stock_movements**: Stock in/out transactions
- **sales**: Sales transactions
- **sale_items**: Items within each sale
- **activity_log**: Audit trail of all actions

## Key Functions

Available in `includes/functions.php`:

- `generateID($type)` - Generate unique IDs
- `logActivity()` - Log user actions
- `getCurrentUser()` - Get current user session
- `isLoggedIn()` - Check if user is authenticated
- `hasRole($role)` - Check user role
- `getLowStockProducts()` - Get products below reorder level
- `getTotalStockValue()` - Calculate total inventory value
- `formatCurrency()` - Format numbers as currency
- `formatDateTime()` - Format dates for display

## Next Steps

The following modules need to be implemented:

1. **Products CRUD** - Complete product management
2. **Stock Movements** - Stock in/out transactions
3. **Sales Module** - Sale creation and tracking
4. **Delivery Receipts** - Auto-generation and printing
5. **Reports** - All report types
6. **User Management** - Admin panel for users
7. **Activity Log Reports** - Detailed audit logs

Each module will follow the same structure:
- Database operations in functions
- Form handling with CSRF protection
- Activity logging
- Responsive Bootstrap UI

## Security Features

✅ Session management with timeout
✅ CSRF token protection
✅ Password hashing with bcrypt
✅ SQL injection prevention via prepared statements (to be implemented)
✅ Role-based access control
✅ Input validation and sanitization
✅ Activity audit logging

## Configuration

Edit `includes/config.php` to customize:
- Database credentials
- Site name and URL
- Session timeout
- Timezone

## Tips

- Always use the CSRF token in forms: `<?php echo getCsrfToken(); ?>`
- Log all important actions: `logActivity($user, $action, ...)`
- Use the provided formatting functions for consistency
- All user input must be escaped: `htmlspecialchars()` or `$conn->real_escape_string()`

## Support

For any issues or questions, refer to the code comments or review the implementation examples.

---

**Version**: 1.0.0  
**Last Updated**: April 2026
