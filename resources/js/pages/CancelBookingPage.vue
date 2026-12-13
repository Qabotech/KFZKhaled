<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { bookingApi, ApiError } from '../booking/api';
import { useBooking } from '../booking/useBooking';
import { useAccount } from '../account/useAccount';
import { formatLongDate, splitIso } from '../booking/format';
import type { CancelRecap } from '../booking/types';

const route = useRoute();
const token = String(route.params.token ?? '');
const { config } = useBooking();
// Guests get the PDF; logged-in customers see the appointment under "Mein Konto".
const { state: account } = useAccount();

const recap = ref<CancelRecap | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);
const confirming = ref(false);
const cancelling = ref(false);
const justCancelled = ref(false);
const statusRegion = ref<HTMLElement | null>(null);

const start = computed(() => (recap.value ? splitIso(recap.value.startsAt) : null));
const end = computed(() => (recap.value ? splitIso(recap.value.endsAt) : null));

onMounted(async () => {
    // Shop phone/address come from config/shop.php via the bootstrap endpoint.
    if (!config.data) {
        bookingApi.bootstrap().then((data) => (config.data = data)).catch(() => undefined);
    }
    try {
        recap.value = await bookingApi.lookup(token);
    } catch (e) {
        error.value = e instanceof ApiError && e.status === 404
            ? 'Dieser Termin wurde nicht gefunden. Bitte prüfen Sie den Link aus Ihrer Bestätigungs-E-Mail.'
            : e instanceof ApiError ? e.message : 'Der Termin konnte nicht geladen werden.';
    } finally {
        loading.value = false;
    }
});

async function cancel(): Promise<void> {
    cancelling.value = true;
    error.value = null;
    try {
        recap.value = await bookingApi.cancel(token);
        justCancelled.value = true;
    } catch (e) {
        error.value = e instanceof ApiError ? e.message : 'Die Stornierung ist fehlgeschlagen. Bitte versuchen Sie es erneut.';
    } finally {
        cancelling.value = false;
        confirming.value = false;
        await nextTick();
        statusRegion.value?.focus();
    }
}
</script>

<template>
    <section class="content booking">
        <div class="container booking__container">
            <h1 class="booking__title">Termin stornieren</h1>

            <p v-if="loading" class="booking-loading" role="status">Termin wird geladen …</p>

            <div v-else ref="statusRegion" tabindex="-1" class="booking-cancel">
                <p v-if="error" class="booking-alert" role="alert">{{ error }}</p>

                <template v-if="recap && start && end">
                    <p v-if="justCancelled" class="booking-confirmation__lead" role="status">
                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                        Ihr Termin wurde storniert. Die Werkstatt wurde informiert.
                    </p>
                    <p v-else-if="recap.status === 'cancelled'" class="booking-hint">Dieser Termin ist bereits storniert.</p>

                    <dl class="booking-summary__list">
                        <div>
                            <dt>Buchungsnummer</dt>
                            <dd>{{ recap.reference }}</dd>
                        </div>
                        <div>
                            <dt>Termin</dt>
                            <dd :class="{ 'is-cancelled': recap.status === 'cancelled' }">
                                {{ formatLongDate(start.date) }}, {{ start.time }}–{{ end.time }} Uhr
                            </dd>
                        </div>
                        <div>
                            <dt>Leistungen</dt>
                            <dd>{{ recap.services.join(', ') }}</dd>
                        </div>
                    </dl>

                    <div v-if="recap.cancellable" class="booking-actions">
                        <template v-if="!confirming">
                            <button type="button" class="btn btn-primary" @click="confirming = true">Termin stornieren</button>
                        </template>
                        <template v-else>
                            <p class="booking-hint" role="status">Möchten Sie den Termin wirklich stornieren?</p>
                            <button type="button" class="btn btn-outline" :disabled="cancelling" @click="confirming = false">Nein, behalten</button>
                            <button type="button" class="btn btn-primary" :disabled="cancelling" @click="cancel">
                                {{ cancelling ? 'Wird storniert …' : 'Ja, verbindlich stornieren' }}
                            </button>
                        </template>
                    </div>
                    <p v-else-if="recap.status !== 'cancelled' && config.data" class="booking-hint">
                        Dieser Termin kann online nicht mehr storniert werden. Bitte rufen Sie uns an: {{ config.data.shop.phone }}
                    </p>
                </template>

                <div class="booking-actions">
                    <a
                        v-if="recap && recap.status !== 'cancelled' && !account.customer"
                        class="btn btn-outline"
                        :href="`/termin/${token}/pdf`"
                        download
                    ><i class="fas fa-file-pdf" aria-hidden="true"></i> Termin als PDF</a>
                    <RouterLink class="btn btn-outline" to="/termin">Neuen Termin buchen</RouterLink>
                </div>
            </div>
        </div>
    </section>
</template>
