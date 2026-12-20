<?php
declare(strict_types=1);

/**
 * Generates dist/ and the demo pages. `--verify` regenerates in memory and fails on any difference, which
 * is how CI proves the committed files are exactly what the code produces.
 */

use GouveaTech\DesignSystem\CssRenderer;
use GouveaTech\DesignSystem\TenantTheme;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$arguments = is_array($_SERVER['argv'] ?? null) ? $_SERVER['argv'] : [];
$verify = in_array('--verify', $arguments, true);

$foundation = CssRenderer::foundation();
$tokens = CssRenderer::tokens();
$tenant = TenantTheme::create(
    'acme-labs',
    null,
    ['--gt-radius-md' => '1rem', '--gt-radius-lg' => '1.25rem'],
    [
        '--gt-color-action-bg' => '#0b5a3c',
        '--gt-color-action-bg-hover' => '#094a31',
        '--gt-color-action-bg-active' => '#073b27',
        '--gt-color-link' => '#0b5a3c',
        '--gt-color-link-hover' => '#094a31',
        '--gt-color-focus-ring' => '#0b5a3c',
    ],
    [
        '--gt-color-action-bg' => '#7be0b0',
        '--gt-color-action-bg-hover' => '#a1ebc8',
        '--gt-color-action-bg-active' => '#c3f3dc',
        '--gt-color-link' => '#7be0b0',
        '--gt-color-link-hover' => '#a1ebc8',
        '--gt-color-focus-ring' => '#7be0b0',
    ],
);
$tenantSheet = CssRenderer::tenant($tenant);

