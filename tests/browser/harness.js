/* Loads each demo page in an iframe of an exact width and reports layout overflow and computed styles. */
(async () => {
  const widths = [1920, 1440, 1366, 1280, 1024, 768, 390];
  const spec = JSON.parse(decodeURIComponent(location.hash.slice(1)));
  const stage = document.getElementById('stage');
  const results = [];

  const load = (url, width) => new Promise((resolve) => {
    const frame = document.createElement('iframe');
    frame.style.width = width + 'px';
    frame.style.height = '900px';
    frame.style.border = '0';
    frame.addEventListener('load', () => resolve(frame));
    frame.src = url;
    stage.appendChild(frame);
  });

  for (const page of spec.pages) {
    for (const width of widths) {
      const frame = await load(page.url, width);
      const doc = frame.contentDocument;
      const root = doc.documentElement;
      const view = frame.contentWindow;
      const viewport = root.clientWidth;
      const offenders = [];
      for (const element of doc.body.querySelectorAll('*')) {
        const box = element.getBoundingClientRect();
        if (box.width === 0 || box.right <= viewport + 0.5) continue;
        let clipped = false;
        for (let node = element.parentElement; node && node !== doc.body; node = node.parentElement) {
          const overflow = view.getComputedStyle(node).overflowX;
          if (overflow === 'auto' || overflow === 'scroll' || overflow === 'hidden') { clipped = true; break; }
        }
        if (!clipped) offenders.push(element.tagName.toLowerCase() + (element.className ? '.' + String(element.className).split(' ')[0] : ''));
      }
      const style = (selector, property) => {
        const element = doc.querySelector(selector);
        return element ? view.getComputedStyle(element)[property] : null;
      };
      const focusSeed = doc.querySelector('.gt-input');
      focusSeed?.focus();
      if (focusSeed) await new Promise((resolve) => view.requestAnimationFrame(() => resolve()));
      const inputFocusVisible = focusSeed?.matches(':focus-visible') === true ? 'true' : 'false';
      const inputField = focusSeed?.closest('.gt-field');
      const inputFieldFocusStyle = inputField ? view.getComputedStyle(inputField) : null;
      const inputFocusFieldWithin = inputField?.matches(':focus-within') === true ? 'true' : 'false';
      const inputFieldOutlineStyle = inputFieldFocusStyle?.outlineStyle ?? '';
      const inputFieldOutlineWidth = inputFieldFocusStyle?.outlineWidth ?? '';
      const inputFieldOutlineOffset = inputFieldFocusStyle?.outlineOffset ?? '';
      const inputFieldOutlineColor = inputFieldFocusStyle?.outlineColor ?? '';
      const inputFieldFocusRingToken = inputField ? view.getComputedStyle(inputField).getPropertyValue('--gt-color-focus-ring').trim() : '';
      const inputFieldFocusRules = [];
      const inspectFieldRules = (rules) => {
        for (const rule of rules) {
          if (typeof rule.selectorText === 'string' && inputField?.matches(rule.selectorText)) {
            inputFieldFocusRules.push({
              selector: rule.selectorText,
              outline: rule.style.getPropertyValue('outline'),
              outlineColor: rule.style.getPropertyValue('outline-color'),
              outlineOffset: rule.style.getPropertyValue('outline-offset'),
            });
          }
          if (rule.cssRules) inspectFieldRules(rule.cssRules);
        }
      };
      for (const sheet of doc.styleSheets) {
        try { inspectFieldRules(sheet.cssRules); } catch { /* Cross-origin stylesheets are not inspected. */ }
      }
      const focusTarget = doc.querySelector('a.gt-button[href]');
      focusTarget?.focus();
      const focusStyle = focusTarget ? view.getComputedStyle(focusTarget) : null;
      results.push({
        page: page.name,
        width,
        viewport,
        scrollWidth: Math.max(root.scrollWidth, doc.body.scrollWidth),
        overflow: Math.max(root.scrollWidth, doc.body.scrollWidth) > viewport,
        offenders: offenders.slice(0, 5),
        stylesheetsApplied: doc.styleSheets.length,
        computed: {
          bodyBackground: style('body', 'backgroundColor'),
          bodyColor: style('body', 'color'),
          buttonBackground: style('.gt-button', 'backgroundColor'),
          disabledBackground: style('.gt-button[disabled]', 'backgroundColor'),
          buttonRadius: style('.gt-button', 'borderTopLeftRadius'),
          colorScheme: view.getComputedStyle(root).colorScheme,
          h1Font: style('h1', 'fontFamily'),
          focusWidthToken: view.getComputedStyle(root).getPropertyValue('--gt-focus-ring-width').trim(),
          focusVisible: focusTarget?.matches(':focus-visible') === true ? 'true' : 'false',
          focusOutlineStyle: focusStyle?.outlineStyle ?? '',
          focusOutlineWidth: focusStyle?.outlineWidth ?? '',
          focusOutlineOffset: focusStyle?.outlineOffset ?? '',
          focusOutlineColor: focusStyle?.outlineColor ?? '',
          inputFocusVisible,
          inputFocusFieldWithin,
          inputFieldOutlineStyle,
          inputFieldOutlineWidth,
          inputFieldOutlineOffset,
          inputFieldOutlineColor,
          inputFieldFocusRingToken,
          inputFieldFocusRules: JSON.stringify(inputFieldFocusRules),
          focusRingToken: view.getComputedStyle(root).getPropertyValue('--gt-color-focus-ring').trim(),
          focusOffsetToken: view.getComputedStyle(root).getPropertyValue('--gt-focus-ring-offset').trim(),
          forcedColors: view.matchMedia('(forced-colors: active)').matches ? 'active' : 'none',
          userAgent: view.navigator.userAgent,
        },
      });
      frame.remove();
    }
  }
  document.getElementById('result').textContent = JSON.stringify(results);
})();
