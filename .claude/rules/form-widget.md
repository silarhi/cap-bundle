---
paths:
    - 'src/Form/**'
    - 'templates/form/**'
    - 'tests/Form/**'
    - 'tests/Functional/**'
    - 'assets/src/core.ts'
    - 'assets/src/auto.ts'
    - 'assets/test/core.test.ts'
    - 'assets/test/auto.test.ts'
    - 'docs/src/content/docs/guides/form-type.md'
    - 'docs/src/content/docs/guides/content-security-policy.md'
    - 'docs/src/content/docs/reference/form-type.mdx'
---

# Form widget: rendering modes and script loading

- **The widget posts the token itself.** `<cap-widget>` replaces its light DOM with
  `<input type="hidden" name="<data-cap-hidden-field-name>">` when it connects: the template sets that name to the
  field's `full_name`, so the checkbox mode needs no JavaScript of ours to submit. Never render the input inside it.
- **Invisible mode is a hidden input, not a hidden widget.** `<cap-widget>`'s shadow CSS sets `:host { display:
inline-block }`, which beats the `hidden` attribute, and inline styles break strict CSPs. The input is solved with
  Cap's programmatic mode (`new Cap()`), whose hidden widget lives on `<html>`: `createInvisibleCap()` removes those
  of inputs no longer in the page.
- **Floating mode is a hidden wrapper.** `<div data-silarhi-cap-floating hidden>` around the widget (its own
  `display` beats `hidden`); the submit handling unhides it, places it with `position: absolute` through the CSSOM
  (CSP-safe, unlike a style attribute) next to the submitter, solves, hides it 500 ms after. Never `required`: the
  browser refuses to submit a form whose required control is not focusable. Cap's `cap-floating.js` is not used.
- **Script loading**: the form renders `<script type="module" src="/bundles/silarhicap/cap.js">`. Modules run once per
  page however many times they are inserted (Turbo re-inserts body scripts on each visit). It imports `widget.script`
  itself, after `configure()`, because the widget reads `window.CAP_CSS_NONCE` when it connects.
