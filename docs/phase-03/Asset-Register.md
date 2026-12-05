# Phase 3 asset register

The workspace assets are original generated development imagery. They illustrate the proposed art direction and sample gallery. Retailer-verified photographs are required for merchandising, product data and publication. No third-party jewellery imagery or logos are included. Cartier's editorial collection presentation was a quality reference for pacing and visual hierarchy. [Cartier En Équilibre](https://365ayearof.cartier.com/en/article/en-equilibre/)

## Image generation prompts

- Built-in ImageGen produced the wide hero. Photorealistic luxury macro photograph of a sculptural yellow-gold signet ring and pale oval gemstone on dark stone and black velvet. Position the ring at right and leave dark negative space at left. Warm oblique studio lighting, charcoal and olive tones, no brand marks or text.
- Built-in ImageGen produced a 3-by-2 independent tile sheet. The samples are a gold ring on ivory stone, sculptural earrings on champagne velvet, a pendant on alabaster, a bangle on olive fabric, a workbench detail and bridal rings on linen. Realistic luxury macro photography, soft directional lighting and no brand marks.
- Sharp in a disposable Node Docker container exported the local WebP files. The chosen mobile crop emphasizes the ring. Smaller card renditions use the same underlying image. The PHP GD image lacked a WebP encoder on this machine.

## Saved files

| Relative file | Bytes | Intended placement |
|---|---:|---|
| public/media/phase-03/bracelet-sm.webp | 15226 | Collection cards and sample galleries |
| public/media/phase-03/bracelet.webp | 39832 | Collection cards and sample galleries |
| public/media/phase-03/bridal-sm.webp | 19148 | Occasion feature |
| public/media/phase-03/bridal.webp | 48718 | Occasion feature |
| public/media/phase-03/craft-sm.webp | 13886 | Craft editorial |
| public/media/phase-03/craft.webp | 32714 | Craft editorial |
| public/media/phase-03/earrings-sm.webp | 19988 | Collection cards and sample galleries |
| public/media/phase-03/earrings.webp | 53092 | Collection cards and sample galleries |
| public/media/phase-03/hero-mobile.webp | 42018 | Homepage priority image |
| public/media/phase-03/hero.webp | 76168 | Homepage priority image |
| public/media/phase-03/necklace-sm.webp | 8504 | Collection cards and sample galleries |
| public/media/phase-03/necklace.webp | 28884 | Collection cards and sample galleries |
| public/media/phase-03/ring-sm.webp | 12750 | Collection cards and sample galleries |
| public/media/phase-03/ring.webp | 31776 | Collection cards and sample galleries |

## Fonts and icons

The storefront uses Latin variable Manrope and Cormorant Garamond with local WOFF2 delivery where supported by the Fontsource packages. Both font packages carry the SIL Open Font License 1.1. Dependency distributions retain their notices. Lucide is distributed under the ISC license. See package-lock.json for exact versions.

## Individual hero objects

Built-in ImageGen generated one transparent quadrant sheet of an oval-stone gold ring, folded gold earrings, a pearl pendant chain and a sculptural gold bangle in three-quarter studio view, with no page, text or shadow. Sharp divided it into four 384×384 WebP layers in public/media/phase-03/hero-objects. Each layer preserves transparency and is used only in the animated hero.
