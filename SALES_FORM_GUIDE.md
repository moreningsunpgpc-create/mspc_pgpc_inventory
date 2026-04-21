# 📝 NEW SALES FORM - Complete Guide

## Overview
A comprehensive sales form system with shopping cart, negotiated pricing, multi-company support, and automatic delivery receipt generation.

**Access**: `Sales → Start Sale` or `/sales/create.php`

---

## ✨ Key Features

### 1. **Multi-Company Support**
- Select between **PGPC** and **MSPC**
- Sales are tagged with `company_id` for accurate reporting
- All transactions associated with chosen company

### 2. **Customer Information**
- Company selection (required)
- Customer name (required)
- Payment method and terms tracking

### 3. **Flexible Pricing**
- **Suggested Price**: Auto-filled from product master data (read-only)
- **Negotiated Price**: Editable for flexible pricing negotiations
- Real-time calculations

### 4. **Smart Shopping Cart**
- Add multiple products with different quantities
- Remove individual items
- Clear entire cart
- Real-time cart updates

### 5. **Payment Flexibility**
- **Payment Methods**: Cash, GCash, Bank Transfer
- **Payment Terms**: 
  - Cash (Due upon receipt)
  - Partial Payment
  - 30 Days
  - 60 Days
  - 90 Days
- **Reference Number**: For GCash/Bank Transfer tracking

### 6. **Real-Time Calculations**
- Cart total auto-calculates
- Amount paid input
- Balance due auto-calculates
- Status badges (Paid/Unpaid)

### 7. **Stock Validation**
- Product quantity validated against current stock
- Prevents overselling
- Shared inventory (both companies use same stock pool)

### 8. **Automated Receipt**
- Delivery Receipt (DR) number auto-generated
- Sale ID auto-generated
- Printable receipt with full transaction details

---

## 📋 Form Fields

### **Left Column: Sale Information**

#### **Company** (Required)
```
Type: Dropdown
Values: PGPC, MSPC
Display: [CODE] Company Name
Required: Yes
```

#### **Customer Name** (Required)
```
Type: Text Input
Max Length: 255 characters
Required: Yes
Placeholder: Full customer name
```

#### **Payment Method** (Required)
```
Type: Dropdown
Values: 
  - 💵 Cash
  - 📱 GCash
  - 🏦 Bank Transfer
Required: Yes
Conditional: Shows Reference Number field if GCash/Bank Transfer
```

#### **Reference Number** (Conditional)
```
Type: Text Input
Shows When: Payment Method = GCash OR Bank Transfer
Placeholder: GCash/Bank Transaction ID
Optional
```

#### **Payment Terms** (Required)
```
Type: Dropdown
Values:
  - 💰 Cash (Due upon receipt)
  - Partial Payment
  - 30 Days
  - 60 Days
  - 90 Days
Required: Yes
Displays in Receipt and Summary
```

---

### **Product Selection Section**

#### **Select Product** (Required)
```
Type: Searchable Dropdown
Shows: Product Name, Stock, Price
Filter: Only Active products with stock > 0
Display Format: Product Name (Stock: X, Price: ₱Y.YY)
Required: Yes (for cart items)
```

#### **Suggested Price** (Read-only)
```
Type: Number Input
Source: From products.unit_price
Auto-filled: On product selection
Editable: NO - Reference only
```

#### **Negotiated Price** (Required for Cart)
```
Type: Number Input
Step: 0.01
Min: 0.00
Auto-filled: From Suggested Price on product select
Editable: YES - Can negotiate
Default: Suggested price
Validation: Must be > 0
```

#### **Current Stock** (Read-only)
```
Type: Number Input
Source: From products.stock
Auto-filled: On product selection
Editable: NO - For reference
```

#### **Quantity** (Required for Cart)
```
Type: Number Input
Step: 1
Min: 1
Validation: 
  - Must be >= 1
  - Cannot exceed Current Stock
Placeholder: 1
```

#### **Add to Cart Button**
```
Type: Button
Action: Validates and adds item to cart
Validation Checks:
  1. Product selected
  2. Price > 0
  3. Quantity >= 1
  4. Quantity <= Stock
Behavior: Reloads page with item in cart
```

---

### **Right Column: Shopping Cart & Summary**

#### **Shopping Cart Table**
```
Columns:
  - Product Name
  - Quantity
  - Unit Price (Negotiated)
  - Subtotal (Qty × Price)
  - Action (Remove button)

Features:
  - Scrollable if many items
  - Max height: 400px
  - Shows empty state if no items
  - Remove button for each item
  - Clear Cart button
```

