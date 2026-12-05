# Phase 4 API implementation

| Route | Behavior |
|---|---|
| GET /api/v1/categories and /api/v1/collections | Read active taxonomy. |
| GET /api/v1/products | Read published entries with filters and bounded pagination. |
| GET /api/v1/products/{slug}, /variants and /availability | Read a published detail or its variant price and availability subresources. |
| GET /api/v1/admin/catalogue | Read permitted workspace sections and fields. |
| GET and POST /api/v1/admin/catalogue/{module} | Paginated admin reads and validated creation or append. |
| PATCH /api/v1/admin/catalogue/{module}/{id} | Update editable records after permission and state checks. |
| POST /api/v1/admin/catalogue/price-preview | Calculate current price using central pricing service. |
| GET /admin/catalogue/certificates/{certificate} | Download a private PDF under explicit permission. |

Admin endpoints run in the web middleware stack with session, CSRF, session revocation, staff access and module permission checks. Routes use Laravel validation responses. The public resources avoid internal cost, raw stock metadata and private document paths. Checkout, reservation HTTP calls and payment endpoints remain Phase 5.
