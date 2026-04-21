# Credit Sales System - Quick Start Guide

## 5-Minute Quick Start

### Overview
Your inventory system now has a complete **Credit Sales / Accounts Receivable** module to track unpaid sales and manage collections.

---

## Access the Credit Sales System

### From Sidebar Menu
1. Log into your inventory system
2. Look for **"Credit Sales / AR"** in the left sidebar under MANAGEMENT
3. Click it to open the dashboard

### Direct Links
- **Dashboard**: `http://yoursite.com/pages/credit_sales/index.php`
- **Aging Report**: `http://yoursite.com/pages/credit_sales/aging_report.php`
- **Customer Statements**: `http://yoursite.com/pages/credit_sales/statement.php`
- **Collection Report**: `http://yoursite.com/pages/credit_sales/collection_report.php`

---

## Dashboard Overview

### What You See
```
┌─────────────────────────────────────────────┐
│ Credit Sales & Accounts Receivable          │
├─────────────────────────────────────────────┤
│ 📊 METRICS (4 cards):                       │
│  • Total Outstanding Balance                │
│  • Overdue Amount                           │
│  • Due This Week                            │
│  • Customers with Balance                   │
├─────────────────────────────────────────────┤
│ 🔍 FILTERS:                                 │
│  • Status (All, On Time, Due Soon, Overdue)│
│  • Company (PGPC, MSPC)                     │
│  • Date Range (This Week, This Month)       │
│  • Customer Name (search)                   │
├─────────────────────────────────────────────┤
│ 📋 TABLE: List of all credit sales          │
│  • Sale ID, Customer, Total, Balance        │
│  • Due Date, Status, Days Left/Overdue      │
│  • Action buttons: View, Pay, Remind        │
└─────────────────────────────────────────────┘
```

---

## Recording a Payment

### Step-by-Step

**Step 1**: Find the sale
- Go to Credit Sales Dashboard
- Filter or search for customer/sale
- Find the row with unpaid balance

**Step 2**: Click "Record Payment" button
- Button shows 💰 emoji
- Green color on right side of row
- Opens a modal dialog

**Step 3**: Enter payment details
```
Customer:        [Reads automatically]
Balance Due:     ₱ 5,000.00  [Shows current amount]
Payment Amount:  ₱ [Enter amount here] *
Payment Method:  [Choose from dropdown] *
  - Cash
  - GCash
  - Bank Transfer
  - Check
  - Other
Remarks:         [Optional notes about payment]
```

**Step 4**: Click "Record Payment"
- Balance updates automatically
- Payment logged in system
- Activity recorded

**Step 5**: Done! ✓
- See confirmation message
- Return to dashboard
- Balance now shows new amount

### Example
```
Before Payment:
  Total: ₱10,000
  Paid:  ₱3,000
  Balance: ₱7,000 ← (Shows as 🟡 Due Soon)

After Recording ₱2,000 Payment:
  Total: ₱10,000
  Paid:  ₱5,000
  Balance: ₱5,000 ← (Updated instantly)
```

---

## Status Indicators Explained

Your system uses **colored badges** to show payment status:

| Badge | Color | Meaning | Action |
|-------|-------|---------|--------|
| 🟢 On Time | Green | Due date > 7 days away | Monitor |
| 🟡 Due Soon | Yellow | Due date ≤ 7 days | Remind customer |
| 🔴 Overdue | Red | Past due date | Follow up urgently |
| ⚫ Paid | Gray | Balance = 0 | No action needed |

---

## Using Filters

### Status Filter
```
All Status      → Show all sales
🟢 On Time      → Not yet due (> 7 days)
🟡 Due Soon     → Due within 7 days
🔴 Overdue      → Past due date
```

### Company Filter
```
All Companies   → All companies
PGPC            → PGPC sales only
MSPC            → MSPC sales only
```

### Date Range Filter
```
All Dates       → Don't filter by date
This Week       → Due within next 7 days
This Month      → Due this calendar month
Overdue         → Already past due date
```

### Customer Search
```
Type customer name
System shows matching sales
Narrows down results
```

---

## Running Reports

### Aging Report
**What**: See all sales grouped by how overdue they are
**Why**: Identify problem accounts needing action
**How**:
1. Click "Aging Report" button from dashboard
2. Optional: Select company
3. See 5 categories:
   - Current (not yet due)
   - 1-30 days overdue
   - 31-60 days overdue
   - 61-90 days overdue
   - 90+ days overdue
4. Click Print to save/print

### Customer Statement
**What**: See all sales and payments for one customer
**Why**: Answer customer questions about their balance
**How**:
1. Go to "Statement of Account" page
2. Search for customer name in dropdown
3. Click "View Statement"
4. See complete transaction history:
   - Each sale (debit)
   - Each payment (credit)
   - Running balance
5. Click Print for official statement

### Collection Report
**What**: See payment collection performance
**Why**: Measure how effective your collections are
**How**:
1. Go to "Collection Report" page
2. Optional: Pick date range and company
3. Click "Generate Report"
4. See key metrics:
   - Collection Rate (%)
   - Average Days to Collect
   - Sales Status Breakdown
   - Recent Payments
5. Identify outstanding accounts

---

## Daily Workflow

### Morning Check (5 min)
1. Open Credit Sales Dashboard
2. Check "🟡 Due Soon" and "🔴 Overdue" sections
3. Note any urgent follow-ups needed
4. Plan payment collection calls

