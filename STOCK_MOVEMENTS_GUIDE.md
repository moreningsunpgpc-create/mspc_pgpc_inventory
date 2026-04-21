# Stock Movements Feature Guide

## 📋 Features Implemented

### 1. **Stock IN** (`stock/in.php`)
Add inventory to products when:
- Receiving shipment from supplier
- Returns from customer
- Stock adjustment/correction
- Initial inventory setup

**Features:**
- Searchable dropdown of active products only
- Real-time display of current stock
- Auto-fill current stock when product selected
- Quantity input with validation (must be > 0)
- Optional remarks field
- Auto-generate Transaction ID (TXN + timestamp)
- Automatic stock update in products table
- Complete activity logging

**Validation Rules:**
- ✅ Product must be selected
- ✅ Quantity must be > 0
- ✅ Product must be Active status
- ✅ Input sanitization on all fields

---

### 2. **Stock OUT** (`stock/out.php`)
Remove inventory from products when:
- Sales/customer purchases
- Damaged/defective goods
- Returns to supplier
- Stock adjustments
- Clearing old inventory

**Features:**
- Searchable dropdown of active products only
- Real-time display of current stock
- Maximum quantity limit (prevents over-removal)
- Required remarks field (for audit trail)
- Auto-generate Transaction ID
- Automatic stock update
- Complete activity logging

**Validation Rules:**
- ✅ Product must be selected
- ✅ Quantity must be > 0
- ✅ **Cannot remove more than available stock** (Critical validation)
- ✅ Error if trying to remove more than current stock
- ✅ Input sanitization on all fields

---

### 3. **Stock Movements History** (`stock/movements.php`)
View and analyze all stock transactions

**Features:**
- List all stock movements (IN and OUT)
- Filter by type (Stock IN, Stock OUT, or All)
- Filter by product
- Filter by date range
- Statistics dashboard:
  - Total Stock IN (units)
  - Total Stock OUT (units)
  - Net Movement (IN - OUT)
  - Total Transactions
- Color-coded badges (Green for IN, Yellow for OUT)
- Shows transaction details:
  - Transaction ID
  - Type (IN/OUT)
  - Product name and ID
  - Quantity with +/- indicator
  - Performed by (username)
  - Remarks
  - Date & Time

---

## 🎯 How to Use

### **Stock IN Workflow**

1. Navigate to: **Stock Movements** → Click **Stock IN** button
2. **Select Product**: Choose from dropdown (shows product name, ID, current stock)
3. **Verify Stock**: Current stock displayed automatically
4. **Enter Quantity**: Type amount to add (min 1)
5. **Add Remarks** (optional): Note reason (e.g., "Supplier XYZ shipment received")
6. **Click "Add Stock"**
7. **Success**: Redirected to history with success message
8. **Transaction ID** auto-generated and logged

**What Happens Behind Scenes:**
```
1. Generate Transaction ID: TXN20260417145230xxxx
2. Update products table: stock = stock + quantity
3. Insert stock_movements record with all details
4. Log to activity_log for audit trail
5. Redirect to history page
```

---

### **Stock OUT Workflow**

1. Navigate to: **Stock Movements** → Click **Stock OUT** button
2. **Select Product**: Choose from dropdown
3. **Verify Available**: Current stock shown (max you can remove)
4. **Enter Quantity**: Type amount to remove (validation prevents exceeding stock)
5. **Add Remarks** (required): MUST specify reason
   - Examples: "Sale", "Damaged", "Return to supplier"
6. **Click "Remove Stock"**
7. **Success**: Redirected to history with success message

**What Happens Behind Scenes:**
```
1. Validate: quantity <= current_stock (prevents over-removal)
2. If valid:
   - Generate Transaction ID
   - Update products table: stock = stock - quantity
   - Insert stock_movements record
   - Log to activity_log
   - Redirect to history
3. If invalid:
   - Show error: "Insufficient stock. Available: X, Requested: Y"
   - Form preserved for re-entry
```

---

### **View Transaction History**

1. Click **View History** on Stock Movements page
   OR
   After Stock IN/OUT success, automatically goes to history

2. **Available Filters:**
   - Type: All / Stock IN / Stock OUT
   - Product: Filter by specific product
   - Date Range: From and To dates

3. **Statistics Shown:**
   - Total units added (Stock IN)
   - Total units removed (Stock OUT)
   - Net movement (difference)
   - Total number of transactions

4. **Each Transaction Shows:**
   - Transaction ID (clickable/viewable for reference)
   - Type badge (Green IN, Yellow OUT)
   - Product name and ID
   - Quantity with +/- indicator
   - Who performed it
   - Remarks/reason
   - Exact date and time

---

## 🔒 Security Features

✅ **CSRF Protection** - All forms include CSRF tokens
✅ **Input Sanitization** - All inputs escaped via `$conn->real_escape_string()`
✅ **Business Logic Validation** - Cannot remove more stock than exists
✅ **Activity Logging** - Every transaction logged with user/timestamp
✅ **Authentication** - Requires login via `requireLogin()`
✅ **Audit Trail** - Complete history of who did what and when

---

## 📊 Database Operations

