---
version: 3.0
name: ChainVote Design System
description: Design language for ChainVote, a blockchain-backed student e-voting system, in an all-blue palette built from files in VoltAgent/awesome-design-md. Structure, type and components come from the Coinbase analysis, and Coinbase blue (#0052ff) is the single action color. The gradient mesh technique comes from Stripe, painted with blues from the Meta analysis (#0091ff, #1876f2). Dark "ledger" surfaces use IBM Carbon deep blues. Section cards and stat tiles follow Figma's color-block layout in blue tints. Display type stays at weight 400. Every hash, receipt, block number and vote count is set in a monospace face. Candidate cards are always identical and uncolored.
basedOn:
  - awesome-design-md/design-md/coinbase/DESIGN.md (structure, type, components, action blue)
  - awesome-design-md/design-md/meta/DESIGN.md (mesh blues)
  - awesome-design-md/design-md/ibm/DESIGN.md (deep blue ledger surfaces)
  - awesome-design-md/design-md/stripe/DESIGN.md (navy/slate text, mesh technique, shadow tiers)
  - awesome-design-md/design-md/figma/DESIGN.md (color-block layout)

colors:
  primary: "#0052ff"            # Coinbase blue
  primary-active: "#003ecc"
  primary-disabled: "#a8c0f7"
  primary-tint: "#eaf0ff"
  ink: "#0d253d"                # Stripe navy (blue-tinted, never black)
  ink-secondary: "#273951"
  body: "#425466"
  muted: "#5a6b82"
  muted-soft: "#a8b4c4"
  hairline: "#dde5ef"
  hairline-soft: "#ebf0f6"
  canvas: "#ffffff"
  surface-soft: "#f5f8fc"
  surface-strong: "#eaf0f7"
  surface-dark: "#001d6c"       # IBM Carbon blue-90
  surface-dark-elevated: "#002d9c"  # IBM Carbon blue-80
  on-dark-soft: "#a6c8ff"
  mesh-ice: "#eaf0ff"           # gradient stops (decorative only)
  mesh-sky: "#9cc9ff"
  mesh-azure: "#0091ff"         # Meta primary-soft
  mesh-facebook: "#1876f2"      # Meta fb-blue
  mesh-cobalt: "#0052ff"
  block-sky: "#deeafd"          # color blocks (blue tints)
  block-ice: "#eaf0ff"
  block-aqua: "#d4f1fb"
  block-periwinkle: "#dbe1ff"
  block-mist: "#e6edf5"
  block-frost: "#cfe0ff"
  valid: "#037a48"
  valid-on-dark: "#6fdc8c"
  tampered: "#da1e28"           # IBM semantic-error
  tampered-on-dark: "#ff8389"
  pending: "#8a6300"
  pending-on-dark: "#f1c21b"    # IBM semantic-warning

typography:
  display-xl:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 56px
    fontWeight: 400
    lineHeight: 1.0
    letterSpacing: -1.4px
  display-lg:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 44px
    fontWeight: 400
    lineHeight: 1.09
    letterSpacing: -1px
  display-sm:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 1.13
    letterSpacing: -0.4px
  title-md:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 1.33
  title-sm:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 1.25
  body-md:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 1.5
  body-sm:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.5
  caption-strong:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 1.5
    letterSpacing: 0.4px
    textTransform: uppercase
  mono-md:
    fontFamily: "'JetBrains Mono', ui-monospace, monospace"
    fontSize: 16px
    fontWeight: 500
    lineHeight: 1.4
  mono-sm:
    fontFamily: "'JetBrains Mono', ui-monospace, monospace"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 1.5
  button:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 1.15

rounded:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 24px
  pill: 9999px
  full: 9999px

spacing:
  xxs: 4px
  xs: 8px
  sm: 12px
  base: 16px
  md: 20px
  lg: 24px
  xl: 32px
  xxl: 48px
  section: 96px

shadow:
  soft: "0 1px 3px rgba(0,45,156,0.08)"
  float: "0 8px 24px rgba(0,45,156,0.10), 0 2px 6px rgba(0,45,156,0.05)"
  modal: "0 24px 48px rgba(0,29,108,0.24)"

components:
  top-nav:
    backgroundColor: "{colors.canvas}"
    textColor: "{colors.ink}"
    height: 64px
    border: "1px solid {colors.hairline}"
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    typography: "{typography.button}"
    rounded: "{rounded.pill}"
    padding: 12px 20px
    height: 44px
  button-secondary:
    backgroundColor: "{colors.surface-strong}"
    textColor: "{colors.ink}"
    typography: "{typography.button}"
    rounded: "{rounded.pill}"
    padding: 12px 20px
    height: 44px
  button-danger-outline:
    backgroundColor: transparent
    textColor: "{colors.tampered}"
    border: "1px solid {colors.tampered}"
    rounded: "{rounded.pill}"
    height: 44px
  button-cast-vote:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    rounded: "{rounded.pill}"
    padding: 16px 32px
    height: 56px
  card:
    backgroundColor: "{colors.canvas}"
    border: "1px solid {colors.hairline}"
    rounded: "{rounded.xl}"
    padding: 32px
  candidate-card:
    backgroundColor: "{colors.canvas}"
    border: "1px solid {colors.hairline}"
    rounded: "{rounded.xl}"
    padding: 20px
  candidate-card-selected:
    backgroundColor: "{colors.primary-tint}"
    border: "2px solid {colors.primary}"
    rounded: "{rounded.xl}"
  abstain-option:
    backgroundColor: "{colors.surface-soft}"
    border: "1px dashed {colors.hairline}"
    rounded: "{rounded.xl}"
  receipt-card:
    backgroundColor: "{colors.surface-dark}"
    textColor: "{colors.on-dark}"
    rounded: "{rounded.xl}"
    padding: 32px
  hash-chip:
    backgroundColor: "{colors.surface-strong}"
    textColor: "{colors.ink}"
    typography: "{typography.mono-sm}"
    rounded: "{rounded.sm}"
    padding: 2px 8px
  block-card:
    backgroundColor: "{colors.surface-dark-elevated}"
    textColor: "{colors.on-dark}"
    typography: "{typography.mono-sm}"
    rounded: "{rounded.xl}"
    padding: 24px
  chain-status-badge:
    backgroundColor: "{colors.surface-strong}"
    typography: "{typography.caption-strong}"
    rounded: "{rounded.pill}"
    padding: 4px 12px
  text-input:
    backgroundColor: "{colors.canvas}"
    textColor: "{colors.ink}"
    border: "1px solid {colors.hairline}"
    rounded: "{rounded.md}"
    height: 48px
    padding: 14px 16px
  modal-panel:
    backgroundColor: "{colors.canvas}"
    rounded: "{rounded.xl}"
    shadow: "{shadow.modal}"
  chat-launcher:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    rounded: "{rounded.full}"
    size: 56px
  chat-window:
    backgroundColor: "{colors.canvas}"
    border: "1px solid {colors.hairline}"
    rounded: "{rounded.xl}"
    width: 380px
  chat-bubble-user:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    rounded: "{rounded.lg}"
  chat-bubble-bot:
    backgroundColor: "{colors.primary-tint}"
    textColor: "{colors.ink}"
    rounded: "{rounded.lg}"
---

## Overview

ChainVote must feel trustworthy and neutral, and it uses one hue family: blue. Version 3 keeps the Coinbase structure (white canvas, weight-400 display type, pill controls, 24px cards, product-UI block mockups) and builds every color from blues documented in awesome-design-md:

1. **Coinbase blue `#0052ff`** is the only action color: buttons, links, selection, active navigation, eyebrow labels.
2. **A blue gradient mesh** (Stripe's technique, Meta's and Coinbase's blues) gives hero areas atmosphere.
3. **IBM Carbon deep blues** (`#001d6c`, `#002d9c`) are the "ledger" surfaces: receipts, verification results, integrity panels and block cards.
4. **Blue color blocks** (Figma's layout, in sky, aqua, periwinkle, ice, frost and mist tints) fill stat tiles, step cards and help panels.

Two rules hold across versions:
- **Monospace means "verifiable."** Every receipt hash, block hash, block index, nonce and vote count is set in JetBrains Mono.
- **Deep blue means "the ledger."** Anything describing the chain sits on the deep blue surfaces.

## Colors

### Action and text
- **Coinbase blue** `#0052ff`: primary buttons, links, the selected-candidate border and tint (`#eaf0ff`), active sidebar item, eyebrow labels, chart bars. White on blue is 5.8:1; blue on its tint is 5.0:1.
- **Navy ink** `#0d253d` for headings (15.6:1), **slate** `#425466` for body (7.8:1), **muted** `#5a6b82` for helper text (5.4:1). All three are blue-tinted, from Stripe.
- **Deep blue** `#001d6c` and **elevated deep blue** `#002d9c` (IBM Carbon blue-90 and blue-80) for dark surfaces. White is 15.1:1 and 11.3:1 on them; soft text `#a6c8ff` is 6.6:1 or better.

### Gradient mesh
- Stops: ice `#eaf0ff`, sky `#9cc9ff`, azure `#0091ff` (Meta), Facebook blue `#1876f2` (Meta), cobalt `#0052ff` (Coinbase), layered as soft radial washes in Stripe's style.
- `.mesh`: the full hero (home page, sign-in panel). Saturated stops sit on the right; the left stays light so navy headlines keep strong contrast.
- `.mesh-soft`: quiet page header bands (ballot, verify, results list, voter dashboard, chat header).
- `.mesh-dark`: deep-blue night version (results header, chain integrity panels, homepage call-to-action band).
- `.mesh-rule`: a thin sky-to-cobalt line on top of receipts, verification results, open-election cards, the panel header and the footer.
- Mesh colors are decorative only: never text, never buttons. Meta's azure `#0091ff` is only 3.2:1 on white, which is why it stays in the mesh.

### Color blocks (blue tints)
- Sky `#deeafd` (DJI store tint), ice `#eaf0ff` (Coinbase tint), aqua `#d4f1fb`, periwinkle `#dbe1ff`, frost `#cfe0ff`, mist `#e6edf5`.
- Used for `.block-tile` cards, `<x-stat tone="...">` tiles, how-to-vote steps and the numbered position chips on the ballot. Navy text on every block is 11.6:1 or higher.

### Semantic
- **Valid** `#037a48` on light (5.4:1), `#6fdc8c` on deep blue.
- **Tampered** `#da1e28` (IBM error) on light (5.0:1), `#ff8389` on deep blue.
- **Pending** `#8a6300` on light (5.4:1), `#f1c21b` (IBM warning) on deep blue.
- Semantic colors are text and dots only, never button fills. They are the only non-blue hues, kept because "valid / tampered / pending" must read instantly.

### Neutrality rules
- Candidate cards are identical and uncolored; only selection adds the blue tint.
- Color blocks attach to positions, sections and stats, never to a candidate.
- Result charts use one blue for every candidate and gray for abstentions.

## Typography

| Token | Font | Size / Weight | Use |
|---|---|---|---|
| display-xl | Inter | 56 / 400, -1.4px | Landing hero only |
| display-lg | Inter | 44 / 400, -1px | Page titles (Results, Explorer) |
| display-sm | Inter | 32 / 400 | Section heads, modal candidate name |
| title-md | Inter | 18 / 600 | Card titles, position names on ballot |
| body-md | Inter | 16 / 400 | Default text |
| body-sm | Inter | 14 / 400 | Table cells, helper text |
| caption-strong | Inter | 12 / 600, uppercase | Badges ("ACTIVE", "VALID", "PENDING") |
| mono-md | JetBrains Mono | 16 / 500 | Vote counts, receipt on receipt page |
| mono-sm | JetBrains Mono | 13 / 500 | Hash chips, explorer fields |

Inter and JetBrains Mono replace the licensed Coinbase fonts (the substitutes recommended in the source analysis). Load both from Google Fonts or bundle them with Vite. Display headings are never bolded.

## Layout

- Base unit 4px. Content max width 1200px (`max-w-6xl`), 16px side gutters on mobile.
- Section rhythm 96px on public pages; 32px between cards in admin panels (dense data lives behind login, as in the source system).
- Ballot: one position per section, candidate cards in a 1 / 2 / 3 column grid (mobile / tablet / desktop).
- Admin and COMELEC panels: left sidebar (240px) plus content; sidebar collapses to a top sheet below 1024px.

## Elevation

Mostly flat. Three navy-tinted tiers from Stripe: `soft` (card lift), `float` (receipts, verification results, the verify form on its mesh band) and `modal`. The gradient mesh is the main depth medium on hero areas. On dark areas, depth comes from `surface-dark-elevated` cards on `surface-dark`.

## Shapes

Pills for every button, badge and the chat launcher. 24px radius for cards and modals. 12px for inputs. 8px for hash chips. No sharp corners.

## Components (election-specific)

**Candidate card.** Photo (1:1, `rounded-full`, 64px) left, name in title-md, course/year in body-sm muted. Footer row of two secondary pills: "View Platform" and "In Favor / Against". The whole card is a radio label; keyboard focus shows a 2px blue ring.

**Multi-winner positions (e.g. Senator).** Same card, but the indicator is a square checkbox instead of a circle, the position header shows a "4 winners" badge and a live "3/4 chosen" counter in mono, and once the limit is reached the remaining cards dim to 50% and lock until one is unticked. Abstain clears all picks; picking a candidate clears abstain.

**Abstain option.** Last item in each position, dashed border, label "Abstain from this position". Same selection behavior.

**Review page.** One card per position listing the chosen candidate or "Abstained", an "Edit" text link, then the 56px Cast Vote pill with a confirmation modal.

**Receipt card.** Deep-blue surface with a `.mesh-rule` along the top. Label "Your vote receipt" in caption-strong, the full 64-character hash in mono-md broken into groups of 8, a copy button, a status badge (PENDING or SEALED IN BLOCK #n), and the sentence "This receipt proves your ballot was recorded. It does not reveal your choices."

**Hash chip.** Truncated hash (`a3f9c1d2…7be0`) in mono-sm; full value in a tooltip and on click-to-copy.

**Block card (explorer).** Dark elevated card: index, timestamp, nonce, previous hash, hash, Merkle root, ballot count, and a chain-status badge. Blocks are connected by a vertical line; a tampered block and every block after it show a red left border and the TAMPERED badge.

**Chain status badge.** Dot plus label: green "VALID", red "TAMPERED AT BLOCK #n", amber "PENDING".

**Platform modal.** Full-screen slide-over on mobile, centered 960px modal on desktop. Two columns: left text (experiences, platforms) on a scrim panel; right framed photo (24px radius, 8px white frame, soft shadow). Background comes from the selected theme.

**In Favor / Against modal.** Uploaded image with zoom (click to open full screen, pinch on mobile). Fallback template: two equal columns, "In Favor" header in valid green text and "Against" in tampered red text, both on white cards of identical size so neither side is visually favored. Footer note: "For information only. This does not affect your ballot."

**Chat widget.** 56px blue launcher bottom-right. Window 380 x 560px (full screen on mobile), header "Election Help", quick-question pills (secondary style), user bubbles blue, bot bubbles blue tint, mesh-soft header, three-dot typing indicator, error bubble with a retry link.

## Background themes (platform modal)

Text always sits on a scrim panel (`scrim-light` or `scrim-dark`), so contrast holds on any background, including custom uploads.

| Class | Look | Scrim |
|---|---|---|
| `theme-minimal-light` | Canvas white with a hairline grid | light |
| `theme-ink-dark` ("Deep blue") | IBM blue-90 with an azure glow | dark |
| `theme-blue-gradient` ("Blue gradient") | Coinbase blue to deep blue with an azure glow | dark |
| `theme-mesh` ("Gradient mesh") | The blue mesh | light |
| `theme-geometric` | Sky-blue triangle pattern on `surface-soft` | light |
| `theme-school-colors` | Two-tone diagonal split from `config/voting.php` school colors | auto (luminance check) |
| `theme-custom` | Uploaded image, `object-cover`, plus dark scrim | dark |

## Tailwind mapping

The project uses Tailwind CSS 4, so tokens live in CSS, not in a `tailwind.config.js`. They are defined once in the `@theme` block of `resources/css/app.css` and become utilities automatically:

| Token | CSS variable | Example utilities |
|---|---|---|
| primary / primary-active / primary-tint | `--color-primary`, `--color-primary-active`, `--color-primary-tint` | `bg-primary`, `bg-primary-tint`, `text-primary` |
| ink / body / muted | `--color-ink`, `--color-body`, `--color-muted` | `text-ink`, `text-body`, `text-muted` |
| surfaces | `--color-surface-soft`, `--color-surface-strong`, `--color-surface-dark`, `--color-surface-dark-elevated` | `bg-surface-dark-elevated` |
| hairlines | `--color-hairline`, `--color-hairline-soft` | `border-hairline` |
| mesh stops | `--color-mesh-ice`, `--color-mesh-sky`, `--color-mesh-azure`, `--color-mesh-facebook`, `--color-mesh-cobalt` | used inside `.mesh*` classes |
| color blocks | `--color-block-sky`, `-ice`, `-aqua`, `-periwinkle`, `-frost`, `-mist` | `bg-block-sky`, `.block-tile.block-aqua` |
| semantic | `--color-valid`, `--color-tampered`, `--color-pending` and their `-dark` variants | `bg-valid`, `text-tampered`, `bg-pending-dark` |
| radii | `--radius-sm` 8, `--radius-md` 12, `--radius-lg` 16, `--radius-xl` 24 | `rounded-xl`, `rounded-full` |
| shadows | `--shadow-soft`, `--shadow-float`, `--shadow-modal` (blue-tinted, Stripe tiers) | `shadow-float` |
| display type | `--text-display-xl`, `--text-display-lg`, `--text-display-sm`, `--text-title-md`, `--text-caption` | `text-display-sm font-normal` |
| fonts | `--font-sans` (Inter), `--font-mono` (JetBrains Mono) | `font-sans`, `font-mono` |

Component classes built from these tokens (same file, `@layer components`): `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-white`, `.btn-dark`, `.btn-outline-dark`, `.btn-danger`, `.card`, `.card-dark`, `.card-flat`, `.eyebrow`, `.mono`, `.input`, `.label`, `.badge`, `.dot`, `.table`, `.hash`, `.hash-dark`, `.choice`, `.block-tile` with `.block-sky` and the other block colors, the `.mesh`, `.mesh-soft`, `.mesh-dark` and `.mesh-rule` backgrounds, the seven `.theme-*` backgrounds and the `.scrim-light` / `.scrim-dark` panels.

Fonts are self-hosted through `@fontsource` packages, so the system works on a campus network without internet access.

## Do

- Keep Coinbase blue for actions: one filled blue pill per screen region.
- Put the gradient mesh only on hero and header bands, and color blocks only on sections, stats and position chips.
- Put every hash, nonce and count in mono.
- Pair every color signal with text or an icon (VALID, TAMPERED, Selected).
- Give every candidate identical card styling, order candidates alphabetically or by ballot number, never by any metric.

## Don't

- Don't use green or red as button backgrounds, or to style any specific candidate.
- Don't bold display headings.
- Don't add shadow tiers beyond `soft`, `float` and `modal`.
- Don't use mesh colors for text, buttons or anything tied to a candidate.
- Don't show vote counts, bars or percentages anywhere before results are released.

## Accessibility

- All text meets WCAG AA (4.5:1) on its surface: body `#425466` on white is 7.8:1, white on blue is 5.8:1, navy on every color block is 11.6:1 or higher, and the semantic colors use the light/dark pairs listed under Colors. On dark surfaces always use the `-on-dark` variants.
- Buttons and candidate cards are at least 44px tall.
- Modals trap focus, close on Escape, and return focus to the trigger.
- Ballot works with keyboard only (radio groups per position).
