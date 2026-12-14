<script setup lang="ts">
import { nextTick, reactive, ref } from 'vue';
import { business, telHref, whatsapp } from '../data/business';
import { useOpeningHours } from '../composables/useOpeningHours';
import { validateContactForm, type ContactErrors, type ContactForm } from '../contact/validation';
import ConsentGate from '../components/ConsentGate.vue';
// The map's "Cookie-Einstellungen" button needs the consent dialog on this page too.
import CookieConsent from '../components/CookieConsent.vue';

const openingHours = useOpeningHours();

const form = reactive<ContactForm>({ name: '', email: '', phone: '', message: '', privacy: false });
/** Honeypot; stays empty for humans. */
const website = ref('');
const errors = ref<ContactErrors>({});
const sending = ref(false);
const sent = ref(false);
const successEl = ref<HTMLElement | null>(null);

const GENERIC = `Ihre Nachricht konnte leider nicht gesendet werden. Bitte rufen Sie uns an: ${business.phone}`;

async function submit(): Promise<void> {
    if (sending.value) {
        return;
    }
    errors.value = validateContactForm(form);
    if (Object.keys(errors.value).length > 0) {
        await nextTick();
        document.querySelector<HTMLElement>('.contact-form [aria-invalid="true"]')?.focus();
        return;
    }

    sending.value = true;
    try {
        const response = await fetch('/api/contact', {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...form, website: website.value }),
        });
        const body = (await response.json().catch(() => ({}))) as { message?: string; errors?: Record<string, string[]> };

        if (response.ok) {
            sent.value = true;
            await nextTick();
            successEl.value?.focus();
        } else if (response.status === 422 && body.errors) {
            const fieldErrors: ContactErrors = {};
            for (const [field, messages] of Object.entries(body.errors)) {
                fieldErrors[field as keyof ContactErrors] = messages[0];
            }
            errors.value = fieldErrors;
        } else if (response.status === 429) {
            errors.value = { submit: 'Zu viele Anfragen. Bitte warten Sie eine Minute und versuchen Sie es erneut.' };
        } else {
            errors.value = { submit: body.message ?? GENERIC };
        }
    } catch {
        errors.value = { submit: 'Keine Verbindung. Bitte prüfen Sie Ihre Internetverbindung.' };
    } finally {
        sending.value = false;
    }
}
</script>

