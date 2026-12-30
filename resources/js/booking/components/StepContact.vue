<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useBooking } from '../useBooking';
import { useAccount } from '../../account/useAccount';
import { REGISTRATION_EXTENSIONS, validateRegistration } from '../validation';
import type { FieldErrors } from '../types';

const props = defineProps<{ errors: FieldErrors }>();

const { state, config } = useBooking();
const registrationRequired = computed(() => config.data?.booking.registrationRequired ?? false);
const { state: account, loadIfSession } = useAccount();

/* Fahrzeugschein upload (required unless switched off in config/shop.php). Phones offer camera or gallery via accept="image/*". */
const fileInput = ref<HTMLInputElement | null>(null);
const fileError = ref('');
const registrationAccept = ['image/*', 'application/pdf', ...REGISTRATION_EXTENSIONS.map((ext) => `.${ext}`)].join(',');
const registrationError = computed(() => fileError.value || props.errors.vehicle_registration || '');

function formatSize(bytes: number): string {
    return bytes >= 1024 * 1024
        ? `${(bytes / 1024 / 1024).toLocaleString('de-DE', { maximumFractionDigits: 1 })} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function onRegistrationChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    const error = validateRegistration(file).vehicle_registration ?? '';
    fileError.value = error;
    if (error) {
        input.value = '';
        return;
    }
    state.vehicleRegistration = file;
}

function removeRegistration(): void {
    state.vehicleRegistration = null;
    fileError.value = '';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

// Logged-in customer: use the account data. Only empty fields are filled, so
// anything already typed (or changed for this booking) is kept.
onMounted(async () => {
    const customer = await loadIfSession();
    if (!customer) {
        return;
    }
    state.contact.name ||= customer.name;
    state.contact.email ||= customer.email;
    state.contact.phone ||= customer.phone ?? '';
});
</script>

<template>
    <fieldset class="booking-fieldset">
        <legend class="booking-legend">Ihre Kontaktdaten</legend>
        <p v-if="account.customer" class="booking-hint booking-account-hint">
            <i class="fas fa-circle-user" aria-hidden="true"></i>
            Angemeldet als {{ account.customer.name }} – wir haben Ihre Daten aus dem Kundenkonto übernommen.
        </p>

        <div class="booking-field">
            <label for="contact-name" class="booking-label">Name <span aria-hidden="true">*</span></label>
            <input
                id="contact-name"
                v-model="state.contact.name"
                class="booking-input"
                type="text"
                autocomplete="name"
                maxlength="120"
                required
                :aria-invalid="errors.customer_name ? 'true' : undefined"
                aria-describedby="contact-name-error"
            >
            <p v-if="errors.customer_name" id="contact-name-error" class="booking-error">{{ errors.customer_name }}</p>
        </div>

        <div class="booking-field">
            <label for="contact-email" class="booking-label">E-Mail-Adresse <span aria-hidden="true">*</span></label>
            <input
                id="contact-email"
                v-model="state.contact.email"
                class="booking-input"
                type="email"
                autocomplete="email"
                maxlength="190"
                required
                :aria-invalid="errors.email ? 'true' : undefined"
                aria-describedby="contact-email-hint contact-email-error"
            >
            <p id="contact-email-hint" class="booking-hint">
                An diese Adresse senden wir die Bestätigung mit Stornierungslink.
                <template v-if="account.customer?.emailVerified && state.contact.email.trim().toLowerCase() === account.customer.email">
                    Der Termin erscheint auch unter „Mein Konto“.
                </template>
                <template v-else-if="account.customer">
                    Unter „Mein Konto“ erscheinen nur Termine, die mit {{ account.customer.email }} gebucht werden{{ account.customer.emailVerified ? '' : ' (nach Bestätigung der Adresse)' }}.
                </template>
            </p>
            <p v-if="errors.email" id="contact-email-error" class="booking-error">{{ errors.email }}</p>
        </div>

        <div class="booking-field">
            <label for="contact-phone" class="booking-label">Telefonnummer <span aria-hidden="true">*</span></label>
            <input
                id="contact-phone"
                v-model="state.contact.phone"
                class="booking-input"
                type="tel"
                autocomplete="tel"
                maxlength="40"
                required
                :aria-invalid="errors.phone ? 'true' : undefined"
                aria-describedby="contact-phone-error"
            >
            <p v-if="errors.phone" id="contact-phone-error" class="booking-error">{{ errors.phone }}</p>
        </div>

        <div class="booking-field booking-upload">
            <label for="contact-registration" class="booking-label">Fahrzeugschein
                <span v-if="registrationRequired" aria-hidden="true">*</span>
                <span v-else class="booking-optional">(optional)</span>
            </label>
            <p id="contact-registration-hint" class="booking-hint">
                Foto oder Scan der Zulassungsbescheinigung Teil I, damit wir die passenden Teile vorab bestellen können.
                JPG, PNG, HEIC oder PDF, höchstens 10 MB.
            </p>

            <div v-if="state.vehicleRegistration" class="booking-upload__file">
                <i class="fas fa-file-circle-check" aria-hidden="true"></i>
                <span class="booking-upload__name">{{ state.vehicleRegistration.name }}</span>
                <span class="booking-hint">({{ formatSize(state.vehicleRegistration.size) }})</span>
                <button type="button" class="booking-upload__remove" @click="removeRegistration">
                    Entfernen<span class="visually-hidden">: {{ state.vehicleRegistration.name }}</span>
                </button>
            </div>
            <input
                v-show="!state.vehicleRegistration"
                id="contact-registration"
                ref="fileInput"
                class="booking-input booking-upload__input"
                type="file"
                name="vehicle_registration"
                :accept="registrationAccept"
                :aria-required="registrationRequired ? 'true' : undefined"
                :aria-invalid="registrationError ? 'true' : undefined"
                aria-describedby="contact-registration-hint contact-registration-error"
                @change="onRegistrationChange"
            >
            <p v-if="registrationError" id="contact-registration-error" class="booking-error" role="alert">{{ registrationError }}</p>
        </div>

        <div class="booking-field">
            <label for="contact-notes" class="booking-label">Anmerkungen <span class="booking-optional">(optional)</span></label>
            <textarea
                id="contact-notes"
                v-model="state.contact.notes"
                class="booking-input booking-textarea"
                rows="4"
                maxlength="1000"
                placeholder="z. B. Geräusche, Warnleuchten, Wünsche"
                :aria-invalid="errors.notes ? 'true' : undefined"
                aria-describedby="contact-notes-error"
            ></textarea>
            <p v-if="errors.notes" id="contact-notes-error" class="booking-error">{{ errors.notes }}</p>
        </div>

        <div class="booking-field booking-field--checkbox">
            <input
                id="contact-privacy"
                v-model="state.contact.privacy"
                class="booking-checkbox"
                type="checkbox"
                required
                :aria-invalid="errors.privacy ? 'true' : undefined"
                aria-describedby="contact-privacy-error"
            >
            <label for="contact-privacy" class="booking-checkbox-label">
                Ich habe die
                <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung<span class="visually-hidden"> (öffnet in neuem Tab)</span></a>
                gelesen und bin mit der Verarbeitung meiner Angaben zur Terminvereinbarung einverstanden. <span aria-hidden="true">*</span>
            </label>
            <p v-if="errors.privacy" id="contact-privacy-error" class="booking-error">{{ errors.privacy }}</p>
        </div>

        <p class="booking-hint"><span aria-hidden="true">*</span> Pflichtfeld</p>
    </fieldset>
</template>
