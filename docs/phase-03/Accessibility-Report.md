# Phase 3 accessibility review

The Playwright suite runs axe tags wcag2a, wcag2aa, wcag21a, wcag21aa and wcag22aa against the homepage, catalogue and one piece detail in Chromium, Firefox and WebKit. It also exercises mobile navigation, Escape behavior, focus return in the gallery, reduced motion and public navigation with JavaScript disabled. The in-app browser manual Tab/Enter check followed Skip to content into main, then activated Explore jewellery and reached the catalogue unobstructed.

The scoped checks complement independent screenshot inspection and do not establish complete WCAG 2.2 AA conformance. Screen-reader coverage on physical devices, 200% zoom UAT and full audits against retailer-supplied product information remain pending. There is no auto-playing video or carousel that needs a pause control.
