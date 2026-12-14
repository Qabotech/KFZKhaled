import type {
    BookingPayload,
    BookingResult,
    BootstrapData,
    CancelRecap,
    DayAvailability,
    FieldErrors,
    Slot,
} from './types';

/** Error with a German, user-facing message (and field errors for 422). */
export class ApiError extends Error {
    constructor(
        message: string,
        readonly status: number,
        readonly fieldErrors: FieldErrors = {},
    ) {
        super(message);
    }
}

const GENERIC = 'Es ist ein Fehler aufgetreten. Bitte versuchen Sie es später erneut oder rufen Sie uns an.';

async function request<T>(url: string, init: RequestInit = {}): Promise<T> {
    let response: Response;

    try {
        response = await fetch(url, {
            ...init,
            // FormData sets its own multipart Content-Type (with boundary).
            headers: { Accept: 'application/json', ...(init.body && !(init.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}) },
        });
    } catch (error) {
        // A deliberately aborted request (newer one started) is not a connection problem.
        if ((error as Error).name === 'AbortError') {
            throw error;
        }
        throw new ApiError('Keine Verbindung. Bitte prüfen Sie Ihre Internetverbindung.', 0);
    }

    const body = (await response.json().catch(() => ({}))) as Record<string, unknown>;

    if (response.ok) {
        return body as T;
    }

    if (response.status === 422) {
        const errors = (body.errors ?? {}) as Record<string, string[]>;
        const fieldErrors: FieldErrors = {};
        for (const [field, messages] of Object.entries(errors)) {
            // "services.0" → "services"
            const key = field.split('.')[0] ?? field;
            fieldErrors[key] ??= messages[0] ?? '';
        }
        throw new ApiError('Bitte prüfen Sie Ihre Angaben.', 422, fieldErrors);
    }

    if (response.status === 413) {
        throw new ApiError('Die hochgeladene Datei ist zu groß. Bitte wählen Sie eine kleinere Datei (höchstens 10 MB).', 413, {
            vehicle_registration: 'Der Fahrzeugschein darf höchstens 10 MB groß sein.',
        });
    }

    if (response.status === 429) {
        throw new ApiError('Zu viele Anfragen. Bitte warten Sie eine Minute und versuchen Sie es erneut.', 429);
    }

    if (response.status === 404) {
        throw new ApiError('Der Termin wurde nicht gefunden.', 404);
    }

    const message = typeof body.message === 'string' && response.status === 409 ? body.message : GENERIC;
    throw new ApiError(message, response.status);
}

/** JSON normally; multipart only when a Fahrzeugschein is attached. */
function bookingBody(payload: BookingPayload): string | FormData {
    if (!payload.vehicle_registration) {
        return JSON.stringify(payload);
    }
    const form = new FormData();
    for (const [key, value] of Object.entries(payload)) {
        if (Array.isArray(value)) {
            value.forEach((item) => form.append(`${key}[]`, String(item)));
        } else if (value instanceof File) {
            form.append(key, value, value.name);
        } else if (typeof value === 'boolean') {
            form.append(key, value ? '1' : '0');
        } else if (value !== undefined) {
            form.append(key, String(value));
        }
    }
    return form;
}

function availabilityQuery(key: 'date' | 'month', value: string, serviceIds: number[]): string {
    const params = new URLSearchParams({ [key]: value });
    serviceIds.forEach((id) => params.append('services[]', String(id)));
    return params.toString();
}

export const bookingApi = {
    bootstrap: () => request<BootstrapData>('/api/appointments/bootstrap'),

    days: (month: string, serviceIds: number[]) =>
        request<{ days: DayAvailability[] }>(`/api/appointments/days?${availabilityQuery('month', month, serviceIds)}`).then((r) => r.days),

    slots: (date: string, serviceIds: number[], signal?: AbortSignal) =>
        request<{ slots: Slot[] }>(`/api/appointments/slots?${availabilityQuery('date', date, serviceIds)}`, { signal }).then((r) => r.slots),

    book: (payload: BookingPayload) =>
        request<BookingResult>('/api/appointments', { method: 'POST', body: bookingBody(payload) }),

    lookup: (token: string) => request<CancelRecap>(`/api/appointments/by-token/${encodeURIComponent(token)}`),

    cancel: (token: string) =>
        request<CancelRecap>(`/termin/${encodeURIComponent(token)}/stornieren`, { method: 'POST', body: '{}' }),
};
