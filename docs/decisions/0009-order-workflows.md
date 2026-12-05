# 0009 – Order, payment and shipping state machines

Date: 2026-12-05 · Status: accepted

- Three Symfony Workflow state machines (`config/packages/workflow.yaml`):
  `order` (Order::state), `order_shipping` (Order::shippingState) and `payment` (Payment::state).
  `Order::paymentState` mirrors the latest payment for fast filtering in lists.
- Transitions are applied only by `OrderWorkflow` and `PaymentProcessor`. Every transition writes an
  `OrderHistoryEntry` (timeline) and records a domain event (`OrderPlaced`, `OrderPaid`,
  `OrderShipped`, `OrderPartiallyShipped`, `OrderCompleted`, `OrderCancelled`, `OrderReturned`,
  `OrderRefunded`, `PaymentCaptured`, `PaymentFailed`, `InvoiceIssued`, `CreditNoteIssued`).
- Mails, invoices and other slow work hang on these events and run asynchronously.
- An order moves to `processing` only after the payment is confirmed (webhook, or the merchant
  confirms a bank transfer). Digital-only orders are shipped/delivered automatically on payment.
- Stock is reserved per order (`StockReservation`, row-locked) on placement, committed on shipment
  and released on cancellation. Unpaid orders are cancelled after `unpaidOrderCancelDays`
  (default 7) by an hourly Scheduler message (`symfostore:orders:cancel-unpaid` for cron).
