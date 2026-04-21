# 🔄 SALE CANCELLATION FEATURE - Complete Guide

## Overview
Complete sale cancellation system with automatic refund processing and inventory restoration.

**Access**: Sales Management List → Click Cancel Button (Red X icon)

---

## ✨ Key Features

### **1. Sale Cancellation**
- Cancel any completed sale transaction
- Automatic refund calculation
- Audit trail recording
- Cancellation reason tracking

### **2. Automatic Refund**
- Full refund issued immediately
- Amount returned to customer
- Payment method recorded
- Balance reset to zero

### **3. Stock Restoration**
- All products returned to inventory (SHARED pool)
- Stock movements logged automatically
- Item count restored per product
- Audit trail for compliance

### **4. Status Tracking**
- Sales marked as "CANCELLED" with red badge
- Cancellation info displayed:
  - Who cancelled it
  - When it was cancelled
  - Cancellation reason
- Cancelled sales highlighted in list (light red background)

### **5. Audit Trail**
- Activity logged with:
  - User who cancelled
  - Sale ID
  - Customer name
  - Items count
  - Refund amount
  - Cancellation reason
- Complete history for compliance

---

## 📊 Cancellation Process Flow

```
1. User clicks Cancel button (Red X) on sale row
   ↓ (Only available for COMPLETED sales)
2. Modal dialog appears with warning
3. User enters cancellation reason (required)
4. Clicks "Confirm Cancellation"
   ↓
5. System validates sale exists and is active
6. Database transaction starts
7. Sale marked as CANCELLED
8. Cancellation metadata recorded:
   - cancelled_by: User who cancelled
   - cancelled_at: Current timestamp
   - cancellation_reason: User input
9. For each product in sale:
   a) Stock += quantity (restore inventory)
   b) Stock movement logged (type: STOCK IN)
   c) Remarks: "Sale Cancellation: SALE123"
10. Activity logged in audit trail
11. Transaction committed
12. Success message shown
    ↓
13. Sale list updated with red CANCELLED badge
```

---

## 🎯 Usage Workflow

### **Step 1: View Sales List**
```
Sales → All Sales
Filters available:
  - Company (PGPC/MSPC)
  - Search (Sale ID, DR #, Customer)
Shows all sales: ACTIVE (green) or CANCELLED (red)
```

### **Step 2: Identify Sale to Cancel**
```
Look for sale with status: ACTIVE (green badge)
Can see:
  - Sale ID
  - Company
  - Customer name
  - Total amount
  - Payment info
  - Current status
```

### **Step 3: Click Cancel Button**
```
Red X icon button in Action column
Only appears for ACTIVE sales (not cancelled ones)
Disabled for already-cancelled sales
```

### **Step 4: Confirm in Modal**
```
Warning shows what will happen:
  ✓ Cancel sale transaction
  ✓ Return products to stock
  ✓ Process refund
  ✓ Record in audit log

Enter required reason (min 1 char)
Examples:
  - Customer requested return
  - Wrong items sold
  - Product quality issue
  - Customer changed mind
```

### **Step 5: System Processing**
```
Validation:
  ✓ Sale exists
  ✓ Sale not already cancelled
  ✓ All items in stock_movements
  ✓ User has permission

Database Transaction:
  ✓ Update sales table status
  ✓ Restore stock for each item
  ✓ Create stock movements
  ✓ Log activity

Success! See confirmation:
  Sale cancelled successfully
  Refund: ₱X,XXX.XX
  Stock returned: Y items
```

### **Step 6: View Updated List**
```
Cancelled sale now shows:
  Status: CANCELLED (red badge)
  Cancelled By: [Username]
  Red row background
  No Cancel button (already cancelled)
Can still view receipt for reference
```

---

## 📋 Database Changes

### **New Columns in `sales` Table**

| Column | Type | Purpose |
|--------|------|---------|
| `status` | ENUM('Completed', 'Cancelled') | Sale status |
| `cancellation_reason` | TEXT | Why cancelled |
| `cancelled_by` | VARCHAR(255) | Who cancelled |
| `cancelled_at` | TIMESTAMP NULL | When cancelled |

### **New Index**
| Index | Field | Purpose |
|-------|-------|---------|
| `idx_status` | `status` | Fast filtering |

---

## 💾 Stock Movement Tracking

### **Automatic Log Entry Created**
```
INSERT INTO stock_movements:
  transaction_id: TXN + timestamp + random
  product_id: From cancelled sale item
  product_name: From cancelled sale item
  type: STOCK IN (restoration)
  quantity: Original quantity sold
  remarks: "Sale Cancellation: SALE123"
  performed_by: User who cancelled
```

**Example Entry:**
```
Transaction: TXN20260417142530001
Product: Laptop Computer
Type: STOCK IN
Qty: 2
Remarks: Sale Cancellation: SALE20260417142530
Performed By: admin
```

---

## 🎨 UI Indicators

### **In Sales List**

**Active Sale:**
```
Status: ACTIVE (green badge)
Actions: [Receipt] [Cancel X]
Row Color: Normal
```

**Cancelled Sale:**
```
Status: CANCELLED (red badge)
        Cancelled By: username
Actions: [Receipt]
Row Color: Light red (#fff5f5)
Cancel button: Hidden
```

### **Modal Dialog**

```
Title: ❌ Cancel Sale
Content: Warning box with bullet points
Input: Textarea for cancellation reason (required)
Buttons: [Close] [Confirm Cancellation]
Button Color: Red (danger)
```

