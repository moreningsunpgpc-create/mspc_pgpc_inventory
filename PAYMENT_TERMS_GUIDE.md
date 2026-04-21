# Payment Terms & Due Date System Guide

## Overview

The new payment terms system provides flexible credit management with customizable due dates. Instead of fixed payment term options (30/60/90 days), you now have full control to set any due date you want.

## Payment Terms Options

The system offers 4 payment term choices:

### 1️⃣ **Full Payment**
- **Description**: Complete payment expected
- **Due Date**: Not applicable
- **Use When**: Customer pays entire amount at sale completion
- **Note**: Balance will be ₱0.00

### 2️⃣ **Cash (Due upon receipt)**
- **Description**: Payment due immediately upon delivery
- **Due Date**: Same day (today)
- **Use When**: Immediate payment is expected
- **Note**: No credit period

### 3️⃣ **Partial Payment**
- **Description**: Customer pays part, remainder later
- **Due Date**: Not applicable
- **Use When**: Customer pays initial amount, full payment recorded later
- **Note**: Can track multiple partial payments

### 4️⃣ **Credit Terms** ⭐ (NEW)
- **Description**: Custom credit period with flexible due date
- **Due Date**: YOU CHOOSE using date picker
- **Use When**: Extended payment terms negotiated
- **Features**:
  - Set any due date you want
  - Automatic days calculation
  - Tracks payment status

## How to Use Credit Terms

### Step 1: Select "Credit Terms"
1. Open Create New Sale form
2. In **Payment Terms** dropdown, select **"📅 Credit Terms"**
3. The **Due Date** field will automatically appear

### Step 2: Choose Due Date
1. Click the **Due Date** date picker
2. Select the date customer must pay by
3. Calendar opens showing today highlighted
4. Click any future date to select it

### Step 3: Automatic Calculation
After selecting a due date, the system automatically shows:

```
📅 Due in 30 days          (if 30 days from today)
📅 Due in 7 days           (if 1 week away)
📅 Due tomorrow            (if tomorrow)
📅 Due date is today       (if same day as today)
⚠️ Due date is in the past (if you pick past date - will show warning)
```

### Step 4: Confirm Sale
1. Fill in customer info, add products
2. Set amount paid (can be partial)
3. Click "Complete Sale"
4. Due date is recorded in the system

## Default Due Date

**Helpful Feature**: When you select "Credit Terms", the system automatically suggests a due date **30 days from today**. You can:
- ✅ Accept it (click elsewhere)
- ✅ Change it (pick different date)
- ✅ Clear it and pick your own

## Examples

### Example 1: 30-Day Credit
**Scenario**: Customer needs 30 days to pay

```
Today: April 20, 2026
Selection: Credit Terms
Due Date: May 20, 2026 (30 days later)
Display: "📅 Due in 30 days"
```

**Result**: Sale is recorded, balance tracked, customer has 30 days to pay.

### Example 2: Custom 45-Day Credit
**Scenario**: Special negotiated deal - 45 days

```
Today: April 20, 2026
Selection: Credit Terms
Due Date: June 4, 2026 (45 days later)
Display: "📅 Due in 45 days"
```

**Result**: System tracks this exact due date, no fixed terms needed.

### Example 3: End of Month Payment
**Scenario**: Customer pays by end of month

```
Today: April 15, 2026
Selection: Credit Terms
Due Date: April 30, 2026 (end of month)
Display: "📅 Due in 15 days"
```

**Result**: Specific date recorded for accountability.

### Example 4: Immediate Payment (Alternative to Cash)
**Scenario**: Customer pays today but you use Credit Terms

```
Today: April 20, 2026
Selection: Credit Terms
Due Date: April 20, 2026 (today)
Display: "📅 Due date is today"
Amount Paid: ₱10,000 (full amount)
```

**Result**: Due date is today, balance is ₱0 - effectively immediate payment.

## Delivery Receipt with Due Date

When you print/view the delivery receipt, the due date is shown:

### For Sales Without Due Date
```
Payment Terms: Cash (Due upon receipt)
```

### For Sales With Due Date
```
Payment Terms: Credit Terms
Due Date: May 20, 2026 (Due in 30 days)
```

**Color Coding on Receipt**:
- 🟢 **Green** - Due date is in the future (on track)
- 🔴 **Red** - Due date has passed (overdue)

## Sales List & Tracking

### Payment Status Display
In the sales list, you'll see:

```
Payment Method: Cash
Balance: ₱5,000 ⚠️ (Yellow badge)
Terms: Credit Terms
```

The payment terms and due date are always available for reference.

### Payment History
When recording payments for a sale with Credit Terms:
1. Go to Sales List
2. Click 💰 (Payment button) for the sale
3. Payment details show current balance
4. Record payment amount
5. Remaining balance updates automatically

**All payments are tracked with dates and methods!**

## Database Storage

