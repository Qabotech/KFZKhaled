<script setup lang="ts">
import { useBooking } from '../useBooking';
import { formatDuration, formatPrice } from '../format';
import type { FieldErrors } from '../types';

defineProps<{ errors: FieldErrors }>();

const { state, config, clearSlot } = useBooking();

function toggle(id: number, checked: boolean): void {
    state.serviceIds = checked ? [...state.serviceIds, id] : state.serviceIds.filter((s) => s !== id);
    // The total duration changed, so the chosen slot may no longer fit.
    clearSlot();
}
</script>

<template>
    <fieldset class="booking-fieldset" :aria-describedby="errors.services ? 'services-error' : undefined">
        <legend class="booking-legend">Welche Leistungen benötigen Sie?</legend>
        <p class="booking-hint">Mehrfachauswahl möglich. Die Dauer ist ein Richtwert.</p>

        <ul class="booking-services">
            <li v-for="service in config.data?.services ?? []" :key="service.id">
                <label class="booking-service" :class="{ 'is-selected': state.serviceIds.includes(service.id) }">
                    <input
                        type="checkbox"
                        class="booking-service__input"
                        :value="service.id"
                        :checked="state.serviceIds.includes(service.id)"
                        @change="toggle(service.id, ($event.target as HTMLInputElement).checked)"
                    >
                    <span class="booking-service__body">
                        <span class="booking-service__name">{{ service.name }}</span>
                        <span v-if="service.description" class="booking-service__description">{{ service.description }}</span>
                        <span class="booking-service__meta">
                            <span>{{ formatDuration(service.durationMinutes) }}</span>
                            <span v-if="formatPrice(service.priceFrom)">{{ formatPrice(service.priceFrom) }}</span>
                        </span>
                    </span>
                </label>
            </li>
        </ul>

        <p v-if="errors.services" id="services-error" class="booking-error" role="alert">{{ errors.services }}</p>
    </fieldset>
</template>
