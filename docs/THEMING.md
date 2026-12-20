# Theming, extension and tenants

## Choosing a theme

| Markup | Result |
|---|---|
| none | follows `prefers-color-scheme`; no JavaScript |
| `data-gt-theme="light"` / `"dark"` | forced; works on `<html>` or any element |

Switching themes is switching one attribute. The package does not include switching code.

## Extending as an application

```php
$themes = ThemeSet::defaults()->extend(
    shared: ['--gt-primitive-blue-700' => '#0a5c36', '--gt-radius-md' => '1rem'],
    light:  ['--gt-color-page' => '#fafbfd'],
    dark:   ['--gt-color-page' => '#04101f'],
);
```

- `shared` applies to both modes; it is the only place a mode-independent token may appear. `light` and `dark` accept themed tokens only.
- Values are a literal of the token's type, or `var(--gt-other-token)` of the *same* type. References are cycle-checked and depth-limited.
- Re-pointing a primitive (for example `--gt-primitive-blue-700`) re-skins every semantic role that references it.
- Always run `AccessibilityAudit::run()` on the result; extension itself checks syntax, not contrast.

## Tenants

```php
$tenant = TenantTheme::create('acme-labs', null,
    ['--gt-radius-md' => '1rem'],                       // both modes
    ['--gt-color-action-bg' => '#0b5a3c'],              // light
    ['--gt-color-action-bg' => '#7be0b0'],              // dark
);
```

A tenant may change **only** `--gt-color-*` roles, `--gt-font-family-*` and `--gt-radius-*`. Anything else (spacing, z-index, focus-ring geometry, containers, breakpoints, shadows, sizes, the primitive palette) is refused.

The tenant is rejected when its light or dark theme fails the contrast audit; pass `requireAccessible: false` to opt out explicitly. Remember that changing `action-bg` alone does not change `action-text`: if a tenant's button colour needs dark text, override `--gt-color-action-text` too.

Isolation guarantees (all tested):

- tenant CSS has only `--gt-*` declarations under `[data-gt-tenant="<id>"]`;
- it contains only what differs from the base, so rendering tenant A never changes the foundation or tenant B;
- tenant ids that could break a selector are refused;
- building a tenant never mutates the base `ThemeSet`.

Serve each tenant's stylesheet only to that tenant, load it after the foundation, and set `data-gt-tenant` from trusted server state on the same element as `data-gt-theme`.

## Fonts

Brand text uses Montserrat; interface text uses Open Sans (brand guide 7.1). The package ships **no font files**: the stacks fall back to Arial and generic families. Loading fonts is an application or `gouveatech/assets` concern. Tenants may swap font families, but the family must be a plain name or a generic keyword.
