---
paths:
    - 'assets/src/**'
    - 'assets/test/**'
    - 'assets/e2e/**'
    - 'assets/dist/**'
    - 'assets/scripts/**'
    - 'assets/package.json'
    - 'assets/tsconfig.json'
    - 'assets/tsdown.config.ts'
    - 'assets/vitest.config.ts'
    - 'assets/playwright.config.ts'
    - 'assets/biome.json'
    - 'public/cap.js'
    - 'docs/src/content/docs/guides/javascript.md'
    - 'docs/src/content/docs/guides/turbo.md'
    - 'docs/src/content/docs/reference/javascript.mdx'
---

# JavaScript companion (@silarhi/cap-bundle)

## Layout

```
assets/
├── src/core.ts              # install(), configure(), loadWidget(), solve(), reset(): listeners delegated to the
│                            #   document. Knows no framework: anything Turbo-specific (or htmx...) goes in an adapter
├── src/connect.ts           # connect(): install + adapters + configure + loadWidget (imports the URL of
│                            #   data-silarhi-cap-script, not the npm package), for any listener library
├── src/controller.ts        # Stimulus controller (silarhi--cap-bundle--cap): connect() on connect
├── src/adapters/            # Opt-in framework adapters: turbo.ts (installTurbo), live.ts (installLive),
│                            #   index.ts (installAdapters: data-silarhi-cap-adapters, from cap.adapters)
├── src/auto.ts              # Built to public/cap.js: install + connect() of the first challenge
├── scripts/copy-widget.mjs  # Run by `pnpm build`: copies cap-widget and @cap.js/wasm to public/widget/, fails when
│                            #   the WASM version cap-widget expects is not the one installed
├── src/index.ts             # npm entry (@silarhi/cap-bundle)
├── dist/                    # Built, committed: StimulusBundle, AssetMapper and bundlers read it
└── test/                    # Vitest (jsdom) with fake <cap-widget> and Cap
public/cap.js                # Built, committed: assets:install copies public/ to public/bundles/silarhicap/
public/widget/               # Built, committed: cap.min.js, cap_wasm_bg.wasm, hashwx.wasm, their LICENSE
```

## Architecture

- **Framework-agnostic core, opt-in adapters.** `core.ts` only uses the DOM and browser events. A framework's needs
  live in `adapters/<name>.ts` (an idempotent `install<Name>()`, its own `Symbol.for()` guard), registered by name in
  `adapters/index.ts` and in the `enumPrototype()` of `cap.adapters`, exported as `@silarhi/cap-bundle/<name>`.
- **Delegation, not lifecycles.** `install()` adds one capture-phase `submit` listener to the document: it sees forms
  Turbo Drive, Turbo Frames or any SPA inserted, before Turbo and the application's listeners. It stops the event,
  solves, then `requestSubmit(submitter)`. A failed solve submits all the same (once, through `bypassedForms`) so that
  the server answers with its error. `Symbol.for('@silarhi/cap-bundle')` keeps it idempotent across copies of the
  module (public/cap.js and an application bundle).
- **Events**: `cap:solving` / `cap:solved` / `cap:failed` on the form with `{ fields }` (and `error`, from the
  widget's `error` events), `cap:progress` forwarded from the widget's `progress` (a capture listener on the document
  for widgets, the `Cap` instance for invisible inputs, whose widget lives on `<html>`).
- **`solve()` returns at once while a solve is running** (the visitor clicked): `solveWidget()` waits for the widget's
  `solve` / `error` events instead of the promise.
- **Live Components validate on every re-render** (`ComponentWithFormTrait::submitFormOnRender()` submits the whole
  form): a token in the component's data is redeemed by the next re-render. The live adapter keeps it out (CapType
  adds `data-live-ignore`, no `change` event is ever dispatched), `set(model, token, false)` it on submit so that it
  rides with the action request only, and resets it, in the DOM and the data, when `set()`'s promise resolves.
- **Tokens are single-use**: the core clears them on a bfcache `pageshow`; the Turbo adapter on `turbo:submit-end`
  and `turbo:before-cache`.
- **`exports` of `assets/package.json` keep `./package.json` and `./dist/*`**: Symfony Reprise and
  `@symfony/stimulus-bridge` resolve `<package>/package.json`, then `<package>/<main of the controller>`; without
  them the build fails with "cannot find @silarhi/cap-bundle/package.json".

## Conventions

- TypeScript: Biome (4 spaces, single quotes, no semicolons, 120 columns)
