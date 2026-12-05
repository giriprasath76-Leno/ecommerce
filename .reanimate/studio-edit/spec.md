# Studio Edit hero

- **Target** — The 10.04-second [Instagram reel](https://www.instagram.com/reel/DdDY1QWyk2l/) and its printed jewellery catalogue pop-up effect.
- **Destination** — Jewellery Studio's existing Blade homepage, storefront CSS and GSAP motion module.
- **Fidelity** — Visual and motion-inspired adaptation. Use an angled ivory folio, sequential depth and lift, original sample photographs and accessible product links.

Browser playback showed four pieces arranged over a printed sheet, with raised objects, cast shadows and a warm tabletop palette. The observed reel included a jewellery box and real promotional text. The storefront uses its own folio, depth-styled photography and existing product content.

| Target | Trigger | Timing | Treatment |
|---|---|---|---|
| Copy | Page entry | 650 ms, 90 ms stagger | Existing subtle rise |
| Folio photography | Page entry | 180 ms delay, 760 ms per piece, 160 ms stagger | Foreground lift from 20 px on desktop or 12 px on mobile, 0.9 to 1 scale and -16° to 0° pitch with back easing |
| Full folio | Desktop native scroll | Hero top to bottom, 500 ms scrub | Existing subtle 1.02 to 1.09 scale |
| Reduced motion and no-JS | Browser or site preference | Static | Fully visible samples with ordinary links |

Source timing and easing were not measured. No frame-by-frame pass is claimed. Final local build captures live under the Phase 3 evidence directory.

## Individual-object revision

The previous implementation moved framed photos. This revision places four separate transparent jewellery cutouts directly on the folio. On view entry or explicit replay, ring, earrings, chain and bangle each tip forward, lift, turn slightly and settle. The folio and product labels do not move with an individual object. The sequence staggers starts by 430 ms, with a 620 ms lift and 720 ms settle. Desktop lift is 37 px and mobile lift is 24 px, with a maximum scale of 1.12. Decode completes before playback, and the site and OS reduce-motion preferences keep the objects static. A labelled Replay jewellery motion control is available when motion is enabled.

The hero uses original generated jewellery cutouts based on the existing sample descriptions. The change adapts the reel's object lift with layered transforms. The reference timing remains visually interpreted, with no measured frame-accurate comparison.

## Continuous turn after the entrance

After the four lifts finish, a separate layer turns each jewellery image about its vertical axis once every nine seconds. ScrollTrigger pauses rotation when the next section reaches its sticky-header scroll offset, and resumes rotation on returning to the hero. The pause button and reduced-motion setting provide a static presentation. Replay resets the rotation and runs the entrance again. The turn uses flat transparent images, so it cannot reveal new angles of a physical piece.
