<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { AccountError, accountApi } from '../../account/api';
import type { FieldErrors } from '../../account/types';

const route = useRoute();
const form = reactive({
    token: String(route.query.token ?? ''),
    email: String(route.query.email ?? ''),
    password: '',
    password_confirmation: '',
});
const errors = ref<FieldErrors>({});
const alert = ref<string | null>(null);
const done = ref<string | null>(null);
const busy = ref(false);

async function submit(): Promise<void> {
    busy.value = true;
    errors.value = {};
    alert.value = null;
    try {
        done.value = await accountApi.resetPassword(form);
    } catch (e) {
        if (e instanceof AccountError && e.status === 422) {
            errors.value = e.fieldErrors;
            // Bad/expired token is reported on "email", which is not an input here.
            alert.value = e.fieldErrors.email ?? e.fieldErrors.token ?? null;
        } else {
            alert.value = e instanceof AccountError ? e.message : 'Das hat nicht geklappt.';
        }
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section class="content booking">
        <div class="container booking__container account">
            <h1 class="booking__title">Neues Passwort festlegen</h1>

            <div v-if="done" class="booking-cancel" role="status">
                <p class="booking-confirmation__lead"><i class="fas fa-check-circle" aria-hidden="true"></i> {{ done }}</p>
                <div class="booking-actions">
                    <RouterLink class="btn btn-primary" :to="{ name: 'kontoAnmelden' }">Zur Anmeldung</RouterLink>
                </div>
            </div>

            <p v-else-if="!form.token || !form.email" class="booking-alert" role="alert">
                Dieser Link ist unvollständig. Bitte öffnen Sie den Link aus der E-Mail erneut oder
                <RouterLink :to="{ name: 'kontoPasswortVergessen' }">fordern Sie einen neuen an</RouterLink>.
            </p>

            <form v-else class="booking-cancel" novalidate @submit.prevent="submit">
                <p v-if="alert" class="booking-alert" role="alert">
                    {{ alert }}
                    <RouterLink :to="{ name: 'kontoPasswortVergessen' }">Neuen Link anfordern</RouterLink>
                </p>
                <p class="booking-hint">Konto: {{ form.email }}</p>
                <div class="booking-field">
                    <label for="reset-password" class="booking-label">Neues Passwort</label>
                    <input
                        id="reset-password"
                        v-model="form.password"
                        class="booking-input"
                        type="password"
                        autocomplete="new-password"
                        minlength="10"
                        required
                        :aria-invalid="errors.password ? 'true' : undefined"
                        aria-describedby="reset-password-hint reset-password-error"
                    >
                    <p id="reset-password-hint" class="booking-hint">Mindestens 10 Zeichen, mit Buchstaben und Zahlen.</p>
                    <p v-if="errors.password" id="reset-password-error" class="booking-error">{{ errors.password }}</p>
                </div>
                <div class="booking-field">
                    <label for="reset-password-confirmation" class="booking-label">Passwort wiederholen</label>
                    <input
                        id="reset-password-confirmation"
                        v-model="form.password_confirmation"
                        class="booking-input"
                        type="password"
                        autocomplete="new-password"
                        required
                    >
                </div>
                <div class="booking-actions">
                    <button type="submit" class="btn btn-primary" :disabled="busy">{{ busy ? 'Wird gespeichert …' : 'Passwort speichern' }}</button>
                </div>
            </form>
        </div>
    </section>
</template>
