/**
 * Everything a challenge needs once it is in the page: the submit handling, the adapters CapType lists, the widget
 * settings and the widget script. What the Stimulus controller and the bundle's script do, for any other way of
 * reacting to elements that show up (a listener library, Alpine, htmx...). Idempotent: call it for each challenge.
 */
export declare function connect(element: HTMLElement): void;
declare global {
  interface Window {
    CAP_CUSTOM_FETCH?: typeof fetch;
    CAP_CUSTOM_WASM_URL?: string;
    CAP_CUSTOM_HASHWX_URL?: string;
    CAP_PAKO_URL?: string;
    CAP_CSS_NONCE?: string;
    CAP_SCRIPT_NONCE?: string;
    CAP_ISOLATE?: boolean;
    CAP_LANG?: string;
    CAP_DISABLE_HAPTICS?: boolean;
    CAP_DISABLE_WIDGET_REF?: boolean;
    CAP_DONT_SKIP_REDEFINE?: boolean;
    CAP_DEBUG?: boolean;
    CAP_SILENT?: boolean;
    Cap: typeof Cap;
  }
}
interface CapProgressEventDetail {
  progress: number;
}
interface CapSolveEventDetail {
  token: string;
}
type CapErrorCode = "missing_endpoint" | "network_error" | "challenge_parse_error" | "challenge_unsupported" | "solve_failed" | "instr_timeout" | "instr_blocked" | "instr_csp_blocked" | "instr_natives_tampered" | "instr_env_failed" | "instr_script_failed" | "redeem_failed" | "invalid_solution" | "invalid_expires" | "unknown";
interface CapErrorEventDetail {
  isCap: boolean;
  code: CapErrorCode;
  message: string;
  reference?: string;
}
interface CapProgressEvent extends CustomEvent {
  detail: CapProgressEventDetail;
}
interface CapSolveEvent extends CustomEvent {
  detail: CapSolveEventDetail;
}
interface CapErrorEvent extends CustomEvent {
  detail: CapErrorEventDetail;
}
interface CapResetEvent extends CustomEvent {
  detail: Record<string, never>;
}
interface SolveResult {
  success: boolean;
  token: string;
}
interface CapConfig {
  apiEndpoint?: string;
  action?: string;
  "data-cap-api-endpoint"?: string;
  "data-cap-action"?: string;
  "data-cap-worker-count"?: string | number;
  "data-cap-hidden-field-name"?: string;
  "data-cap-lang"?: string;
  "data-cap-i18n-initial-state"?: string;
  "data-cap-i18n-group-aria-label"?: string;
  "data-cap-i18n-verifying-label"?: string;
  "data-cap-i18n-solved-label"?: string;
  "data-cap-i18n-error-label"?: string;
  "data-cap-i18n-verify-aria-label"?: string;
  "data-cap-i18n-verifying-aria-label"?: string;
  "data-cap-i18n-verified-aria-label"?: string;
  "data-cap-i18n-error-aria-label"?: string;
  "data-cap-i18n-wasm-disabled"?: string;
  "data-cap-i18n-required-label"?: string;
  "data-cap-i18n-troubleshooting-label"?: string;
  "data-cap-i18n-csp-error-label"?: string;
  "data-cap-i18n-blocked-label"?: string;
  "data-cap-i18n-instr-error-label"?: string;
  "data-cap-i18n-unavailable-label"?: string;
  "data-cap-i18n-slow-label"?: string;
  "data-cap-i18n-retry-label"?: string;
  "data-cap-i18n-verify-again-label"?: string;
  "data-cap-i18n-expired-label"?: string;
  "data-cap-i18n-offline-label"?: string;
  "data-cap-i18n-timeout-label"?: string;
  "data-cap-i18n-failed-label"?: string;
  "data-cap-i18n-expired-aria-label"?: string;
  "data-cap-troubleshooting-url"?: string;
  "data-cap-theme"?: "light" | "dark";
  "data-cap-disable-haptics"?: boolean | "";
  required?: boolean | "";
  onsolve?: string;
  onprogress?: string;
  onreset?: string;
  onerror?: string;
}
interface CapWidget extends HTMLElement {
  readonly token: string | null;
  readonly tokenValue: string | null;
  solve(options?: {
    action?: string;
  }): Promise<SolveResult>;
  reset(): void;
  setWorkersCount(workers: number): void;
  addEventListener(type: "progress", listener: (event: CapProgressEvent) => void): void;
  addEventListener(type: "solve", listener: (event: CapSolveEvent) => void): void;
  addEventListener(type: "error", listener: (event: CapErrorEvent) => void): void;
  addEventListener(type: "reset", listener: (event: CapResetEvent) => void): void;
  addEventListener(type: string, listener: EventListener): void;
  removeEventListener(type: "progress", listener: (event: CapProgressEvent) => void): void;
  removeEventListener(type: "solve", listener: (event: CapSolveEvent) => void): void;
  removeEventListener(type: "error", listener: (event: CapErrorEvent) => void): void;
  removeEventListener(type: "reset", listener: (event: CapResetEvent) => void): void;
  removeEventListener(type: string, listener: EventListener): void;
}
declare class Cap {
  readonly widget: CapWidget;
  readonly token: string | null;
  constructor(config?: CapConfig, el?: CapWidget);
  solve(options?: {
    action?: string;
  }): Promise<SolveResult>;
  reset(): void;
  addEventListener(type: "progress", listener: (event: CapProgressEvent) => void): void;
  addEventListener(type: "solve", listener: (event: CapSolveEvent) => void): void;
  addEventListener(type: "error", listener: (event: CapErrorEvent) => void): void;
  addEventListener(type: "reset", listener: (event: CapResetEvent) => void): void;
  addEventListener(type: string, listener: EventListener): void;
}
declare global {
  interface HTMLElementTagNameMap {
    "cap-widget": CapWidget;
  }
}
/**
 * Glue between CapType and the Cap widget, whatever brings the form to the page (a full page load, Turbo, htmx, any
 * SPA): listeners delegated to the document, so there is nothing to mount or unmount per form. Nothing here knows a
 * framework: the adapters (adapters/) add what one needs, such as forgetting the tokens Turbo submitted.
 */
