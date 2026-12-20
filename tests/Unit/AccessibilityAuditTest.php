<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem\Tests\Unit;

use GouveaTech\DesignSystem\AccessibilityAudit;
use GouveaTech\DesignSystem\AuditReport;
use GouveaTech\DesignSystem\Color;
use GouveaTech\DesignSystem\Contrast;
use GouveaTech\DesignSystem\ExtensionScope;
use GouveaTech\DesignSystem\Mode;
use GouveaTech\DesignSystem\Theme;
use PHPUnit\Framework\TestCase;

final class AccessibilityAuditTest extends TestCase
{
    /** @param array<string, string> $overrides */
    private static function audit(Mode $mode, array $overrides = []): AuditReport
    {
        return AccessibilityAudit::run(Theme::defaults($mode)->with($overrides, ExtensionScope::Application));
    }

    /** @return array<string, \GouveaTech\DesignSystem\ContrastCheck> */
    private static function byId(AuditReport $report): array
    {
        $map = [];
        foreach ($report->checks as $check) {
            $map[$check->id] = $check;
        }

        return $map;
    }

    public function testDefaultThemesPassInBothModes(): void
    {
        foreach ([Mode::Light, Mode::Dark] as $mode) {
            $report = self::audit($mode);
            self::assertSame([], array_map(static fn ($c): string => $c->id, $report->failures()), $mode->value);
            self::assertTrue($report->passes());
            self::assertGreaterThan(30, count($report->checks));
        }
    }

    public function testCheckIdsAreUniqueAndCoverTheRequiredStates(): void
    {
        $ids = array_map(static fn ($c): string => $c->id, self::audit(Mode::Light)->checks);
        self::assertSame($ids, array_values(array_unique($ids)));
        foreach (['text-on-page', 'text-muted-on-surface', 'link-on-surface', 'link-hover-on-page', 'action-text-on-action-bg', 'action-text-on-action-bg-hover', 'action-text-on-action-bg-active', 'action-text-disabled-on-action-bg-disabled', 'focus-ring-on-surface', 'focus-ring-on-surface-sunken', 'border-strong-on-surface', 'success-text-on-success-bg', 'danger-text-on-danger-bg', 'warning-text-on-warning-bg', 'info-text-on-info-bg'] as $required) {
            self::assertContains($required, $ids);
        }
    }

    public function testTextAndNonTextThresholdsAreDifferent(): void
    {
        $checks = self::byId(self::audit(Mode::Light));
        self::assertSame(4.5, $checks['text-on-page']->required);
        self::assertSame(3.0, $checks['focus-ring-on-page']->required);
        self::assertSame(3.0, $checks['border-strong-on-page']->required);
        self::assertSame('non-text', $checks['focus-ring-on-page']->kind);
    }

    public function testBrandBlueWithWhiteTextFailsAaAsTheBrandGuideWarns(): void
    {
        $report = self::audit(Mode::Light, ['--gt-color-action-bg' => '#1c76f9', '--gt-color-action-bg-hover' => '#1c76f9', '--gt-color-action-bg-active' => '#1c76f9']);
        self::assertFalse($report->passes());
        $failed = array_map(static fn ($c): string => $c->id, $report->failures());
        self::assertContains('action-text-on-action-bg', $failed);
        $check = self::byId($report)['action-text-on-action-bg'];
        self::assertEqualsWithDelta(4.19, $check->ratio, 0.01);
        self::assertFalse($check->passed);
        self::assertTrue(Contrast::meetsNonText($check->ratio), 'it would still do as a large-text or graphic colour');
    }

    public function testDefaultBlue700ButtonWithWhiteTextExceedsAaaContrast(): void
    {
        $theme = Theme::defaults(Mode::Light);
        $check = self::byId(self::audit(Mode::Light))['action-text-on-action-bg'];

        self::assertSame('#124fb0', $theme->resolve('--gt-color-action-bg'));
        self::assertSame('#ffffff', $theme->resolve('--gt-color-action-text'));
        self::assertEqualsWithDelta(7.5784, $check->ratio, 0.0001);
        self::assertTrue($check->passed);
        self::assertTrue($check->meetsAaa);
    }

