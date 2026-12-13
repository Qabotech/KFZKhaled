import type { AccountAppointment, Customer, FieldErrors } from './types';

/** Error with a German, user-facing message (and field errors for 422). */
export class AccountError extends Error {
    constructor(
        message: string,
        readonly status: number,
        readonly fieldErrors: FieldErrors = {},
    ) {
        super(message);
    }
}

const GENERIC = 'Es ist ein Fehler aufgetreten. Bitte versuchen Sie es später erneut.';

/** Laravel sets XSRF-TOKEN on every account API response; it is sent back as a header. */
function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match?.[1] ? decodeURIComponent(match[1]) : null;
}

/**
 * True if this browser has used the account API (or admin) recently: only
 * those responses set XSRF-TOKEN, and unlike the session cookie it is
 * readable by JS. Lets cookie-free pages (/termin) ask "who is logged in?"
 * without starting a session for guests.
 */
export function hasAccountSession(): boolean {
    return xsrfToken() !== null;
}

async function request<T>(url: string, init: RequestInit = {}, retried = false): Promise<T> {
    const method = (init.method ?? 'GET').toUpperCase();

    // The first request of a visit has no CSRF cookie yet: fetch one.
    if (method !== 'GET' && xsrfToken() === null) {
        await fetch('/konto/api/me', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    }

    let response: Response;
    try {
        response = await fetch(url, {
            ...init,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                ...(init.body ? { 'Content-Type': 'application/json' } : {}),
                ...(method !== 'GET' ? { 'X-XSRF-TOKEN': xsrfToken() ?? '' } : {}),
            },
        });
    } catch {
        throw new AccountError('Keine Verbindung. Bitte prüfen Sie Ihre Internetverbindung.', 0);
    }

    // 419: session/CSRF token expired (e.g. tab left open). Refresh it once and retry.
    if (response.status === 419 && !retried) {
        await fetch('/konto/api/me', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        return request<T>(url, init, true);
    }

    const body = (await response.json().catch(() => ({}))) as Record<string, unknown>;

    if (response.ok) {
        return body as T;
    }

    if (response.status === 422) {
        const errors = (body.errors ?? {}) as Record<string, string[]>;
        const fieldErrors: FieldErrors = {};
        for (const [field, messages] of Object.entries(errors)) {
            fieldErrors[field] ??= messages[0] ?? '';
        }
        throw new AccountError('Bitte prüfen Sie Ihre Angaben.', 422, fieldErrors);
    }

    if (response.status === 429) {
        throw new AccountError('Zu viele Versuche. Bitte warten Sie eine Minute und versuchen Sie es erneut.', 429);
    }

    if (response.status === 401) {
        throw new AccountError('Bitte melden Sie sich an.', 401);
    }

    const message = typeof body.message === 'string' && response.status === 403 ? body.message : GENERIC;
    throw new AccountError(message, response.status);
}

const json = (method: string, data: unknown): RequestInit => ({ method, body: JSON.stringify(data) });

export const accountApi = {
    me: () => request<{ customer: Customer | null }>('/konto/api/me').then((r) => r.customer),

    register: (data: { name: string; email: string; phone: string; password: string; password_confirmation: string; privacy: boolean }) =>
        request<{ customer: Customer }>('/konto/api/registrieren', json('POST', data)).then((r) => r.customer),

    login: (data: { email: string; password: string; remember: boolean }) =>
        request<{ customer: Customer }>('/konto/api/anmelden', json('POST', data)).then((r) => r.customer),

    logout: () => request<unknown>('/konto/api/abmelden', json('POST', {})),

    resendVerification: () => request<{ message: string }>('/konto/api/email/erneut-senden', json('POST', {})).then((r) => r.message),

    forgotPassword: (email: string) =>
        request<{ message: string }>('/konto/api/passwort-vergessen', json('POST', { email })).then((r) => r.message),

    resetPassword: (data: { token: string; email: string; password: string; password_confirmation: string }) =>
        request<{ message: string }>('/konto/api/passwort-neu', json('POST', data)).then((r) => r.message),

    appointments: () => request<{ appointments: AccountAppointment[] }>('/konto/api/termine').then((r) => r.appointments),

    deleteAccount: (password: string) => request<unknown>('/konto/api/konto', json('DELETE', { password })),
};
