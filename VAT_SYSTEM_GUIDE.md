# VAT System Implementation Guide

## Overview
This guide explains how the VAT (Value Added Tax) system has been integrated into the sales module. VAT is now an optional, user-defined percentage that can be applied to each sale.

## Features

### 1. **VAT Input Field**
- **Location**: Sales creation form (Payment Summary section)
- **Type**: Optional numeric input (0-100%)
- **Default**: 0% (no VAT)
- **User Can**: 
  - Leave blank or enter 0 for no VAT
  - Enter any percentage value (e.g., 12, 15, 20)

### 2. **VAT Calculation**
The system automatically calculates VAT based on:
```
VAT Amount = Subtotal × (VAT % ÷ 100)
Total Amount = Subtotal + VAT Amount
Balance = Total Amount - Amount Paid
```

### 3. **Real-time Updates**
When VAT percentage is changed:
- VAT Amount updates instantly
- Total Amount updates instantly
- Balance Due recalculates automatically

## Database Structure

### New Sales Table Columns
The sales table has three new columns:

```sql
- subtotal (DECIMAL): Original sum of all items before VAT
- vat_percent (DECIMAL): VAT percentage applied (0-100)
- vat_amount (DECIMAL): Calculated VAT amount
```

## Setup Instructions

### Step 1: Run Migration
Execute the migration file in your database:

```sql
-- Navigate to phpMyAdmin or your database client
-- Import and run: MIGRATION_ADD_VAT_COLUMNS.sql
```

Or run manually:
```sql
ALTER TABLE `sales` 
ADD COLUMN `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `amount_paid`,
ADD COLUMN `vat_percent` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `subtotal`,
ADD COLUMN `vat_amount` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `vat_percent`;

UPDATE `sales` SET `subtotal` = `total_amount` WHERE `subtotal` = 0;
```

### Step 2: Verification
After running the migration, verify that:
1. The columns were added to the sales table
2. Existing sales records have their subtotal populated

## Usage

### Creating a Sale with VAT

1. **Add Products to Cart**
   - Select products and set negotiated prices
   - Add quantities and click "Add to Cart"

2. **Set VAT Percentage**
   - In the "Payment Summary" section
   - Enter the desired VAT percentage (e.g., 12)
   - The VAT Amount and Total Amount will update automatically

3. **Complete the Sale**
   - Enter Amount Paid
   - The Balance Due will reflect the total with VAT
   - Submit the form

### Example Calculation
```
Product A: ₱1,000.00
Product B: ₱500.00
───────────────────
Subtotal:  ₱1,500.00

VAT (12%): ₱180.00
───────────────────
Total:     ₱1,680.00

Amount Paid: ₱1,680.00
Balance Due: ₱0.00 (PAID IN FULL)
```

## Receipt Display

The Delivery Receipt now shows:
- **Subtotal** (optional, if VAT > 0)
- **VAT % and Amount** (only if VAT > 0)
- **Total Amount** (includes VAT)
- **Amount Paid**
- **Balance Due** (if any)

### Print-Friendly Format
The receipt automatically hides the VAT section if no VAT was applied (0%).

## Optional: Custom VAT Rules

If you need to implement specific VAT rules, you can:

1. **Set Default VAT Percentage**
   - Modify the form to pre-populate a default value
   - Edit `create.php` line where `vatPercent` input is defined

2. **Add VAT Categories**
   - Some products might have different VAT rates
   - Would require additional product table column: `vat_rate`

3. **Add VAT Exemption Flag**
   - Mark certain customers as VAT-exempt
   - Add logic to skip VAT calculation for those customers

## Testing

### Test Case 1: No VAT
- Enter 0% VAT
- Verify Total = Subtotal

### Test Case 2: Standard VAT
- Enter 12% VAT
- Verify VAT Amount = Subtotal × 0.12
- Verify Total = Subtotal + VAT Amount

### Test Case 3: Receipt Display
- Create sale with VAT
- View receipt
- Verify VAT section displays correctly
- Print receipt and verify formatting

## Technical Notes

- VAT calculation is done in real-time using JavaScript
- Database stores exact values to prevent rounding errors
- All calculations use DECIMAL type for precision
- Receipt formatting is print-friendly (hides unnecessary UI elements)

## Troubleshooting

**Issue**: VAT field not appearing
- Ensure migration was run successfully
- Check browser cache (Ctrl+F5 to refresh)

**Issue**: VAT not calculating
- Verify JavaScript is enabled in browser
- Check browser console for errors
- Ensure `calculateVAT()` function is defined

**Issue**: Database insertion fails
- Confirm all three columns exist: `subtotal`, `vat_percent`, `vat_amount`
- Check column data types (should be DECIMAL)
- Review error message in PHP logs

## Future Enhancements

Possible improvements:
1. Add preset VAT options (6%, 12%, 15%) for quick selection
2. Store VAT rules by customer/company
3. Generate VAT reports and summaries
4. Add VAT breakdown by product category
5. Export sales data with VAT details to accounting software

---

**Last Updated**: April 20, 2026
**Version**: 1.0
