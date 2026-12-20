<?php
declare(strict_types=1);

/**
 * Real-browser verification. Serves the repository from a loopback PHP server, drives headless Chrome
 * through tests/browser/harness.html and fails unless, for every demo page at all seven roadmap widths:
 *   - the page has no horizontal scroll (and no unclipped element crosses the viewport edge), and
 *   - the computed colours and radius match the values the PHP token resolver predicts.
 * It needs a Chrome/Chromium binary (set GT_CHROME to choose one) and uses no external service.
 */

use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\TenantTheme;
use GouveaTech\DesignSystem\Theme;
use GouveaTech\DesignSystem\ThemeSet;
use GouveaTech\DesignSystem\TokenRegistry;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);

function chromeBinary(): ?string
{
    $candidates = [];
    $env = getenv('GT_CHROME');
    if (is_string($env) && $env !== '') {
        $candidates[] = $env;
    }
    array_push(
        $candidates,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        '/usr/bin/google-chrome',
        '/usr/bin/google-chrome-stable',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    );
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }

    return null;
}

function rgb(string $hex): string
{
    $color = GouveaTech\DesignSystem\Color::fromHex($hex);

    return sprintf('rgb(%d, %d, %d)', $color->red, $color->green, $color->blue);
}

/** @return array{bodyBackground: string, bodyColor: string, buttonBackground: string, disabledBackground: string, buttonRadius: string, focusVisible: string, focusOutlineStyle: string, focusOutlineWidth: string, focusOutlineOffset: string, focusOutlineColor: string, inputFocusVisible: string, inputFocusBoxShadowColor: string, inputFocusBoxShadowWidth: string} */
function expected(Theme $theme): array
{
    $page = $theme->color('--gt-color-page');

    return [
        'bodyBackground' => rgb($page->toHex()),
        'bodyColor' => rgb($theme->color('--gt-color-text')->over($page)->toHex()),
        'buttonBackground' => rgb($theme->color('--gt-color-action-bg')->toHex()),
        'disabledBackground' => rgb($theme->color('--gt-color-action-bg-disabled')->toHex()),
        'buttonRadius' => $theme->resolve('--gt-radius-md') === '0.5rem' ? '8px' : '16px',
        'focusVisible' => 'true',
        'focusOutlineStyle' => 'solid',
        'focusOutlineWidth' => $theme->resolve('--gt-focus-ring-width'),
        'focusOutlineOffset' => $theme->resolve('--gt-focus-ring-offset'),
        'focusOutlineColor' => rgb($theme->color('--gt-color-focus-ring')->over($page)->toHex()),
        'inputFocusVisible' => 'true',
        'inputFocusBoxShadowColor' => rgb($theme->color('--gt-color-focus-ring')->over($page)->toHex()),
        'inputFocusBoxShadowWidth' => $theme->resolve('--gt-focus-ring-width'),
    ];
}

function freePort(): int
{
    $configured = getenv('GT_BROWSER_PORT');
    if (is_string($configured) && $configured !== '') {
        if (preg_match('/\A[0-9]{1,5}\z/D', $configured) !== 1) {
            throw new RuntimeException('GT_BROWSER_PORT must be an integer from 1024 to 65535.');
        }
        $port = (int) $configured;
        if ($port < 1024 || $port > 65535) {
            throw new RuntimeException('GT_BROWSER_PORT must be an integer from 1024 to 65535.');
        }
        $socket = @stream_socket_server('tcp://127.0.0.1:' . $port, $code, $message);
        if ($socket === false) {
            throw new RuntimeException('The configured loopback port is unavailable.');
        }
        fclose($socket);

        return $port;
    }

    $socket = stream_socket_server('tcp://127.0.0.1:0', $code, $message);
    if ($socket === false) {
        throw new RuntimeException('No loopback port available.');
    }
    $name = (string) stream_socket_get_name($socket, false);
    fclose($socket);

    return (int) substr((string) strrchr($name, ':'), 1);
}

/**
 * The harness result is data from outside this process, so it is validated field by field rather than trusted.
 *
 * @return array{page: string, width: int, viewport: int, scrollWidth: int, overflow: bool, offenders: list<string>, stylesheetsApplied: int, computed: array<string, string>}
 */
