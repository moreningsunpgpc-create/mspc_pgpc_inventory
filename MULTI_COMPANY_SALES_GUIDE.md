# 🏢 Multi-Company Sales System Guide

## Overview
The inventory system now supports multi-company sales operations with **shared inventory** but **separate sales records and reporting**.

### Companies
- **PGPC** (Philgreen Plastics Corp.) - Company ID: 1
- **MSPC** (More-ning Sun Packaging Corp.) - Company ID: 2

---

## 📋 Features Implemented

### 1. **Sales Management Hub** (`pages/sales.php`)
Central hub for all sales operations with quick access to:
- ✅ Create New Sale
- ✅ View All Sales
- ✅ Sales Report
- ✅ Company Dashboards (PGPC & MSPC)

**Access**: Click "Sales" in main menu

---

### 2. **Create New Sale** (`pages/sales/new.php`)
Create sales transactions with multi-company support.

#### Features:
- **Company Selection** (Required) - Choose PGPC or MSPC
- **Customer Name** (Optional) - Defaults to "Walk-in Customer"
- **Payment Method** - Cash, GCash, Bank Transfer
- **Payment Terms** - Full Payment or Partial Payment
- **Shopping Cart** - Add/remove products dynamically
- **Stock Management** - Real-time stock validation
- **Automatic Stock Deduction** - Stock reduced when sale completed

#### Workflow:
1. Select company
2. Add products to cart
3. Enter customer info
4. Choose payment method & terms
5. Enter amount paid
6. Click "Complete Sale"
7. Stock automatically deducts (shared inventory)
8. Sale recorded with company_id

**Access**: `Sales > Start Sale` or `/sales/new.php`

---

### 3. **Sales List with Company Filter** (`pages/sales/index.php`)
View all sales with filtering and search capabilities.

#### Features:
- **Company Filter** - All, PGPC (Blue Badge), MSPC (Green Badge)
- **Search** - By Sale ID, DR #, or Customer Name
- **Columns**:
  - Sale ID
  - Company (Color-coded badge)
  - Customer Name
  - DR Number
  - Total Amount
  - Payment Method & Amount
  - Balance (if partial payment)
  - Sold By
  - Date & Time

#### Display:
- PGPC Badge: `<span class="badge bg-primary">PGPC</span>`
- MSPC Badge: `<span class="badge bg-success">MSPC</span>`
- Paid Status: Green "PAID" badge
- Unpaid Balance: Yellow warning badge with amount

**Access**: `Sales > View Sales` or `/sales/index.php`

---

### 4. **Company Sales Dashboard** (`pages/sales/company_dashboard.php`)
Detailed sales dashboard for each company.

#### Features:
- **Company Information Display**
  - Company Name & Code
  - Address
  - Contact Person
  - Contact Number

- **Sales Summary Cards**
  - Today's Sales
  - This Week's Sales
  - This Month's Sales

- **Recent Transactions** (Last 10 sales)
  - Sale ID
  - Customer Name
  - Total Amount
  - Payment Method & Amount
  - Balance Status
  - Sold By
  - Transaction Date

#### Access:
- PGPC Dashboard: `/sales/company_dashboard.php?company_id=1`
- MSPC Dashboard: `/sales/company_dashboard.php?company_id=2`
- Or: Click "View Dashboard" from Sales Hub
- Or: Click "View" button in Dashboard Sales by Company cards

---

### 5. **Dashboard Integration** (`pages/dashboard.php`)
Main dashboard updated with company sales data.

#### New Section: "Sales by Company"
Two side-by-side cards showing:
- **PGPC Card** (Blue)
  - Today's Sales Amount
  - Quick "View All Sales" button
  - Direct link to PGPC Dashboard

- **MSPC Card** (Green)
  - Today's Sales Amount
  - Quick "View All Sales" button
  - Direct link to MSPC Dashboard

**Access**: Dashboard home page - scroll to "Sales by Company" section

---

### 6. **Sales Report with Filters** (`pages/reports/sales.php`)
Comprehensive sales reporting with multi-criteria filtering.

#### Features:
- **Company Filter** - All Companies, PGPC, or MSPC
- **Date Range Picker**
  - From Date
  - To Date
- **Summary Statistics**
  - Total Transactions
  - Total Sales Amount
  - Total Amount Paid

#### Report Columns:
- Sale ID
- Company (PGPC = Blue, MSPC = Green)
- Customer Name
- DR Number
- Number of Items
- Total Amount
- Amount Paid
- Balance (with status badge)
- Payment Method
- Sold By
- Date & Time

#### Actions:
- Filter/Search
- Reset Filters
- Print Report (Print button)

**Access**: `Reports > Sales Report` or `/reports/sales.php`

---

## 🔄 Data Flow: Creating a Sale

```
1. User selects Company (1 for PGPC or 2 for MSPC)
2. User adds products to cart
3. System validates:
   - Company exists and is Active
   - Products have sufficient stock
   - Cart not empty
4. User completes sale with payment info
5. System creates transaction:
   a) Insert into sales table with company_id
   b) Insert into sale_items table
   c) UPDATE products.stock (DEDUCT qty)
   d) INSERT stock_movements for audit trail
   e) Log activity in activity_log
6. Stock deduction applies ONCE (shared inventory)
7. Sale recorded with company_id for reporting
```

