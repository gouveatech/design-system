# GouveaTech Design System

Framework-free design tokens, light and dark themes, tenant branding and WCAG 2.x contrast validation for PHP applications. It turns a closed, validated token contract into deterministic CSS custom properties (`--gt-*`) and ships a small base stylesheet. It needs no JavaScript, no npm and no PHP dependency.

> **Status:** `0.2.0` stable. Independently audited (GT-FRAMEWORK-013-REAUDIT-001).

## Requirements

- PHP `>=8.1 <8.6`. No runtime dependencies. License: source-available; see the [License section](#license).
- Browsers with CSS custom properties, cascade layers (`@layer`), container queries and `clamp()` (all evergreen browsers since 2022/2023). There is no fallback for older engines.

## What you get

| Piece | Purpose |
|---|---|
| `dist/gouveatech-design-system.css` | Tokens, light and dark themes, base styles and a few layout/component primitives (`gt-*`). |
| `dist/gouveatech-design-system.tokens.css` | Tokens and themes only, for applications that bring their own components. |
| `dist/manifest.json` | Version, SHA-256, SRI and size of each file, for cache busting and pinning. |
| `GouveaTech\DesignSystem\*` | The PHP API that generates, extends and audits all of the above. |
| `examples/demo/*.html` | Five demo pages (light, dark, automatic, tenant light, tenant dark). Kept in the Git repository; the Composer archive ships only `src/`, `dist/` and the documentation. |

## Quick start (no PHP needed at runtime)

Copy `dist/gouveatech-design-system.css` somewhere you serve static files and link it:

```html
<html lang="en">
<head>
  <link rel="stylesheet" href="/assets/gouveatech-design-system.css">
</head>
<body>...</body>
</html>
```

With no attribute the page follows the visitor's system theme (`prefers-color-scheme`) with zero JavaScript. Force a theme with `data-gt-theme="light"` or `data-gt-theme="dark"` on `<html>` or on any element; descendants inherit the custom properties.

## PHP API

```php
use GouveaTech\DesignSystem\AccessibilityAudit;
use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\TenantTheme;
use GouveaTech\DesignSystem\ThemeSet;

// 1. Foundation CSS, optionally extended by the application (full control, application scope).
$themes = ThemeSet::defaults()->extend(
    shared: ['--gt-radius-md' => '0.75rem'],
    light: ['--gt-color-page' => '#fafbfd'],
);
$sheet = CssRenderer::foundation($themes);       // Stylesheet: ->css, ->sha256(), ->integrity(), ->linkTag($href)
file_put_contents('public/assets/gt.css', $sheet->css);

// 2. A tenant identity (restricted scope), rendered as its own scoped stylesheet.
$tenant = TenantTheme::create(
    'acme-labs',
    shared: ['--gt-radius-md' => '1rem'],
    light: ['--gt-color-action-bg' => '#0b5a3c'],
    dark: ['--gt-color-action-bg' => '#7be0b0'],
);
file_put_contents('public/assets/tenants/acme-labs.css', CssRenderer::tenant($tenant)->css);
// <html data-gt-tenant="acme-labs"> ... load tenant CSS after the foundation CSS.

// 3. Audit any theme against WCAG 2.x.
$report = AccessibilityAudit::run($themes->theme(Mode::Light));
$report->passes();            // bool
$report->failures();          // list<ContrastCheck>
```

`composer build` regenerates `dist/`, the demo pages and `docs/TOKENS.md`; `composer build:verify` fails if any committed generated file differs from what the code produces.

## Tokens

All tokens are `--gt-*`. The contract is closed and ordered; see the generated [token reference](docs/TOKENS.md).

- **Primitive** (`--gt-primitive-*`): raw palette values. `blue-500` (`#1c76f9`) and `navy-900` (`#0d1f3c`) are the official brand colours; every other step is a functional tint or shade for interface states, not a brand colour.
- **Semantic** (everything else): roles such as `--gt-color-action-bg`, `--gt-space-2`, `--gt-radius-md`. Themed colour roles reference primitives with `var(--gt-primitive-...)`, so re-pointing a primitive re-skins every role that uses it. Components read semantic tokens only.
- Families: semantic colours, brand/functional palette, typography (families, sizes, weights, line heights, measure), spacing (8px base, 4px half step), radius, elevation, z-index, container widths, breakpoints and responsive dimensions, focus ring, motion, and interaction states (hover, active, disabled).

## Themes, extension and tenants

See [docs/THEMING.md](docs/THEMING.md). In short:

- Themes are immutable; every extension returns a new object.
- Values are validated against a closed grammar per token type. There is no way to pass raw CSS.
- An *application* may extend any token. A *tenant* may only change colour roles, font families and radii, is rendered only under `[data-gt-tenant="<id>"]`, and is rejected if either of its modes fails the contrast audit (unless you opt out explicitly).

## Accessibility

See [docs/ACCESSIBILITY.md](docs/ACCESSIBILITY.md). The audit computes WCAG 2.x contrast for normal and large text (AA), AAA where it applies, non-text components, focus indicators, and the hover, active and disabled states. It composites translucent colours over the surface they sit on.

**Passing these checks does not make an interface accessible.** They cover token-level colour contrast only. Keyboard operation, semantics, names, focus order, target size in context, motion, zoom, content and assistive-technology behaviour still need their own review.

## CSS and CSP

The CSS is deterministic: same input, same bytes (LF endings, registry order, no timestamps). It is served as an external stylesheet, so a strict policy such as `default-src 'none'; style-src 'self'` is enough; the demo pages enforce exactly that. `Stylesheet::linkTag()` adds Subresource Integrity.

## Quality

`composer check` runs: `composer validate --strict`, PHP lint, generated-file verification, PHPUnit, PHPStan at the maximum level without a baseline, `composer audit --locked`, and a real-browser check that loads every demo page at 1920, 1440, 1366, 1280, 1024, 768 and 390 px, requires no horizontal scrolling, and compares computed colours with the values the token resolver predicts. The browser check needs Chrome or Chromium (set `GT_CHROME` to choose a binary).

## Documentation

[Architecture](ARCHITECTURE.md) · [Theming and tenants](docs/THEMING.md) · [Accessibility](docs/ACCESSIBILITY.md) · [Integration](docs/INTEGRATION.md) · [Token reference](docs/TOKENS.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md) · [Notes for AI maintainers](docs/ai/README.md)

## License

Version 0.2.0 is source-available under the MIT License, Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, study, modification, redistribution and integration into commercial software and paid SaaS products with substantial independent functionality, including where the package contributes substantially to product value. Selling or hosting the Software itself, or a substantially equivalent renamed or mechanically modified package, remains restricted. Preserve original notices and identify authorship accurately. The published 0.1.0 release remains under its original terms. This is not an OSI-approved Open Source license. See [LICENSE](LICENSE).
