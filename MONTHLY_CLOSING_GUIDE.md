# Monthly Closing Guide

This document explains how the monthly closing system works, how profit is calculated, and how the business position is tracked.

---

## Table of Contents

1. [Key Concepts](#key-concepts)
2. [Monthly Profit Formula](#monthly-profit-formula)
3. [Current Business Position](#current-business-position)
4. [The Monthly Closing Process](#the-monthly-closing-process)
5. [Onboarding Month](#onboarding-month)
6. [Dashboard: Estimated Profit](#dashboard-estimated-profit)
7. [What Happens After Closing](#what-happens-after-closing)
8. [Cash Ledger vs Monthly Closing](#cash-ledger-vs-monthly-closing)

---

## Key Concepts

| Term | Meaning |
|------|---------|
| **Cost of Sold Products (COGS)** | The buying cost of products that were sold during the month — calculated as Σ (sold quantity × snapshotted buying price) |
| **Net Profit** | Total Sales minus Cost of Sold Products minus Total Expenses |
| **Business Position** | The current state of the business: stock value, customer dues, supplier payables, and available cash |
| **Monthly Closing** | The process of locking a month's financial data so it cannot be changed |
| **Buying Price Snapshot** | The buying price recorded at time of sale on each order item — ensures historical COGS is never affected by future price changes |

---

## Monthly Profit Formula

Every month — including the first month — uses the same formula:

```
Total Sales                         ৳100,000
− Cost of Sold Products             ৳65,000
− Total Business Expenses           ৳20,000
─────────────────────────────────────────────
= Estimated Net Profit              ৳15,000
```

### What counts as "Total Sales"?

- **POS orders**: All orders count (regardless of paid/due status)
- **Online orders**: Only orders with `payment_status = paid` count
- **Cancelled orders**: Never counted
- **Shipping fees & COD charges**: Excluded from profit

### What counts as "Cost of Sold Products"?

The actual cost of each item sold, calculated from order items:

```
COGS = Σ (sold quantity × buying price at time of sale)
```

**Buying Price is Snapshotted:** When a sale is made, the product's current buying price is recorded on the order item. This means:

- If you sold 10 T-Shirts in January at ৳100 each, the cost is ৳1,000
- If you update the buying price to ৳150 in February, January's cost **remains ৳1,000**
- Historical profit calculations are always accurate, regardless of future price changes

**Example:**

| Product | Qty Sold | Buying Price | Cost |
|---------|----------|-------------|------|
| T-Shirt A | 30 | 200 | 6,000 |
| Jeans B | 15 | 500 | 7,500 |
| Sneakers C | 10 | 800 | 8,000 |
| **Total** | | | **21,500** |

**How price changes are handled:**

| Month | Product | Buying Price | Qty Sold | Cost |
|-------|---------|-------------|----------|------|
| January | T-Shirt | ৳100 | 10 | ৳1,000 |
| February | T-Shirt | ৳150 (price updated) | 10 | ৳1,500 |
| **Total** | | | | **৳2,500** |

Each month's cost uses the buying price that was valid when the sale happened.

### What counts as "Total Expenses"?

- Only entries in the **Expenses** table (rent, salary, utilities, etc.)
- **Owner withdrawals are NOT expenses** — they are tracked separately in the cash ledger

---

## Current Business Position

The system always shows the current position of the business:

| Metric | What It Means |
|--------|---------------|
| **Available Stock Value** | Total buying price of all products currently in stock |
| **Customer Due** | Total unpaid amount from customers across all due/partial orders |
| **Supplier Payable** | Total unpaid amount to suppliers across all purchases |
| **Available Cash** | Current cash in the cashbox (from the cash ledger) |

These are **live, real-time values** — not just this month's transactions.

---

## The Monthly Closing Process

The closing is a **3-step process**:

### Step 1: Create a Draft

1. Go to **Admin → Monthly Closing**
2. Select the **period start** and **period end** dates
3. Click **Create Draft**

The system will:
- Count all sales, purchases, and expenses for the period
- Calculate COGS from actual order items (Σ quantity × buying price)
- Calculate estimated profit: Sales − COGS − Expenses
- Capture the current business position (stock, customer due, supplier payable, cash)

### Step 2: Confirm Closing Stock

1. Physically count your remaining inventory
2. Enter the total **closing stock value** (total buying price of unsold goods)
3. Click **Confirm Stock**

This updates the business position snapshot. The profit calculation is not affected — it is always based on actual sold items.

### Step 3: Close the Month

1. Review the final figures
2. Click **Close Month**

The system will:
- Lock the month permanently
- Prevent any changes to orders, purchases, or expenses within that period
- Save the business position snapshot permanently

---

## Onboarding Month

When a business starts using the system, record its starting position in **Admin → Settings → Cash & Ledger**:

| Setting | Example |
|---------|---------|
| Opening Stock | ৳40,000 |
| Opening Cash | ৳20,000 |
| Opening Customer Due | ৳5,000 |
| Opening Supplier Payable | ৳8,000 |

These are **Opening Balances**, not transactions.

The first month's profit is calculated **exactly like every other month**:

```
Sales                          ৳100,000
− Cost of Sold Products         ৳65,000
− Expenses                      ৳20,000
────────────────────────────────────
Net Profit                      ৳15,000
```

No special onboarding-month profit formula is required. If products from opening stock are sold, their buying cost contributes to the ৳65,000 Cost of Sold Products.

---

## Dashboard: Estimated Profit

The dashboard shows **Estimated Profit** calculated live from the current month's data:

```
Estimated Profit = Current Month Sales − Current Month COGS − Current Month Expenses
```

This uses the same formula as the monthly closing — the numbers will always match.

---

## What Happens After Closing

### The Period is Locked

Once a month is closed, **no changes are allowed** within that period:

| Action | Blocked? |
|--------|----------|
| Edit or delete an order | Yes |
| Create a new purchase | Yes (if purchase date is in closed period) |
| Add an expense | Yes (if expense date is in closed period) |
| Collect a due payment | Yes (if order date is in closed period) |
| Owner add/withdraw money | Yes (if transaction date is in closed period) |
| Pay a supplier | Yes (if payment date is in closed period) |

If you try any of these, you will see:
> "This month is closed. Reopen it to make changes."

### The Dashboard Updates

The dashboard shows the estimated profit from the current running month, calculated live.

---

## Cash Ledger vs Monthly Closing

These are **two separate systems** that serve different purposes:

| Feature | Cash Ledger (Money/Cash) | Monthly Closing |
|---------|--------------------------|-----------------|
| **Tracks** | Actual cash in and out | Profit/loss and business position |
| **Updated** | Real-time with every transaction | Only when you close a month |
| **Tables** | `money_transactions` | `monthly_closings` |
| **Opening balance** | Set once (`opening_cash` setting) | N/A |
| **Affected by closing?** | No — closing never touches the cash ledger | Yes — this is the closing itself |

### Cash Balance Formula

```
Available Cash = Opening Cash
               + All "in" transactions (sales, customer payments, owner investments)
               - All "out" transactions (purchases, expenses, supplier payments, owner withdrawals)
```

This is always calculated in real-time and is not affected by monthly closing.

---

## Quick Reference: The Complete Flow

```
START OF MONTH
      │
      ▼
┌─────────────────────────────┐
│  During the month:          │
│  • Make sales               │
│  • Buy stock (purchases)    │
│  • Pay expenses             │
└─────────────┬───────────────┘
              │
              ▼
┌─────────────────────────────┐
│  END OF MONTH               │
│                             │
│  1. Create Draft            │
│     → System counts sales,  │
│       COGS, expenses        │
│     → Captures business     │
│       position              │
│                             │
│  2. Confirm Closing Stock   │
│     → You count inventory   │
│     → Enter stock value     │
│                             │
│  3. Close Month             │
│     → Month is locked       │
│     → Snapshot saved        │
└─────────────┬───────────────┘
              │
              ▼
┌─────────────────────────────┐
│  PROFIT/LOSS RESULT         │
│                             │
│  Sales - COGS - Expenses    │
│  = Net Profit               │
│                             │
│  BUSINESS POSITION          │
│  Stock / Customer Due /     │
│  Supplier Payable / Cash    │
└─────────────────────────────┘
```