---

## 📊 Database Schema

### Companies Table
```sql
CREATE TABLE companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_code VARCHAR(20) UNIQUE,      -- PGPC, MSPC
    company_name VARCHAR(100),            -- Full name
    address TEXT,                         -- Company address
    contact_person VARCHAR(100),          -- Contact name
    contact_number VARCHAR(20),           -- Phone number
    status ENUM('Active', 'Inactive'),    -- Status
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Sales Table (Updated)
```sql
CREATE TABLE sales (
    ...
    company_id INT NOT NULL,              -- NEW: Foreign key to companies
    ...
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE RESTRICT
);
```

---

## 🎯 Key Concepts

### Shared Inventory ✅
- **ONE inventory pool** for both PGPC and MSPC
- When PGPC sells 5 units → stock reduces by 5
- When MSPC sells 3 units → stock reduces by 3
- Total reduction: 8 units from shared inventory
- No company-specific inventory separation

### Separated Sales Records ✅
- Each sale is tagged with `company_id`
- PGPC sales have `company_id = 1`
- MSPC sales have `company_id = 2`
- Can filter, report, and analyze per company

### Stock Movements ✅
- All stock movements recorded in `stock_movements` table
- Shows type: "STOCK IN" or "STOCK OUT"
- Remarks field indicates which sale it relates to
- Complete audit trail maintained

### Payment Tracking ✅
- Supports Full Payment or Partial Payment
- Tracks amount_paid and balance
- Can identify unpaid balances per company
- Payment method recorded (Cash, GCash, Bank Transfer)

---

## 🚀 Quick Navigation

| Feature | Path | Access |
|---------|------|--------|
| Sales Hub | `/sales.php` | Main Menu → Sales |
| New Sale | `/sales/new.php` | Sales Hub → Start Sale |
| All Sales | `/sales/index.php` | Sales Hub → View Sales |
| Sales Report | `/reports/sales.php` | Reports → Sales Report |
| PGPC Dashboard | `/sales/company_dashboard.php?company_id=1` | Sales Hub → PGPC View Dashboard |
| MSPC Dashboard | `/sales/company_dashboard.php?company_id=2` | Sales Hub → MSPC View Dashboard |
| Main Dashboard | `/dashboard.php` | Dashboard (scroll to Sales by Company) |

---

## 📝 User Workflows

### Workflow 1: Sell for PGPC
```
Sales → Start Sale
  ↓
Select Company: PGPC
  ↓
Add Products to Cart
  ↓
Customer Name: [Optional]
  ↓
Payment Method: Cash/GCash/Bank Transfer
  ↓
Payment Terms: Full/Partial
  ↓
Amount Paid: [Amount]
  ↓
Complete Sale
  ↓
✅ Sale recorded with PGPC company_id
✅ Stock deducted from shared inventory
✅ Activity logged
```

### Workflow 2: View Company Sales
```
Dashboard
  ↓
Scroll to "Sales by Company"
  ↓
Click PGPC or MSPC Card
  ↓
View Company Dashboard
  ↓
See Today's Sales, This Week, This Month
  ↓
View Recent Transactions
```

### Workflow 3: Generate Sales Report
```
Reports
  ↓
Click "Sales Report"
  ↓
Select Company (Optional)
  ↓
Enter Date Range (Optional)
  ↓
Click Filter
  ↓
View Table with Summary
  ↓
Print if needed
```

---

## 🛠️ Troubleshooting

### Issue: "Cart is empty" error
**Solution**: Add at least one product to cart before completing sale

### Issue: "Insufficient stock" error
**Solution**: Choose products with higher available stock

### Issue: No sales showing in report
**Solution**: Check if date range is correct and company is selected

### Issue: Stock not deducting
**Solution**: 
- Verify sale was completed (not cancelled)
- Check stock_movements table for audit trail
- Verify products exist and are Active

---

## 📌 Important Notes

1. **STOCK IS SHARED** - No separate inventory per company
2. **Company Selection Required** - Must choose company when creating sale
3. **Auto Audit Trail** - All stock movements logged automatically
4. **Payment Tracking** - Supports partial payments with balance calculation
5. **Secure** - CSRF tokens on all forms
6. **Data Integrity** - Foreign key constraints prevent orphaned records

---

## 🔒 Security Features

✅ CSRF Token Protection on all forms
✅ User authentication required
✅ Role-based access (Admin for reports)
✅ Input validation and sanitization
✅ SQL injection prevention via real_escape_string()
✅ Foreign key constraints
✅ Activity logging for audit trail

---

## 📞 Support

For issues or questions about the multi-company sales system:
1. Check this guide
2. Review activity log for debugging
3. Verify database integrity
4. Check browser console for JavaScript errors

---

**Last Updated**: April 17, 2026
**System Version**: Multi-Company Sales v1.0
