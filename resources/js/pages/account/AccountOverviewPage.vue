<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { AccountError, accountApi } from '../../account/api';
import { useAccount } from '../../account/useAccount';
import type { AccountAppointment } from '../../account/types';
import { formatLongDate, splitIso } from '../../booking/format';

const route = useRoute();
const router = useRouter();
const { state, load, set } = useAccount();

const loading = ref(true);
const error = ref<string | null>(null);
const notice = ref<string | null>(null);
const appointments = ref<AccountAppointment[]>([]);
const resending = ref(false);
const deleting = ref(false);
const deletePassword = ref('');
const deleteError = ref<string | null>(null);
const showDelete = ref(false);

const STATUS_LABELS: Record<string, string> = {
    pending: 'Angefragt',
    confirmed: 'Bestätigt',
    cancelled: 'Storniert',
    completed: 'Erledigt',
};

const isUpcoming = (a: AccountAppointment): boolean =>
    (a.status === 'pending' || a.status === 'confirmed') && Date.parse(a.endsAt) > Date.now();

// API sorts newest first; upcoming reads better soonest first.
const upcoming = computed(() => appointments.value.filter(isUpcoming).reverse());
const past = computed(() => appointments.value.filter((a) => !isUpcoming(a)));

function when(a: AccountAppointment): string {
    const start = splitIso(a.startsAt);
    const end = splitIso(a.endsAt);
    return `${formatLongDate(start.date)}, ${start.time}–${end.time} Uhr`;
}

async function loadAppointments(): Promise<void> {
    if (!state.customer?.emailVerified) {
        return;
    }
    try {
        appointments.value = await accountApi.appointments();
    } catch (e) {
        error.value = e instanceof AccountError ? e.message : 'Ihre Termine konnten nicht geladen werden.';
    }
}

onMounted(async () => {
    const confirmed = route.query.bestaetigt;
    if (confirmed === '1') {
        notice.value = 'Vielen Dank! Ihre E-Mail-Adresse ist bestätigt.';
    } else if (confirmed === 'ungueltig') {
        error.value = 'Der Bestätigungslink ist ungültig oder abgelaufen. Melden Sie sich an und fordern Sie einen neuen an.';
    }
    if (confirmed) {
        router.replace({ name: 'konto' });
    }

    try {
        // Force: the e-mail may have just been confirmed in another tab/device.
        if (!(await load(true))) {
            await router.replace({ name: 'kontoAnmelden' });
            return;
        }
        await loadAppointments();
    } catch (e) {
        error.value = e instanceof AccountError ? e.message : 'Ihr Konto konnte nicht geladen werden.';
    } finally {
        loading.value = false;
    }
});

async function resend(): Promise<void> {
    resending.value = true;
    try {
        notice.value = await accountApi.resendVerification();
    } catch (e) {
        error.value = e instanceof AccountError ? e.message : 'Die E-Mail konnte nicht gesendet werden.';
    } finally {
        resending.value = false;
    }
}

async function logout(): Promise<void> {
    await accountApi.logout().catch(() => undefined);
    set(null);
    await router.push({ name: 'home' });
}

async function deleteAccount(): Promise<void> {
    deleting.value = true;
    deleteError.value = null;
    try {
        await accountApi.deleteAccount(deletePassword.value);
        set(null);
        await router.push({ name: 'home' });
    } catch (e) {
        deleteError.value = e instanceof AccountError ? (e.fieldErrors.password ?? e.message) : 'Das Konto konnte nicht gelöscht werden.';
    } finally {
        deleting.value = false;
    }
}
</script>

