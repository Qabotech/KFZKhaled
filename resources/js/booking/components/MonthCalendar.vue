<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { parseDate } from '../format';

/**
 * Accessible month grid (no date library). Keyboard: arrows move by day/week,
 * Home/End to week start/end, PageUp/PageDown by month, Enter/Space selects.
 * Unavailable days stay focusable (aria-disabled) so keyboard users can move
 * through them.
 */
const props = defineProps<{
    month: string; // YYYY-MM
    selected: string | null;
    minDate: string;
    maxDate: string;
    /** date → bookable; missing = unknown (still loading) */
    bookable: Record<string, boolean>;
    loading: boolean;
}>();

const emit = defineEmits<{ select: [date: string]; 'update:month': [month: string] }>();

const WEEKDAYS = [
    ['Mo', 'Montag'],
    ['Di', 'Dienstag'],
    ['Mi', 'Mittwoch'],
    ['Do', 'Donnerstag'],
    ['Fr', 'Freitag'],
    ['Sa', 'Samstag'],
    ['So', 'Sonntag'],
] as const;

const pad = (n: number) => String(n).padStart(2, '0');
const iso = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
function addDays(date: string, days: number): string {
    const d = parseDate(date);
    d.setDate(d.getDate() + days);
    return iso(d);
}
function addMonths(month: string, months: number): string {
    const d = parseDate(`${month}-01`);
    d.setMonth(d.getMonth() + months);
    return iso(d).slice(0, 7);
}

const monthLabel = computed(() =>
    parseDate(`${props.month}-01`).toLocaleDateString('de-DE', { month: 'long', year: 'numeric' }),
);

/** Weeks (Mon–Sun) covering the month; null = padding cell. */
const weeks = computed(() => {
    const first = parseDate(`${props.month}-01`);
    const offset = (first.getDay() + 6) % 7; // Monday = 0
    const daysInMonth = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
    const cells: (string | null)[] = Array.from({ length: offset }, () => null);
    for (let day = 1; day <= daysInMonth; day++) {
        cells.push(`${props.month}-${pad(day)}`);
    }
    while (cells.length % 7 !== 0) {
        cells.push(null);
    }
    const rows: (string | null)[][] = [];
    for (let i = 0; i < cells.length; i += 7) {
        rows.push(cells.slice(i, i + 7));
    }
    return rows;
});

const canPrev = computed(() => props.month > props.minDate.slice(0, 7));
const canNext = computed(() => props.month < props.maxDate.slice(0, 7));

function isAvailable(date: string): boolean {
    return date >= props.minDate && date <= props.maxDate && props.bookable[date] === true;
}

function clamp(date: string): string {
    return date < props.minDate ? props.minDate : date > props.maxDate ? props.maxDate : date;
}

// Roving tabindex: exactly one day button is tabbable.
const focused = ref(clamp(props.selected ?? props.minDate));
const grid = ref<HTMLElement | null>(null);

watch(
    () => props.month,
    (month) => {
        if (!focused.value.startsWith(month)) {
            focused.value = clamp(props.selected?.startsWith(month) ? props.selected : `${month}-01`);
        }
    },
);

async function moveFocus(date: string): Promise<void> {
    const target = clamp(date);
    focused.value = target;
    if (!target.startsWith(props.month)) {
        emit('update:month', target.slice(0, 7));
    }
    await nextTick();
    grid.value?.querySelector<HTMLButtonElement>(`[data-date="${target}"]`)?.focus();
}

function onKeydown(event: KeyboardEvent, date: string): void {
    const moves: Record<string, () => string> = {
        ArrowLeft: () => addDays(date, -1),
        ArrowRight: () => addDays(date, 1),
        ArrowUp: () => addDays(date, -7),
        ArrowDown: () => addDays(date, 7),
        Home: () => addDays(date, -((parseDate(date).getDay() + 6) % 7)),
        End: () => addDays(date, 6 - ((parseDate(date).getDay() + 6) % 7)),
        PageUp: () => addMonths(date.slice(0, 7), -1) + date.slice(7),
        PageDown: () => addMonths(date.slice(0, 7), 1) + date.slice(7),
    };
    const move = moves[event.key];
    if (move) {
        event.preventDefault();
        let target = move();
        // PageUp/Down onto e.g. the 31st of a shorter month: use its last day.
        if (Number.isNaN(parseDate(target).getTime()) || iso(parseDate(target)) !== target) {
            target = addDays(`${target.slice(0, 7)}-01`, -1);
        }
        void moveFocus(target);
    }
}

function choose(date: string): void {
    focused.value = date;
    if (isAvailable(date)) {
        emit('select', date);
    }
}

function dayLabel(date: string): string {
    const label = parseDate(date).toLocaleDateString('de-DE', { weekday: 'long', day: 'numeric', month: 'long' });
    if (props.bookable[date] === undefined && props.loading) {
        return label;
    }
    return isAvailable(date) ? label : `${label}, nicht verfügbar`;
}
</script>

<template>
    <div class="booking-calendar">
        <div class="booking-calendar__header">
            <button
                type="button"
                class="booking-calendar__nav"
                :disabled="!canPrev"
                aria-label="Vorheriger Monat"
                @click="emit('update:month', addMonths(month, -1))"
            >
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>
            <p :id="`calendar-label-${month}`" class="booking-calendar__month" aria-live="polite">{{ monthLabel }}</p>
            <button
                type="button"
                class="booking-calendar__nav"
                :disabled="!canNext"
                aria-label="Nächster Monat"
                @click="emit('update:month', addMonths(month, 1))"
            >
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        </div>

        <table ref="grid" class="booking-calendar__grid" role="grid" :aria-labelledby="`calendar-label-${month}`" :aria-busy="loading">
            <thead>
                <tr>
                    <th v-for="[short, long] in WEEKDAYS" :key="short" scope="col" :abbr="long">{{ short }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(week, w) in weeks" :key="w">
                    <td v-for="(date, d) in week" :key="date ?? `pad-${w}-${d}`" role="gridcell" :aria-selected="date ? date === selected : undefined">
                        <button
                            v-if="date"
                            type="button"
                            class="booking-calendar__day"
                            :class="{
                                'is-available': isAvailable(date),
                                'is-selected': date === selected,
                                'is-today': date === minDate,
                            }"
                            :data-date="date"
                            :tabindex="date === focused ? 0 : -1"
                            :aria-disabled="!isAvailable(date)"
                            :aria-label="dayLabel(date)"
                            :aria-pressed="date === selected"
                            @click="choose(date)"
                            @keydown="onKeydown($event, date)"
                        >
                            {{ Number(date.slice(8)) }}
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