### **Stock IN Insert**
```php
// Update stock
UPDATE products SET stock = stock + quantity WHERE product_id = 'PRD0001'

// Record movement
INSERT INTO stock_movements 
(transaction_id, product_id, product_name, type, quantity, remarks, performed_by, created_at)
VALUES ('TXN20260417145230...', 'PRD0001', 'Laptop', 'STOCK IN', 5, 'Supplier shipment', 'admin', NOW())

// Log activity
INSERT INTO activity_log 
(user, action_type, item_id, item_name, quantity, details, timestamp)
VALUES ('admin', 'STOCK IN', 'PRD0001', 'Laptop', 5, 'Stock addition...', NOW())
```

### **Stock OUT Insert**
```php
// Validate stock
SELECT stock FROM products WHERE product_id = 'PRD0001'

// If quantity <= stock:
UPDATE products SET stock = stock - quantity WHERE product_id = 'PRD0001'

INSERT INTO stock_movements 
(transaction_id, product_id, product_name, type, quantity, remarks, performed_by, created_at)
VALUES ('TXN20260417145245...', 'PRD0001', 'Laptop', 'STOCK OUT', 2, 'Sold to customer', 'admin', NOW())
```

---

## 📝 Activity Logging Examples

### **Stock IN Log Entry**
```
User: admin
Action: STOCK IN
Item ID: PRD0005
Item Name: Keyboard Mechanical
Quantity: 20
Details: Stock addition. Transaction ID: TXN20260417145230xxxx. New stock: 32. Remarks: Supplier delivery
Timestamp: Apr 17, 2026 2:52 PM
```

### **Stock OUT Log Entry**
```
User: admin
Action: STOCK OUT
Item ID: PRD0001
Item Name: Laptop Computer
Quantity: 1
Details: Stock removal. Transaction ID: TXN20260417145245yyyy. New stock: 4. Remarks: Sold to customer
Timestamp: Apr 17, 2026 2:53 PM
```

---

## ✅ Testing Checklist

### **Stock IN Tests**
- [ ] Add product to stock with all fields
- [ ] Verify current stock displays correctly
- [ ] Check transaction ID auto-generates
- [ ] Verify product stock updated in products table
- [ ] Check activity log entry created
- [ ] Verify success message shows
- [ ] Check stock/movements.php history updated
- [ ] Test on mobile (responsive)

### **Stock OUT Tests**
- [ ] Remove product from stock
- [ ] Verify current stock shows as max
- [ ] Try to remove more than available (should error)
- [ ] Verify error message displays correctly
- [ ] Remove valid quantity
- [ ] Verify stock decreases correctly
- [ ] Check activity log entry
- [ ] Verify history shows Stock OUT with -quantity

### **History/Filtering Tests**
- [ ] View all movements
- [ ] Filter by Type: STOCK IN only
- [ ] Filter by Type: STOCK OUT only
- [ ] Filter by Product
- [ ] Filter by Date Range
- [ ] Verify statistics update correctly
- [ ] Check pagination if many records
- [ ] Verify Transaction IDs are unique

### **Edge Cases**
- [ ] Stock OUT to zero (should work)
- [ ] Stock OUT with zero stock (should error)
- [ ] Multiple Stock IN/OUT quickly (concurrency)
- [ ] Large quantities (999,999 units)
- [ ] Special characters in remarks
- [ ] Very long remarks text

---

## 🔧 File Structure

```
pages/
├── stock-movements.php          # Main hub/landing page
└── stock/
    ├── in.php                   # Stock IN form (↳ processes to history)
    ├── out.php                  # Stock OUT form (↳ processes to history)
    └── movements.php            # Transaction history & analytics
```

---

## 📁 Database Tables Used

### **stock_movements** (Core table)
```sql
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(50) UNIQUE NOT NULL,
    product_id VARCHAR(50) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    type ENUM('STOCK IN', 'STOCK OUT') NOT NULL,
    quantity INT NOT NULL,
    remarks TEXT,
    performed_by VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product_id (product_id),
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
);
```

### **products** (Updated)
```sql
-- stock column modified via:
UPDATE products SET stock = stock + quantity   -- Stock IN
UPDATE products SET stock = stock - quantity   -- Stock OUT
```

### **activity_log** (Audit trail)
```sql
-- Entries created for each transaction with complete details
INSERT INTO activity_log (user, action_type, item_id, item_name, quantity, details, timestamp)
```

---

## 🐛 Common Issues & Solutions

**Issue: "Insufficient stock" error when trying to remove**
- Solution: Check current available quantity, try a smaller amount

**Issue: Transaction ID appears duplicate**
- Solution: Extremely rare (1 in 9000 chance), refresh and retry

**Issue: Stock not updating in products list**
- Solution: Refresh products.php page, stock updates immediately

**Issue: Cannot find product in dropdown**
- Solution: Verify product status is "Active" (Inactive products don't appear)

---

## 🚀 Next Steps

After Stock Movements is tested:
1. **Sales Module** - Create sales transactions
2. **Delivery Receipts** - Auto-generate printable receipts
3. **Reports** - Sales and stock reports
4. **User Management** - Additional users and roles

---

**Status**: ✅ Ready for Testing
