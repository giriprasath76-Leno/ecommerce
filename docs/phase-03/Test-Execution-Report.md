# Phase 3 test execution

3 December 2026. Windows host, Docker Desktop Linux, existing Apache/PHP 8.4 and MySQL 8.4 containers. Browser checks use the locked Playwright container. PHPUnit uses the existing isolated MySQL test database. Baseline containers and volumes were retained.

| Command or check | Exit | Observed results |
|---|---:|---|
| Before changes, docker compose exec -T app php artisan test --no-ansi | 0 | 9 tests, 87 assertions. |
| Before changes, docker compose --profile test run --rm --no-deps browser-tests | 0 | 7 Chromium Phase 2 checks. |
| docker compose exec -T app php artisan test --no-ansi | 0 | 12 tests, 112 assertions. Three dedicated guest catalogue, search and preview/SEO tests and nine foundation checks. |
| docker compose exec -T app vendor/bin/pint --test --no-ansi | 0 | 34 PHP files passed. |
| docker compose --profile tools run --rm --no-deps assets npm run build | 0 | TypeScript and Vite production compilation. No runtime Node required in Apache. |
| docker compose --profile tools stop assets and Invoke-WebRequest against /, /collections, /pieces/contour-ring, /api/v1/health | 0 | All four returned HTTP 200. Public homepage used compiled assets. |
| Cross-browser Playwright run with PHASE03_EVIDENCE=1 and --workers=2 --reporter=list,json | 0 | 36 passed, four intentionally skipped, zero unexpected or flaky. Chromium generated screenshot and video evidence. Firefox and WebKit skipped only the duplicate visual-capture cases. |
| In-app browser keyboard interaction | Observed | Tab focused Skip to content. Enter focused main. Tab and Enter on Explore jewellery reached four public samples. |

JSON report is artifacts/phase-03/test-reports/playwright.json. Visual evidence covers 1440×900, 1280×800, 768×1024, 390×844 and 360×800. Playwright tested widths 320, 360, 375, 390, 414, 768, 1024, 1280, 1440 and 1920 plus mobile landscape. The initial PHP GD media conversion exited 255 because that build lacks a WebP encoder. The final WebP conversion succeeded using Sharp in a disposable Docker container.

Later validation covers physical devices, current/previous browser versions, production provider integration, actual product data and GoDaddy staging.
