<?php
declare(strict_types=1);

namespace GouveaTech\DesignSystem;

/**
 * The static part of the stylesheet: a minimal base and a small set of layout and component primitives.
 * It reads semantic tokens only, uses cascade layers so applications override it without specificity
 * fights, and needs no JavaScript. Media queries use the same pixel values as the breakpoint tokens.
 */
final class BaseStyles
{
    private function __construct()
    {
    }

    public static function css(): string
    {
        $md = TokenRegistry::BREAKPOINTS['md'];
        $lg = TokenRegistry::BREAKPOINTS['lg'];

        return strtr(self::TEMPLATE, ['{md}' => $md . 'px', '{lg}' => $lg . 'px']);
    }

    private const TEMPLATE = <<<'CSS'
@layer gt-base, gt-components;

@layer gt-base {
  *,
  *::before,
  *::after {
    box-sizing: border-box;
  }

  html {
    -webkit-text-size-adjust: 100%;
    text-size-adjust: 100%;
  }

  body {
    margin: 0;
    background: var(--gt-color-page);
    color: var(--gt-color-text);
    font-family: var(--gt-font-family-ui);
    font-size: var(--gt-font-size-md);
    font-weight: var(--gt-font-weight-regular);
    line-height: var(--gt-line-height-normal);
    overflow-wrap: break-word;
  }

  h1, h2, h3, h4 {
    margin: 0 0 var(--gt-space-2);
    font-family: var(--gt-font-family-brand);
    font-weight: var(--gt-font-weight-bold);
    line-height: var(--gt-line-height-tight);
    text-wrap: balance;
  }

  h1 { font-size: clamp(var(--gt-font-size-2xl), 1.25rem + 3vw, var(--gt-font-size-3xl)); }
  h2 { font-size: var(--gt-font-size-xl); }
  h3 { font-size: var(--gt-font-size-lg); }
  h4 { font-size: var(--gt-font-size-md); }

  p, ul, ol, dl, figure, pre, table {
    margin: 0 0 var(--gt-space-2);
  }

  p, li, dd {
    max-inline-size: var(--gt-measure);
  }

  a {
    color: var(--gt-color-link);
    text-decoration-thickness: 0.125em;
    text-underline-offset: 0.2em;
  }

  a:hover {
    color: var(--gt-color-link-hover);
  }

  img, svg, video, canvas {
    display: block;
    max-inline-size: 100%;
    block-size: auto;
  }

  code, kbd, pre, samp {
    font-family: var(--gt-font-family-mono);
    font-size: 0.9375em;
  }

  pre {
    overflow-x: auto;
    padding: var(--gt-space-2);
    background: var(--gt-color-surface-sunken);
    border-radius: var(--gt-radius-md);
  }

  hr {
    border: 0;
    border-block-start: 1px solid var(--gt-color-border);
    margin-block: var(--gt-space-4);
  }

  :focus-visible {
    outline: var(--gt-focus-ring-width) solid var(--gt-color-focus-ring);
    outline-offset: var(--gt-focus-ring-offset);
  }

  ::selection {
    background: var(--gt-color-action-bg);
    color: var(--gt-color-action-text);
  }

  @media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
      scroll-behavior: auto !important;
    }
  }

  @media (forced-colors: active) {
    :focus-visible {
      outline-color: Highlight;
    }
  }
}

