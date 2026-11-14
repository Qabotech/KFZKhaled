<script setup lang="ts">
import { computed } from 'vue';
import { formatLongDate } from '../format';
import type { Slot } from '../types';

const props = defineProps<{
    date: string | null;
    slots: Slot[];
    loading: boolean;
    selected: string | null;
    error: string | null;
}>();

const emit = defineEmits<{ select: [time: string] }>();

const freeCount = computed(() => props.slots.filter((s) => s.available).length);

/** Announced via aria-live while slots load / after they arrive. */
const status = computed(() => {
    if (!props.date) {
        return 'Bitte wählen Sie zuerst ein Datum.';
    }
    if (props.loading) {
        return 'Freie Uhrzeiten werden geladen …';
    }
    if (props.error) {
        return props.error;
    }
    if (freeCount.value === 0) {
        return `Am ${formatLongDate(props.date)} ist leider kein Termin mehr frei.`;
    }
    return `${freeCount.value} freie ${freeCount.value === 1 ? 'Uhrzeit' : 'Uhrzeiten'} am ${formatLongDate(props.date)}`;
});
</script>

<template>
    <div class="booking-slots">
        <p class="booking-slots__status" role="status" aria-live="polite">{{ status }}</p>

        <div v-if="loading" class="booking-slots__grid" aria-hidden="true">
            <span v-for="n in 8" :key="n" class="booking-slot booking-slot--skeleton"></span>
        </div>

        <div v-else-if="date && slots.length" class="booking-slots__grid" role="group" :aria-label="`Uhrzeiten am ${formatLongDate(date)}`">
            <button
                v-for="slot in slots"
                :key="slot.time"
                type="button"
                class="booking-slot"
                :class="{ 'is-selected': slot.time === selected }"
                :disabled="!slot.available"
                :aria-pressed="slot.time === selected"
                :aria-label="slot.available ? `${slot.time} Uhr` : `${slot.time} Uhr, belegt`"
                @click="emit('select', slot.time)"
            >
                {{ slot.time }}
            </button>
        </div>
    </div>
</template>
