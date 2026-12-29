# Order fulfilment

Orders must be paid before fulfilment begins. Administrators move a confirmed order into processing, then complete it through the delivery method selected by the customer.

## Digital delivery

1. Start processing a paid, confirmed order.
2. Upload one or more final documents from the admin order page.
3. Files are stored on the private local disk and recorded against the order.
4. The upload and completion occur in a database transaction. If the transaction fails, newly stored files are removed.
5. The order is completed only after at least one final document exists.
6. The customer receives an in-app notification and email. The customer can preview PDF/JPEG/PNG files or download the delivered files from the completed order.

## Physical delivery

1. Start processing a paid, confirmed physical order.
2. Record the courier and tracking number to dispatch it. The customer is notified with the tracking details.
3. Mark the order delivered after confirming delivery.
4. Delivery confirmation completes the order and triggers the completion notification.

## Access and safeguards

- Admin fulfilment actions are protected by the admin middleware.
- Customers can only access documents belonging to their own completed orders.
- Document routes also verify that the document belongs to the order in the URL.
- Physical orders cannot complete before their delivery status is `delivered`.
- Digital orders cannot complete without at least one stored delivery document.
- Payment status is checked again before processing and completion.

The feature tests cover document ownership, private delivery, fulfilment state transitions, delivery notifications, and the paid-order guards.
