<script setup lang="ts">
import { computed, nextTick, ref, watch, type Component } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { LAST_STEP, STEPS, useBooking } from '../useBooking';
import { validateDateTime, validateServices, validateVehicle } from '../validation';
import type { FieldErrors } from '../types';
import StepServices from './StepServices.vue';
import StepVehicle from './StepVehicle.vue';
import StepDateTime from './StepDateTime.vue';

const route = useRoute();
const router = useRouter();
const { state, maxReachableStep } = useBooking();

const errors = ref<FieldErrors>({});
const heading = ref<HTMLElement | null>(null);

/** Step components by 1-based step number. Each takes only an `errors` prop. */
const stepComponents: Record<number, Component> = {
    1: StepServices,
    2: StepVehicle,
    3: StepDateTime,
};

/** Client validation per step (mirrors the server). */
const validators: Record<number, () => FieldErrors> = {
    1: () => validateServices(state.serviceIds),
    2: () => validateVehicle(state.vehicle),
    3: () => validateDateTime(state.date, state.time),
};

/** Current step from ?schritt=N, so browser back/forward walks the steps. */
const step = computed(() => {
    const n = Number(route.query.schritt ?? 1);
    return Number.isInteger(n) && n >= 1 && n <= LAST_STEP ? n : 1;
});

function goTo(n: number, replace = false): void {
    const location = { name: 'termin', query: n === 1 ? {} : { schritt: String(n) } };
    void (replace ? router.replace(location) : router.push(location));
}

// Guard: no skipping ahead to incomplete steps; after booking only the confirmation.
watch(
    [step, maxReachableStep],
    ([current, max]) => {
        if (state.result && current !== LAST_STEP) {
            goTo(LAST_STEP, true);
        } else if (!state.result && current > max) {
            goTo(max, true);
        }
    },
    { immediate: true },
);

// Move focus to the step heading so screen readers announce the new step.
watch(step, async () => {
    await nextTick();
    heading.value?.focus();
});

function next(): void {
    errors.value = validators[step.value]?.() ?? {};
    if (Object.keys(errors.value).length === 0) {
        goTo(step.value + 1);
    }
}

function back(): void {
    errors.value = {};
    // Prefer real history so the browser stack stays consistent.
    const previous = (window.history.state as { back?: string } | null)?.back ?? '';
    if (previous.startsWith('/termin')) {
        router.back();
    } else {
        goTo(step.value - 1, true);
    }
}
</script>

<template>
    <div class="booking-wizard">
        <nav aria-label="Fortschritt der Terminbuchung">
            <ol class="booking-steps">
                <li
                    v-for="(s, index) in STEPS"
                    :key="s.key"
                    class="booking-steps__item"
                    :class="{ 'is-done': index + 1 < step, 'is-current': index + 1 === step }"
                    :aria-current="index + 1 === step ? 'step' : undefined"
                >
                    <span class="booking-steps__number" aria-hidden="true">{{ index + 1 }}</span>
                    <span class="booking-steps__label">{{ s.label }}</span>
                </li>
            </ol>
        </nav>

        <h2 ref="heading" class="booking-step-title" tabindex="-1">
            Schritt {{ step }} von {{ LAST_STEP }}: {{ STEPS[step - 1]?.label }}
        </h2>

        <form class="booking-form" novalidate @submit.prevent="next">
            <component :is="stepComponents[step]" :errors="errors" />

            <div v-if="step < LAST_STEP" class="booking-actions">
                <button v-if="step > 1" type="button" class="btn btn-outline" @click="back">Zurück</button>
                <button type="submit" class="btn btn-primary">Weiter</button>
            </div>
        </form>
    </div>
</template>
