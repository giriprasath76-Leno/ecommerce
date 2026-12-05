# Phase 3 animation storyboard

The first paint is server-rendered. Every headline, image, link and description remains in document order and visible with JavaScript disabled. Native scrolling and keyboard focus are preserved. The site preference and OS preference both reduce motion. A visitor's choice is stored locally when browser storage permits.

| Animation | Target | Trigger and range | Timing and easing | Desktop | Tablet and mobile | Reduced-motion behavior | Performance considerations |
|---|---|---|---|---|---|---|---|
| MOT-01 | Hero heading and supporting elements | Page enhancement after the deferred bundle loads | 650 ms, 90 ms stagger, power2.out | 16 px rise and slight opacity change | 8 px rise and slight opacity change | Static text and image | No pre-render hiding or render-blocking timelines |
| MOT-02 | Hero image | Hero top at viewport top → hero bottom at viewport top | Scroll mapped with 500 ms scrub, linear | Scale 1.02 → 1.09, clipped inside the hero frame | Static image | Static image | Single compositor transform within fixed image frame |
| MOT-03 | Discovery, featured and craftsmanship content | Section top reaches 88% of viewport | 550 ms, 70 ms stagger, power2.out, once | 20 px rise with slight opacity change | 10 px rise | Static content | Transform and opacity, no height/margin animation |
| MOT-04 | Signature story image | Story top reaches viewport bottom → story bottom reaches viewport top | Scroll mapped with 700 ms scrub, linear | Sticky layout with cropped image scale 1.06 → 1.16 | Image and chapter blocks flow in order | Static image and story | CSS sticky controls layout while ScrollTrigger drives image transform |
| MOT-05 | Signature story text chapters | Chapter top reaches 82% of viewport | 500 ms, power2.out, once | 12 px rise with slight opacity change | Same short entrance after native scroll | Static chapters | Small independent ranges, no navigation delays |
| MOT-06 | Header and card interactions | Native scroll, focus and hover | CSS transitions from the design tokens | Sticky header treatment and card feedback | Sticky header and native disclosure | Static styles and visible focus feedback | Compositor-friendly card visuals with no dependency on animation JS |

ScrollTrigger instances belong to one GSAP context. A device breakpoint or motion preference change reverts that context before rebuilding it. Scroll measurement refreshes when local fonts settle. HMR stops listeners and reverts animation state. The full screen viewer uses a native modal dialog and supports keyboard navigation independently of the motion setting. Swiper is deferred because the sample media uses two images and can use native links, focus, and dialog controls.
