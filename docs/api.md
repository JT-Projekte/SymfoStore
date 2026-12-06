# REST API and webhooks

## Authentication

Create an access under *System → API access* in the admin. The token is shown once; send it as

```
Authorization: Bearer sfs_…
```

„Read“ tokens can fetch products, stock and orders; „Read and write“ tokens can additionally set
stock and report shipments. The OpenAPI description is at `/api/docs.jsonopenapi`
(`Accept: application/vnd.openapi+json`). Responses are JSON-LD by default; send
`Accept: application/json` for plain JSON. Amounts are integers in minor units (cents).

| Method | Path | Scope | Purpose |
|---|---|---|---|
| GET | `/api/products?page=1&itemsPerPage=50` | read | Products with variants, prices and stock |
| GET | `/api/products/{id}` | read | One product |
| GET | `/api/variants/{sku}/stock` | read | Stock of a variant (`onHand`, `available`) |
| PUT | `/api/variants/{sku}/stock` | write | Set the physical stock: `{"onHand": 12}` |
| GET | `/api/orders?state=processing&paymentState=paid&placedAfter=2026-12-01` | read | Orders (oldest first) |
| GET | `/api/orders/{number}` | read | One order |
| POST | `/api/orders/{number}/shipments` | write | Report a shipment: `{"carrier": "dhl", "trackingNumber": "…", "items": {"SKU": 1}}` – without `items` all open items; the customer receives the shipping mail |

Example – export paid orders to the warehouse:

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     "https://shop.example.com/api/orders?state=processing&paymentState=paid"
```

## Webhooks

Under *System → Webhooks* register an HTTPS URL and the events it should receive:
`order.placed`, `order.paid`, `order.shipped`, `order.completed`, `order.cancelled`,
`order.refunded`, `order.return_requested`.

The shop POSTs JSON `{"id": "<delivery id>", "event": "order.paid", "occurredAt": "…", "data": {…order…}}`
with the headers `X-SymfoStore-Event`, `X-SymfoStore-Delivery` and

```
X-SymfoStore-Signature: sha256=<HMAC-SHA256 of the raw body with the endpoint secret>
```

Verify the signature (constant-time comparison) and answer with a 2xx status. Other answers and
timeouts (10 s) are retried three times with growing delay; the last status is shown in the admin.
Deliveries can arrive more than once – use the delivery id to ignore duplicates.

```php
$expected = 'sha256='.hash_hmac('sha256', file_get_contents('php://input'), $secret);
if (!hash_equals($expected, $_SERVER['HTTP_X_SYMFOSTORE_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit;
}
```