@layer gt-components {
  input.gt-input:not([type]),
  input.gt-input[type="text"],
  input.gt-input[type="email"],
  input.gt-input[type="password"],
  input.gt-input[type="tel"],
  input.gt-input[type="url"],
  textarea.gt-textarea {
    appearance: none;
  }

  .gt-button:focus-visible {
    outline: var(--gt-focus-ring-width) solid var(--gt-color-focus-ring);
    outline-offset: var(--gt-focus-ring-offset);
  }

  .gt-input:focus-visible,
  .gt-select:focus-visible,
  .gt-textarea:focus-visible {
    outline: none;
    box-shadow: 0 0 0 var(--gt-focus-ring-width) var(--gt-color-focus-ring);
  }

  @media (forced-colors: active) {
    .gt-input:focus-visible,
    .gt-select:focus-visible,
    .gt-textarea:focus-visible {
      outline: var(--gt-focus-ring-width) solid Highlight;
      outline-offset: var(--gt-focus-ring-offset);
      box-shadow: none;
    }
  }

  .gt-visually-hidden {
    position: absolute;
    inline-size: 1px;
    block-size: 1px;
    margin: -1px;
    padding: 0;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
    border: 0;
  }

  .gt-skip-link {
    position: absolute;
    inset-block-start: var(--gt-space-1);
    inset-inline-start: var(--gt-space-1);
    z-index: var(--gt-z-toast);
    padding: var(--gt-space-1) var(--gt-space-2);
    background: var(--gt-color-action-bg);
    color: var(--gt-color-action-text);
    border-radius: var(--gt-radius-md);
    transform: translateY(-300%);
  }

  .gt-skip-link:focus {
    transform: none;
  }

  .gt-container {
    inline-size: min(100% - 2 * var(--gt-gutter), var(--gt-container-xl));
    margin-inline: auto;
  }

  .gt-stack > * + * {
    margin-block-start: var(--gt-space-3);
  }

  .gt-cluster {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--gt-space-2);
  }

  .gt-grid {
    display: grid;
    gap: var(--gt-space-3);
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
  }

  .gt-section {
    padding-block: var(--gt-space-6);
  }

  .gt-card {
    min-inline-size: 0;
    padding: var(--gt-space-3);
    background: var(--gt-color-surface-raised);
    border: 1px solid var(--gt-color-border);
    border-radius: var(--gt-radius-lg);
    box-shadow: var(--gt-shadow-sm);
  }

  .gt-card--elevated {
    box-shadow: var(--gt-shadow-md);
  }

  .gt-media {
    container-type: inline-size;
  }

  .gt-media__body {
    display: grid;
    gap: var(--gt-space-2);
  }

  @container (min-width: 32rem) {
    .gt-media__body {
      grid-template-columns: 8rem 1fr;
      align-items: start;
    }
  }

  .gt-header {
    background: var(--gt-color-surface);
    border-block-end: 1px solid var(--gt-color-border);
  }

  .gt-header__inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--gt-space-2);
    padding-block: var(--gt-space-2);
  }

  .gt-nav ul {
    display: flex;
    flex-wrap: wrap;
    gap: var(--gt-space-1) var(--gt-space-3);
    margin: 0;
    padding: 0;
    list-style: none;
  }

  .gt-nav a {
    display: inline-flex;
    align-items: center;
    min-block-size: var(--gt-touch-target);
  }

  .gt-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: var(--gt-space-1);
    min-block-size: var(--gt-touch-target);
    padding: var(--gt-space-1) var(--gt-space-3);
    border: 2px solid var(--gt-color-action-bg);
    border-radius: var(--gt-radius-md);
    background: var(--gt-color-action-bg);
    color: var(--gt-color-action-text);
    font: inherit;
    font-weight: var(--gt-font-weight-semibold);
    line-height: var(--gt-line-height-tight);
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    transition: background-color var(--gt-duration-fast) ease, border-color var(--gt-duration-fast) ease;
  }

  .gt-button:hover {
    background: var(--gt-color-action-bg-hover);
    border-color: var(--gt-color-action-bg-hover);
    color: var(--gt-color-action-text);
  }

  .gt-button:active {
    background: var(--gt-color-action-bg-active);
    border-color: var(--gt-color-action-bg-active);
  }

  .gt-button--secondary {
    background: transparent;
    color: var(--gt-color-link);
  }

  .gt-button--secondary:hover {
    background: var(--gt-color-surface-sunken);
    border-color: var(--gt-color-action-bg-hover);
    color: var(--gt-color-link-hover);
  }

  .gt-button--secondary:active {
    background: var(--gt-color-surface-sunken);
    border-color: var(--gt-color-action-bg-active);
  }

  .gt-button:disabled,
  .gt-button[aria-disabled="true"] {
    background: var(--gt-color-action-bg-disabled);
    border-color: var(--gt-color-action-bg-disabled);
    color: var(--gt-color-action-text-disabled);
    cursor: not-allowed;
  }

  .gt-field {
    display: grid;
    gap: var(--gt-space-half);
    min-inline-size: 0;
  }

  .gt-field__label {
    font-weight: var(--gt-font-weight-semibold);
  }

  .gt-field__hint {
    color: var(--gt-color-text-muted);
    font-size: var(--gt-font-size-sm);
  }

  .gt-input,
  .gt-select,
  .gt-textarea {
    inline-size: 100%;
    min-block-size: var(--gt-touch-target);
    padding: var(--gt-space-1) var(--gt-space-2);
    border: 1px solid var(--gt-color-border-strong);
    border-radius: var(--gt-radius-md);
    background: var(--gt-color-surface);
    color: var(--gt-color-text);
    font: inherit;
  }

  .gt-input[aria-invalid="true"],
  .gt-select[aria-invalid="true"],
  .gt-textarea[aria-invalid="true"] {
    border-color: var(--gt-color-danger-text);
    border-width: 2px;
  }

  .gt-input:disabled,
  .gt-select:disabled,
  .gt-textarea:disabled {
    background: var(--gt-color-action-bg-disabled);
    color: var(--gt-color-action-text-disabled);
    cursor: not-allowed;
  }

  .gt-alert {
    padding: var(--gt-space-2) var(--gt-space-3);
    border-inline-start: var(--gt-space-1) solid currentColor;
    border-radius: var(--gt-radius-md);
  }

  .gt-alert--success { background: var(--gt-color-success-bg); color: var(--gt-color-success-text); }
  .gt-alert--warning { background: var(--gt-color-warning-bg); color: var(--gt-color-warning-text); }
  .gt-alert--danger { background: var(--gt-color-danger-bg); color: var(--gt-color-danger-text); }
  .gt-alert--info { background: var(--gt-color-info-bg); color: var(--gt-color-info-text); }

  .gt-table-wrap {
    max-inline-size: 100%;
    overflow-x: auto;
    border: 1px solid var(--gt-color-border);
    border-radius: var(--gt-radius-md);
  }

  .gt-table {
    inline-size: 100%;
    margin: 0;
    border-collapse: collapse;
    font-variant-numeric: tabular-nums;
  }

  .gt-table th,
  .gt-table td {
    padding: var(--gt-space-1) var(--gt-space-2);
    border-block-end: 1px solid var(--gt-color-border);
    text-align: start;
    vertical-align: top;
  }

  .gt-table thead th {
    background: var(--gt-color-surface-sunken);
    font-weight: var(--gt-font-weight-semibold);
  }

  .gt-swatch {
    display: block;
    min-block-size: var(--gt-space-6);
    border: 1px solid var(--gt-color-border);
    border-radius: var(--gt-radius-md);
  }

  .gt-footer {
    padding-block: var(--gt-space-4);
    background: var(--gt-color-surface-sunken);
    color: var(--gt-color-text-muted);
  }

  @media (min-width: {md}) {
    .gt-container {
      inline-size: min(100% - 2 * var(--gt-gutter-wide), var(--gt-container-xl));
    }

    .gt-section {
      padding-block: var(--gt-space-8);
    }
  }

  @media (min-width: {lg}) {
    .gt-section--split {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: var(--gt-space-6);
      align-items: start;
    }
  }
}

CSS;
}