function measurement(mixed $row): array
{
    if (!is_array($row)) {
        throw new RuntimeException('A harness measurement is not an object.');
    }
    $computed = [];
    $rawComputed = $row['computed'] ?? null;
    if (!is_array($rawComputed)) {
        throw new RuntimeException('A harness measurement has no computed styles.');
    }
    foreach ($rawComputed as $key => $value) {
        $computed[(string) $key] = is_string($value) ? $value : '';
    }
    $offenders = [];
    foreach (is_array($row['offenders'] ?? null) ? $row['offenders'] : [] as $offender) {
        $offenders[] = is_string($offender) ? $offender : '?';
    }
    foreach (['page', 'width', 'viewport', 'scrollWidth', 'stylesheetsApplied'] as $field) {
        if (!isset($row[$field])) {
            throw new RuntimeException('A harness measurement lacks "' . $field . '".');
        }
    }

    return [
        'page' => is_string($row['page']) ? $row['page'] : '',
        'width' => is_numeric($row['width']) ? (int) $row['width'] : 0,
        'viewport' => is_numeric($row['viewport']) ? (int) $row['viewport'] : 0,
        'scrollWidth' => is_numeric($row['scrollWidth']) ? (int) $row['scrollWidth'] : 0,
        'overflow' => ($row['overflow'] ?? false) === true,
        'offenders' => $offenders,
        'stylesheetsApplied' => is_numeric($row['stylesheetsApplied']) ? (int) $row['stylesheetsApplied'] : 0,
        'computed' => $computed,
    ];
}

/**
 * @param array<string, mixed> $spec
 * @return list<array{page: string, width: int, viewport: int, scrollWidth: int, overflow: bool, offenders: list<string>, stylesheetsApplied: int, computed: array<string, string>}>
 */
function runChrome(string $chrome, string $root, int $port, array $spec, bool $preferDark): array
{
    $profile = $root . '/.gt-browser/profile-' . getmypid() . ($preferDark ? '-dark' : '-light');
    if (!is_dir($profile)) {
        mkdir($profile, 0777, true);
    }
    $url = 'http://127.0.0.1:' . $port . '/tests/browser/harness.html#' . rawurlencode(json_encode($spec, JSON_THROW_ON_ERROR));
    $command = [
        $chrome, '--headless', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage', '--no-first-run', '--hide-scrollbars=false',
        '--user-data-dir=' . $profile, '--virtual-time-budget=60000', '--window-size=1920,1080', '--dump-dom',
    ];
    // Blink's PreferredColorScheme enum is 0 = dark, 1 = light. It is always passed so the result never
    // depends on the operating system theme of the machine running the check.
    $command[] = '--blink-settings=preferredColorScheme=' . ($preferDark ? '0' : '1');
    $command[] = $url;
    $pipes = [];
    $process = proc_open($command, [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start the browser.');
    }
    $output = (string) stream_get_contents($pipes[1]);
    $browserError = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $browserExitCode = proc_close($process);

    if (preg_match('~<pre id="result">(.*?)</pre>~s', $output, $match) !== 1) {
        $diagnostic = trim(preg_replace('/\s+/', ' ', $browserError) ?? '');
        $diagnostic = substr($diagnostic, 0, 240);

        throw new RuntimeException(
            'The harness produced no result (browser exit ' . $browserExitCode . ')'
            . ($diagnostic === '' ? '.' : ': ' . $diagnostic),
        );
    }
    $json = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5);
    $decoded = json_decode($json, true);
    if (!is_array($decoded) || !array_is_list($decoded)) {
        throw new RuntimeException('The harness result was not a result list: ' . substr($json, 0, 80));
    }

    return array_map('measurement', $decoded);
}

$chrome = chromeBinary();
if ($chrome === null) {
    fwrite(STDERR, "No Chrome/Chromium found. Install one or set GT_CHROME to its path.\n");
    exit(2);
}

$defaults = ThemeSet::defaults();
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
$demo = '/examples/demo/';
$pages = [
    ['name' => 'light', 'url' => $demo . 'light.html', 'expect' => expected($defaults->light)],
    ['name' => 'dark', 'url' => $demo . 'dark.html', 'expect' => expected($defaults->dark)],
    ['name' => 'auto', 'url' => $demo . 'auto.html', 'expect' => 'auto'],
    ['name' => 'tenant-light', 'url' => $demo . 'tenant-light.html', 'expect' => expected($tenant->themes->light)],
    ['name' => 'tenant-dark', 'url' => $demo . 'tenant-dark.html', 'expect' => expected($tenant->themes->dark)],
];

