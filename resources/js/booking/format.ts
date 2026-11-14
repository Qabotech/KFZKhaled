/** German display formatting for the booking flow. */

const euro = new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR', minimumFractionDigits: 0, maximumFractionDigits: 2 });

export function formatPrice(price: number | null): string | null {
    return price === null ? null : `ab ${euro.format(price)}`;
}

export function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    if (hours === 0) {
        return `ca. ${rest} Min.`;
    }
    return rest === 0 ? `ca. ${hours} Std.` : `ca. ${hours} Std. ${rest} Min.`;
}

/** "YYYY-MM-DD" → Date at local noon (avoids DST/off-by-one issues for date-only values). */
export function parseDate(date: string): Date {
    const [y = 1970, m = 1, d = 1] = date.split('-').map(Number);
    return new Date(y, m - 1, d, 12);
}

/** "2027-03-18" → "Donnerstag, 18. März 2027" */
export function formatLongDate(date: string): string {
    return parseDate(date).toLocaleDateString('de-DE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
}

/**
 * ISO timestamp from the API ("2027-03-18T10:00:00+01:00") → wall-clock
 * parts as sent by the server (shop timezone), independent of the browser's
 * timezone.
 */
export function splitIso(iso: string): { date: string; time: string } {
    return { date: iso.slice(0, 10), time: iso.slice(11, 16) };
}
