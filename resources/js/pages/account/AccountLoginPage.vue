<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { AccountError, accountApi } from '../../account/api';
import { useAccount } from '../../account/useAccount';
import type { FieldErrors } from '../../account/types';

const route = useRoute();
const router = useRouter();
const { load, set } = useAccount();

// ?weiter=/termin: back to where the visitor came from. Same-site paths only.
const next = typeof route.query.weiter === 'string' && /^\/(?!\/)/.test(route.query.weiter) ? route.query.weiter : null;

function proceed(): Promise<unknown> {
    return next ? router.push(next) : router.push({ name: 'konto' });
}

// Already logged in (e.g. via "Angemeldet bleiben"): skip the form.
onMounted(async () => {
    if (await load().catch(() => null)) {
        await proceed();
    }
});

const form = reactive({ email: '', password: '', remember: false });
const errors = ref<FieldErrors>({});
const alert = ref<string | null>(null);
const busy = ref(false);

async function submit(): Promise<void> {
    busy.value = true;
    errors.value = {};
    alert.value = null;
    try {
        set(await accountApi.login(form));
        await proceed();
    } catch (e) {
        if (e instanceof AccountError && e.status === 422) {
            errors.value = e.fieldErrors;
        } else {
            alert.value = e instanceof AccountError ? e.message : 'Die Anmeldung ist fehlgeschlagen.';
        }
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section class="content booking">
        <div class="container booking__container account">
            <h1 class="booking__title">Anmelden</h1>
            <p class="booking__intro">Melden Sie sich an, um Ihre Werkstatttermine zu sehen.</p>

            <form class="booking-cancel" novalidate @submit.prevent="submit">
                <p v-if="alert" class="booking-alert" role="alert">{{ alert }}</p>

                <div class="booking-field">
                    <label for="login-email" class="booking-label">E-Mail-Adresse</label>
                    <input
                        id="login-email"
                        v-model="form.email"
                        class="booking-input"
                        type="email"
                        autocomplete="email"
                        required
                        :aria-invalid="errors.email ? 'true' : undefined"
                        aria-describedby="login-email-error"
                    >
                    <p v-if="errors.email" id="login-email-error" class="booking-error">{{ errors.email }}</p>
                </div>
                <div class="booking-field">
                    <label for="login-password" class="booking-label">Passwort</label>
                    <input
                        id="login-password"
                        v-model="form.password"
                        class="booking-input"
                        type="password"
                        autocomplete="current-password"
                        required
                        :aria-invalid="errors.password ? 'true' : undefined"
                        aria-describedby="login-password-error"
                    >
                    <p v-if="errors.password" id="login-password-error" class="booking-error">{{ errors.password }}</p>
                </div>
                <div class="booking-field booking-field--checkbox">
                    <input id="login-remember" v-model="form.remember" class="booking-checkbox" type="checkbox">
                    <label for="login-remember" class="booking-checkbox-label">Angemeldet bleiben</label>
                </div>

                <div class="booking-actions">
                    <RouterLink class="account-link" :to="{ name: 'kontoPasswortVergessen' }">Passwort vergessen?</RouterLink>
                    <button type="submit" class="btn btn-primary" :disabled="busy">{{ busy ? 'Wird angemeldet …' : 'Anmelden' }}</button>
                </div>
            </form>

            <p class="account-switch">
                Noch kein Konto? <RouterLink :to="{ name: 'kontoRegistrieren', query: next ? { weiter: next } : {} }">Jetzt registrieren</RouterLink>
            </p>
        </div>
    </section>
</template>
