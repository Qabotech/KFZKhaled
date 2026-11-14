/**
 * Consent manager (framework-agnostic).
 *
 * - Stores a versioned consent record in localStorage. Storing the visitor's
 *   own choice is strictly necessary (§ 25 Abs. 2 Nr. 2 TTDSG), so it needs no consent.
 * - Exposes hasConsent(category) and onConsentChange(cb).
 * - Loads third-party scripts only after their category is granted (loadScript).
 * - Keeps a local consent log (no backend endpoint exists; see COOKIE_SETUP.md).
 *
 * Nothing optional is granted by default: until the visitor decides, every
 * optional category is false.
 */

export const CATEGORIES = ['notwendig', 'statistik', 'marketing', 'praeferenzen'] as const;
export type ConsentCategory = (typeof CATEGORIES)[number];
export type OptionalCategory = Exclude<ConsentCategory, 'notwendig'>;
export const OPTIONAL_CATEGORIES: readonly OptionalCategory[] = ['statistik', 'marketing', 'praeferenzen'];

export type ConsentChoices = Record<ConsentCategory, boolean>;
export type ConsentAction = 'accept_all' | 'reject_all' | 'save' | 'gate';

export interface ConsentRecord {
    /** Shape of this record. Bump when the structure changes. */
    schema: 1;
    /** Bump POLICY_VERSION when purposes/services change: everyone is asked again. */
    policyVersion: number;
    id: string;
    timestamp: string;
    choices: ConsentChoices;
}

export interface ConsentLogEntry {
    id: string;
    timestamp: string;
    action: ConsentAction;
    policyVersion: number;
    choices: ConsentChoices;
}

export interface ScriptSpec {
    category: OptionalCategory;
    src: string;
    /** Prevents loading the same script twice. Defaults to src. */
    id?: string;
    attributes?: Record<string, string>;
}

const STORAGE_KEY = 'kfz-consent';
const LOG_KEY = 'kfz-consent-log';
const SCHEMA = 1;
export const POLICY_VERSION = 1;
const MAX_AGE_MS = 365 * 24 * 60 * 60 * 1000; // ask again after 12 months
const MAX_LOG_ENTRIES = 20;

type ConsentListener = (choices: ConsentChoices, decided: boolean) => void;

const listeners = new Set<ConsentListener>();
const settingsListeners = new Set<() => void>();
const pendingScripts: ScriptSpec[] = [];
const loadedScriptIds = new Set<string>();
const categoriesWithLoadedScripts = new Set<OptionalCategory>();

let record: ConsentRecord | null = readRecord();

// ---------------------------------------------------------------- storage

function storage(): Storage | null {
    try {
        return window.localStorage;
    } catch {
        return null; // e.g. blocked storage: consent then lives in memory for this page view
    }
}

function readRecord(): ConsentRecord | null {
    try {
        const raw = storage()?.getItem(STORAGE_KEY);
        if (!raw) {
            return null;
        }

        const parsed = JSON.parse(raw) as Partial<ConsentRecord>;
        const valid =
            parsed.schema === SCHEMA &&
            parsed.policyVersion === POLICY_VERSION &&
            typeof parsed.timestamp === 'string' &&
            Date.now() - Date.parse(parsed.timestamp) < MAX_AGE_MS &&
            typeof parsed.choices === 'object' &&
            parsed.choices !== null;

        if (!valid) {
            return null; // outdated or unknown → ask again
        }

        return { ...(parsed as ConsentRecord), choices: normalise(parsed.choices as Partial<ConsentChoices>) };
    } catch {
        return null;
    }
}

function writeRecord(next: ConsentRecord): void {
    try {
        storage()?.setItem(STORAGE_KEY, JSON.stringify(next));
    } catch {
        // storage full or blocked: keep the in-memory record
    }
}

function appendLog(entry: ConsentLogEntry): void {
    try {
        const store = storage();
        if (!store) {
            return;
        }
        const log = JSON.parse(store.getItem(LOG_KEY) ?? '[]') as ConsentLogEntry[];
        log.push(entry);
        store.setItem(LOG_KEY, JSON.stringify(log.slice(-MAX_LOG_ENTRIES)));
    } catch {
        // ignore: the log is best effort
    }
}

