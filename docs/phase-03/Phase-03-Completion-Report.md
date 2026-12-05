# Phase 3 storefront completion report

3 December 2026 · Local storefront ready for design review · Phase 4 approval pending

The existing Docker preview serves a cinematic jewellery homepage and four browsable sample pieces. Guests can open the collections, filter or sort samples and use the product gallery without signing in. All sample content is development-only. Real pricing, stock, wishlist, shopping bag, checkout, payments, publication workflows, newsletter, appointments and live social/policy details depend on later functionality or business approval.

## Delivered experience

- Editorial Blade homepage with image hero, responsive navigation, collection discovery, signature scroll chapter, featured samples, occasion feature, care information and footer.
- Theme tokens, Cormorant Garamond and Manrope, responsive image variants, semantic landmarks, focus styles, keyboard navigation, GSAP ScrollTrigger, reduced motion and static no-JS browsing.
- Sample collection/filter/detail presentation, searchable public preview, image zoom and fullscreen gallery. Staff dashboard links to a session- and MFA-protected preview shell.
- Page metadata, canonical links, Open Graph, local robots policy and sitemap route. Sample catalogue is excluded from search indexing.

## Work and evidence

| Area | Files |
|---|---|
| Blade and navigation | resources/views/home.blade.php, layouts/storefront.blade.php, partials/phase3-*, components, catalogue, staff dashboard link |
| Sample routing and data | routes/storefront.php, routes/web.php, StorefrontController, config/storefront.php |
| Presentation and enhancement | resources/css/storefront.css and catalogue.css, resources/js/storefront.ts and resources/js/storefront/, Vite and npm manifest/lock |
| Media | public/media/phase-03 WebP files, Asset-Register.md |
| Testing and evidence | StorefrontCatalogueTest, phase03.spec.ts, Playwright config, scripts/phase03-evidence.mjs and artifacts/phase-03 |
| Planning and review | docs/03, 09, 11–13 and docs/phase-03 reports |

No Git change summary from a repository was available because the workspace has no Git worktree. Work was split by component ownership and reviewed in the shared workspace. The original Word and Markdown requirement files were preserved.

See [test execution](Test-Execution-Report.md), [animation inventory](Animation-Storyboard.md), [component inventory](Component-Inventory.md), [visual review](Visual-Quality-Review.md), [accessibility](Accessibility-Report.md), [responsive report](Responsive-Design-Report.md), [performance](Performance-Report.md) and [asset register](Asset-Register.md).

## Local commands and URLs

```powershell
docker compose up -d --wait db app
docker compose --profile tools run --rm --no-deps assets npm ci
docker compose --profile tools run --rm --no-deps assets npm run build
docker compose exec -T app php artisan test
docker compose --profile test run --rm --no-deps -e PHASE03_EVIDENCE=1 -e PLAYWRIGHT_JSON_OUTPUT_FILE=artifacts/phase-03/test-reports/playwright.json browser-tests npm run test:e2e -- --workers=2 --reporter=list,json
docker compose --profile test run --rm --no-deps browser-tests node scripts/phase03-evidence.mjs
```

The storefront is http://localhost:8088/, collections are at http://localhost:8088/collections and a sample detail at http://localhost:8088/pieces/contour-ring. Staff preview is http://localhost:8088/admin/storefront/preview after staff sign-in and MFA. Health remains at http://localhost:8088/api/v1/health.

## Acceptance

Local presentation, build, automation and verification evidence are ready for review. The screenshot-based visual assessment is qualitative. WCAG conformance, real-user p75 performance, actual business content and production account compatibility remain pending. Phase 4 should map the read-only cards and gallery to validated catalogue, media and pricing data. Mandatory checkout sign-in remains a separate approval decision because the baseline currently supports guest checkout. Obtain written Phase 3 visual approval before advancing.
