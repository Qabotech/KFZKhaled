<script setup lang="ts">
import { useBooking } from '../useBooking';
import { formatDuration, formatLongDate, formatPrice } from '../format';
import type { FieldErrors } from '../types';

defineProps<{ errors: FieldErrors }>();

const { state, config, selectedServices, totalMinutes } = useBooking();
</script>

<template>
    <div class="booking-summary">
        <p class="booking-hint">Bitte prüfen Sie Ihre Angaben. Mit „Termin verbindlich buchen" wird der Termin reserviert.</p>

        <dl class="booking-summary__list">
            <div>
                <dt>Termin</dt>
                <dd v-if="state.date && state.time">
                    {{ formatLongDate(state.date) }}, {{ state.time }} Uhr<br>
                    <span class="booking-hint">Dauer {{ formatDuration(totalMinutes) }}</span>
                </dd>
            </div>
            <div>
                <dt>Leistungen</dt>
                <dd>
                    <ul class="booking-summary__services">
                        <li v-for="service in selectedServices" :key="service.id">
                            {{ service.name }}<span v-if="formatPrice(service.priceFrom)"> – {{ formatPrice(service.priceFrom) }}</span>
                        </li>
                    </ul>
                </dd>
            </div>
            <div>
                <dt>Fahrzeug</dt>
                <dd>{{ state.vehicle.plate }} · {{ [state.vehicle.make, state.vehicle.model].filter(Boolean).join(' ') }}</dd>
            </div>
            <div>
                <dt>Kontakt</dt>
                <dd>
                    {{ state.contact.name }}<br>
                    {{ state.contact.email }}<br>
                    {{ state.contact.phone }}
                </dd>
            </div>
            <div v-if="state.contact.notes.trim()">
                <dt>Anmerkungen</dt>
                <dd class="booking-summary__notes">{{ state.contact.notes }}</dd>
            </div>
            <div v-if="config.data">
                <dt>Werkstatt</dt>
                <dd>
                    {{ config.data.shop.name }}<br>
                    {{ config.data.shop.address.street }}, {{ config.data.shop.address.zipCity }}<br>
                    Tel. {{ config.data.shop.phone }}
                </dd>
            </div>
        </dl>

        <p class="booking-hint">Preise sind „ab"-Preise; der endgültige Preis richtet sich nach dem tatsächlichen Aufwand.</p>

        <!-- Honeypot: hidden from people and assistive tech; bots tend to fill it. -->
        <div class="booking-hp" aria-hidden="true">
            <label for="booking-website">Website (bitte leer lassen)</label>
            <input id="booking-website" v-model="state.website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <p v-if="errors.submit" class="booking-alert" role="alert">{{ errors.submit }}</p>
    </div>
</template>
