# Restyle notes: futuristic visual layer (pilot)

**Pilot page:** Home (`resources/js/pages/HomePage.vue`), plus the shared nav, footer and loader *while the home page is shown*.
**Not restyled yet:** Impressum, Datenschutz, AGB and 404 (verified unchanged).

## Colors from the logo

Source: `public/media/Logo.png`. There is no `logo.svg`. Only fully opaque pixels were counted; the background is transparent.

| Color | Hex | Share | Where in the logo |
|---|---|---|---|
| Gold | `#BE9D62` | 37% | Shield rim, "K", "KHALED" (mean of 36.5k pixels; legacy CSS used `#c09e61`, which looks the same) |
| Ink | `#050504` | 63% | Shield, "KFZ-MEISTERBETRIEB" |

The logo yields **2 usable colors**, so the rest of the palette is derived:

| Addition | Values | Justification |
|---|---|---|
| Gold tints and shades | `--gold-300 #E2CB9B`, `--gold-400 #D0B47F`, `--gold-600 #A3834A`, `--gold-700 #7E653A` | Hover and highlight states and gradient ends, all the same hue as the logo gold, so gold stays the single bright accent |
| Neutral scale (11 steps) | `--neutral-950 #0A0B0D` … `--neutral-100 #ECEEF1` | The logo ink, cooled slightly (hue about 215°, about 10% saturation). Cool, desaturated darks leave the warm gold as the only color on the page. Steps were chosen to meet the contrast targets below. |
| Complementary accent | `--steel-400 #7FA3D1` | The opposite of gold's hue. Used **only for the keyboard-focus ring**, so focus never looks like gold hover. |

## Tokens (`resources/css/tokens.css`)

- **Roles:** `--color-primary` (gold), `--color-secondary` (ink), `--color-accent`, `--color-accent-hover`, `--color-accent-strong`, `--color-accent-complement`
- **Surface:** `--color-bg`, `--color-surface`, `--color-surface-raised`, `--surface-gradient`, `--card-gradient`
- **Text:** `--color-text`, `--color-text-muted`, `--color-text-subtle`, `--color-text-on-accent`
- **Border:** `--color-border` (decorative hairlines only), `--color-border-ui` (UI components), `--color-border-accent`
- **Focus:** `--color-focus`
- **Logo:** `--color-logo-plate` (see the deviations section)
- **Effects:** `--glow-accent`, `--glow-accent-soft`, `--accent-tint-*`, `--texture-grid-line` (3% opacity), `--scrim-bg`
- **Type:** `--fs-0`…`--fs-6` (ratio 1.2), `--tracking-tight`, `--tracking-wide`, `--leading-tight`
- **Motion:** `--duration-fast` (150 ms), `--duration-base` (200 ms), `--duration-slow` (250 ms), `--ease-out`

### Contrast (WCAG AA), worst case on `--color-surface-raised`

| Pair | Ratio | Requirement |
|---|---|---|
| `--color-text` | 15.0:1 | ≥4.5 ✓ |
| `--color-text-muted` (body copy) | 7.97:1 | ≥4.5 ✓ |
| `--color-text-subtle` | 5.14:1 | ≥4.5 ✓ |
| `--color-accent` (headings, labels) | 6.80:1 | ≥4.5 ✓ |
| `--color-text-on-accent` on gold buttons | 7.68:1 | ≥4.5 ✓ |
| `--color-border-ui` (social buttons) | 3.24:1 | ≥3 ✓ |
| `--color-focus` ring | 6.70:1 | ≥3 ✓ |

The restyle also fixes contrast failures in the previous home page:
- gold on gray cards and nav: 2.64:1
- gray text on cards: 4.47:1
- white label on hovered gold button: 3.63:1

## Techniques applied

- **Deep, desaturated background** (`--color-bg`) with gold as the single bright accent
- **Subtle gradients:**
  - a faint gold radial glow at the top of the services, CTA, contact and footer surfaces
  - a vertical gradient on the service cards and the primary button
  - the hero photo fades into the background through an overlay (the photo itself is unchanged)
