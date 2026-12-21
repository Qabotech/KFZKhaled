<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useBooking } from '../useBooking';
import { formatDuration, formatLongDate, formatPrice } from '../format';
import type { FieldErrors } from '../types';
import { normalizeMileage } from '../validation';

defineProps<{ errors: FieldErrors }>();

const { state, config, selectedServices, totalMinutes } = useBooking();

const mileageLabel = computed(() => {
    const km = normalizeMileage(state.vehicle.mileage);
    return km === '' ? '' : `${Number(km).toLocaleString('de-DE')} km`;
});

/*
 * Optional Cloudflare Turnstile (off by default). The script is loaded only
 * when enabled in config/shop.php, so by default no third party is contacted.
 */
interface TurnstileApi {
    render: (el: HTMLElement, options: Record<string, unknown>) => string;
    remove: (id: string) => void;
}
const turnstileEl = ref<HTMLElement | null>(null);
let widgetId: string | null = null;

function loadTurnstile(): Promise<TurnstileApi> {
    const w = window as unknown as { turnstile?: TurnstileApi };
    if (w.turnstile) {
        return Promise.resolve(w.turnstile);
    }
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.onload = () => (w.turnstile ? resolve(w.turnstile) : reject(new Error('Turnstile missing')));
        script.onerror = reject;
        document.head.appendChild(script);
    });
}

onMounted(async () => {
    const turnstile = config.data?.turnstile;
    if (!turnstile?.enabled || !turnstile.siteKey || !turnstileEl.value) {
        return;
    }
    state.turnstileToken = '';
    try {
        const api = await loadTurnstile();
        widgetId = api.render(turnstileEl.value, {
            sitekey: turnstile.siteKey,
            language: 'de',
            callback: (token: string) => (state.turnstileToken = token),
            'expired-callback': () => (state.turnstileToken = ''),
            'error-callback': () => (state.turnstileToken = ''),
        });
    } catch {
        // The server rejects the booking with a German message if the token is missing.
    }
});

onBeforeUnmount(() => {
    const w = window as unknown as { turnstile?: TurnstileApi };
    if (widgetId && w.turnstile) {
        w.turnstile.remove(widgetId);
    }
});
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
                <dd>
                    {{ state.vehicle.plate }} · {{ [state.vehicle.make, state.vehicle.model].filter(Boolean).join(' ') }}
                    <template v-if="mileageLabel">
                        <br>Kilometerstand: {{ mileageLabel }}
                    </template>
                    <template v-if="state.vehicleRegistration">
                        <br><span class="booking-hint">Fahrzeugschein: {{ state.vehicleRegistration.name }}</span>
                    </template>
                </dd>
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

        <div v-if="config.data?.turnstile.enabled" ref="turnstileEl" class="booking-turnstile"></div>
        <p v-if="errors.turnstile_token" class="booking-error" role="alert">{{ errors.turnstile_token }}</p>

        <p v-if="errors.submit" class="booking-alert" role="alert">{{ errors.submit }}</p>
    </div>
</template>
