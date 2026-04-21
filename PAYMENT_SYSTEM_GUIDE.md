# Payment System Guide

## Overview
The payment system allows you to record partial or full balance payments for sales transactions. When a customer doesn't pay the full amount at sale completion, you can use this system to track their subsequent payments.

## How to Record a Payment

### Step 1: Open Sales List
Navigate to **Sales → All Sales** to view the list of all sales transactions.

### Step 2: Identify Sales with Balance
Look for sales with a **Yellow "Balance" Badge** indicating there's an outstanding amount:
- **PAID Badge** (Green) = Sale is fully paid
- **Balance Badge** (Yellow) = Still owes money

### Step 3: Click Payment Button
For sales with an outstanding balance, you'll see a **Green Cash Coin Button** (💰) in the Action column.

Click this button to open the **Payment Modal**.

### Step 4: Fill Payment Details

The Payment Modal shows:

#### Customer Name (Read-only)
- Shows the customer name from the sale

#### Remaining Balance (Read-only)
- Shows how much is still owed
- Example: ₱5,000.00

#### Payment Amount (Required)
- Enter the amount being paid
- **Must not exceed** the remaining balance
- Can be a partial payment (e.g., pay ₱2,000 of ₱5,000)
- Or full payment (e.g., pay ₱5,000 of ₱5,000)

#### Payment Method (Required)
Choose one of:
- 💵 **Cash** - Cash payment
- 📱 **GCash** - Mobile money transfer
- 🏦 **Bank Transfer** - Bank deposit/transfer
- ✔️ **Check** - Cheque payment
- 📋 **Other** - Other payment methods

#### Remarks/Notes (Optional)
Add any notes about the payment:
- Example: "Customer paid via GCash, reference #123456"
- Example: "Partial payment, will pay remaining on Friday"
- Example: "Check #12345, bank ABC"

### Step 5: Submit Payment
Click **"Record Payment"** button to save the payment.

## Payment Processing Flow

```
User clicks Payment Button
    ↓
Payment Modal opens with sale details
    ↓
User enters:
  - Payment amount (cannot exceed balance)
  - Payment method
  - Optional remarks
    ↓
User clicks "Record Payment"
    ↓
System validates payment amount
    ↓
System updates sale:
  - Adds payment to amount_paid
  - Recalculates new balance
    ↓
System creates payment record
    ↓
System logs activity
    ↓
Success message shows:
  - Amount paid: ₱X,XXX.00
  - Remaining balance (if any): ₱X,XXX.00
  - Or "FULLY PAID" if balance is 0
```

## Payment Status Indicators

### After Payment Recorded

**Sale Status Changes:**
- **Yellow Balance Badge** → Updated to new balance
- **Remaining Balance** = Total Amount - All Payments

**Examples:**

**Before Payment:**
```
Sale: SAL001
Total: ₱10,000
Paid: ₱5,000
Balance: ₱5,000 ⚠️ (Yellow badge)
```

**After Paying ₱3,000:**
```
Sale: SAL001
Total: ₱10,000
Paid: ₱8,000
Balance: ₱2,000 ⚠️ (Yellow badge - updated)
```

**After Paying Final ₱2,000:**
```
Sale: SAL001
Total: ₱10,000
Paid: ₱10,000
Balance: ₱0 ✓ (Green "PAID" badge)
```

## Payment History

Each payment is recorded in the system with:
- **Payment ID** - Unique identifier
- **Sale ID** - Links to the original sale
- **Amount** - Amount paid in this transaction
- **Payment Method** - Cash, GCash, Bank Transfer, etc.
- **Remarks** - Any notes added
- **Received By** - Staff member who recorded the payment
- **Date & Time** - When payment was recorded

These payment records are:
- ✅ Stored in database permanently
- ✅ Logged in activity trail
- ✅ Available for auditing and reporting
- ✅ Can be viewed in payment history (future feature)

## Important Notes

### Validation Rules
1. ❌ **Cannot pay more than remaining balance**
   - If balance is ₱5,000, max payment is ₱5,000
   - System will reject larger amounts with error message

2. ❌ **Cannot pay cancelled sales**
   - Only COMPLETED sales can receive payments
   - Cancelled sales button not available

