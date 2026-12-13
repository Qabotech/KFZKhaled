<script setup lang="ts">
import { computed } from 'vue';
import { useBooking } from '../useBooking';
import { useAccount } from '../../account/useAccount';
import { formatLongDate, splitIso } from '../format';
import type { FieldErrors } from '../types';

defineProps<{ errors: FieldErrors }>();
const emit = defineEmits<{ restart: [] }>();

const { state, config } = useBooking();
// Guests get the PDF; logged-in customers see the appointment under "Mein Konto".
const { state: account } = useAccount();

const start = computed(() => (state.result ? splitIso(state.result.startsAt) : null));
const end = computed(() => (state.result ? splitIso(state.result.endsAt) : null));
</script>

<template>
    <div v-if="state.result && start && end" class="booking-confirmation">
        <p class="booking-confirmation__lead">
            <i class="fas fa-check-circle" aria-hidden="true"></i>
            <template v-if="state.result.status === 'pending'">Vielen Dank! Ihre Terminanfrage ist eingegangen. Wir bestätigen sie in Kürze.</template>
            <template v-else>Vielen Dank! Ihr Termin ist gebucht.</template>
        </p>

        <dl class="booking-summary__list">
            <div>
                <dt>Buchungsnummer</dt>
                <dd><strong>{{ state.result.reference }}</strong></dd>
            </div>
            <div>
                <dt>Termin</dt>
                <dd>{{ formatLongDate(start.date) }}, {{ start.time }}–{{ end.time }} Uhr</dd>
            </div>
            <div>
                <dt>Leistungen</dt>
                <dd>{{ state.result.services.join(', ') }}</dd>
            </div>
            <div v-if="config.data">
                <dt>Adresse</dt>
                <dd>{{ config.data.shop.name }}<br>{{ config.data.shop.address.street }}, {{ config.data.shop.address.zipCity }}</dd>
            </div>
        </dl>

        <p>Eine Bestätigung mit Kalendereintrag haben wir an <strong>{{ state.contact.email }}</strong> gesendet.</p>

        <div class="booking-actions">
            <a
                v-if="!account.customer"
                class="btn btn-outline"
                :href="`/termin/${state.result.cancellationToken}/pdf`"
                download
            ><i class="fas fa-file-pdf" aria-hidden="true"></i> Termin als PDF</a>
            <RouterLink class="btn btn-outline" :to="`/termin/${state.result.cancellationToken}/stornieren`">Termin stornieren</RouterLink>
            <button type="button" class="btn btn-primary" @click="emit('restart')">Weiteren Termin buchen</button>
        </div>
    </div>
</template>
