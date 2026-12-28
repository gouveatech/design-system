# Changelog

All notable changes to this project are recorded here.

## 0.2.0 - 2026-12-27

- Apply the approved GouveaTech source-available license terms. The published 0.1.0 release remains under its original terms.
- No PHP API or runtime requirements changed.

## 0.1.0 - 2026-12-20

First stable release, after the independent audit GT-FRAMEWORK-013-REAUDIT-001.

- Closed, ordered token contract (`--gt-*`) with separate primitive and semantic layers: semantic colours, brand and functional palette, typography, 8px spacing scale, radius, elevation, z-index, container widths, breakpoints, responsive dimensions, focus ring, motion and interaction states.
- Immutable light and dark themes, scoped application and tenant extension, tenant id and token validation.
- WCAG 2.x contrast maths with alpha compositing, and an accessibility audit for text, large text, non-text, focus indicator and hover, active and disabled states.
- Deterministic CSS generation, versioned `dist/` with manifest and SRI, strict-CSP-compatible output.
- Five demo pages verified in headless Chrome at 1920, 1440, 1366, 1280, 1024, 768 and 390 px.
- Fixed before release: `Color::toHsl()` could return a saturation marginally above 1 through float rounding.
