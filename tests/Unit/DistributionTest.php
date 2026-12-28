<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\CssRenderer;
use PHPUnit\Framework\TestCase;

final class DistributionTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @return array<mixed> */
    private static function json(string $relative): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $relative), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            self::fail($relative . ' is not a JSON object.');
        }

        return $decoded;
    }

    public function testCommittedDistFilesAreExactlyWhatTheGeneratorProduces(): void
    {
        self::assertSame(CssRenderer::foundation()->css, file_get_contents(self::ROOT . '/dist/gouveatech-design-system.css'));
        self::assertSame(CssRenderer::tokens()->css, file_get_contents(self::ROOT . '/dist/gouveatech-design-system.tokens.css'));
    }

    public function testManifestHashesMatchTheFilesAndTheVersion(): void
    {
        $manifest = self::json('/dist/manifest.json');
        self::assertSame('gouveatech/design-system', $manifest['name'] ?? null);
        self::assertSame(CssRenderer::VERSION, $manifest['version'] ?? null);
        $files = $manifest['files'] ?? null;
        if (!is_array($files)) {
            self::fail('The manifest has no file list.');
        }
        self::assertCount(2, $files);
        foreach ($files as $name => $entry) {
            if (!is_array($entry)) {
                self::fail('Malformed manifest entry.');
            }
            $bytes = (string) file_get_contents(self::ROOT . '/dist/' . $name);
            self::assertSame(hash('sha256', $bytes), $entry['sha256'] ?? null, (string) $name);
            self::assertSame('sha384-' . base64_encode(hash('sha384', $bytes, true)), $entry['integrity'] ?? null, (string) $name);
            self::assertSame(strlen($bytes), $entry['bytes'] ?? null, (string) $name);
            self::assertStringNotContainsString("\r", $bytes, 'distributed CSS uses LF only');
        }
    }

    public function testBuildScriptVerifiesTheWholeGeneratedSet(): void
    {
        $pipes = [];
        $process = proc_open([PHP_BINARY, self::ROOT . '/scripts/build.php', '--verify'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process), (string) $err);
        self::assertStringContainsString('up to date', (string) $out);
    }

    public function testRepositoryTextFilesUseLineFeedsOnly(): void
    {
        $checked = 0;
        foreach (['src', 'tests', 'scripts', 'dist', 'examples', 'docs'] as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/' . $directory, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                    continue;
                }
                self::assertStringNotContainsString("\r", (string) file_get_contents($file->getPathname()), $file->getPathname());
                ++$checked;
            }
        }
        self::assertGreaterThan(30, $checked);
    }

    public function testPackageHasNoFrontendToolchainAndNoRuntimeDependencies(): void
    {
        $composer = self::json('/composer.json');
        $require = $composer['require'] ?? null;
        if (!is_array($require)) {
            self::fail('composer.json has no require section.');
        }
        self::assertSame(['php'], array_keys($require), 'the runtime requires nothing but PHP');
        self::assertSame('(MIT AND LicenseRef-GouveaTech-Source-Available-1.0)', $composer['license'] ?? null);
        self::assertSame('>=8.1 <8.6', $require['php'] ?? null);
        foreach (['package.json', 'package-lock.json', 'yarn.lock', 'pnpm-lock.yaml', 'vite.config.js', 'webpack.config.js', 'tailwind.config.js', 'postcss.config.js', 'node_modules'] as $artifact) {
            self::assertFileDoesNotExist(self::ROOT . '/' . $artifact);
            self::assertDirectoryDoesNotExist(self::ROOT . '/' . $artifact);
        }
        self::assertFileExists(self::ROOT . '/LICENSE');
        self::assertStringContainsString('MIT License', (string) file_get_contents(self::ROOT . '/LICENSE'));
    }

    public function testSourcesAreFreeOfUnsafeFunctionsAndExternalReferences(): void
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/src', \FilesystemIterator::SKIP_DOTS));
        $checked = 0;
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            self::assertDoesNotMatchRegularExpression('/\b(?:eval|exec|shell_exec|system|passthru|proc_open|popen|unserialize|file_get_contents|curl_init)\s*\(/', $source, $file->getFilename());
            self::assertStringNotContainsString('http://', str_replace('http://www.w3.org', '', $source));
            ++$checked;
        }
        self::assertGreaterThan(15, $checked);
    }
}
