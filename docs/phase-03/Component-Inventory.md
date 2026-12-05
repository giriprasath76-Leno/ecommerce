# Phase 3 component inventory

| Component | Role | Integration |
|---|---|---|
| Storefront layout and Phase 3 header/footer | Blade metadata, skip link, announcement, desktop collections disclosure, mobile navigation, search and first-party account access | Existing Laravel sessions and real preview route links |
| Home | Photo hero, category showcase, signature story, sample pieces, occasion feature, craftsmanship and care | Blade and original development renders |
| Collection card and product card | Responsive local images, category and piece navigation, conditional secondary view and display fields | Static fixture adapter in config/storefront.php |
| Collection index | Breadcrumb, fixture search and sorting, category navigation, no-result state and paginator | StorefrontController, no commerce storage |
| Product detail | Gallery thumbnails, accessible viewer, editorial specifications and conditional fields | Catalogue Blade components plus lightweight browser enhancement |
| Staff preview shell | Access-controlled same-origin desktop/mobile framing of storefront | Existing authorization, active session and staff MFA |
| Motion | GSAP and ScrollTrigger with site preference, OS reduced motion, responsive behavior and cleanup | resources/js/storefront/motion.ts |

Phase 4 supplies product, category, variant, certified media, price and availability data. Phase 5 supplies wishlist/cart actions and checkout. Phase 6 owns publishing and customer support integrations. Approval is needed for actual policies, social profiles, newsletter data and appointment details before those can be offered as live actions. The preview's index controls and cards may be reused with the real read model.
