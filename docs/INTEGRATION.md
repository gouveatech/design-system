# Integration

The package is self-contained. This page describes how it is meant to connect to the rest of the GouveaTech Framework **without** coupling to it: nothing here is a dependency, and `composer.json` requires only PHP.

## Serving the CSS

1. Run `composer build` (or use the committed `dist/`).
2. Publish `dist/gouveatech-design-system.css` as a static file. The filename can be versioned from `dist/manifest.json` (`sha256` / `integrity`).
3. Link it with `Stylesheet::linkTag('/assets/gouveatech-design-system.css?v=0.1.0')` or by hand. Under a strict CSP, `style-src 'self'` (or the origin that serves the file) is sufficient. No inline style and no nonce is required.

If an application cannot serve a file and must inline the CSS, it can emit `$sheet->css` inside `<style nonce="...">`, supplying its own nonce; the package never emits inline style itself.

## Future: `gouveatech/assets`

`gouveatech/assets` is expected to own fingerprinting and publishing of static files. The contract it can rely on is `dist/manifest.json`: name, version, SHA-256, SRI and byte length per file, plus byte-stable output. The design system will not import or require the assets package.

## Future: `gouveatech/ui`

`gouveatech/ui` is expected to render HTML components. Its contract with this package is the **semantic token vocabulary** in [TOKENS.md](TOKENS.md): components should read `--gt-color-*`, `--gt-space-*`, `--gt-radius-*` and friends, never primitives and never literal colours. A component library that needs its own variables should declare them in its own stylesheet and point them at semantic tokens; it must not edit this package's registry.

## Frameworks

Nothing here depends on a front-end framework. Any server-side or client-side stack can set `data-gt-theme` and `data-gt-tenant` on the root element and link the stylesheets.
