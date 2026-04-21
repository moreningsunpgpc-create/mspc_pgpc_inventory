# Credit Sales / Accounts Receivable System Guide

## Overview

The Credit Sales / Accounts Receivable (AR) system allows you to track all sales that have not been fully paid, manage due dates, monitor overdue accounts, and generate collection reports.

---

## System Components

### 1. **Credit Sales Dashboard** (`/pages/credit_sales/index.php`)

#### Purpose
Central hub for monitoring outstanding receivables and managing collections.

#### Key Metrics Displayed
- **Total Outstanding Balance**: Sum of all unpaid balances across all credit sales
- **Overdue Amount**: Total balance for sales past their due date
- **Due This Week**: Balance for sales due in the next 7 days
- **Customers with Balance**: Number of unique customers with outstanding balances
- **Average Days Overdue**: Average number of days sales are overdue

#### Features

##### Credit Sales Table
Shows all sales with balances > 0:
- Sale ID
- Customer Name
- Company (PGPC/MSPC)
- Total Amount
- Amount Paid
- Outstanding Balance
- Payment Terms (Cash, Partial Payment, Credit Terms)
- Due Date
- Status Indicator (On Time / Due Soon / Overdue)

##### Status Badges
- 🟢 **On Time**: Due date more than 7 days away
- 🟡 **Due Soon**: Due date within 7 days
- 🔴 **Overdue**: Due date has passed

##### Filters Available
1. **Status Filter**: All Status, On Time, Due Soon, Overdue
2. **Company Filter**: All Companies, PGPC, MSPC
3. **Date Range**: All Dates, This Week, This Month, Overdue
4. **Customer Search**: Search by customer name

##### Actions
- **View Receipt**: See full transaction details
- **Record Payment**: Add partial or full payment
- **Send Reminder**: Send payment reminder to customer (future: email/SMS)

---

### 2. **Aging Report** (`/pages/credit_sales/aging_report.php`)

#### Purpose
Analyze outstanding receivables by age category to understand collection risks.

#### Age Categories
1. **Current (Not Yet Due)**: Due date is in the future
2. **1-30 Days Overdue**: 1-30 days past due date
3. **31-60 Days Overdue**: 31-60 days past due date
4. **61-90 Days Overdue**: 61-90 days past due date
5. **90+ Days Overdue**: 90 or more days past due date

#### Report Shows
- For each age category:
  - Number of transactions
  - Total balance in category
  - Detailed list with:
    - Sale ID
    - Customer Name
    - Company
    - Due Date
    - Outstanding Balance
    - Days Overdue

#### Summary Cards
Quick overview showing:
- Current amount
- 1-30 days amount
- 31-90 days amount
- 90+ days amount
- Grand Total Outstanding

#### Features
- Print-ready layout
- Filterable by company
- Color-coded categories

---

### 3. **Statement of Account** (`/pages/credit_sales/statement.php`)

#### Purpose
Provide detailed transaction history for a specific customer showing all sales and payments.

#### Functionality
1. **Customer Selection**
   - Search from dropdown of customers with outstanding balances
   - Type customer name to find

2. **Transaction History Table**
   Shows all sales and payments for selected customer in chronological order:
   - Date
   - Type (SALE or PAYMENT)
   - Reference (Sale ID or Payment ID)
   - Debit (new charges)
   - Credit (payments received)
   - Running Balance

3. **Credit Sales Details Section**
   Detailed table of all credit sales for customer:
   - Sale ID
   - Company
   - DR Number
   - Total Amount
   - Amount Paid
   - Balance
   - Due Date
   - Payment Terms
   - Status (OVERDUE / PAID / PENDING)

4. **Summary Section**
   Quick overview:
   - Total Sales Amount
   - Total Payments Received
   - Number of Sales
   - Current Outstanding Balance

#### Features
- Print-ready format
- Chronological transaction display
- Running balance calculation
- Color-coded payment/sale rows

---

### 4. **Collection Report** (`/pages/credit_sales/collection_report.php`)

#### Purpose
Monitor payment collection performance and metrics.

#### Key Metrics
- **Total Credit Sales**: Total amount of all credit transactions
- **Total Collected**: Total amount of payments received
- **Collection Rate**: Percentage of credit sales that have been paid
- **Average Payment Days**: Average number of days to collect payment
- **Sales Status Breakdown**: Count of fully paid, partially paid, and unpaid sales

#### Report Sections

1. **Sales Status Breakdown**
   - Number of fully paid sales
   - Number of partially paid sales
   - Number of unpaid sales

