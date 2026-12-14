<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import BookingWizard from '../booking/components/BookingWizard.vue';
import { bookingApi, ApiError } from '../booking/api';
import { useBooking } from '../booking/useBooking';
import { useAccount } from '../account/useAccount';

const { config, state, clearSlot } = useBooking();
const route = useRoute();
const router = useRouter();
// Asked from the server only if this browser already has account cookies
// (loadIfSession): for guests /termin stays cookie-free.
const { state: account, loadIfSession } = useAccount();
const loadError = ref<string | null>(null);

async function load(): Promise<void> {
    loadError.value = null;
    try {
        config.data = await bookingApi.bootstrap();
    } catch (e) {
        loadError.value = e instanceof ApiError ? e.message : 'Die Terminbuchung konnte nicht geladen werden.';
    }
}

/**
 * /termin?leistung=<name> (from /leistungen): preselect that service. Names
 * come from data/services.ts → bookingName; unknown names are ignored.
 */
function applyPreselection(): void {
    const wanted = typeof route.query.leistung === 'string' ? route.query.leistung.trim().toLowerCase() : '';
    if (!wanted) {
        return;
    }
    const service = config.data?.services.find((s) => s.name.trim().toLowerCase() === wanted);
    if (service && !state.result && !state.serviceIds.includes(service.id)) {
        state.serviceIds = [...state.serviceIds, service.id];
        clearSlot();
    }
    // Keep the URL clean (and the wizard's ?schritt handling unchanged).
    void router.replace({ name: 'termin' });
}

onMounted(async () => {
    if (!config.data) {
        await load();
    }
    applyPreselection();
    void loadIfSession();
});
</script>

<template>
    <section class="content booking">
        <div class="container booking__container">
            <div class="booking__header">
                <h1 class="booking__title">Termin vereinbaren</h1>
                <RouterLink
                    v-if="account.customer"
                    class="btn btn-outline booking__account"
                    :to="{ name: 'konto' }"
                >
                    <i class="fas fa-circle-user" aria-hidden="true"></i> Mein Konto
                </RouterLink>
                <RouterLink
                    v-else
                    class="btn btn-outline booking__account"
                    :to="{ name: 'kontoAnmelden', query: { weiter: '/termin' } }"
                >
                    <i class="fas fa-circle-user" aria-hidden="true"></i> Anmelden
                </RouterLink>
            </div>
            <p v-if="config.data" class="booking__intro">
                Buchen Sie Ihren Werkstatttermin bei {{ config.data.shop.name }}, {{ config.data.shop.address.street }},
                {{ config.data.shop.address.zipCity }}, online in wenigen Schritten.
            </p>

            <div v-if="loadError" class="booking-alert" role="alert">
                <p>{{ loadError }}</p>
                <button type="button" class="btn btn-outline" @click="load">Erneut versuchen</button>
            </div>
            <p v-else-if="!config.data" class="booking-loading" role="status">Terminbuchung wird geladen …</p>
            <BookingWizard v-else />
        </div>
    </section>
</template>
