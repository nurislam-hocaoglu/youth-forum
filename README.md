# KAİHL Youth Forum '27 — V25 Forum Ledger

## Design direction
A custom editorial identity for a student-led forum, inspired by the printed agenda, proceedings sheet and marginal notes of a debate programme. It is not a generic MUN template and does not use a card dashboard pattern.

### Visual rules
- One type family: IBM Plex Sans. Hierarchy comes from scale, weight, spacing and alignment rather than font mixing.
- Twelve-column editorial logic with an asymmetric reading rhythm.
- Warm paper, night plum, violet and muted gold are taken from the supplied identity palette.
- Thin rules and folio-style section numbers organise content; cards, rounded panels, ornamental glows and generic gradient blocks are deliberately avoided.
- The countdown remains the hero's primary focus.
- The opening screen assembles curved feather and laurel pieces from the original emblem in violet, with a lightweight loading indicator.
- The original footer logo SVG is preserved without edits.
- Responsive layouts, keyboard focus, native FAQ disclosure and reduced-motion support remain in place.

## Design language v1 (2026-12-15)
The palette is unchanged. The last block of `styles.css` ("DESIGN LANGUAGE v1") names it as tokens and applies one system to every page:
- **Tokens:** type scale (11 / 13 / 15 / 17 / 20 px, display 46 to 84 px), 8 px spacing scale, two radii (16 px surfaces, pill/circle controls), shared motion timings.
- **Semantic colours:** `--c-text`, `--c-muted`, `--c-label`, `--c-accent`, `--c-line`, `--c-surface` switch with the theme, so dark and light use the same rules.
- **One section header:** every page opens with `0N / LABEL ——— TAG` (`.section-topline`), then one display heading size, then a lead paragraph.
- **One row pattern:** agenda, programme and FAQ rows share number, title, meta and a round 36 px control.
- **One panel:** the countdown and the case overview use the same hairline border, tint and 16 px corners.
- **Legibility:** no label is smaller than 11 px on desktop (10 px on phones). Sections clear the fixed header the same way on every page.
- DM Sans was removed; Inter is the single text family (Copperplate stays for the wordmark only).

## Content note
Current programme topics and agenda entries are examples, not confirmed official committee details. Contact email remains a placeholder and must be updated before launch.

## Run
Open `index.html` or serve this folder with `python3 -m http.server 8000`.

## Design research applied
- Nielsen Norman Group: visual hierarchy, alignment to grids, consistent typography and intentional color use.
- Montreal United Nations Conference identity case study: clear, professional, legible typography that works across website and conference materials.
- GOV.UK layout guidance: responsive-first layout and controlled reading measure.
- MDN / web.dev animation guidance: restrained motion and preference-aware animation.