- **1px borders and soft glows:**
  - hairline section separators, card borders and a hairline under the nav
  - a gold glow on hover replaces the legacy heavy `--shadow-lg` and the lift on hover
  - a thin luminous rule above each section title (a `::before` pseudo-element, no markup)
- **Tighter type scale:** Inter (already loaded) on a ratio-1.2 scale, tighter heading letter-spacing, and small uppercase labels for nav, buttons, contact and footer headings
- **Micro-interactions:** 200 ms ease-out on color, background, border and shadow only, triggered by hover and focus
- **Texture:** a 48 px grid at 3% opacity on the page background
- **Parallax neutralised in CSS:** `.hero-bg { transform: none !important; background-attachment: scroll }`
- **`prefers-reduced-motion`:** all transitions and animations off (including the loader car and the fade-ins), and no CSS smooth scrolling

None of these are used: glassmorphism blur, neon effects, particles, 3D transforms.

## Scoping

Every rule in `restyle/home.css` starts with `:root:has(#home.hero)`. `#home.hero` exists only on the home page, so:
- no markup or JavaScript change was needed
- the scope follows in-app navigation (verified: home → Impressum shows the unchanged style, back to home shows the restyle)

A "bridge" block re-points the legacy `style.css` variables (`--primary-color`, `--bg-*`, `--text-*`, `--font-size-*`, `--transition`, `--shadow-lg`) to tokens inside that scope. This also covers the nav's inline `style="background: var(--bg-tertiary)"` without changing markup.

## Files changed

| File | Change |
|---|---|
| `resources/css/tokens.css` | **new**: palette and semantic tokens |
| `resources/css/restyle/home.css` | **new**: pilot restyle; only `var()` tokens, no hex or rgb values |
| `resources/css/app.css` | imports the two new files |
| `docs/restyle/home-{before,after}-{1440,390}.png` | **new**: full-page screenshots |
| `RESTYLE_NOTES.md` | **new**: this file |

**Not changed:**
- `style.css` (still byte-identical to legacy), `loader.css`, `compat.css`
- all Vue components and JavaScript, routes, controllers, models
- copy, images, the logo file

**Class renames:** none.

## Deviations and known limitations (please review)

1. **Logo plate.** The logo's black wordmark is almost invisible on dark surfaces (the old nav was mid-gray `#5c5c5c`). In nav and footer the logo now sits on a light plate (`--color-logo-plate`) with a gold hairline. The rendered logo stays 200 px wide; the plate adds padding around it.
   - Alternative: keep a mid-gray nav and footer. That conflicts with "deep backgrounds" and gives nav text weaker contrast.
2. **Some transitions are now instant.** The mobile menu slide-in and the burger-to-X change no longer animate, because transitions are limited to hover and focus.
3. **Scroll fade-in animations kept.** The existing scroll-triggered `fade-in-up` (hero and service cards) is unchanged except under reduced motion. Say if you want these removed as well.
4. **Reduced motion does not stop every smooth scroll.** CSS can't override the router's and `useSamePageLink`'s JavaScript smooth scrolling (`behavior: 'smooth'`). That needs a JavaScript change, which is out of scope for this step.
5. **Parallax code still runs.** `useParallax` keeps writing an inline transform that CSS overrides. Remove the composable when JavaScript changes are allowed.
6. **Legacy colors remain where only markup or `style.css` could change them:**
   - the hero image overlay `rgba(0,0,0,.7)` in `style.css` (left alone; the new overlay sits on top)
   - the loader SVG's `stroke` and `fill` attributes, which are overridden by token-based CSS
7. **Page height:** −17 px at 1440 px (4932 → 4915) and −21 px at 390 px (8260 → 8239), because of the tighter type scale. Grid, order and hierarchy are unchanged.
8. **Screenshots** were rendered from the production build (`npm run build`). The Vite dev server running at the time served a stale `app.css` (file watching doesn't work on `/mnt/c` under WSL); restart `npm run dev` to see the restyle locally. The Google Maps iframe doesn't render in headless Chromium, so it appears empty in both before and after.