/** The elements CapType renders: `data-silarhi-cap="checkbox"` on a `<cap-widget>`, `"invisible"` on a hidden input. */
export declare const SELECTOR = "[data-silarhi-cap]";
type CapWidgetElement = CapWidget;
/** A challenge CapType renders: a `<cap-widget>`, or the hidden input of an invisible one. */
type CapField = CapWidgetElement | HTMLInputElement;
/** The detail of `cap:solving` and `cap:solved`, dispatched on the form: the challenges it solves. */
interface CapSolveDetail {
  fields: CapField[];
}
/** The detail of `cap:failed`: the error of the first challenge that failed, as Cap words it, null without one. */
interface CapFailedDetail extends CapSolveDetail {
  error: string | null;
}
/** The detail of `cap:progress`, dispatched on the form of the challenge (on the challenge outside a form). */
interface CapProgressDetail {
  field: CapField;
  /** From 0 to 100. */
  progress: number;
}
/**
 * Listens to the document for the forms protected by Cap. Idempotent: call it as often as you like.
 */
export declare function install(): void;
/**
 * Copies the widget settings CapType renders on the element (`data-silarhi-cap-*`) to the globals the widget reads.
 * The first one wins: they are application-wide, and the nonce of the first page is the one its CSP accepts.
 */
export declare function configure(element: HTMLElement): void;
/**
 * Loads the widget script CapType points to (`data-silarhi-cap-script`: by default the copy the bundle ships), unless
 * `<cap-widget>` is defined already because the application imported cap-widget itself. Call configure() first: the
 * widget reads its globals as it loads.
 */
export declare function loadWidget(element: HTMLElement): void;
/**
 * Solves the challenges of a form (or a single challenge) that have no token yet.
 *
 * Resolves false when one failed: the widget shows why, an invisible challenge stays empty.
 */
export declare function solve(target: Element): Promise<boolean>;
/**
 * Forgets the tokens of a form, a field or the whole document. The Turbo adapter resets them for you; call it after
 * submitting a form with fetch() yourself and keeping it on the page, as a token is single-use.
 */
export declare function reset(target: Element | Document): void;
/**
 * The token of a challenge, an empty string when it has none: for adapters that send it themselves.
 */
export declare function tokenOf(field: Element): string;
export type { CapFailedDetail, CapField, CapProgressDetail, CapSolveDetail, CapWidgetElement };