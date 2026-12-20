# Security policy

## Supported versions

Only the current supported package line receives security fixes. Runtime requirement: PHP `>=8.1 <8.6`.

## Reporting a vulnerability

Use GitHub's private vulnerability reporting for `gouveatech/design-system`. Do not include real customer data or production URLs. Provide a minimal synthetic reproduction and the affected version.

## Threat model

The main risk of a theming library is **CSS injection**: an untrusted theme or tenant value that escapes its declaration and styles, hides or exfiltrates from the rest of the page, or that reaches another tenant.

Controls:

- **Closed grammars.** Every token value must match the exact grammar of its type (colour hex, bounded length, integer, duration, font weight, font family, shadow). Values are never escaped or "cleaned": they match or they are refused. Colour accepts hexadecimal only, so no `url()`, `expression()`, `var()` fallbacks, `calc()` or comments can enter through a colour.
- **Closed vocabulary.** Only names in the token registry can be set. Token names must match `--gt-[a-z0-9-]+`.
- **Defence in depth.** The renderer re-checks every value against a character allow-list (`A-Za-z0-9 # % . , ( ) " -`) before writing it, and builds selectors only from fixed strings and a validated tenant id.
- **Tenant isolation.** A tenant id is `[a-z0-9-]{1,32}` with no leading or trailing hyphen, so it cannot close an attribute selector. Tenant CSS contains only `--gt-*` declarations, only under `[data-gt-tenant="<id>"]`, and only the tokens that differ from the base. A tenant cannot touch layout, spacing, stacking, focus-ring geometry or the primitive palette.
- **Immutability.** Themes, theme sets and tenant themes are immutable; extensions return new objects, so one tenant cannot alter shared state.
- **No external references.** Generated CSS contains no `@import`, `url()`, `@font-face` or script. The package ships no font files and performs no network or file access at runtime.
- **CSP and integrity.** Output is an external stylesheet usable under `default-src 'none'; style-src 'self'`. `Stylesheet::linkTag()` adds Subresource Integrity and accepts only a conservative URL alphabet.

Residual limits:

- The library cannot judge a tenant's *taste*; it checks contrast and structure, not brand appropriateness or legibility in context.
- Tenant CSS must be served by the application only for the tenant it belongs to. Loading tenant A's stylesheet on a page for tenant B does nothing visible unless that page also carries `data-gt-tenant="a"`, but serving another tenant's file exposes its (non-secret) brand values.
- `data-gt-tenant` and `data-gt-theme` are plain attributes; the application is responsible for setting them from trusted state.
- Accessibility audit results are not a security or compliance guarantee.
