<script setup lang="ts">
import { ref } from 'vue';
import { AccountError, accountApi } from '../../account/api';

const email = ref('');
const error = ref<string | null>(null);
const done = ref<string | null>(null);
const busy = ref(false);

async function submit(): Promise<void> {
    busy.value = true;
    error.value = null;
    try {
        done.value = await accountApi.forgotPassword(email.value);
    } catch (e) {
        error.value = e instanceof AccountError ? (e.fieldErrors.email ?? e.message) : 'Das hat nicht geklappt.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section class="content booking">
        <div class="container booking__container account">
            <h1 class="booking__title">Passwort vergessen</h1>

            <div v-if="done" class="booking-cancel" role="status">
                <p class="booking-confirmation__lead"><i class="fas fa-check-circle" aria-hidden="true"></i> {{ done }}</p>
                <p class="booking-hint">Bitte schauen Sie auch im Spam-Ordner nach. Der Link ist 60 Minuten gültig.</p>
            </div>

            <form v-else class="booking-cancel" novalidate @submit.prevent="submit">
                <p class="booking-hint">Geben Sie Ihre E-Mail-Adresse ein. Wir schicken Ihnen einen Link, mit dem Sie ein neues Passwort festlegen.</p>
                <div class="booking-field">
                    <label for="forgot-email" class="booking-label">E-Mail-Adresse</label>
                    <input
                        id="forgot-email"
                        v-model="email"
                        class="booking-input"
                        type="email"
                        autocomplete="email"
                        required
                        :aria-invalid="error ? 'true' : undefined"
                        aria-describedby="forgot-email-error"
                    >
                    <p v-if="error" id="forgot-email-error" class="booking-error">{{ error }}</p>
                </div>
                <div class="booking-actions">
                    <button type="submit" class="btn btn-primary" :disabled="busy">{{ busy ? 'Wird gesendet …' : 'Link anfordern' }}</button>
                </div>
            </form>

            <p class="account-switch"><RouterLink :to="{ name: 'kontoAnmelden' }">Zurück zur Anmeldung</RouterLink></p>
        </div>
    </section>
</template>