function normalise(choices: Partial<ConsentChoices>): ConsentChoices {
    return {
        notwendig: true,
        statistik: choices.statistik === true,
        marketing: choices.marketing === true,
        praeferenzen: choices.praeferenzen === true,
    };
}

function newId(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
        return crypto.randomUUID();
    }
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
}

// ---------------------------------------------------------------- public API

/** Current choices; all optional categories false until the visitor decides. */
export function getChoices(): ConsentChoices {
    return record ? { ...record.choices } : normalise({});
}

/** True once the visitor has made a (still valid) decision. */
export function hasDecided(): boolean {
    return record !== null;
}

export function hasConsent(category: ConsentCategory): boolean {
    if (category === 'notwendig') {
        return true;
    }
    return record?.choices[category] === true;
}

/** Called after every change. Returns an unsubscribe function. */
export function onConsentChange(callback: ConsentListener): () => void {
    listeners.add(callback);
    return () => listeners.delete(callback);
}

export function setConsent(choices: Partial<Record<OptionalCategory, boolean>>, action: ConsentAction): void {
    const next: ConsentRecord = {
        schema: SCHEMA,
        policyVersion: POLICY_VERSION,
        id: record?.id ?? newId(),
        timestamp: new Date().toISOString(),
        choices: normalise(choices),
    };

    record = next;
    writeRecord(next);
    appendLog({ id: next.id, timestamp: next.timestamp, action, policyVersion: POLICY_VERSION, choices: next.choices });

    const snapshot = getChoices();
    listeners.forEach((listener) => listener(snapshot, true));
    flushPendingScripts();

    // A script that already ran cannot be unloaded. If its category was
    // withdrawn, reload so the page starts again without it.
    const withdrawnLoaded = [...categoriesWithLoadedScripts].some((category) => !next.choices[category]);
    if (withdrawnLoaded) {
        window.location.reload();
    }
}

export function acceptAll(): void {
    setConsent({ statistik: true, marketing: true, praeferenzen: true }, 'accept_all');
}

export function rejectAll(): void {
    setConsent({ statistik: false, marketing: false, praeferenzen: false }, 'reject_all');
}

/** Grants one category in addition to the current choices (e.g. "Karte laden"). */
export function grant(category: OptionalCategory): void {
    const current = getChoices();
    setConsent({ statistik: current.statistik, marketing: current.marketing, praeferenzen: current.praeferenzen, [category]: true }, 'gate');
}

/** Reopens the consent banner (e.g. footer link "Cookie-Einstellungen"). */
export function openConsentSettings(): void {
    settingsListeners.forEach((listener) => listener());
}

export function onOpenConsentSettings(callback: () => void): () => void {
    settingsListeners.add(callback);
    return () => settingsListeners.delete(callback);
}

/** Local consent log (newest last). */
export function getConsentLog(): ConsentLogEntry[] {
    try {
        return JSON.parse(storage()?.getItem(LOG_KEY) ?? '[]') as ConsentLogEntry[];
    } catch {
        return [];
    }
}

// ---------------------------------------------------------------- script gating

/**
 * Registers a third-party script. It is injected only when (and as soon as)
 * its category is granted; until then nothing is requested.
 */
export function loadScript(spec: ScriptSpec): void {
    if (hasConsent(spec.category)) {
        inject(spec);
    } else if (!pendingScripts.some((pending) => (pending.id ?? pending.src) === (spec.id ?? spec.src))) {
        pendingScripts.push(spec);
    }
}

function flushPendingScripts(): void {
    for (let index = pendingScripts.length - 1; index >= 0; index--) {
        const spec = pendingScripts[index];
        if (spec && hasConsent(spec.category)) {
            pendingScripts.splice(index, 1);
            inject(spec);
        }
    }
}

function inject(spec: ScriptSpec): void {
    const id = spec.id ?? spec.src;
    if (loadedScriptIds.has(id)) {
        return;
    }

    const script = document.createElement('script');
    script.src = spec.src;
    script.async = true;
    script.dataset.consentCategory = spec.category;
    Object.entries(spec.attributes ?? {}).forEach(([name, value]) => script.setAttribute(name, value));
    document.head.appendChild(script);

    loadedScriptIds.add(id);
    categoriesWithLoadedScripts.add(spec.category);
}