<template>
    <section class="content booking">
        <div class="container booking__container account">
            <h1 class="booking__title">Mein Konto</h1>

            <p v-if="loading" class="booking-loading" role="status">Konto wird geladen …</p>

            <template v-else>
                <p v-if="notice" class="booking-confirmation__lead" role="status">
                    <i class="fas fa-check-circle" aria-hidden="true"></i> {{ notice }}
                </p>
                <p v-if="error" class="booking-alert" role="alert">{{ error }}</p>

                <template v-if="state.customer">
                    <p class="booking__intro">Angemeldet als {{ state.customer.name }} ({{ state.customer.email }})</p>

                    <div v-if="!state.customer.emailVerified" class="booking-alert" role="status">
                        <p>
                            Bitte bestätigen Sie Ihre E-Mail-Adresse. Wir haben Ihnen einen Link an
                            <strong>{{ state.customer.email }}</strong> geschickt. Erst danach zeigen wir Ihnen Ihre Termine.
                        </p>
                        <div class="booking-actions">
                            <button type="button" class="btn btn-outline" :disabled="resending" @click="resend">
                                {{ resending ? 'Wird gesendet …' : 'Link erneut senden' }}
                            </button>
                        </div>
                    </div>

                    <template v-else>
                        <h2 class="booking-step-title">Kommende Termine</h2>
                        <p v-if="upcoming.length === 0" class="booking-hint">
                            Keine kommenden Termine.
                        </p>
                        <ul v-else class="account-appointments">
                            <li v-for="a in upcoming" :key="a.reference" class="booking-cancel account-appointment">
                                <p class="account-appointment__when">{{ when(a) }}</p>
                                <span class="account-status" :class="`account-status--${a.status}`">{{ STATUS_LABELS[a.status] ?? a.status }}</span>
                                <dl class="booking-summary__list">
                                    <div><dt>Leistungen</dt><dd>{{ a.services.join(', ') || '–' }}</dd></div>
                                    <div><dt>Fahrzeug</dt><dd>{{ a.vehicle }}</dd></div>
                                    <div><dt>Buchungsnummer</dt><dd>{{ a.reference }}</dd></div>
                                </dl>
                                <div v-if="a.cancelUrl" class="booking-actions">
                                    <RouterLink class="btn btn-outline" :to="a.cancelUrl">Stornieren</RouterLink>
                                </div>
                            </li>
                        </ul>

                        <div class="booking-actions account-book">
                            <RouterLink class="btn btn-primary" :to="{ name: 'termin' }">Neuen Termin buchen</RouterLink>
                        </div>

                        <template v-if="past.length > 0">
                            <h2 class="booking-step-title">Frühere und stornierte Termine</h2>
                            <ul class="account-appointments">
                                <li v-for="a in past" :key="a.reference" class="booking-cancel account-appointment account-appointment--past">
                                    <p class="account-appointment__when">{{ when(a) }}</p>
                                    <span class="account-status" :class="`account-status--${a.status}`">{{ STATUS_LABELS[a.status] ?? a.status }}</span>
                                    <p class="booking-hint">{{ a.services.join(', ') }} · {{ a.vehicle }} · {{ a.reference }}</p>
                                </li>
                            </ul>
                        </template>

                        <p class="booking-hint">
                            Angezeigt werden alle Termine, die mit {{ state.customer.email }} gebucht wurden.
                        </p>
                    </template>

                    <div class="booking-actions account-footer">
                        <button type="button" class="btn btn-outline" @click="showDelete = !showDelete">Konto löschen</button>
                        <button type="button" class="btn btn-outline" @click="logout">Abmelden</button>
                    </div>

                    <form v-if="showDelete" class="booking-cancel" novalidate @submit.prevent="deleteAccount">
                        <p class="booking-hint">
                            Ihr Kundenkonto wird endgültig gelöscht. Gebuchte Termine bleiben bestehen und können weiterhin
                            über den Link in der Bestätigungs-E-Mail storniert werden.
                        </p>
                        <div class="booking-field">
                            <label for="delete-password" class="booking-label">Zur Bestätigung Ihr Passwort</label>
                            <input
                                id="delete-password"
                                v-model="deletePassword"
                                class="booking-input"
                                type="password"
                                autocomplete="current-password"
                                required
                                :aria-invalid="deleteError ? 'true' : undefined"
                                aria-describedby="delete-password-error"
                            >
                            <p v-if="deleteError" id="delete-password-error" class="booking-error">{{ deleteError }}</p>
                        </div>
                        <div class="booking-actions">
                            <button type="submit" class="btn btn-primary" :disabled="deleting">
                                {{ deleting ? 'Wird gelöscht …' : 'Konto endgültig löschen' }}
                            </button>
                        </div>
                    </form>
                </template>
            </template>
        </div>
    </section>
</template>
