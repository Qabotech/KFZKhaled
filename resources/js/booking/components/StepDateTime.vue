<script setup lang="ts">
import { onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useBooking } from '../useBooking';
import { bookingApi, ApiError } from '../api';
import { formatDuration } from '../format';
import type { FieldErrors, Slot } from '../types';
import MonthCalendar from './MonthCalendar.vue';
import SlotGrid from './SlotGrid.vue';

defineProps<{ errors: FieldErrors }>();

const { state, config, totalMinutes } = useBooking();

const today = config.data?.booking.today ?? new Date().toISOString().slice(0, 10);
const lastDay = config.data?.booking.lastBookableDay ?? today;

const month = ref((state.date ?? today).slice(0, 7));
const bookable = reactive<Record<string, boolean>>({});
const daysLoading = ref(false);
const slots = ref<Slot[]>([]);
const slotsLoading = ref(false);
const slotsError = ref<string | null>(null);
let slotsController: AbortController | null = null;
const loadedMonths = new Set<string>();

async function loadDays(m: string): Promise<void> {
    if (loadedMonths.has(m)) {
        return;
    }
    daysLoading.value = true;
    try {
        for (const day of await bookingApi.days(m, state.serviceIds)) {
            bookable[day.date] = day.bookable;
        }
        loadedMonths.add(m);
    } catch {
        // The calendar stays usable; the slot request reports errors per day.
    } finally {
        daysLoading.value = false;
    }
}

async function loadSlots(date: string): Promise<void> {
    slotsController?.abort();
    slotsController = new AbortController();
    slotsLoading.value = true;
    slotsError.value = null;
    try {
        slots.value = await bookingApi.slots(date, state.serviceIds, slotsController.signal);
        // A previously chosen time that is no longer free is dropped.
        if (state.time && !slots.value.some((s) => s.time === state.time && s.available)) {
            state.time = null;
        }
    } catch (e) {
        if ((e as Error).name === 'AbortError') {
            return;
        }
        slots.value = [];
        slotsError.value = e instanceof ApiError ? e.message : 'Die Uhrzeiten konnten nicht geladen werden.';
    } finally {
        slotsLoading.value = false;
    }
}

function selectDate(date: string): void {
    if (state.date !== date) {
        state.date = date;
        state.time = null;
    }
    void loadSlots(date);
}

watch(month, (m) => void loadDays(m));

onMounted(() => {
    void loadDays(month.value);
    if (state.date) {
        void loadSlots(state.date);
    }
});

onBeforeUnmount(() => slotsController?.abort());
</script>

<template>
    <fieldset class="booking-fieldset">
        <legend class="booking-legend">Wunschtermin wählen</legend>
        <p class="booking-hint">Voraussichtliche Dauer: {{ formatDuration(totalMinutes) }}. Grau dargestellte Tage und Uhrzeiten sind nicht verfügbar.</p>

        <div class="booking-datetime">
            <MonthCalendar
                v-model:month="month"
                :selected="state.date"
                :min-date="today"
                :max-date="lastDay"
                :bookable="bookable"
                :loading="daysLoading"
                @select="selectDate"
            />
            <SlotGrid
                :date="state.date"
                :slots="slots"
                :loading="slotsLoading"
                :selected="state.time"
                :error="slotsError"
                @select="(time) => (state.time = time)"
            />
        </div>

        <p v-if="errors.starts_at" class="booking-error" role="alert">{{ errors.starts_at }}</p>
    </fieldset>
</template>
