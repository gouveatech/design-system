# Accessibility

## What the audit verifies

`AccessibilityAudit::run(Theme)` resolves each pairing to colours and checks the WCAG 2.x contrast ratio, per mode:

| Kind | Threshold | Applied to |
|---|---|---|
| Text, normal | 4.5:1 (AA) | text, muted text, links and hover links on every surface; action text on action background, hover and active; status text on status background |
| Non-text component | 3:1 (1.4.11) | strong borders, focus ring on every surface, brand colour as a graphic, action background against page and surface |
| Large text | 3:1 (AA) | available in `Contrast::meetsAaText($ratio, true)` for callers; the audit pairs are all held to the stricter normal-text bar |
| Disabled | reported, **exempt** | disabled action text on disabled background (WCAG 1.4.3 exempts inactive components) |

AAA (7:1 normal, 4.5:1 large) is reported per check (`meetsAaa`) and not required.

Hover and active are separate checks, so a good default state cannot hide a failing hover.

## Arithmetic

- Relative luminance uses the sRGB linearisation with the 0.04045 threshold. WCAG's historical 0.03928 gives identical results for every 8-bit value (tested).
- Ratios are never rounded before comparing: 4.4999 fails 4.5.
- **Transparency.** A translucent foreground is composited over the exact background it sits on; a translucent background is composited over the page colour first. Compositing is source-over in gamma-encoded sRGB, the arithmetic browsers use, quantised to 8 bits as on screen. The page colour must be opaque, otherwise the audit fails with `page-opaque`.
- Known vectors are in the test suite, including the official palette: navy on white 16.43:1, brand blue on white 4.19:1, brand blue on navy 3.92:1.

## What this does not prove

A passing report says the *token pairings* meet WCAG contrast. It does not say an interface is accessible. Not covered: whether an application actually uses the audited pairings (for example muted text on a coloured card that is not an audited surface), keyboard operation and focus order, semantics, accessible names, error identification, target size and spacing in context, motion beyond `prefers-reduced-motion`, text spacing and zoom/reflow, images, media, forms behaviour, and assistive-technology testing. Use it as a gate against regressions, not as a certificate.

## Built-in behaviours that help

- Visible `:focus-visible` ring from `--gt-focus-ring-*` tokens, audited at 3:1 against every surface; Windows high contrast (`forced-colors`) uses the system `Highlight` colour.
- `prefers-reduced-motion: reduce` neutralises transitions and animations.
- Links keep an underline so colour is never the only cue.
- Controls use a minimum block size from `--gt-touch-target` (2.75rem, 44px).
- The demo pages use landmarks, a skip link, labelled controls, captioned tables and a keyboard-focusable scroll region.