2. **Recent Payments**
   Table showing recent payments:
   - Payment ID
   - Customer Name
   - Company
   - Amount
   - Payment Method
   - Date

3. **Outstanding Transactions**
   Table showing all sales with balance > 0:
   - Sale ID
   - Customer
   - Company
   - Total Amount
   - Amount Paid
   - Outstanding Balance
   - Due Date
   - Status (Overdue/Pending)

#### Filters
- Company
- Date Range (From/To)

---

## How to Use

### Recording a Payment

1. Go to **Credit Sales Dashboard** (`/pages/credit_sales/index.php`)
2. Find the customer's sale in the list
3. Click the **💰 Record Payment** button
4. In the modal:
   - Verify the customer name
   - Check the remaining balance
   - Enter the payment amount (cannot exceed balance)
   - Select payment method (Cash, GCash, Bank Transfer, Check, Other)
   - Add optional remarks/notes
   - Click **Record Payment**
5. The balance updates automatically
6. Payment is logged in the activity trail

### Viewing Customer Statement

1. Go to **Statement of Account** (`/pages/credit_sales/statement.php`)
2. Search and select a customer from the dropdown
3. Click **View Statement**
4. The system displays:
   - All sales for that customer
   - All payments received
   - Running balance history
   - Transaction timeline
5. Click **Print** to generate a printable statement

### Running Aging Analysis

1. Go to **Aging Report** (`/pages/credit_sales/aging_report.php`)
2. Optionally filter by company
3. Review the categorized sales by age
4. Identify which accounts need collection attention
5. Click **Print Report** for a hard copy

### Monitoring Collection Performance

1. Go to **Collection Report** (`/pages/credit_sales/collection_report.php`)
2. Set date range for analysis period
3. Optionally filter by company
4. Review:
   - Collection rate %
   - Average payment days
   - Recent payments
   - Outstanding balances
5. Use data to assess collection efficiency

---

## Data Flow

### Sales with Balance
```
Sales are included in AR system when:
- Status = 'Completed' (not cancelled)
- Balance > 0 (not fully paid)
- Payment Terms = 'Credit Terms' or 'Partial Payment'
```

### Status Determination
```
CURRENT/ON TIME:
  Due Date > Today + 7 days

DUE SOON:
  Today <= Due Date <= Today + 7 days

OVERDUE:
  Due Date < Today
```

### Payment Recording
```
1. User records payment via Credit Sales Dashboard
2. Payment amount is added to "amount_paid"
3. New balance = total_amount - amount_paid
4. Payment record created in payments table
5. Activity logged automatically
```

---

## Integration with Existing System

The Credit Sales system integrates with:

1. **Sales Module** (`/pages/sales/`)
   - Pulls all completed sales with balances
   - Can record payments and view receipts
   - Links to delivery receipts

2. **Sales Report** (`/pages/reports/sales.php`)
   - Shows cancelled sales separately
   - Excludes cancelled from totals

3. **Activity Log**
   - All AR transactions logged automatically
   - Records: payment recordings, amounts, methods

4. **Database**
   - Uses sales table (sale_id, due_date, balance, payment_terms)
   - Uses payments table (payment_id, sale_id, amount, payment_method)

---

## Future Enhancements

The following features are planned for future releases:

1. **Email Reminders**
   - Automatic email when payment is due soon
   - Automatic email when payment is overdue

2. **SMS Notifications**
   - SMS reminders for critical overdue accounts

3. **Payment Plans**
   - Allow customers to set up installment plans
   - Track payment schedule vs actual payments

4. **Partial Refunds**
   - Process refunds for overpayments or credits
   - Adjust customer balance accordingly

5. **Auto-Reconciliation**
   - Match payments to sales automatically
   - Flag unmatched payments for review

6. **Collection Calls Log**
   - Track phone calls and collection activities
   - Record outcomes and next follow-up dates

---

## Key Points to Remember

✅ **Do's:**
- Check aging report weekly to identify problem accounts
- Record payments immediately when received
- Use Statement of Account for customer inquiries
- Set due dates when creating credit sales
- Monitor "Due This Week" metric daily

❌ **Don'ts:**
- Don't ignore overdue accounts - they get worse
- Don't forget to record payments (they won't auto-record)
- Don't mix up payment recording - amount cannot exceed balance
- Don't delete sales records - always cancel instead
- Don't assume balance updates automatically

---

## Support

For issues or questions:
1. Check if all migrations have been applied
2. Verify that sales have proper due_date values
3. Confirm that payment_terms is set to 'Credit Terms' or 'Partial Payment'
4. Review activity log for recent changes
5. Contact system administrator if problems persist
