import { onMounted, ref, type Ref } from 'vue';
import { business } from '../data/business';

/**
 * Opening hours as German display lines. Starts with the static fallback
 * (no empty flash, works if the API fails) and swaps in the current hours
 * from GET /api/opening-hours (edited in /admin/oeffnungszeiten).
 */
export function useOpeningHours(): Ref<readonly string[]> {
    const lines = ref<readonly string[]>(business.openingHours);

    onMounted(async () => {
        try {
            const response = await fetch('/api/opening-hours', { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                return;
            }
            const data = (await response.json()) as { lines?: unknown };
            if (Array.isArray(data.lines) && data.lines.length > 0 && data.lines.every((line) => typeof line === 'string')) {
                lines.value = data.lines as string[];
            }
        } catch {
            // Keep the fallback.
        }
    });

    return lines;
}
