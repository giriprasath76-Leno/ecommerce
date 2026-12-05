# UI/UX and animation specification (proposed)
## Design system
Ivory #FAF7F0, charcoal #202523, muted gold #A88751, white #FFFFFF. Gold is decorative unless contrast passes. Editorial serif headings and readable sans body, self-host licensed fonts where practical. 4/8px spacing scale, clear focus and 44px preferred touch targets. Breakpoints proposed: 360, 768, 1024, 1440px; validate 320px without horizontal overflow.

## Storefront storyboard (FR-01, FR-03, HOST-013/014)
| Scene | Desktop | Mobile/reduced motion | Action |
|---|---|---|---|
| Hero | Short opacity/transform reveal, poster first | Static image and heading | Explore collection |
| Collections | Bento cards reveal once | Normal grid | Category link |
| Signature piece | Optional pinned image, text progression | Stacked static content | View product |
| Craft story | Layered gentle parallax | Static image/text | Learn more |
| New arrivals | Staggered cards | Native horizontal or grid | Product detail |
| Trust | Static hallmark/shipping facts only if verified | Same | Policy links |
| Footer | Normal layout | Same | Support |

Use GSAP context cleanup, matchMedia and native scroll. No scroll hijack, long blocking loader or animation-only information. Reserve image dimensions; lazy-load below fold, use responsive AVIF/WebP and fallback. Avoid autoplay audio. Product cards and checkout CTA never wait for animation. Check keyboard focus through pinned regions and browser back navigation.

## Screens
Home; collection/list/search with filter chips and URL state; product detail with gallery, variant, purity, weights, price breakdown, stock, certificate and size guide; wishlist; cart; guest/account checkout; payment pending/success/failure; order history/detail/tracking; returns; contact; policy pages. Admin: login/MFA, dashboard, products/variants/media, rates, stock ledger, orders/shipments, refunds, promotions/CMS, customers, roles/audit, reports, notifications and settings. Every screen has loading, empty, error, permission and success states where relevant. Never display fake reviews or certificates.

## Acceptance
Test keyboard, screen reader labels, contrast, 200% zoom, reduced motion, no-JS public content and mobile layouts. Measure representative devices, document screenshots and lab metrics. Actual branding/assets require approval; FR-14 deferred.

## Phase 3 local implementation

The local preview adds the editorial home, public illustrated collections and piece detail routes, a desktop collections menu, mobile navigation disclosure, server-rendered search and a protected staff preview. Storefront styling uses the provisional palette, local editorial and body fonts, accessible links and keyboard focus. Use docs/phase-03/Component-Inventory.md, Animation-Storyboard.md and Asset-Register.md for rendered components, motion and source media. Fixtures are labeled for review. Wishlist, shopping bag, appointments, newsletter, social channels and approved policies depend on later functions or retailer content.