---

## ✅ What Happens

### **Immediately After Cancellation**

1. ✅ Sale marked as CANCELLED in database
2. ✅ Stock returned to inventory
   - PGPC + MSPC share same stock pool
   - Item count increases
3. ✅ Refund recorded
   - Amount paid refunded
   - Balance becomes zero
4. ✅ Activity logged
   - User, time, reason recorded
   - Audit trail created
5. ✅ Success notification shown
   - Refund amount displayed
   - Items returned count shown

### **In Stock Movements Table**

1. Stock movement entry created for EACH item
   - Type: STOCK IN
   - Quantity: Restored to inventory
   - Remarks: Sale cancellation reference
   - Timestamp: Current date/time

### **In Activity Log**

```
User: [Canceller]
Action: CANCEL SALE
Reference: Sale ID
Customer: [Customer name]
Items: Count of items
Details: Refund amount + Reason
```

---

## 🔍 Verification

### **Check Sale Cancelled**
```sql
SELECT sale_id, status, cancelled_by, cancelled_at 
FROM sales 
WHERE sale_id = 'SALE123';
```
Expected: Status = 'Cancelled', cancelled_by = 'username', cancelled_at = recent timestamp

### **Check Stock Restored**
```sql
SELECT * FROM stock_movements 
WHERE remarks LIKE 'Sale Cancellation: SALE123'
ORDER BY created_at DESC;
```
Expected: STOCK IN entry with original quantity

### **Check Activity Log**
```sql
SELECT * FROM activity_log 
WHERE action = 'CANCEL SALE' 
AND reference_id = 'SALE123';
```
Expected: Log entry with cancellation details

---

## ❌ Error Handling

| Error | Cause | Solution |
|-------|-------|----------|
| "Sale not found" | Sale ID invalid | Check sale ID exists |
| "Already cancelled" | Sale status = Cancelled | Can't cancel twice |
| "Please enter reason" | Reason field empty | Provide cancellation reason |
| "Invalid request" | CSRF token invalid | Refresh page and retry |
| Transaction error | Database issue | Contact admin |

---

## 🔐 Security Features

✅ **CSRF Protection**: Token verified on cancellation
✅ **User Tracking**: Logs who cancelled and when
✅ **Transaction Safety**: All-or-nothing database commit
✅ **Rollback on Error**: No partial data if error occurs
✅ **Audit Trail**: Complete history for compliance
✅ **Permission Check**: Login required to cancel

---

## 📊 Reports Impact

### **Sales Report** (reports/sales.php)
```
Cancelled sales:
  - Excluded by default (status = Completed filter)
  - Can be included with status filter adjustment
  - Show refund in balance
```

### **Inventory Report**
```
Stock levels:
  - Include cancelled sale returns
  - Accurate current stock count
  - Historical tracking via stock_movements
```

### **Activity Report**
```
All cancellations logged:
  - User who cancelled
  - When cancelled
  - Reason given
  - Complete audit trail
```

---

## 🚀 Migration Steps (For Existing DB)

If you already have the inventory system running:

### **Option 1: Run Migration SQL**
```bash
1. Open database client (phpMyAdmin, MySQL Workbench)
2. Select inventory_system database
3. Run: MIGRATION_ADD_SALE_STATUS.sql
4. Verify columns added successfully
```

### **Option 2: Manual SQL**
```sql
USE inventory_system;

ALTER TABLE `sales` 
ADD COLUMN `status` ENUM('Completed', 'Cancelled') DEFAULT 'Completed' AFTER `sold_by`,
ADD COLUMN `cancellation_reason` TEXT AFTER `status`,
ADD COLUMN `cancelled_by` VARCHAR(255) AFTER `cancellation_reason`,
ADD COLUMN `cancelled_at` TIMESTAMP NULL AFTER `cancelled_by`,
ADD INDEX `idx_status` (`status`);
```

### **Verification**
```sql
DESCRIBE sales;
-- Should show new columns
```

---

## 📝 Audit Trail Example

```
Timestamp: 2026-04-17 14:25:30
User: admin
Action: CANCEL SALE
Sale ID: SALE20260417142530
Customer: ABC Trading
Items: 3 products
Details: Sale cancelled - Refund: ₱92,250.00 | Reason: Wrong items delivered

Stock Movement Entries Created:
  1. TXN20260417142530001 - Laptop: +2 units
  2. TXN20260417142530002 - Mouse: +5 units
  3. TXN20260417142530003 - Keyboard: +3 units
```

---

## 🎯 Best Practices

1. **Always enter a reason** - Helps with compliance and analysis
2. **Cancel promptly** - Don't delay if customer requests return
3. **Check stock before creating new sales** - Ensure proper restoration
4. **Review activity logs** - Monitor for unusual cancellation patterns
5. **Document unusual reasons** - For management review
6. **Verify refund amount** - Ensure customer received full refund
7. **Test in staging first** - Before using in production

---

## 📞 Troubleshooting

| Issue | Solution |
|-------|----------|
| Cancel button not showing | Sale may already be cancelled - refresh page |
| Modal not appearing | Browser may not support Bootstrap modals - try different browser |
| Reason field required | Must enter cancellation reason (required field) |
| Refund not processing | Automatically handled - check database payment records |
| Stock not restored | Check stock_movements table for entries |

---

**Last Updated**: April 17, 2026
**Version**: Sale Cancellation v1.0 (Production Ready)