$port = freePort();
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root],
    [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'a'], 2 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'a']],
    $unused,
    $root,
);
if (!is_resource($server)) {
    fwrite(STDERR, "Could not start the loopback server.\n");
    exit(2);
}
for ($i = 0; $i < 100; ++$i) {
    $probe = @stream_socket_client('tcp://127.0.0.1:' . $port, $code, $message, 0.05);
    if (is_resource($probe)) {
        fclose($probe);
        break;
    }
    usleep(20000);
}

$failures = [];
$checked = 0;
try {
    foreach ([false, true] as $preferDark) {
        $spec = ['pages' => array_map(static fn (array $page): array => ['name' => $page['name'], 'url' => $page['url']], $pages)];
        $results = runChrome($chrome, $root, $port, $spec, $preferDark);
        $expectations = [];
        foreach ($pages as $page) {
            $expectations[$page['name']] = $page['expect'] === 'auto'
                ? expected($preferDark ? $defaults->dark : $defaults->light)
                : $page['expect'];
        }
        foreach ($results as $row) {
            ++$checked;
            $label = sprintf('%s @ %dpx (system %s)', $row['page'], $row['width'], $preferDark ? 'dark' : 'light');
            if ($row['overflow'] || $row['offenders'] !== []) {
                $failures[] = $label . ': horizontal overflow, scrollWidth ' . $row['scrollWidth'] . ' > viewport ' . $row['viewport'] . ' ' . json_encode($row['offenders']);
            }
            if ($row['stylesheetsApplied'] < 2) {
                $failures[] = $label . ': stylesheets were not applied (blocked or missing).';
            }
            foreach ($expectations[$row['page']] ?? [] as $key => $value) {
                if (str_starts_with((string) $key, 'inputFocusBoxShadow')) {
                    continue;
                }
                $actual = $row['computed'][$key] ?? null;
                if ($actual !== $value) {
                    $failures[] = $label . ': computed ' . $key . ' is ' . var_export($actual, true) . ', expected ' . $value;
                }
            }
            foreach ([
                'focusVisible', 'focusOutlineStyle', 'focusOutlineWidth', 'focusOutlineOffset', 'focusOutlineColor',
                'inputFocusVisible',
            ] as $focusProperty) {
                if (($row['computed'][$focusProperty] ?? null) !== ($expectations[$row['page']][$focusProperty] ?? null)) {
                    $diagnostics = array_intersect_key($row['computed'], array_flip([
                        'focusVisible', 'focusOutlineStyle', 'focusOutlineWidth', 'focusOutlineOffset', 'focusOutlineColor',
                        'inputFocusVisible', 'inputFocusBoxShadow', 'focusRingToken', 'focusOffsetToken', 'forcedColors', 'userAgent',
                    ]));
                    $failures[] = $label . ': focus environment ' . json_encode($diagnostics, JSON_UNESCAPED_SLASHES);
                    break;
                }
            }
            $inputFocusBoxShadow = $row['computed']['inputFocusBoxShadow'] ?? '';
            $expectedFocusColor = $expectations[$row['page']]['inputFocusBoxShadowColor'] ?? '';
            $expectedFocusWidth = $expectations[$row['page']]['inputFocusBoxShadowWidth'] ?? '';
            if (!str_contains($inputFocusBoxShadow, $expectedFocusColor) || !str_contains($inputFocusBoxShadow, $expectedFocusWidth)) {
                $failures[] = $label . ': input focus ring ' . var_export($inputFocusBoxShadow, true)
                    . ' does not contain expected colour and width (' . $expectedFocusColor . ', ' . $expectedFocusWidth . ').';
            }
            if (($row['computed']['focusWidthToken'] ?? '') !== '3px') {
                $failures[] = $label . ': --gt-focus-ring-width did not resolve.';
            }
        }
    }
} catch (Throwable $exception) {
    $failures[] = 'Browser run failed: ' . $exception->getMessage();
} finally {
    proc_terminate($server);
    proc_close($server);
}

$expectedRuns = 2 * count($pages) * count(TokenRegistry::RESPONSIVE_WIDTHS);
if ($failures === [] && $checked !== $expectedRuns) {
    $failures[] = 'Expected ' . $expectedRuns . ' page/width measurements, got ' . $checked . '.';
}
if ($failures !== []) {
    fwrite(STDERR, implode("\n", $failures) . "\n");
    exit(1);
}
fwrite(STDOUT, "Browser check passed: {$checked} page/width measurements, no horizontal scroll, computed styles match the tokens.\n");
