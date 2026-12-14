<script setup lang="ts">
import { business, telHref } from '../data/business';
import { press } from '../data/press';

// Intro text from the home page's "Über uns" section (HomePage.vue #about).
const highlights = [
    { icon: 'fa-award', title: 'Meisterbetrieb', text: 'Zertifizierter Fachbetrieb mit langjähriger Erfahrung.' },
    { icon: 'fa-shield-halved', title: '1 Jahr Garantie', text: 'Auf alle Reparaturen – für Sicherheit und Vertrauen.' },
    { icon: 'fa-language', title: 'Deutsch & Arabisch', text: 'Klare, verständliche Beratung ohne Missverständnisse.' },
    { icon: 'fa-handshake', title: 'Ehrliche Beratung', text: 'Präzise Arbeit und persönliche, individuelle Betreuung.' },
] as const;

function formatDate(iso: string): string {
    return new Date(`${iso}T12:00:00`).toLocaleDateString('de-DE', { day: 'numeric', month: 'long', year: 'numeric' });
}
</script>

<template>
    <section class="content about-page">
        <div class="container about-page__container">
            <header class="about-page__header">
                <p class="about-page__eyebrow">{{ business.name }}</p>
                <h1 class="about-page__title">Über uns</h1>
                <p class="about-page__lead">
                    Mein Name ist Kfz-Meister Khaled. Mit langjähriger Erfahrung und persönlichem Einsatz stehe ich Ihnen in
                    meinem Meisterbetrieb in Waldkappel zuverlässig zur Seite.
                </p>
            </header>

            <div class="about-page__text">
                <p>
                    Ihre Zufriedenheit steht bei mir an erster Stelle. Darum erhalten Sie auf alle Reparaturen eine 1 Jahr Garantie –
                    für absolute Sicherheit und Vertrauen in meinen Service. In meinem zertifizierten Fachbetrieb lege ich größten Wert
                    auf präzise Arbeit, ehrliche Beratung und individuelle Betreuung – damit Sie sich rundum wohl und gut aufgehoben fühlen.
                </p>
                <p>
                    Ich spreche Deutsch und Arabisch, um Sie klar und verständlich zu beraten, ganz ohne Missverständnisse. Ob kleine
                    Reparatur oder große Instandsetzung – bei mir ist Ihr Fahrzeug in den besten Händen.
                </p>
            </div>

            <ul class="about-page__highlights">
                <li v-for="item in highlights" :key="item.title" class="about-page__highlight">
                    <i class="fas" :class="item.icon" aria-hidden="true"></i>
                    <h2 class="about-page__highlight-title">{{ item.title }}</h2>
                    <p>{{ item.text }}</p>
                </li>
            </ul>

            <section class="about-page__press" aria-labelledby="press-title">
                <h2 id="press-title" class="about-page__section-title">Presse</h2>
                <article v-for="article in press" :key="article.url" class="press-card">
                    <p class="press-card__source">
                        <i class="fas fa-newspaper" aria-hidden="true"></i>
                        {{ article.source }}<template v-if="article.date"> · <time :datetime="article.date">{{ formatDate(article.date) }}</time></template>
                    </p>
                    <h3 class="press-card__title">„{{ article.title }}“</h3>
                    <p v-if="article.teaser" class="press-card__teaser">{{ article.teaser }}</p>
                    <a class="btn btn-outline press-card__link" :href="article.url" target="_blank" rel="noopener">
                        Artikel auf hna.de lesen <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                        <span class="visually-hidden">(öffnet in neuem Tab)</span>
                    </a>
                </article>
            </section>

            <section class="about-page__cta" aria-labelledby="cta-title">
                <h2 id="cta-title" class="about-page__section-title">Überzeugen Sie sich selbst</h2>
                <p>{{ business.address.street }}, {{ business.address.zipCity }} · Tel. <a :href="telHref(business.landline)">{{ business.landline }}</a> · Mobil <a :href="telHref(business.phone)">{{ business.phone }}</a></p>
                <div class="about-page__actions">
                    <RouterLink to="/termin" class="btn btn-primary">Termin vereinbaren</RouterLink>
                    <RouterLink to="/kontakt" class="btn btn-outline">Kontakt</RouterLink>
                </div>
            </section>
        </div>
    </section>
</template>
