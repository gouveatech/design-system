# AI maintenance notes

- The token registry is the single source of truth. Add or change a token in `src/TokenRegistry.php`, then run `composer build`; `docs/TOKENS.md`, `dist/` and the demo pages are generated and verified.
- Never concatenate caller text into CSS. Every value goes through `TokenValidator::canonical()`; every tenant id through `TenantTheme::ID_PATTERN`. Keep `TokenValidator::assertSafe()` as the last gate.
- Keep primitives (`--gt-primitive-*`, literal, mode-independent) separate from semantic tokens; components read semantic tokens only.
- Any new colour role must be added to `AccessibilityAudit::requirements()` with the right threshold, and must pass in both modes.
- Brand colours are `#1c76f9` and `#0d1f3c` (see `docs/brand/PALETA_OFICIAL_GOUVEATECH.md` in the main repository). Do not promote derived tints to brand colours.
- Do not claim an interface is accessible because the audit passes; the report's `SCOPE_NOTICE` and `docs/ACCESSIBILITY.md` must stay accurate.
- Write files with LF line endings; a test enforces it. No npm, no bundlers, no runtime dependencies.
- Tests use synthetic values only. The browser check uses a loopback PHP server and a local Chrome; never point it at an external site.
