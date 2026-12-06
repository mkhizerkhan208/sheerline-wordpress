# Sheerline: exterior-cleaning WordPress build

A website for a window, pressure-washing, gutter and roof-moss company. It is built as a **custom WordPress block theme and companion plugin**, written from scratch with no page builder and no premium plugins. It is a showcase by [Axelink Systems](https://axelinksystems.com). *Sheerline, its crews, Cedar Reach and the other towns are fictional.*

▶ **[Open the live site](https://sheerline.axelinksystems.com/)**. It opens instantly: a static snapshot of the WordPress front end served from Cloudflare's edge, with the instant quote, calendar and crew capacity answered by a small Worker (`static-demo/`).

▶ **[Try it with wp-admin](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/mkhizerkhan208/sheerline-wordpress/main/blueprint-live.json)**. The whole WordPress site runs in your browser through WordPress Playground, wp-admin included. The first load takes 1–2 minutes while WordPress boots and imports the demo content.

## What's inside

### Signature real-time effects (Three.js + GLSL, no video)
- **Squeegee hero.** A photo of a home is seen through dirty glass:
  - The dirt is a photographed grime film plus dust specks, dried mineral water spots and old rain streaks.
  - Live raindrops slide down the glass, merge and cut tracks through the dirt.
  - A small PBR squeegee (brushed-aluminium channel, rubber blade, handle) then sweeps the pane in the overlapping fan pattern real window cleaners use.
  - The blade leaves a crisp edge, a soft shadow and a bright glint where the glass turns clean, then one sweep of reflected light crosses the glass.
  - Visitors can drag across the glass to wipe it themselves, or press **Clean it again**.
- **Rain on glass.** Page heroes show drops that refract the photo behind them (inverted, magnified and softened like real lenses), run down the glass and leave a wet sheen.
- **Scroll-driven pressure washer.** A pinned section washes a surface as you scroll:
  - Choose a cedar deck, concrete drive or stone patio.
  - Each dirty version is built in the shader from the photo plus lichen, black stains and grime packed into the grain.
  - A stainless lance with a green 25° tip throws a translucent fan sheet with jet droplets, splash-back and mist.
  - The wash follows serpentine lanes with a ragged, water-cut edge and leaves the boards wet and glossy behind it.
  - A HUD shows PSI, tip, method and % clean. Scrolling back up makes it dirty again.
- **Fallbacks.** Without WebGL, or with `prefers-reduced-motion`, you get the clean photo poster and a before/after slider instead, and every page works at 360 px.

### Front end
- Before/after drag sliders (keyboard accessible). The "before" side is labelled as a simulation.
- Services grid and detailed service list, process timeline, plans, and testimonial marquees (labelled as samples).
- Service-area map (Leaflet + OpenStreetMap) with an inline ZIP check that highlights the town.
- **Motion system:**
  - Lenis smooth scroll with GSAP ScrollTrigger.
  - A preloader (a fogged wordmark wiped clear) shown once per session, and a blade page transition.
  - Line reveals, statement text that lights word by word, and animated counters.
  - A custom cursor and magnetic buttons.

### Instant quote and booking (Sheerline Core plugin)
- **Four steps:** services and sizes → home (ZIP, address, storeys) → day and arrival window → contact. A live estimate is shown the whole way.
- **Estimate engine** (the same rules in PHP and JS; the server recomputes on submit):
  - Each service is priced by its own unit: windows, sq ft or linear ft.
  - Storey multipliers apply.
  - 10% bundle discount for 3+ services.
  - An extended-area trip fee and a minimum visit.
  - The estimate is shown as a ±12% range rounded to $5.
- **Crew capacity:** each arrival window has a set number of crews.
  - The calendar marks days open, few left, fully booked or closed.
  - The engine handles lead time, the booking window, working days and closed dates.
  - An atomic per-date lock stops double-booking.
- Confirmation code, `.ics` download, emails to customer and office. Honeypot and rate limiting.
- **wp-admin**
  - **Jobs board:** 14-day strip, KPIs, and jobs grouped by arrival window with inline status changes.
  - **Requests inbox:** status views, unread badge, bulk actions, and a detail screen with status, date, window, final quote and an internal note.
  - **New phone request:** goes through the same engine.
  - **Settings:** windows, crews, working days, rules, business details, and a one-click demo import.
  - Dashboard widget.
- Custom post types for services (pricing fields drive the estimate), testimonials and service areas (ZIPs, extended flag, ETA).
- **REST API** (`sheerline/v1`): `services`, `areas`, `area`, `calendar`, `slots`, `estimate`, `requests`, plus a staff-only `admin/requests/{id}`.
- **12 dynamic blocks**, all editable in the Site Editor with live previews. `HomeAndConstructionBusiness` JSON-LD.

### Performance
- Fonts, Leaflet and all images are served from the site itself (no font or CSS requests to other servers before first paint). The two main fonts are preloaded.
- Images are WebP. WordPress builds responsive sizes for the media library.
- Three.js loads as a minified ES module. The pressure-wash scene and its textures only load when the section gets close.
- The first-visit preloader is short (about one second) and never holds the page longer than 2.2 s.

### Theme (Sheerline)
Full Site Editing block theme:
- `theme.json` tokens: an ink, glass, mist and aqua palette, with Inter Tight and Instrument Serif.
- Templates, parts and 11 patterns.
- Every page can be edited in **Appearance → Editor**.

## Run it locally

```bash
npm install
npx @wp-playground/cli server --port 9404 \
  --mount-dir plugin/sheerline-core /wordpress/wp-content/plugins/sheerline-core \
  --mount-dir theme/sheerline /wordpress/wp-content/themes/sheerline \
  --blueprint blueprint.json --login
```

Then open http://127.0.0.1:9404.

To rebuild the instant static preview (with the server above running): `cd static-demo`, `node export.mjs http://127.0.0.1:9404 public`, `npx wrangler deploy`.

To install on a normal WordPress site:

1. Upload `plugin/sheerline-core` and `theme/sheerline` (zips are in `dist/`).
2. Activate both.
3. Go to **Sheerline → Settings → Import demo content**.

## Honest notes
- The testimonials are **samples** and are labelled as such. There is no review markup.
- The "before" photos are simulated from the "after" photos, and the page says so.
- The map uses real West Sound geography as a stand-in. The towns and ZIP codes are fictional.
- Email delivery depends on the host's mail setup. WordPress Playground does not send mail.

## Credits
Photography and textures are from Unsplash (Unsplash License). All effects are original code. The full list is in [CREDITS.md](CREDITS.md).

---
Design and build: **Muhammad Khizr Khan · [Axelink Systems](https://axelinksystems.com)**
