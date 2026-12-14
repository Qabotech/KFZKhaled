<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { AccountError, accountApi } from '../../account/api';
import { useAccount } from '../../account/useAccount';
import type { FieldErrors } from '../../account/types';

const route = useRoute();
const router = useRouter();
// ?weiter=/termin (from the booking page via the login page). Same-site paths only.
const next = typeof route.query.weiter === 'string' && /^\/(?!\/)/.test(route.query.weiter) ? route.query.weiter : null;
const { set } = useAccount();

const form = reactive({ name: '', email: '', phone: '', password: '', password_confirmation: '', privacy: false });
const errors = ref<FieldErrors>({});
const alert = ref<string | null>(null);
const busy = ref(false);

async function submit(): Promise<void> {
    busy.value = true;
    errors.value = {};
    alert.value = null;
    try {
        set(await accountApi.register(form));
        await (next ? router.push(next) : router.push({ name: 'konto' }));
    } catch (e) {
        if (e instanceof AccountError && e.status === 422) {
            errors.value = e.fieldErrors;
        } else {
            alert.value = e instanceof AccountError ? e.message : 'Die Registrierung ist fehlgeschlagen.';
        }
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section class="content booking">
        <div class="container booking__container account">
            <h1 class="booking__title">Konto erstellen</h1>
            <p class="booking__intro">
                Mit einem Kundenkonto sehen Sie alle Termine, die Sie mit Ihrer E-Mail-Adresse bei uns gebucht haben –
                auch frühere Buchungen.
            </p>

            <form class="booking-cancel" novalidate @submit.prevent="submit">
                <p v-if="alert" class="booking-alert" role="alert">{{ alert }}</p>

                <div class="booking-field">
                    <label for="register-name" class="booking-label">Name <span aria-hidden="true">*</span></label>
                    <input
                        id="register-name"
                        v-model="form.name"
                        class="booking-input"
                        type="text"
                        autocomplete="name"
                        maxlength="120"
                        required
                        :aria-invalid="errors.name ? 'true' : undefined"
                        aria-describedby="register-name-error"
                    >
                    <p v-if="errors.name" id="register-name-error" class="booking-error">{{ errors.name }}</p>
                </div>
                <div class="booking-field">
                    <label for="register-email" class="booking-label">E-Mail-Adresse <span aria-hidden="true">*</span></label>
                    <input
                        id="register-email"
                        v-model="form.email"
                        class="booking-input"
                        type="email"
                        autocomplete="email"
                        maxlength="190"
                        required
                        :aria-invalid="errors.email ? 'true' : undefined"
                        aria-describedby="register-email-hint register-email-error"
                    >
                    <p id="register-email-hint" class="booking-hint">
                        Verwenden Sie die Adresse, mit der Sie Termine buchen. Sie erhalten einen Bestätigungslink.
                    </p>
                    <p v-if="errors.email" id="register-email-error" class="booking-error">{{ errors.email }}</p>
                </div>
                <div class="booking-field">
                    <label for="register-phone" class="booking-label">Telefonnummer <span class="booking-optional">(optional)</span></label>
                    <input
                        id="register-phone"
                        v-model="form.phone"
                        class="booking-input"
                        type="tel"
                        autocomplete="tel"
                        maxlength="40"
                        :aria-invalid="errors.phone ? 'true' : undefined"
                        aria-describedby="register-phone-error"
                    >
                    <p v-if="errors.phone" id="register-phone-error" class="booking-error">{{ errors.phone }}</p>
                </div>
                <div class="booking-field">
                    <label for="register-password" class="booking-label">Passwort <span aria-hidden="true">*</span></label>
                    <input
                        id="register-password"
                        v-model="form.password"
                        class="booking-input"
                        type="password"
                        autocomplete="new-password"
                        minlength="10"
                        required
                        :aria-invalid="errors.password ? 'true' : undefined"
                        aria-describedby="register-password-hint register-password-error"
                    >
                    <p id="register-password-hint" class="booking-hint">Mindestens 10 Zeichen, mit Buchstaben und Zahlen.</p>
                    <p v-if="errors.password" id="register-password-error" class="booking-error">{{ errors.password }}</p>
                </div>
                <div class="booking-field">
                    <label for="register-password-confirmation" class="booking-label">Passwort wiederholen <span aria-hidden="true">*</span></label>
                    <input
                        id="register-password-confirmation"
                        v-model="form.password_confirmation"
                        class="booking-input"
                        type="password"
                        autocomplete="new-password"
                        required
                    >
                </div>
                <div class="booking-field booking-field--checkbox">
                    <input
                        id="register-privacy"
                        v-model="form.privacy"
                        class="booking-checkbox"
                        type="checkbox"
                        required
                        :aria-invalid="errors.privacy ? 'true' : undefined"
                        aria-describedby="register-privacy-error"
                    >
                    <label for="register-privacy" class="booking-checkbox-label">
                        Ich habe die
                        <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung<span class="visually-hidden"> (öffnet in neuem Tab)</span></a>
                        gelesen und bin mit der Speicherung meiner Angaben für das Kundenkonto einverstanden. <span aria-hidden="true">*</span>
                    </label>
                    <p v-if="errors.privacy" id="register-privacy-error" class="booking-error">{{ errors.privacy }}</p>
                </div>
                <p class="booking-hint"><span aria-hidden="true">*</span> Pflichtfeld</p>

                <div class="booking-actions">
                    <button type="submit" class="btn btn-primary" :disabled="busy">{{ busy ? 'Wird erstellt …' : 'Konto erstellen' }}</button>
                </div>
            </form>

            <p class="account-switch">
                Schon registriert? <RouterLink :to="{ name: 'kontoAnmelden' }">Anmelden</RouterLink>
            </p>
        </div>
    </section>
</template>