#### **Payment Summary**
```
Displays:
  1. Total Amount (sum of all subtotals)
  2. Amount Paid (input field)
  3. Balance Due (Total - Paid)
  4. Payment Terms (selected value)
  
Calculations:
  - Auto-calculate balance when Amount Paid changes
  - Prevent negative amounts
  - Display balance in red if unpaid
```

---

## 🛒 Shopping Cart Workflow

### **Add Item to Cart**
```
1. Select product from dropdown
   ↓ Auto-fills: Suggested Price, Current Stock
2. Edit Negotiated Price (optional)
3. Enter Quantity (must be ≤ Current Stock)
4. Click "Add to Cart"
5. Validation checks:
   - Product selected?
   - Price > 0?
   - Quantity valid?
   - Stock sufficient?
6. If valid → Add to cart, reload page
7. If invalid → Show alert with error
```

### **Remove Item from Cart**
```
1. Click trash icon next to item
2. Confirm removal
3. Page reloads without item
4. Total recalculates
```

### **Clear Cart**
```
1. Click "Clear Cart" button
2. Confirm action
3. All items removed
4. Cart shows empty state
```

---

## 💳 Payment Summary Calculation

### **Real-Time Updates**

**When product is added:**
```
Cart Total = Sum of all (Quantity × Negotiated Price)
Amount Paid = 0 (default)
Balance = Cart Total - Amount Paid
```

**When Amount Paid changes:**
```
Balance = Cart Total - Amount Paid

If Balance = 0:
  → Show "PAID IN FULL" badge
  → Status: Green

If Balance > 0:
  → Show balance amount in red
  → Status: Unpaid (Yellow badge)
```

---

## 💾 Saving the Sale

### **Validation Before Submit**
```
✓ Company selected
✓ Customer name entered
✓ Payment method selected
✓ Payment terms selected
✓ At least 1 item in cart
✓ Amount Paid >= 0
✓ All cart items validate against current stock
```

### **Save Process**
```
1. Validate all inputs
2. Generate unique Sale ID (SALE + timestamp + random)
3. Generate unique DR Number (DR-YYYY-XXXX)
4. Start database transaction

For each item in cart:
  a) Insert into sale_items table
  b) UPDATE products.stock -= quantity (SHARED inventory)
  c) Log stock movement in stock_movements table
  d) Log activity in activity_log

5. Commit transaction
6. Clear session cart
7. Redirect to receipt page
```

### **Database Insert Fields**

**Sales Table:**
```sql
INSERT INTO sales (
    sale_id,              -- SALE20260417123456789
    company_id,           -- 1 (PGPC) or 2 (MSPC)
    customer_name,        -- User input
    payment_method,       -- Cash, GCash, Bank Transfer
    payment_terms,        -- Cash, Partial Payment, 30/60/90 days
    reference_number,     -- For GCash/Bank Transfer
    amount_paid,          -- User input
    total_amount,         -- Sum of cart subtotals
    balance,              -- total_amount - amount_paid
    dr_number,            -- DR-2026-0001
    sold_by               -- Current logged-in user
) VALUES (...)
```

**Sale Items Table:**
```sql
INSERT INTO sale_items (
    sale_id,              -- Links to sales table
    product_id,           -- Product code
    product_name,         -- Product name
    quantity,             -- From cart
    unit_price,           -- Negotiated price
    subtotal              -- qty × unit_price
) VALUES (...)
```

---

## 📄 Delivery Receipt

### **Automatic Generation**
After successful sale, system displays printable Delivery Receipt containing:

```
┌─────────────────────────────────┐
│     DELIVERY RECEIPT            │
│  Official Receipt of Sale       │
├─────────────────────────────────┤
│ Company: PGPC / MSPC            │
│ DR #: DR-2026-0001              │
│ Sale ID: SALE20260417...        │
│ Date: Apr 17, 2026 2:30 PM      │
├─────────────────────────────────┤
│ Bill To: Customer Name          │
│ Sold By: Staff Name             │
├─────────────────────────────────┤
│ Product | Qty | Price | Amount  │
│ Item 1  |  5  | ₱100  | ₱500    │
│ Item 2  |  2  | ₱250  | ₱500    │
├─────────────────────────────────┤
│ Total Amount:    ₱1,000.00      │
│ Amount Paid:     ₱500.00        │
│ Balance Due:     ₱500.00        │
├─────────────────────────────────┤
│ Payment Method: Bank Transfer   │
│ Ref: TXN123456789               │
│ Payment Terms: 30 Days          │
└─────────────────────────────────┘
```

### **Print Features**
- Print-optimized layout
- Full transaction details
- Professional formatting
- Company information
- Product breakdown
- Payment summary
- Thank you message

### **Receipt Access**
```
Automatic: After successful sale completion
Manual: /sales/receipt.php?sale_id=SALE20260417...
```

---

## ✅ Validation Rules

