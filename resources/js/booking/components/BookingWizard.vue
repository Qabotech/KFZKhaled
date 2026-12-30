<script setup lang="ts">
import { computed, nextTick, ref, watch, type Component } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { LAST_STEP, STEPS, useBooking } from '../useBooking';
import { validateContact, validateDateTime, validateRegistration, validateServices, validateVehicle, validateNotes } from '../validation';
import { bookingApi, ApiError } from '../api';
import type { FieldErrors } from '../types';
import StepServices from './StepServices.vue';
import StepVehicle from './StepVehicle.vue';
import StepDateTime from './StepDateTime.vue';
import StepContact from './StepContact.vue';
import StepSummary from './StepSummary.vue';
import StepConfirmation from './StepConfirmation.vue';

const route = useRoute();
const router = useRouter();
const { state, config, maxReachableStep, payload, reset } = useBooking();

const errors = ref<FieldErrors>({});
const heading = ref<HTMLElement | null>(null);
const submitting = ref(false);

/** Step components by 1-based step number. Each takes only an `errors` prop. */
const stepComponents: Record<number, Component> = {
    1: StepServices,
    2: StepVehicle,
    3: StepDateTime,
    4: StepContact,
    5: StepSummary,
    6: StepConfirmation,
};

/** Client validation per step (mirrors the server). */
const validators: Record<number, () => FieldErrors> = {
    1: () => validateServices(state.serviceIds),
    2: () => ({ ...validateVehicle(state.vehicle), ...validateNotes(state.contact.notes) }),
    3: () => validateDateTime(state.date, state.time),
    4: () => ({ ...validateContact(state.contact), ...validateRegistration(state.vehicleRegistration, config.data?.booking.registrationRequired ?? false) }),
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

/** Which step owns a server-side field error. */
const FIELD_STEP: Record<string, number> = {
    services: 1,
    vehicle_plate: 2,
    vehicle_make: 2,
    vehicle_model: 2,
    vehicle_mileage: 2,
    starts_at: 3,
    customer_name: 4,
    email: 4,
    phone: 4,
    notes: 2,
    vehicle_registration: 4,
    privacy: 4,
};

async function submit(): Promise<void> {
    if (submitting.value) {
        return;
    }
    for (let n = 1; n <= 4; n++) {
        const stepErrors = validators[n]?.() ?? {};
        if (Object.keys(stepErrors).length > 0) {
            errors.value = stepErrors;
            goTo(n);
            return;
        }
    }

    submitting.value = true;
    errors.value = {};
    try {
        state.result = await bookingApi.book(payload());
        goTo(LAST_STEP, true);
    } catch (e) {
        if (e instanceof ApiError && (e.status === 422 || e.status === 413)) {
            errors.value = e.fieldErrors;
            const target = Math.min(...Object.keys(e.fieldErrors).map((f) => FIELD_STEP[f] ?? 5));
            goTo(target);
        } else if (e instanceof ApiError && e.status === 409) {
            // Slot was taken meanwhile: back to the calendar with a message.
            state.time = null;
            errors.value = { starts_at: e.message };
            goTo(3);
        } else {
            errors.value = { submit: e instanceof ApiError ? e.message : 'Die Buchung ist fehlgeschlagen. Bitte versuchen Sie es erneut.' };
        }
    } finally {
        submitting.value = false;
    }
}

function onSubmit(): void {
    if (step.value === LAST_STEP - 1) {
        void submit();
    } else {
        next();
    }
}

function restart(): void {
    reset();
    errors.value = {};
    goTo(1, true);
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

        <form class="booking-form" novalidate :aria-busy="submitting" @submit.prevent="onSubmit">
            <component :is="stepComponents[step]" :errors="errors" @restart="restart" />

            <div v-if="step < LAST_STEP" class="booking-actions">
                <button v-if="step > 1" type="button" class="btn btn-outline" :disabled="submitting" @click="back">Zurück</button>
                <button v-if="step < LAST_STEP - 1" type="submit" class="btn btn-primary">Weiter</button>
                <button v-else type="submit" class="btn btn-primary" :disabled="submitting">
                    {{ submitting ? 'Termin wird gebucht …' : 'Termin verbindlich buchen' }}
                </button>
            </div>
        </form>
    </div>
</template>
