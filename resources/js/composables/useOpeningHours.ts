import { onMounted, ref, type Ref } from 'vue';
import { business } from '../data/business';

interface OpeningHoursResponse {
    lines: string[];
    source: 'google' | 'config';
    syncedAt: string | null;
}

/**
 * Opening hours as German display lines. Starts with the static fallback
 * (no empty flash, works if the API fails) and swaps in the live hours
 * from GET /api/opening-hours (synced from Google Maps on the server).
 */
export function useOpeningHours(): Ref<readonly string[]> {
    const lines = ref<readonly string[]>(business.openingHours);

    onMounted(async () => {
        try {
            const response = await fetch('/api/opening-hours', { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                return;
            }
            const data = (await response.json()) as OpeningHoursResponse;
            if (Array.isArray(data.lines) && data.lines.length > 0) {
                lines.value = data.lines;
            }
        } catch {
            // Keep the fallback.
        }
    });

    return lines;
}
