# Return requests listing

`GET /api/return-requests`

Lists return requests across all sellers, newest first (`created_at DESC`,
then `id DESC` for deterministic pagination). Each entry represents one return
request and includes all its items. There is no viewed-state field in the schema.
The UI can use the returned `id` for navigation; a details endpoint and
approve/reject actions are outside this listing change.

## Current scope

Authentication and multitenancy are deferred to a later team task. This endpoint
requires no login, session cookie, or bearer token, and does not filter by seller
or seller account status. It lists all return requests in the database. A supplied
`seller_id` is ignored; tenant isolation is not implemented in this version.

In Postman choose No Auth, set `Accept: application/json`, and send a GET request
to `http://127.0.0.1:8000/api/return-requests` while the local server is running.

## Query parameters

| Parameter | Default | Allowed values |
| --- | --- | --- |
| `status` | All statuses | `pending`, `approved`, `in_transit`, `received`, `refunded`, `rejected`, `cancelled` |
| `page` | 1 | Integer >= 1 |
| `per_page` | 10 | Integer from 1 to 100 |

Omit `status` for All Status; an empty value also means all statuses. The design's
Accepted label corresponds to `approved`, not `accepted`. Unknown query fields
are ignored. Page size is capped to bound response size. Dates are ISO 8601 UTC;
the frontend formats them for display. Decimal prices are serialized as strings.

Example: `/api/return-requests?status=pending&page=1&per_page=10`

```json
{
  "success": true,
  "message": "Return requests retrieved successfully.",
  "data": {
    "items": [{
      "id": 1,
      "rma_no": "RMA-DEMO-1001",
      "order_id": 8965445534,
      "created_at": "2026-10-05T10:00:00.000000Z",
      "reason_code": "customer_changed_mind",
      "reason_text": null,
      "status": "pending",
      "items": [{
        "order_item_id": 1111112236,
        "product_id": 501,
        "variant_id": 5012,
        "product_image_url": "https://example.com/products/501.jpg",
        "quantity": 1,
        "unit_price": "899.00"
      }]
    }],
    "pagination": {
      "current_page": 1,
      "per_page": 10,
      "total": 1,
      "last_page": 1,
      "from": 1,
      "to": 1
    }
  }
}
```

Empty lists and pages past the last result return 200 with `items: []` and
`from`/`to` set to null. Invalid filters return 422, for example:

```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": { "status": ["The selected status is invalid."] }
}
```

Unexpected server exceptions retain the application's existing exception handling.

## Code walkthrough

1. `routes/api.php` registers the URL in the standard API middleware group.
2. `IndexReturnRequestsRequest` validates the query filters.
3. `ReturnRequestController::index` queries return requests, eager-loads items
   to avoid a separate query per return, and paginates results.
4. `ReturnRequestResource` and `ReturnItemResource` explicitly select output fields.
5. The shared `ApiResponse` trait supplies the success response envelope.

No service/repository layer is needed for this single read query. No database
migrations, seed changes, or changes to the existing default authentication guard
are required.

Run `php artisan test --filter=ReturnRequestIndexTest` to test the endpoint with an
isolated in-memory database. Run `php artisan test` for the full suite.
