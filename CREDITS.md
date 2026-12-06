# Credits

## Photography and textures

Every photograph and texture is from [Unsplash](https://unsplash.com) and used under the [Unsplash License](https://unsplash.com/license): free for commercial and non-commercial use, no permission needed. Files were resized and recompressed for the web, and `surface-concrete.jpg` was cropped to 3:2. These are stock images for a fictional company. None of the people shown is, or is presented as, a member of the Sheerline team, and none of the homes is presented as a real customer's home.

The "before" side of every before/after slider is **simulated**: the same photo, desaturated, with a grime texture blended over it in CSS. The page says so.

| File | Source |
|---|---|
| `hero-villa.jpg` | https://images.unsplash.com/photo-1613977257363-707ba9348227 |
| `surface-deck.jpg` | https://images.unsplash.com/photo-1632359552106-2599db65f51c |
| `surface-concrete.jpg` | https://images.unsplash.com/photo-1536566482680-fca31930a0bd |
| `surface-stone.jpg` | https://images.unsplash.com/photo-1777370504608-812d79861b20 |
| `wash-driveway.jpg` | https://images.unsplash.com/photo-1707897283710-4beef9a1b066 |
| `wash-street.jpg` | https://images.unsplash.com/photo-1677956787377-a0f32c0974af |
| `window-squeegee.jpg` | https://images.unsplash.com/photo-1763026227930-ec2c91d4e7f2 |
| `window-lift.jpg` | https://images.unsplash.com/photo-1482449609509-eae2a7ea42b7 |
| `window-rope.jpg` | https://images.unsplash.com/photo-1761689502577-0013be84f1bf |
| `window-building.jpg` | https://images.unsplash.com/photo-1786550765700-0e901866b135 |
| `gutter-dirty.jpg` | https://images.unsplash.com/photo-1744044155829-610dded4cead |
| `gutter-grey.jpg` | https://images.unsplash.com/photo-1779755376652-22ca6eba86b8 |
| `roof-moss.jpg` | https://images.unsplash.com/photo-1759141180333-3389f0bb5eb5 |
| `wheel-wash.jpg` | https://images.unsplash.com/photo-1782235869575-cd4800ab4bd7 |
| `squeegee-floor.jpg` | https://images.unsplash.com/photo-1759547021596-006943692ebe |
| `home-craftsman.jpg` | https://images.unsplash.com/photo-1598654797939-407635ee99b1 |
| `home-porch.jpg` | https://images.unsplash.com/photo-1631458325834-8f678e48912c |
| `home-modern-white.jpg` | https://images.unsplash.com/photo-1771366260867-7e07094579d7 |
| `home-pool.jpg` | https://images.unsplash.com/photo-1786051385612-5fac26efaf88 |
| `home-lake-deck.jpg` | https://images.unsplash.com/photo-1787491581076-c40f9fcb39c2 |
| `home-porch-wood.jpg` | https://images.unsplash.com/photo-1787491581029-e712d8e8caa4 |
| `home-courtyard.jpg` | https://images.unsplash.com/photo-1783125127199-860da9744dcc |
| `home-blue-deck.jpg` | https://images.unsplash.com/photo-1781087837466-95ee7fa5e0c8 |
| `home-cottage-teal.jpg` | https://images.unsplash.com/photo-1691039923170-c275e01cce89 |
| `home-stone-dusk.jpg` | https://images.unsplash.com/photo-1757524492552-d47a66a2b63e |
| `home-stone-drive.jpg` | https://images.unsplash.com/photo-1756435292384-1bf32eff7baf |
| `deck-forest.jpg` | https://images.unsplash.com/photo-1574120583586-de8847ae992c |
| `home-garage-drive.jpg` | https://images.unsplash.com/photo-1628744448839-a475cc0e90c3 |
| `view-lake.jpg` | https://images.unsplash.com/photo-1707395918117-2d40872c52af |
| `view-dark-room.jpg` | https://images.unsplash.com/photo-1782837025790-353006cc1de7 |
| `rain-glass.jpg` | https://images.unsplash.com/photo-1494714198743-ba35ce177d03 |
| `home-night-modern.jpg` | https://images.unsplash.com/photo-1748063578185-3d68121b11ff |
| `tex-grime.jpg` | https://images.unsplash.com/photo-1766305045904-58a011979d7a |
| `tex-dust.jpg` | https://images.unsplash.com/photo-1768956463493-a8118a41b629 |
| `tex-lichen.jpg` | https://images.unsplash.com/photo-1748966258373-259e207c6708 |
| `tex-stains.jpg` | https://images.unsplash.com/photo-1617967398617-a08eea39aa48 |

## Simulations (original work)

No video is used. These are all written for this project in GLSL, JavaScript and Three.js:

- the dirty glass, the rain-on-glass drops and their refraction
- the squeegee model and its wipe
- the pressure-washer lance, the fan jet, splash and mist particles
- the wet sheen, and the scroll-driven wash mask

`tex-grime`, `tex-dust`, `tex-lichen` and `tex-stains` are the photographs listed above, used as texture inputs.

## Libraries (loaded from jsDelivr)

- [GSAP 3.12](https://gsap.com) + ScrollTrigger: standard GSAP license (free)
- [Lenis 1.1](https://github.com/darkroomengineering/lenis): MIT
- [Three.js r169](https://threejs.org) + RoomEnvironment: MIT
- [Leaflet 1.9](https://leafletjs.com): BSD-2-Clause, bundled in `plugin/sheerline-core/assets/vendor/leaflet`. Map data © OpenStreetMap contributors (ODbL)

## Fonts

[Inter Tight](https://fonts.google.com/specimen/Inter+Tight) and [Instrument Serif](https://fonts.google.com/specimen/Instrument+Serif). Both are under the SIL Open Font License. They are self-hosted in `theme/sheerline/assets/fonts` (Latin and Latin Extended subsets).
