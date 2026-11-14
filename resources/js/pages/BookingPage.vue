<script setup lang="ts">
import { onMounted, ref } from 'vue';
import BookingWizard from '../booking/components/BookingWizard.vue';
import { bookingApi, ApiError } from '../booking/api';
import { useBooking } from '../booking/useBooking';

const { config } = useBooking();
const loadError = ref<string | null>(null);

async function load(): Promise<void> {
    loadError.value = null;
    try {
        config.data = await bookingApi.bootstrap();
    } catch (e) {
        loadError.value = e instanceof ApiError ? e.message : 'Die Terminbuchung konnte nicht geladen werden.';
    }
}

onMounted(() => {
    if (!config.data) {
        void load();
    }
});
</script>

<template>
    <section class="content booking">
        <div class="container booking__container">
            <h1 class="booking__title">Termin vereinbaren</h1>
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
