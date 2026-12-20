# GT-FRAMEWORK-013-RELEASE-FINAL — `gouveatech/design-system` v0.1.0

## Retomada

- Released and publicly homologated: tag `v0.1.0` (annotated, `45a6d4da64e77125ddcca7bd4794ea10091c497f`), GitHub Release, Packagist (source and dist both `45a6d4d`).
- Pre-release CI for `45a6d4d`: run `50686867945`, 11/11 green. Functional audit baseline `62e9341`, report `53426bb`.
- Verdict: **APROVADO, PUBLICADO E HOMOLOGADO**. The tag was not moved.

## Release

- Release preparation commit `45a6d4d` only changed the README status line and closed the CHANGELOG as `0.1.0 - 2026-12-20`; no code or generated file changed.
- Tag `v0.1.0` is annotated and signed off with the authorised identity (Angelo Gouvea, GitHub noreply). The stable GitHub Release is neither draft nor prerelease.
- Packagist (`repo.packagist.org/p2`) lists `v0.1.0` with source reference and dist reference both `45a6d4da64e77125ddcca7bd4794ea10091c497f`, dist type `zip`.

## Public homologation

An isolated Composer consumer ran `composer require gouveatech/design-system:^0.1.0 --prefer-dist` against the default Packagist repository only (no path, VCS, `dev-main` or alias). `composer.lock` recorded `v0.1.0`, source `45a6d4d`, a zip dist, and no symlink was created. `composer validate --strict` and `composer audit` were clean.

| Check | Result |
|---|---|
| Installed files vs tag | `src/`, `dist/`, `docs/ai` byte-identical to a clean clone of the tag; composer.json, LICENSE, README, CHANGELOG, SECURITY, ARCHITECTURE and `docs/*.md` identical. |
| Autoload | PSR-4 classes load from the installed package. |
| Tokens and layers | 123 tokens, all `--gt-*`, primitive and semantic layers present. |
| Themes and contrast | Light and dark default themes pass the audit; vectors 16.43:1 (navy on white) and 4.19:1 (brand blue on white, fails AA as documented). |
| CSS, manifest, SRI | Both CSS files equal the installed runtime output byte for byte; manifest SHA-256, sha384 SRI and byte counts match the files. |
| Tenant isolation | Two tenants render only rules scoped to their own `data-gt-tenant`, share no values, and leave the base CSS unchanged. Seven hostile or inaccessible tenants (bad id, selector breakout, declaration injection, `url()`, non-`--gt` name, failing contrast, out-of-scope token) are rejected. |
| Strict CSP | The CSS contains no `@import`, remote `url()`, `expression()` or `javascript:`. A PHP application served the page under `default-src 'none'; style-src 'self'; script-src 'nonce-…'`; zero `securitypolicyviolation` events in every run. |
| SRI in a browser | The stylesheet loads with its sha384 integrity; a deliberately wrong digest leaves the page unstyled (negative control). |
| Chrome, seven widths | Real Chrome at 1920, 1440, 1366, 1280, 1024, 768 and 390 px (exact iframe widths) in light, dark, automatic with a light system, automatic with a dark system, tenant light and tenant dark: no horizontal scroll in any of the 42 combinations; computed background, text, button colour and radius match the expected tokens (e.g. light `rgb(255,255,255)`, dark `rgb(8,20,40)`, tenant button `rgb(11,90,60)` with 16 px radius). |
| Content stress | A 126-character unbreakable word overflowed a bare `<table>` (browser default); inside the documented `.gt-table-wrap` / `.gt-table` component the page does not overflow. Not a package defect. |
| Test suite | A clone of the tag with `src/` and `dist/` replaced by the installed package ran `composer check`: strict validation, lint, build verify, **397 tests / 7,244 assertions**, PHPStan max, audit, and the 70-measurement browser check all passed. (The mission text quoted 7,243 assertions; the suite has 7,244.) |
| Code Audit | `scan --fail-on low` over the installed package: 0 findings; `git-meta` on the release range: 0 findings. |

The simple PHP application used `CssRenderer`, `TenantTheme` and `Stylesheet::linkTag()` from the installed package and served `dist/` directly. Optional integration with `gouveatech/assets` stays documented only; nothing in `composer.json` requires it. This homologation covers token-level contrast and layout in the pages above. It does not certify any complete interface as accessible, and the README and `docs/ACCESSIBILITY.md` say so.

## Observation handled after the tag

The tag's archive shipped empty `tests/`, `scripts/`, `examples/`, `.github/` and `docs/mission/` directories because the `export-ignore` rules used the `/dir/**` form. They contain no files and do not affect behaviour. The tag was not moved; `.gitattributes` now uses the directory form so later releases ship no empty directories.

## Limitations

Same as the audited report: no fonts shipped (fallback stacks), no fallback for browsers without `@layer`, container queries or `clamp()`, browser verification needs Chrome or Chromium, and the examples live only in the repository.