<template>
    <section class="content contact-page">
        <div class="container contact-page__container">
            <header class="contact-page__header">
                <p class="contact-page__eyebrow">{{ business.name }}</p>
                <h1 class="contact-page__title">Kontakt</h1>
                <p class="contact-page__lead">
                    Sie haben eine Frage oder möchten einen Termin? Rufen Sie an, schreiben Sie uns oder kommen Sie einfach vorbei.
                </p>
            </header>

            <ul class="contact-page__cards">
                <li class="contact-card">
                    <i class="fas fa-phone" aria-hidden="true"></i>
                    <h2 class="contact-card__title">Telefon</h2>
                    <span class="contact-card__line">Werkstatt: <a :href="telHref(business.landline)">{{ business.landline }}</a></span>
                    <span class="contact-card__line">Mobil: <a :href="telHref(business.phone)">{{ business.phone }}</a></span>
                </li>
                <li class="contact-card">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    <h2 class="contact-card__title">WhatsApp</h2>
                    <a :href="whatsapp.contact" target="_blank" rel="noopener">Nachricht schreiben<span class="visually-hidden"> (öffnet in neuem Tab)</span></a>
                </li>
                <li class="contact-card">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <h2 class="contact-card__title">E-Mail</h2>
                    <a :href="`mailto:${business.email}`">{{ business.email }}</a>
                </li>
                <li class="contact-card">
                    <i class="fas fa-location-dot" aria-hidden="true"></i>
                    <h2 class="contact-card__title">Adresse</h2>
                    <address>{{ business.address.street }}<br>{{ business.address.zipCity }}</address>
                </li>
            </ul>

            <div class="contact-page__grid">
                <section class="contact-page__panel" aria-labelledby="form-title">
                    <h2 id="form-title" class="contact-page__section-title">Schreiben Sie uns</h2>

                    <div v-if="sent" ref="successEl" class="contact-page__success" role="status" tabindex="-1">
                        <i class="fas fa-circle-check" aria-hidden="true"></i>
                        <p><strong>Vielen Dank, {{ form.name.trim() }}!</strong><br>Ihre Nachricht ist bei uns angekommen. Wir melden uns so schnell wie möglich.</p>
                    </div>

                    <form v-else class="contact-form" novalidate :aria-busy="sending" @submit.prevent="submit">
                        <div class="booking-field">
                            <label for="contact-form-name" class="booking-label">Name <span aria-hidden="true">*</span></label>
                            <input id="contact-form-name" v-model="form.name" class="booking-input" type="text" autocomplete="name" maxlength="120" required
                                :aria-invalid="errors.name ? 'true' : undefined" aria-describedby="contact-form-name-error">
                            <p v-if="errors.name" id="contact-form-name-error" class="booking-error">{{ errors.name }}</p>
                        </div>

                        <div class="contact-form__row">
                            <div class="booking-field">
                                <label for="contact-form-email" class="booking-label">E-Mail-Adresse <span aria-hidden="true">*</span></label>
                                <input id="contact-form-email" v-model="form.email" class="booking-input" type="email" autocomplete="email" maxlength="190" required
                                    :aria-invalid="errors.email ? 'true' : undefined" aria-describedby="contact-form-email-error">
                                <p v-if="errors.email" id="contact-form-email-error" class="booking-error">{{ errors.email }}</p>
                            </div>
                            <div class="booking-field">
                                <label for="contact-form-phone" class="booking-label">Telefon <span class="booking-optional">(optional)</span></label>
                                <input id="contact-form-phone" v-model="form.phone" class="booking-input" type="tel" autocomplete="tel" maxlength="40"
                                    :aria-invalid="errors.phone ? 'true' : undefined" aria-describedby="contact-form-phone-error">
                                <p v-if="errors.phone" id="contact-form-phone-error" class="booking-error">{{ errors.phone }}</p>
                            </div>
                        </div>

                        <div class="booking-field">
                            <label for="contact-form-message" class="booking-label">Nachricht <span aria-hidden="true">*</span></label>
                            <textarea id="contact-form-message" v-model="form.message" class="booking-input booking-textarea" rows="6" maxlength="2000" required
                                placeholder="z. B. Fahrzeug, Anliegen, Wunschtermin"
                                :aria-invalid="errors.message ? 'true' : undefined" aria-describedby="contact-form-message-error"></textarea>
                            <p v-if="errors.message" id="contact-form-message-error" class="booking-error">{{ errors.message }}</p>
                        </div>

                        <div class="booking-field booking-field--checkbox">
                            <input id="contact-form-privacy" v-model="form.privacy" class="booking-checkbox" type="checkbox" required
                                :aria-invalid="errors.privacy ? 'true' : undefined" aria-describedby="contact-form-privacy-error">
                            <label for="contact-form-privacy" class="booking-checkbox-label">
                                Ich habe die
                                <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung<span class="visually-hidden"> (öffnet in neuem Tab)</span></a>
                                gelesen und bin einverstanden, dass meine Angaben zur Beantwortung meiner Anfrage verwendet werden. <span aria-hidden="true">*</span>
                            </label>
                            <p v-if="errors.privacy" id="contact-form-privacy-error" class="booking-error">{{ errors.privacy }}</p>
                        </div>

                        <!-- Honeypot: hidden from people and assistive tech; bots tend to fill it. -->
                        <div class="booking-hp" aria-hidden="true">
                            <label for="contact-form-website">Website (bitte leer lassen)</label>
                            <input id="contact-form-website" v-model="website" type="text" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <p v-if="errors.submit" class="booking-alert" role="alert">{{ errors.submit }}</p>

                        <button type="submit" class="btn btn-primary contact-form__submit" :disabled="sending">
                            {{ sending ? 'Wird gesendet …' : 'Nachricht senden' }}
                        </button>
                        <p class="booking-hint"><span aria-hidden="true">*</span> Pflichtfeld</p>
                    </form>
                </section>

                <aside class="contact-page__side">
                    <section class="contact-page__panel" aria-labelledby="hours-title">
                        <h2 id="hours-title" class="contact-page__section-title">Öffnungszeiten</h2>
                        <ul class="contact-page__hours">
                            <li v-for="line in openingHours" :key="line">{{ line }}</li>
                        </ul>
                        <RouterLink to="/termin" class="btn btn-outline contact-page__book">Termin online buchen</RouterLink>
                    </section>

                    <div class="contact-page__map">
                        <!-- Google Maps sets cookies and contacts Google: blocked until "Marketing" is granted. -->
                        <ConsentGate
                            category="marketing"
                            service="Google Maps"
                            purpose="Hier zeigen wir Ihnen unseren Standort auf einer Karte von Google Maps."
                            action-label="Karte laden"
                        >
                            <iframe :src="business.mapEmbedUrl" title="Standort auf Google Maps"
                                width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </ConsentGate>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <CookieConsent />
</template>
