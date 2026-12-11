# Shop reference: surfaces and colour

Part of the [Kobbi design guide](design.md). Reference reviewed: [shop.com](https://shop.com/), 11 December 2026.

## 3. Glass, depth, and surface language

### 3.1 Important distinction

The reference's core visual language is **not full-screen glassmorphism**. It is predominantly a clean, light marketplace canvas with restrained surfaces, rounded imagery, subtle separation, and editorial photography.

Do not make every card a frosted-glass panel. Doing so would make the interface heavier, reduce product-image clarity, and move it away from the reference.

Use glass selectively for controls that float above content.

### 3.2 Where glass is appropriate

Glass observed on shop.com: the round save buttons over product images, and the price pills (dark translucent) on store previews. The fixed header is **solid white with a bottom border**, not glass.

Recommended glass surfaces:

- Search suggestions floating over the page.
- A compact floating shopping-assistant control.
- Image-gallery controls placed over a product image.
- A floating mobile bottom navigation surface.
- A small filter or quick-view overlay.

Avoid glass on:

- Product information bodies.
- Long-form descriptions.
- Dense product grids.
- Store identity sections.
- Checkout forms and payment details.
- Large text-heavy panels.

### 3.3 Glass recipe

Use a light translucent surface with a restrained blur. The glass must remain almost white, not grey and muddy.

```css
.glass-surface {
  background: rgba(255, 255, 255, 0.78);
  -webkit-backdrop-filter: blur(18px) saturate(150%);
  backdrop-filter: blur(18px) saturate(150%);
  border: 1px solid rgba(20, 20, 20, 0.06);
  box-shadow:
    0 8px 28px rgba(20, 20, 20, 0.055),
    0 1px 2px rgba(20, 20, 20, 0.035);
}
```

For dark mode, use a deep translucent surface with a visible but restrained border:

```css
.dark .glass-surface {
  background: rgba(22, 22, 24, 0.78);
  border-color: rgba(255, 255, 255, 0.09);
  box-shadow: 0 10px 32px rgba(0, 0, 0, 0.28);
}
```

### 3.4 Glass quality rules

- Keep text contrast high. Blur is not a substitute for a contrast-safe background.
- Use `backdrop-filter` only on a small number of surfaces at once.
- Add an opaque fallback for browsers that do not support backdrop blur.
- Never put tiny grey text over a busy image and expect blur to fix it.
- Keep glass controls visually separate from content cards.
- Use a 1px border to define the edge. Avoid bright neon outlines.
- Use a small, soft shadow rather than a large floating shadow.

### 3.5 Surface hierarchy

| Surface | Treatment | Purpose |
|---|---|---|
| Page canvas | White or very light neutral | Main reading surface |
| Section surface | Usually transparent | Separates content through spacing, not boxes |
| Product media | Image on its native or neutral image background | Keeps products legible |
| Product metadata | Transparent, no heavy enclosing card | Lets items remain compact |
| Store cover | Full-bleed image or brand media | Gives each merchant personality |
| Fixed header | Solid white with a 1px bottom border | Persistent navigation without a heavy bar |
| Dropdown/popover | Solid near-white surface, fine border, soft shadow | Reliable readable overlay |
| Modal/dialog | Solid surface with backdrop dimming | Focused task completion |
| Selected chip | Light accent tint or filled neutral | Shows active filter/state |

---

## 4. Design tokens

The values below are **recommended starting tokens** for a new implementation inspired by the reference. They are not measurements extracted from Shopify's production CSS.

### 4.1 Color palette

```css
:root {
  /* Canvas and surfaces */
  --color-canvas: #ffffff;
  --color-canvas-subtle: #f8f8f8;
  --color-surface: #ffffff;
  --color-surface-raised: #ffffff;
  --color-surface-muted: #f3f3f3;

  /* Text */
  --color-text: #171717;
  --color-text-secondary: #55555a;
  --color-text-muted: #77777d;
  --color-text-inverse: #ffffff;

  /* Lines */
  --color-border: #e9e9eb;
  --color-border-strong: #d6d6da;

  /* Brand interaction accent */
  --color-accent: #0b8a6b;
  --color-accent-hover: #08735a;
  --color-accent-soft: #e4f4ee;
  --color-focus: #0b8a6b;

  /* Commerce states */
  --color-success: #16834a;
  --color-success-soft: #eaf7ef;
  --color-danger: #c33c3c;
  --color-danger-soft: #fff0f0;
  --color-warning: #a96b12;
  --color-warning-soft: #fff6e5;

  /* Overlays */
  --color-overlay: rgba(0, 0, 0, 0.42);
  --color-glass: rgba(255, 255, 255, 0.78);
}
```

Shop's accent is a saturated purple used for Sign in, Add to cart, Shop now, the filled cart button, and focus. Kobbi uses its own emerald accent (`#0b8a6b`) in the same roles, and must not copy Shop's purple. The primary pill button has a soft glow in the accent colour. Most of the visual identity still comes from the neutral canvas and the store and campaign imagery. Avoid turning every link, icon, and label green.

### 4.2 Dark theme

In Kobbi, these values are implemented with CSS `light-dark()` in `apps/web/src/styles/globals.css`, and selected by the system setting or by `data-theme` on `<html>` (see [design.md](design.md#light-and-dark-mode)). The `.dark` class below is illustrative only.

Dark mode should be a deliberate system, not a black filter over the light theme.

```css
.dark {
  --color-canvas: #111113;
  --color-canvas-subtle: #18181b;
  --color-surface: #1b1b1f;
  --color-surface-raised: #222227;
  --color-surface-muted: #29292f;

  --color-text: #f5f5f6;
  --color-text-secondary: #c4c4ca;
  --color-text-muted: #96969f;
  --color-text-inverse: #171717;

  --color-border: #303036;
  --color-border-strong: #44444c;

  --color-accent: #3ccf9f;
  --color-accent-hover: #63dcb4;
  --color-accent-soft: #15332a;
  --color-focus: #63dcb4;

  --color-success: #55c68a;
  --color-success-soft: #193427;
  --color-danger: #ff7777;
  --color-danger-soft: #3a2023;
  --color-warning: #e9b45d;
  --color-warning-soft: #3a2e1b;

  --color-overlay: rgba(0, 0, 0, 0.62);
  --color-glass: rgba(27, 27, 31, 0.78);
}
```

Product imagery should not be tinted to match the theme. Maintain image fidelity and allow media to keep its natural background.

