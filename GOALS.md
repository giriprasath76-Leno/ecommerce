# Goals and scope
- Deliver a premium mobile-first scroll-animated storefront with SEO and accessible shopping; design must not impede browsing or purchase.
- Support catalogue, variants, metal-rate/fixed pricing, accounts/wishlist, guest checkout, payments, serialized stock, fulfilment, invoices, returns/refunds, CMS, staff roles, reports and support.
- Prevent overselling, duplicate charges, stale quotes and unauthorized access; preserve audit history.
- Target GoDaddy Linux cPanel without mandatory persistent services; local Docker development and reproducible releases.
- Targets: LCP ≤2.5s, INP ≤200ms, CLS ≤0.1 at 75th percentile when field data exists; prelaunch lab proxies must be identified separately. Use actual baseline NFRs for all other thresholds.
- FR-14 advanced features (AR, 360, personalization) remain deferred unless approved. No native app, marketplace, ERP or international currency by default.
- Success: all Must requirements verified, stakeholder sign-off, no unresolved critical/high security or checkout defects, tested backup/restore and deployment. No conversion or sales guarantee.