The system stores:
- `payment_terms`: Type of terms (Full Payment, Cash, Partial Payment, Credit Terms)
- `due_date`: Actual date payment is due (only for Credit Terms, NULL for others)
- `amount_paid`: Amount customer has paid so far
- `balance`: Remaining amount owed

## Reporting

All sales with due dates are tracked and reportable:

### Future Reports Can Show
- Sales due this month
- Overdue sales by days
- By-customer payment timeline
- Payment terms breakdown
- Aging analysis (30/60/90+ days overdue)

## Important Rules

### Validation
- ✅ Due date is **required** when "Credit Terms" selected
- ✅ Other terms don't require due date
- ✅ Due date can be any date (past, today, future)
- ⚠️ Past due dates show warning but still allowed (for historical records)

### Flexibility
- ✅ Can be 1 day, 7 days, 30 days, 90 days, or any period
- ✅ Can change based on customer negotiation
- ✅ Can set end-of-month, specific calendar dates, etc.
- ✅ Supports one-off arrangements

### Payment Processing
- ✅ Can record partial payments before due date
- ✅ Can record full payment early
- ✅ Can record late payments (after due date)
- ✅ System tracks everything automatically

## Comparison: Old vs New System

### OLD SYSTEM (Fixed Terms)
```
Payment Terms:
├── Cash (Due upon receipt)
├── Partial Payment
├── 30 days (always 30 days)
├── 60 days (always 60 days)
└── 90 days (always 90 days)

Problem: Only these 5 options available
Solution: Don't fit your specific needs
```

### NEW SYSTEM (Flexible Due Date)
```
Payment Terms:
├── Full Payment (no due date)
├── Cash (Due today)
├── Partial Payment (no due date)
└── Credit Terms + Your Selected Due Date
    ├── Set to May 20, 2026
    ├── Set to June 15, 2026
    ├── Set to any date you want
    └── Shows automatic "Due in X days"

Solution: Unlimited flexibility for any arrangement
```

## Best Practices

### For Wholesale Customers
```
Offer Credit Terms with 60-90 day due date
Record partial payment at delivery
Track remaining balance
Send reminders before due date
```

### For Regular Customers
```
Use Cash (Due upon receipt) or Partial Payment
Quick sales, immediate payment
No need for due date tracking
```

### For Special Arrangements
```
Use Credit Terms with custom date
Example: 45 days for special negotiation
Example: 30 days for bulk order
Example: End of month for seasonal goods
```

### For Follow-up
```
Credit Terms sales show:
- Customer name
- Due date
- Balance owed
- When payment recorded

Use this to:
- Follow up before due date
- Track overdue amounts
- Manage cash flow
- Plan collections
```

## Migration from Old System

For existing databases:

### Run Migration
```sql
ALTER TABLE sales ADD COLUMN IF NOT EXISTS due_date DATE NULL;
CREATE INDEX IF NOT EXISTS idx_due_date ON sales(due_date);
```

### Existing Sales
- Old fixed terms (30/60/90 days) remain in `payment_terms`
- No due date recorded (NULL in due_date column)
- Can still add due dates later if needed
- Payment system works the same

### Going Forward
- New sales can use flexible Credit Terms
- Can set due dates on any sale
- Mix old and new approaches

## Troubleshooting

### "Due date is required when Credit Terms is selected"
**Problem**: You selected Credit Terms but didn't pick a date
**Solution**: Click in the Due Date field and select a date

### Past Due Date Shows
**Problem**: You selected a date in the past
**Message**: ⚠️ "Due date is in the past"
**Reason**: System allows this for historical records
**Solution**: Pick a future date or leave for historical tracking

### Due Date Field Doesn't Appear
**Problem**: You selected Cash or Partial Payment
**Reason**: These terms don't need a due date
**Solution**: Select "Credit Terms" to enable the due date picker

### Date Format Issues
**Problem**: Date picker not showing expected format
**Solution**: Use system date format (YYYY-MM-DD) or click calendar icon
**Example**: April 20, 2026 → 2026-04-20

## Features by Version

### Current Release
- ✅ Flexible due date for Credit Terms
- ✅ Automatic days calculation
- ✅ Payment tracking with due dates
- ✅ Receipt displays due date
- ✅ Audit log includes due dates

### Future Features (Planned)
- 📋 Aging analysis reports
- 📧 Email reminders before due date
- 📱 SMS alerts for overdue accounts
- 📊 Collection performance tracking
- 🎯 Customer payment history

## Support

For questions about:
- **Setting due dates**: See "How to Use Credit Terms" section
- **Payment recording**: See "PAYMENT_SYSTEM_GUIDE.md"
- **Receipts**: See "Delivery Receipt with Due Date" section
- **Database**: See "MIGRATION_ADD_DUE_DATE.sql"

## Related Documents

- `SALES_FORM_GUIDE.md` - Complete sales form guide
- `PAYMENT_SYSTEM_GUIDE.md` - Payment recording system
- `SALE_CANCELLATION_GUIDE.md` - Sale cancellation guide
- `MIGRATION_ADD_DUE_DATE.sql` - Database migration