3. ❌ **Cannot pay fully paid sales**
   - If balance is ₱0, payment button is hidden
   - Already shows "PAID" badge

### Payment Flexibility
1. ✅ **Partial Payments Allowed**
   - Customer can pay part of balance
   - Remaining balance updated
   - Can record multiple partial payments

2. ✅ **Multiple Payment Methods**
   - Different payment methods can be used
   - Each payment tracked separately
   - Example: ₱3,000 via Cash, ₱2,000 via GCash

3. ✅ **Payment Remarks**
   - Document payment references
   - Track check numbers
   - Note any special conditions
   - Helps with reconciliation

## Audit & Compliance

All payments are:
- ✅ Automatically logged in activity trail
- ✅ Timestamped with date and time
- ✅ Recorded with staff member name
- ✅ Linked to sale transaction
- ✅ Cannot be deleted (permanent record)

**Audit Log Shows:**
- User who recorded payment
- Action: RECORD PAYMENT
- Sale ID and Customer Name
- Payment amount
- Remaining balance after payment
- Full timestamp

## Common Scenarios

### Scenario 1: Partial Payment
**Situation:** Customer sold ₱10,000 on credit, pays ₱3,000 today, promises rest next week

**Process:**
1. Click Payment button on sale
2. Enter Amount: ₱3,000
3. Enter Method: GCash (or Cash, etc.)
4. Enter Remarks: "Will pay remaining ₱7,000 next Monday"
5. Click "Record Payment"

**Result:**
- Sale updated: Paid ₱3,000, Balance ₱7,000
- Payment recorded with date/time
- Activity logged

### Scenario 2: Full Payment After Delay
**Situation:** Sale was for ₱10,000, paid ₱5,000 at purchase, now paying balance

**Process:**
1. Click Payment button
2. Enter Amount: ₱5,000 (full balance)
3. Enter Method: Cash
4. Leave remarks blank (or add "Final payment")
5. Click "Record Payment"

**Result:**
- Sale updated: Paid ₱10,000, Balance ₱0
- Sale shows "PAID" badge (green)
- Success message: "SALE FULLY PAID ✓"

### Scenario 3: Multiple Small Payments
**Situation:** Customer makes 3 payments: ₱2,000, ₱2,000, then ₱1,000 of a ₱5,000 balance

**Process:**
1. First payment: Record ₱2,000 → Balance becomes ₱3,000
2. Second payment: Record ₱2,000 → Balance becomes ₱1,000
3. Third payment: Record ₱1,000 → Balance becomes ₱0 (PAID)

**Result:**
- All 3 payments tracked individually
- Sale shows payment progression in history
- Final status is PAID

## Error Messages

### "Payment amount cannot exceed remaining balance"
**Cause:** Entered amount larger than current balance
**Solution:** Enter amount equal to or less than shown balance

### "Invalid request"
**Cause:** CSRF token missing or expired
**Solution:** Refresh page and try again

### "Sale not found or already cancelled"
**Cause:** Sale was deleted or cancelled
**Solution:** Check sale status - cancelled sales cannot receive payments

### "Payment amount must be greater than 0"
**Cause:** Entered zero or negative amount
**Solution:** Enter amount greater than ₱0.01

## Best Practices

1. **Document Everything**
   - Use remarks field for reference numbers
   - Include payment method details
   - Note any special conditions

2. **Verify Amount**
   - Check balance before recording
   - Confirm amount with customer/receipt
   - Double-check in modal

3. **Choose Correct Method**
   - Accurately reflect how payment was received
   - Helps with bank reconciliation
   - Important for audit trail

4. **Record Promptly**
   - Enter payment soon after received
   - Reduces data entry errors
   - Keeps records current

5. **Keep Receipts**
   - Attach/store payment receipts separately
   - Reference payment ID when storing
   - Helps with future audits

## Related Features

- **Sales List** - View all sales with payment status
- **Sales Report** - Generate reports by company
- **Dashboard** - View today's sales (only completed/active)
- **Company Dashboard** - Sales by company
- **Activity Log** - View all payment activities
- **Payment History** - (Future) View all payments for a sale

## Support

For issues or questions:
1. Check error message carefully
2. Verify sale hasn't been cancelled
3. Verify amount doesn't exceed balance
4. Check balance carefully (must be visible)
5. Try refreshing page if modal won't open