### **Form Level**
| Field | Rule |
|-------|------|
| Company | Must select one |
| Customer Name | Required, max 255 chars |
| Payment Method | Must select one |
| Payment Terms | Must select one |
| Amount Paid | >= 0, cannot be negative |
| Cart | Min 1 item required |

### **Product Level**
| Field | Rule |
|-------|------|
| Negotiated Price | > 0 |
| Quantity | >= 1, <= Current Stock |
| Product | Must be Active with stock > 0 |

### **Stock Validation**
```
Before adding to cart:
  Quantity <= Current Stock ✓

Before saving sale:
  Re-validate all items still have sufficient stock ✓
  (in case another user sold inventory)
```

---

## 🎨 UI/UX Features

### **Responsive Design**
```
Desktop (>992px):  Two columns (Form | Cart)
Tablet (768-992px): Stacked responsive
Mobile (<768px):  Full-width responsive
```

### **Color Coding**
```
Company Selector:  Blue (Primary)
Add Products:      Yellow (Warning)
Shopping Cart:     Green (Success)
Payment Summary:   Dark (Dark)
Buttons:           Primary/Success/Warning/Danger
Alerts:            Info/Warning/Danger/Success
```

### **Visual Feedback**
```
✓ Form sections with clear headers
✓ Required fields marked with *
✓ Dropdown auto-fills related fields
✓ Real-time calculation updates
✓ Empty state messaging
✓ Success/Error alerts
✓ Disabled submit if cart empty
```

---

## 🚀 Complete Workflow Example

### **Scenario: Sell for PGPC**

```
1. Click Sales → Start Sale
   ↓
2. Select Company: PGPC
   ↓
3. Enter Customer: ABC Trading
   ↓
4. Payment Method: Bank Transfer
   ↓
5. Ref Number: TXN123456
   ↓
6. Payment Terms: 30 Days
   ↓
7. Select Product: Laptop Computer
   → Auto-fills: Price ₱45,000, Stock 5
   ↓
8. Negotiate Price: ₱44,000 (user can change)
   ↓
9. Quantity: 2
   ↓
10. Click Add to Cart
    → Cart now shows: Laptop Computer, 2, ₱44,000, ₱88,000
    ↓
11. Select Product: Wireless Mouse
    → Auto-fills: Price ₱850, Stock 25
    ↓
12. Keep Price: ₱850
    ↓
13. Quantity: 5
    ↓
14. Click Add to Cart
    → Cart now shows: 
       - Laptop Computer, 2, ₱44,000, ₱88,000
       - Wireless Mouse, 5, ₱850, ₱4,250
    ↓
15. Total Amount: ₱92,250
    ↓
16. Amount Paid: ₱50,000
    ↓
17. Balance Due: ₱42,250 (calculated automatically)
    ↓
18. Click "Complete Sale & Print Receipt"
    ↓
19. System:
    - Generates Sale ID: SALE20260417142530456
    - Generates DR #: DR-2026-0001
    - Creates sales record with company_id=1
    - Creates 2 sale_items records
    - Updates stock:
      * Laptop: 5 - 2 = 3
      * Mouse: 25 - 5 = 20
    - Logs stock movements
    - Logs activity
    ↓
20. Redirects to receipt page
    → Shows printable DR
    → User can print or save as PDF
```

---

## 📊 Data Integrity

### **Shared Inventory Guarantee**
```
✓ Stock deduction happens ONCE per sale
✓ Database transaction ensures atomicity
✓ All-or-nothing: Either entire sale saves or nothing
✓ No partial updates or orphaned records
```

### **Audit Trail**
```
✓ Every sale logged in activity_log
✓ Stock movements tracked for compliance
✓ User who created sale recorded
✓ Timestamps on all records
✓ Complete history for audits
```

---

## 🔒 Security

✓ CSRF token protection on form
✓ Input sanitization via real_escape_string()
✓ User authentication required
✓ Session management for cart
✓ Transaction rollback on error
✓ SQL injection prevention

---

## 📞 Troubleshooting

| Issue | Solution |
|-------|----------|
| "Quantity exceeds stock" | Reduce quantity or select different product |
| "Cart is empty" | Add at least one product before submitting |
| "Amount Paid negative" | Enter valid positive amount |
| "Price must be > 0" | Adjust negotiated price to positive value |
| "Product not showing" | Check if product is Active and has stock |
| Receipt not printing | Check browser print dialog, ensure pop-ups allowed |

---

## 🎯 Next Steps

1. **Create Sale** ✓ (You are here)
2. **View All Sales** - /sales/index.php
3. **Sales Report** - /reports/sales.php
4. **Company Dashboard** - /sales/company_dashboard.php

---

**Last Updated**: April 17, 2026
**Version**: Sales Form v1.0 (Production Ready)
