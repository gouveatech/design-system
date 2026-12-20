<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * Verifies the contrast contract of one Theme against WCAG 2.x.
 *
 * Every pairing is resolved to colours, a translucent foreground is composited over the exact background it
 * sits on, and a translucent background is composited over the page colour first. Disabled controls are
 * exempt under WCAG 1.4.3 and are reported, not failed. This is a token audit, not an accessibility claim.
 */
final class AccessibilityAudit
{
    private const SURFACES = ['--gt-color-page', '--gt-color-surface', '--gt-color-surface-raised', '--gt-color-surface-sunken'];

    private const TEXT = 'text';
    private const LARGE = 'large-text';
    private const NON_TEXT = 'non-text';
    private const EXEMPT = 'disabled-exempt';

    private function __construct()
    {
    }

    public static function run(Theme $theme): AuditReport
    {
        $checks = [];
        $page = $theme->color('--gt-color-page');
        if (!$page->isOpaque()) {
            $checks[] = new ContrastCheck('page-opaque', '--gt-color-page', '--gt-color-page', self::NON_TEXT, 1.0, 21.0, false, false, false);

            return new AuditReport($theme->mode, $checks);
        }

        foreach (self::requirements() as [$id, $foreground, $background, $kind]) {
            $backdrop = $theme->color($background)->over($page);
            $ratio = Contrast::ratio($theme->color($foreground), $backdrop);
            $required = match ($kind) {
                self::TEXT => Contrast::AA_NORMAL_TEXT,
                self::LARGE => Contrast::AA_LARGE_TEXT,
                self::NON_TEXT => Contrast::NON_TEXT,
                default => 0.0,
            };
            $exempt = $kind === self::EXEMPT;
            $checks[] = new ContrastCheck(
                $id,
                $foreground,
                $background,
                $kind,
                $ratio,
                $required,
                $exempt || $ratio >= $required,
                $exempt,
                $kind === self::LARGE ? Contrast::meetsAaaText($ratio, true) : Contrast::meetsAaaText($ratio),
            );
        }

        return new AuditReport($theme->mode, $checks);
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string}> id, foreground, background, kind */
    private static function requirements(): array
    {
        $rules = [];
        foreach (self::SURFACES as $surface) {
            $short = substr($surface, strlen('--gt-color-'));
            $rules[] = ['text-on-' . $short, '--gt-color-text', $surface, self::TEXT];
            $rules[] = ['text-muted-on-' . $short, '--gt-color-text-muted', $surface, self::TEXT];
            $rules[] = ['link-on-' . $short, '--gt-color-link', $surface, self::TEXT];
            $rules[] = ['link-hover-on-' . $short, '--gt-color-link-hover', $surface, self::TEXT];
            $rules[] = ['border-strong-on-' . $short, '--gt-color-border-strong', $surface, self::NON_TEXT];
            $rules[] = ['focus-ring-on-' . $short, '--gt-color-focus-ring', $surface, self::NON_TEXT];
            $rules[] = ['brand-on-' . $short, '--gt-color-brand', $surface, self::NON_TEXT];
        }
        foreach (['', '-hover', '-active'] as $state) {
            $rules[] = ['action-text-on-action-bg' . $state, '--gt-color-action-text', '--gt-color-action-bg' . $state, self::TEXT];
        }
        foreach (['--gt-color-page', '--gt-color-surface'] as $surface) {
            $rules[] = ['action-bg-on-' . substr($surface, strlen('--gt-color-')), '--gt-color-action-bg', $surface, self::NON_TEXT];
        }
        $rules[] = ['action-text-disabled-on-action-bg-disabled', '--gt-color-action-text-disabled', '--gt-color-action-bg-disabled', self::EXEMPT];
        foreach (['success', 'warning', 'danger', 'info'] as $status) {
            $rules[] = [$status . '-text-on-' . $status . '-bg', '--gt-color-' . $status . '-text', '--gt-color-' . $status . '-bg', self::TEXT];
        }

        return $rules;
    }
}
