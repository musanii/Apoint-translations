# Admin reporting

The admin reporting workspace is available at /admin/reports.

## Filters and access

- The route is protected by authentication and the can:admin middleware.
- Reports accept inclusive from and to calendar dates.
- The default period is the latest 30 calendar days.
- A report period cannot exceed 366 days.
- Export routes enforce the same authorization and date validation as the dashboard.

## Financial definitions

Financial values are grouped by currency. The application never adds KES, USD, GBP, EUR, CAD, AED, or any other currencies together.

- Order value: total value of orders created during the selected period.
- Collected: successful payments whose paid_at falls within the selected period.
- Refunded: successful refunds whose completed_at falls within the selected period.
- Net collected: successful payments minus successful refunds in the selected period. It is a cash movement measure, not accounting profit.
- Outstanding balance: for orders created in the selected period, order total less successful payments recorded against each order, floored at zero per order. Refunds are reported separately and do not silently rewrite the original payment balance.

Amounts are accumulated in integer minor units to avoid floating-point arithmetic.

## Operational definitions

- Orders by status use the order creation date.
- Quote request status, service demand, and language-pair demand use the quote request creation date.
- Quotes created use quote creation date.
- Accepted quotes use accepted_at.
- Active requesting customers count distinct customers who submitted quote requests during the period.

These metrics intentionally use the event date relevant to each measure, so their totals do not necessarily represent the same population.

## Exports

Each report section exports CSV. CSV files open in Excel and other spreadsheet applications. The page's Print / Save PDF action provides a browser-generated PDF for the selected filters; it does not require a server-side PDF package.
