# Architecture

## Layers

```
Color / Contrast          pure maths: hex, HSL, compositing, WCAG ratios
TokenType / TokenValidator closed value grammars (the trust boundary)
TokenRegistry             the ordered token contract: primitives and semantics, light and dark defaults
Theme / ThemeSet          immutable populated values for one mode / both modes, with scoped extension
TenantTheme               validated tenant id + restricted overrides + contrast gate
AccessibilityAudit        WCAG checks over a Theme -> AuditReport
CssRenderer / BaseStyles  deterministic CSS from validated themes; static base styles
Stylesheet                CSS + SHA-256 + SRI + safe <link> tag
```

Nothing above `TokenValidator` accepts raw text; nothing below it can emit text that did not pass it.

## Token model

- **Primitive tokens** (`--gt-primitive-*`) hold literal palette values and never change with the theme.
- **Semantic tokens** name roles. *Themed* semantic tokens have a light and a dark default and are rendered in theme blocks; *fixed* semantic tokens (spacing, radius, typography, z-index, containers, breakpoints, focus geometry, motion) are rendered once in `:root`.
- A semantic colour normally holds `var(--gt-primitive-x)`. The only literal semantic colours are the deliberately translucent ones (borders, overlay, dark muted text).
- `Theme::resolve()` follows references (depth-limited, cycle-checked) so the audit judges the colour the browser will actually paint.

## Theme selection in CSS

```
:root, [data-gt-theme="light"]                      light themed tokens, color-scheme: light
@media (prefers-color-scheme: dark)
   :root:not([data-gt-theme])                       dark themed tokens (automatic, no JavaScript)
[data-gt-theme="dark"]                              dark themed tokens, color-scheme: dark
```

An explicit attribute always beats the system preference, and a nested element can switch theme for its own subtree.

## Tenant scoping

Tenant CSS is a separate file loaded after the foundation. It emits only the tokens that differ from the base, grouped as: fixed tokens under `[data-gt-tenant="id"]`, light tokens under `[data-gt-tenant="id"][data-gt-theme="light"]` and (inside `@media not all and (prefers-color-scheme: dark)`) `[data-gt-tenant="id"]:not([data-gt-theme])`, dark tokens likewise. `data-gt-tenant` and `data-gt-theme` must sit on the same element. Specificity is one attribute higher than the foundation rules, so order of loading is not what makes a tenant win.

## Determinism

Output order is registry order, not caller order. Equivalent spellings (`#ABC`, `#aabbcc`; `1.0rem`, `1rem`) canonicalise to the same bytes. There are no timestamps or environment values. `composer build:verify` and a test prove the committed files equal the generator output.

## Base styles

`BaseStyles` is a static template in two cascade layers (`gt-base`, `gt-components`) so an application's unlayered CSS always wins without specificity fights. It reads semantic tokens only, uses logical properties, `clamp()`, `min()`, grid `auto-fit` and one container query, and honours `prefers-reduced-motion` and `forced-colors`. Media queries cannot read custom properties, so they use the same pixel values as the breakpoint tokens; a test keeps them in sync.

## What is deliberately not here

No font files, icons, JavaScript, component library, build pipeline, colour spaces beyond sRGB hex, or runtime theme switching UI. Those belong to `gouveatech/assets`, `gouveatech/ui` and the application.