### Recording Payments (2 min per payment)
1. Find sale in dashboard
2. Click 💰 Record Payment
3. Enter amount and method
4. Save
5. Repeat for each payment received

### End of Day (10 min)
1. Review Collection Report
2. Check updated balances
3. Flag accounts for next day follow-up
4. Email summary to manager (optional)

### Weekly Check (30 min)
1. Generate Aging Report
2. Identify 30+ day overdue accounts
3. Plan collection strategy
4. Review 90+ day accounts (escalate if needed)

### Monthly Review (1 hour)
1. Generate Collection Report for the month
2. Analyze metrics:
   - What's collection rate?
   - Average days to collect?
   - Which customers are slow payers?
3. Plan improvements
4. Share results with management

---

## Common Tasks

### How to... Record a partial payment?
1. Go to dashboard
2. Find sale with balance
3. Click 💰 Record Payment
4. Enter partial amount (less than balance)
5. Save
6. Remaining balance stays for future payment

### How to... View a customer's payment history?
1. Go to Statement of Account
2. Search for customer
3. View "Transaction History" table
4. See chronological list of all sales + payments
5. Check running balance

### How to... Find overdue accounts?
1. Go to Aging Report
2. Look at "90+ Days Overdue" section
3. See all severely past-due sales
4. Take action (email, call, visit)

### How to... Print a report?
1. View desired report
2. Click "Print" button (top right)
3. Select printer or "Save as PDF"
4. Choose options
5. Print!

### How to... Export data?
1. Run report
2. Use browser's "Print to PDF" or screenshot
3. Or copy table data to Excel
4. Format as needed

---

## Tips & Best Practices

### ✅ Do's
- ✅ Check dashboard daily for due/overdue items
- ✅ Record payments immediately when received
- ✅ Use customer search to find specific sales
- ✅ Generate monthly collection reports
- ✅ Use aging report to prioritize follow-ups
- ✅ Print statements for customer inquiries

### ❌ Don'ts
- ❌ Ignore "🟡 Due Soon" - follow up early
- ❌ Ignore "🔴 Overdue" - needs immediate action
- ❌ Forget to record payments (they won't auto-record)
- ❌ Pay amount exceeding the balance
- ❌ Assume all sales are paid - always verify
- ❌ Miss the 30-day cutoff for collection

---

## Key Shortcuts

| Task | Shortcut |
|------|----------|
| View Dashboard | Click "Credit Sales / AR" from sidebar |
| Record Payment | Find sale → 💰 button → Enter amount → Save |
| View Statement | Go to Statements page → Select customer → View |
| Check Aging | Go to Aging Report → See overdue categories |
| See Metrics | Dashboard top shows: Outstanding, Overdue, Due This Week |
| Print Report | Any report → Print button → Select printer |
| Filter by Status | Dashboard → Status dropdown → Select → Apply |
| Search Customer | Dashboard → Type name → Auto-filter results |

---

## What Numbers Mean

### Dashboard Cards
```
Total Outstanding     = Sum of all unpaid balances
Overdue Amount        = Sum of balances past due date
Due This Week         = Sum of balances due in next 7 days
Customers w/ Balance  = How many different customers owe money
Avg Days Overdue      = Average number of days past due
```

### Report Calculations
```
Collection Rate = (Payments Received / Total Sales) × 100%
  Example: (₱50,000 / ₱100,000) × 100% = 50%

Avg Payment Days = Total days to collect / Number of paid sales
  Example: 300 days / 10 sales = 30 days average
```

---

## Troubleshooting

### Problem: Sales not showing up
**Check**:
- Does the sale have a balance? (Not fully paid?)
- Is it marked as 'Completed'? (Not cancelled?)
- Does it have a due_date?

### Problem: Payment won't record
**Check**:
- Amount doesn't exceed balance?
- Payment method selected?
- Is sale 'Completed'? (Not cancelled?)

### Problem: Report shows wrong numbers
**Check**:
- All sales have due_date set?
- Are cancelled sales showing? (They shouldn't)
- Date filters applied?

### Problem: Can't find a customer
**Check**:
- Spell customer name correctly
- Customer has outstanding balance? (Paid sales don't appear)
- Try different search terms

---

## Need Help?

1. **Dashboard won't load?**
   - Clear browser cache (Ctrl+Shift+Delete)
   - Try different browser
   - Check internet connection

2. **Payment won't save?**
   - Verify amount is less than balance
   - Check payment method selected
   - Try again in 30 seconds

3. **Report shows wrong data?**
   - Make sure filters are correct
   - Verify date range is appropriate
   - Refresh page (Ctrl+F5)

4. **Feature not working?**
   - Check that JavaScript is enabled
   - Try a different browser
   - Contact your system administrator

---

## Summary

You now have a **complete Credit Sales system** to:

✅ Track all unpaid sales  
✅ Record payments instantly  
✅ View customer statements  
✅ Analyze aging accounts  
✅ Monitor collection performance  
✅ Generate professional reports  
✅ Manage receivables efficiently  

### Get Started Now:
1. Click "Credit Sales / AR" in sidebar
2. Review the dashboard
3. Record a test payment
4. Generate a sample report
5. You're ready to use!

---

**Questions?** Refer to the full user guide: [CREDIT_SALES_GUIDE.md](CREDIT_SALES_GUIDE.md)

**Need technical details?** See: [CREDIT_SALES_SUMMARY.md](CREDIT_SALES_SUMMARY.md)

---

**Happy collecting!** 💰