$files = [
    'docs/TOKENS.md' => tokenReference(),
    'dist/gouveatech-design-system.css' => $foundation->css,
    'dist/gouveatech-design-system.tokens.css' => $tokens->css,
    'examples/demo/tenant-acme-labs.css' => $tenantSheet->css,
    'dist/manifest.json' => json_encode([
        'name' => 'gouveatech/design-system',
        'version' => CssRenderer::VERSION,
        'files' => [
            'gouveatech-design-system.css' => ['sha256' => $foundation->sha256(), 'integrity' => $foundation->integrity(), 'bytes' => strlen($foundation->css)],
            'gouveatech-design-system.tokens.css' => ['sha256' => $tokens->sha256(), 'integrity' => $tokens->integrity(), 'bytes' => strlen($tokens->css)],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n",
];

$demoCss = file_get_contents($root . '/examples/demo/demo.css');
if ($demoCss === false) {
    fwrite(STDERR, "examples/demo/demo.css is missing.\n");
    exit(2);
}
$demoSheet = new GouveaTech\DesignSystem\Stylesheet($demoCss);
$tenantFile = new GouveaTech\DesignSystem\Stylesheet($tenantSheet->css);

$pages = [
    'light' => ['Light theme', ' data-gt-theme="light"', false],
    'dark' => ['Dark theme', ' data-gt-theme="dark"', false],
    'auto' => ['Automatic theme (follows the system)', '', false],
    'tenant-light' => ['Tenant identity, light', ' data-gt-tenant="acme-labs" data-gt-theme="light"', true],
    'tenant-dark' => ['Tenant identity, dark', ' data-gt-tenant="acme-labs" data-gt-theme="dark"', true],
];
foreach ($pages as $slug => [$title, $attributes, $withTenant]) {
    $links = [$foundation->linkTag('../../dist/gouveatech-design-system.css')];
    if ($withTenant) {
        $links[] = $tenantFile->linkTag('tenant-acme-labs.css');
    }
    $links[] = $demoSheet->linkTag('demo.css');
    $files['examples/demo/' . $slug . '.html'] = demoPage($title, $attributes, $links);
}

$failures = 0;
foreach ($files as $relative => $content) {
    $path = $root . '/' . $relative;
    if ($verify) {
        $current = is_file($path) ? file_get_contents($path) : false;
        if ($current !== $content) {
            fwrite(STDERR, "Out of date: {$relative}. Run `composer build`.\n");
            ++$failures;
        }
        continue;
    }
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }
    file_put_contents($path, $content);
}
if ($verify) {
    fwrite($failures === 0 ? STDOUT : STDERR, $failures === 0 ? "Generated files are up to date.\n" : "{$failures} generated file(s) differ.\n");
    exit($failures === 0 ? 0 : 1);
}
fwrite(STDOUT, 'Wrote ' . count($files) . " files.\n");

/** @param list<string> $links */
function demoPage(string $title, string $htmlAttributes, array $links): string
{
    $head = implode("\n  ", $links);
    $csp = "default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'";

    return <<<HTML
<!doctype html>
<html lang="en"{$htmlAttributes}>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="Content-Security-Policy" content="{$csp}">
  <title>{$title} | GouveaTech Design System</title>
  {$head}
</head>
<body>
  <a class="gt-skip-link" href="#main">Skip to content</a>
  <header class="gt-header">
    <div class="gt-container gt-header__inner">
      <strong class="demo-font-brand">GouveaTech Design System</strong>
      <nav class="gt-nav" aria-label="Demo pages">
        <ul>
          <li><a href="light.html">Light</a></li>
          <li><a href="dark.html">Dark</a></li>
          <li><a href="auto.html">Automatic</a></li>
          <li><a href="tenant-light.html">Tenant light</a></li>
          <li><a href="tenant-dark.html">Tenant dark</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main">
    <section class="gt-section" aria-labelledby="intro-title">
      <div class="gt-container gt-stack">
        <h1 id="intro-title">{$title}</h1>
        <p>Tokens, themes and base components rendered from validated custom properties. This page uses no JavaScript and no inline style.</p>
        <p class="gt-cluster">
          <a class="gt-button" href="#forms">Primary action</a>
          <a class="gt-button gt-button--secondary" href="#forms">Secondary action</a>
          <button class="gt-button" type="button" disabled>Disabled action</button>
        </p>
        <p>Unbroken content must never force a horizontal scrollbar:
          <code>Pneumonoultramicroscopicsilicovolcanoconiosis_Pneumonoultramicroscopicsilicovolcanoconiosis_Pneumonoultramicroscopicsilicovolcanoconiosis</code></p>
      </div>
    </section>

    <section class="gt-section" aria-labelledby="alerts-title">
      <div class="gt-container gt-stack">
        <h2 id="alerts-title">Status messages</h2>
        <div class="gt-alert gt-alert--success" role="status"><strong>Success.</strong> The change was saved.</div>
        <div class="gt-alert gt-alert--info" role="status"><strong>Information.</strong> A new version is available.</div>
        <div class="gt-alert gt-alert--warning" role="status"><strong>Warning.</strong> The plan renews in three days.</div>
        <div class="gt-alert gt-alert--danger" role="alert"><strong>Error.</strong> The payment could not be processed.</div>
      </div>
    </section>

    <section class="gt-section" id="forms" aria-labelledby="forms-title">
      <div class="gt-container gt-section--split">
        <form class="gt-stack" action="#" method="get">
          <h2 id="forms-title">Form controls</h2>
          <div class="gt-field">
            <label class="gt-field__label" for="name">Full name</label>
            <input class="gt-input" id="name" name="name" type="text" autocomplete="name" aria-describedby="name-hint">
            <span class="gt-field__hint" id="name-hint">As it appears on your documents.</span>
          </div>
          <div class="gt-field">
            <label class="gt-field__label" for="email">Email</label>
            <input class="gt-input" id="email" name="email" type="email" autocomplete="email" aria-invalid="true" aria-describedby="email-error">
            <span id="email-error" class="gt-alert gt-alert--danger">Enter an email address like name@example.com.</span>
          </div>
          <div class="gt-field">
            <label class="gt-field__label" for="plan">Plan</label>
            <select class="gt-select" id="plan" name="plan"><option>Starter</option><option>Team</option></select>
          </div>
          <div class="gt-field">
            <label class="gt-field__label" for="notes">Notes</label>
            <textarea class="gt-textarea" id="notes" name="notes" rows="3"></textarea>
          </div>
          <div class="gt-field">
            <label class="gt-field__label" for="locked">Locked field</label>
            <input class="gt-input" id="locked" name="locked" type="text" value="Read only" disabled>
          </div>
          <button class="gt-button" type="submit">Send</button>
        </form>

        <div class="gt-stack">
          <h2>Typography</h2>
          <p class="demo-font-brand"><strong>Brand family.</strong> Montserrat, then Arial.</p>
          <p class="demo-font-ui"><strong>Interface family.</strong> Open Sans, then Arial.</p>
          <p class="demo-font-mono">Monospace family: 0123456789</p>
          <h3>Heading level three</h3>
          <h4>Heading level four</h4>
          <p><a href="#main">A link inside running text</a> keeps an underline, so colour is never the only cue.</p>
        </div>
      </div>
    </section>

    <section class="gt-section" aria-labelledby="cards-title">
      <div class="gt-container gt-stack">
        <h2 id="cards-title">Cards and elevation</h2>
        <div class="gt-grid">
          <article class="gt-card"><h3>Small elevation</h3><p class="demo-shadow demo-shadow--sm">Shadow small</p></article>
          <article class="gt-card gt-card--elevated"><h3>Medium elevation</h3><p class="demo-shadow demo-shadow--md">Shadow medium</p></article>
          <article class="gt-card"><h3>Large elevation</h3><p class="demo-shadow demo-shadow--lg">Shadow large</p></article>
        </div>
        <div class="gt-card gt-media">
          <div class="gt-media__body">
            <span class="gt-swatch demo-swatch--brand" role="img" aria-label="Brand colour sample"></span>
            <div>
              <h3>Container-query layout</h3>
              <p>This card lays out side by side only when its own container is wide enough.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="gt-section" aria-labelledby="tokens-title">
      <div class="gt-container gt-stack">
        <h2 id="tokens-title">Colour, radius and spacing</h2>
        <div class="gt-grid">
          <div><span class="gt-swatch demo-swatch--page" role="img" aria-label="Page"></span><p>Page</p></div>
          <div><span class="gt-swatch demo-swatch--surface" role="img" aria-label="Surface"></span><p>Surface</p></div>
          <div><span class="gt-swatch demo-swatch--raised" role="img" aria-label="Raised surface"></span><p>Raised</p></div>
          <div><span class="gt-swatch demo-swatch--sunken" role="img" aria-label="Sunken surface"></span><p>Sunken</p></div>
          <div><span class="gt-swatch demo-swatch--action" role="img" aria-label="Action"></span><p>Action</p></div>
          <div><span class="gt-swatch demo-swatch--success" role="img" aria-label="Success"></span><p>Success</p></div>
          <div><span class="gt-swatch demo-swatch--warning" role="img" aria-label="Warning"></span><p>Warning</p></div>
          <div><span class="gt-swatch demo-swatch--danger" role="img" aria-label="Danger"></span><p>Danger</p></div>
          <div><span class="gt-swatch demo-swatch--info" role="img" aria-label="Information"></span><p>Information</p></div>
        </div>
        <div class="gt-grid">
          <span class="demo-radius demo-radius--sm" role="img" aria-label="Small radius"></span>
          <span class="demo-radius demo-radius--md" role="img" aria-label="Medium radius"></span>
          <span class="demo-radius demo-radius--lg" role="img" aria-label="Large radius"></span>
          <span class="demo-radius demo-radius--pill" role="img" aria-label="Pill radius"></span>
        </div>
        <div class="gt-stack">
          <span class="demo-space demo-space--1" role="img" aria-label="Space 1, 8 pixels"></span>
          <span class="demo-space demo-space--2" role="img" aria-label="Space 2, 16 pixels"></span>
          <span class="demo-space demo-space--4" role="img" aria-label="Space 4, 32 pixels"></span>
          <span class="demo-space demo-space--8" role="img" aria-label="Space 8, 64 pixels"></span>
        </div>
      </div>
    </section>

    <section class="gt-section" aria-labelledby="table-title">
      <div class="gt-container gt-stack">
        <h2 id="table-title">Data table</h2>
        <div class="gt-table-wrap" role="region" aria-labelledby="table-title" tabindex="0">
          <table class="gt-table">
            <caption class="gt-visually-hidden">Invoices with number, customer, issue date, amount and status</caption>
            <thead><tr><th scope="col">Invoice</th><th scope="col">Customer</th><th scope="col">Issued</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Reference</th></tr></thead>
            <tbody>
              <tr><th scope="row">INV-1001</th><td>Northwind Example</td><td>2026-12-01</td><td>1,250.00</td><td>Paid</td><td>REF-0000000000000000000001</td></tr>
              <tr><th scope="row">INV-1002</th><td>Contoso Example</td><td>2026-12-04</td><td>480.50</td><td>Open</td><td>REF-0000000000000000000002</td></tr>
            </tbody>
          </table>
        </div>
        <pre><code>.gt-button { background: var(--gt-color-action-bg); color: var(--gt-color-action-text); }</code></pre>
      </div>
    </section>
  </main>

  <footer class="gt-footer">
    <div class="gt-container">
      <p>Passing token contrast checks does not make an interface accessible; each application still needs its own review.</p>
    </div>
  </footer>
</body>
</html>

HTML;
}

function tokenReference(): string
{
    $out = "# Token reference\n\n";
    $out .= "Generated by `composer build` from the token registry; do not edit by hand. A test fails if this file is out of date.\n\n";
    $out .= "Primitive tokens name raw values and are mode-independent. Semantic tokens name roles; components read semantic tokens only. ";
    $out .= "\"Dark\" is shown only for tokens that change with the theme. `var(...)` values are references and are resolved by the browser.\n";
    $groups = [];
    foreach (GouveaTech\DesignSystem\TokenRegistry::all() as $definition) {
        $groups[$definition->layer->value . ' / ' . $definition->group][] = $definition;
    }
    foreach ($groups as $title => $definitions) {
        $out .= "\n## " . ucfirst($title) . "\n\n| Token | Type | Light / default | Dark |\n|---|---|---|---|\n";
        foreach ($definitions as $definition) {
            $dark = $definition->dark === null ? '' : '`' . $definition->dark . '`';
            $out .= '| `' . $definition->name . '` | ' . $definition->type->value . ' | `' . $definition->light . '` | ' . $dark . " |\n";
        }
    }

    return $out;
}
