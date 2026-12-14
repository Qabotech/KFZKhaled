<script setup lang="ts">
import { business } from '../data/business';
import { services } from '../data/services';

const steps = [
    { icon: 'fa-calendar-check', title: 'Termin buchen', text: 'Online in wenigen Minuten, telefonisch oder per WhatsApp.' },
    { icon: 'fa-car', title: 'Fahrzeug vorbeibringen', text: `Zum Termin zu uns in die ${business.address.street}, ${business.address.zipCity}.` },
    { icon: 'fa-shield-halved', title: 'Abholen mit Garantie', text: 'Fachgerecht erledigt – mit 1 Jahr Garantie auf alle Reparaturen.' },
] as const;
</script>

<template>
    <section class="content services-page">
        <div class="container services-page__container">
            <header class="services-page__header">
                <p class="services-page__eyebrow">{{ business.name }}</p>
                <h1 class="services-page__title">Unsere Leistungen</h1>
                <p class="services-page__lead">
                    Vom Ölwechsel bis zur Motoreninstandsetzung: In unserem Meisterbetrieb in Waldkappel ist Ihr Fahrzeug in besten Händen –
                    fachgerecht, transparent und mit 1 Jahr Garantie auf alle ausgeführten Arbeiten.
                </p>
            </header>

            <ul class="services-page__grid">
                <li v-for="service in services" :id="service.slug" :key="service.slug" class="service-tile">
                    <!-- Photo when available (data/services.ts → image), otherwise the icon. -->
                    <div class="service-tile__media" :class="{ 'has-image': service.image }">
                        <img v-if="service.image" :src="service.image" :alt="service.alt" loading="lazy" class="service-tile__image">
                        <img v-else :src="`/media/services/${service.icon}`" alt="" width="56" height="56" class="service-tile__icon">
                    </div>
                    <div class="service-tile__body">
                        <h2 class="service-tile__title">{{ service.title }}</h2>
                        <p class="service-tile__text">{{ service.description }}</p>
                        <RouterLink
                            v-if="service.bookingName"
                            class="btn btn-outline service-tile__button"
                            :to="{ name: 'termin', query: { leistung: service.bookingName } }"
                        >
                            Termin buchen<span class="visually-hidden">: {{ service.title }}</span>
                        </RouterLink>
                        <RouterLink v-else class="btn btn-outline service-tile__button" to="/kontakt">
                            Anfragen<span class="visually-hidden">: {{ service.title }}</span>
                        </RouterLink>
                    </div>
                </li>
            </ul>

            <section class="services-page__steps" aria-labelledby="steps-title">
                <h2 id="steps-title" class="services-page__section-title">So einfach geht's</h2>
                <ol class="services-page__step-list">
                    <li v-for="(step, index) in steps" :key="step.title" class="services-page__step">
                        <span class="services-page__step-number" aria-hidden="true">{{ index + 1 }}</span>
                        <i class="fas" :class="step.icon" aria-hidden="true"></i>
                        <h3 class="services-page__step-title">{{ step.title }}</h3>
                        <p>{{ step.text }}</p>
                    </li>
                </ol>
            </section>

            <section class="services-page__cta" aria-labelledby="services-cta-title">
                <h2 id="services-cta-title" class="services-page__section-title">Ihre Leistung ist nicht dabei?</h2>
                <p>Sprechen Sie uns an – wir finden eine Lösung für Ihr Fahrzeug.</p>
                <div class="services-page__actions">
                    <RouterLink to="/termin" class="btn btn-primary">Termin vereinbaren</RouterLink>
                    <RouterLink to="/kontakt" class="btn btn-outline">Kontakt</RouterLink>
                </div>
            </section>
        </div>
    </section>
</template>