    public function testEachStateIsCheckedIndependently(): void
    {
        $hoverOnly = self::audit(Mode::Light, ['--gt-color-action-bg-hover' => '#9ec5ff']);
        self::assertSame(['action-text-on-action-bg-hover'], array_map(static fn ($c): string => $c->id, $hoverOnly->failures()));
        $activeOnly = self::audit(Mode::Light, ['--gt-color-action-bg-active' => '#9ec5ff']);
        self::assertSame(['action-text-on-action-bg-active'], array_map(static fn ($c): string => $c->id, $activeOnly->failures()));
        $focusOnly = self::audit(Mode::Light, ['--gt-color-focus-ring' => '#e6e6e6']);
        $failed = array_map(static fn ($c): string => $c->id, $focusOnly->failures());
        self::assertContains('focus-ring-on-page', $failed);
        self::assertContains('focus-ring-on-surface', $failed);
        self::assertNotContains('text-on-page', $failed);
    }

    public function testDisabledControlsAreReportedButExemptFromFailing(): void
    {
        $report = self::audit(Mode::Light, ['--gt-color-action-text-disabled' => '#e0e0e0', '--gt-color-action-bg-disabled' => '#e8e8e8']);
        $check = self::byId($report)['action-text-disabled-on-action-bg-disabled'];
        self::assertTrue($check->exempt);
        self::assertTrue($check->passed);
        self::assertLessThan(1.5, $check->ratio, 'the low ratio is still reported');
        self::assertTrue($report->passes());
    }

    public function testTranslucentForegroundIsCompositedOverEachBackgroundBeforeComparing(): void
    {
        // 50 % navy on white reads as a mid blue-grey; on the navy dark surface the same alpha text would vanish.
        $light = self::audit(Mode::Light, ['--gt-color-text-muted' => '#0d1f3c80']);
        $check = self::byId($light)['text-muted-on-page'];
        $painted = Color::fromHex('#0d1f3c80')->over(Color::fromHex('#ffffff'));
        self::assertEqualsWithDelta(Contrast::ratio($painted, Color::fromHex('#ffffff')), $check->ratio, 1e-9);
        self::assertFalse($check->passed, '50 % navy is below 4.5:1 on white');

        $strong = self::audit(Mode::Light, ['--gt-color-text-muted' => '#0d1f3ccc']);
        self::assertTrue(self::byId($strong)['text-muted-on-page']->passed);

        // The default dark text-muted is translucent white and passes on every dark surface.
        $dark = self::byId(self::audit(Mode::Dark));
        foreach (['page', 'surface', 'surface-raised', 'surface-sunken'] as $surface) {
            self::assertTrue($dark['text-muted-on-' . $surface]->passed, $surface);
        }
    }

    public function testTranslucentBackgroundsAreCompositedOverThePage(): void
    {
        // A 50 % white raised surface over the navy page is a mid-dark blue, not white: white text on it
        // must be judged against that composite colour.
        $report = self::audit(Mode::Dark, ['--gt-color-surface-raised' => '#ffffff80']);
        $check = self::byId($report)['text-on-surface-raised'];
        $backdrop = Color::fromHex('#ffffff80')->over(Color::fromHex('#081428'));
        self::assertEqualsWithDelta(Contrast::ratio(Color::fromHex('#ffffff'), $backdrop), $check->ratio, 1e-9);
        self::assertLessThan(Contrast::ratio(Color::fromHex('#ffffff'), Color::fromHex('#081428')), $check->ratio);
    }

    public function testTranslucentPageFailsTheAuditOutright(): void
    {
        $report = self::audit(Mode::Light, ['--gt-color-page' => '#ffffff80']);
        self::assertFalse($report->passes());
        self::assertSame('page-opaque', $report->failures()[0]->id);
    }

    public function testAaaIsReportedWithoutBeingRequired(): void
    {
        $checks = self::byId(self::audit(Mode::Light));
        self::assertTrue($checks['text-on-page']->meetsAaa);
        self::assertFalse($checks['success-text-on-success-bg']->meetsAaa);
        self::assertTrue($checks['success-text-on-success-bg']->passed);
    }

    public function testReportIsSerialisableAndStatesItsLimits(): void
    {
        $array = self::audit(Mode::Light)->toArray();
        self::assertSame('light', $array['mode']);
        self::assertTrue($array['passes']);
        self::assertStringContainsString('does not make an interface accessible', $array['notice']);
        self::assertEquals($array, json_decode((string) json_encode($array), true));
        self::assertSame(AuditReport::SCOPE_NOTICE, $array['notice']);
    }

    public function testAuditIsDeterministic(): void
    {
        self::assertSame(self::audit(Mode::Dark)->toArray(), self::audit(Mode::Dark)->toArray());
    }
}
