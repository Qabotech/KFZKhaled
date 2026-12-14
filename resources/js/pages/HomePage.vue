<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { business, whatsapp } from '../data/business';
import { useFadeInOnScroll } from '../composables/useFadeInOnScroll';
import { useParallax } from '../composables/useParallax';
import { useOpeningHours } from '../composables/useOpeningHours';
import { services } from '../data/services';
import { googleRating, reviews, reviewsUrl } from '../data/reviews';
import ConsentGate from '../components/ConsentGate.vue';
import CookieConsent from '../components/CookieConsent.vue';
import SitePopup from '../components/SitePopup.vue';

// Markup and classes ported 1:1 from legacy/index.html (commented-out
// sections omitted). Behaviour from legacy/script.js and the inline script.

const whyChooseList = ['Zertifizierte Techniker', 'Schnelle Bearbeitungszeit', 'Faire Preise', 'Umfassende Garantie'] as const;

const servicesGrid = ref<HTMLElement | null>(null);
const heroBg = ref<HTMLElement | null>(null);
const heroContentAnimated = ref(false);

useFadeInOnScroll(servicesGrid, '.service-card');
useParallax(heroBg, 0.5);
const openingHours = useOpeningHours();

// Hero entrance animation 500 ms after mount (legacy/script.js).
let heroTimer: ReturnType<typeof setTimeout> | undefined;
onMounted(() => {
    heroTimer = setTimeout(() => {
        heroContentAnimated.value = true;
    }, 500);
});
onUnmounted(() => clearTimeout(heroTimer));

// Reviews longer than this start collapsed with a "Weiterlesen" button.
const REVIEW_PREVIEW_CHARS = 420;
const expandedReviews = ref(new Set<number>());
const isLongReview = (text: string): boolean => text.length > REVIEW_PREVIEW_CHARS;
function toggleReview(index: number): void {
    const next = new Set(expandedReviews.value);
    if (!next.delete(index)) next.add(index);
    expandedReviews.value = next;
}
</script>

<template>
    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-bg" ref="heroBg"></div>
        <div class="container">
            <div class="hero-content" :class="{ 'fade-in-up': heroContentAnimated }">
                <h1 class="hero-title">Willkommen bei Ihrem Kfz-Meisterbetrieb in Waldkappel
                </h1>
                <p class="hero-description">Meisterservice rund ums Auto – zuverlässig, ehrlich, kompetent. Sie suchen eine vertrauenswürdige Werkstatt in Waldkappel und Umgebung? Dann sind Sie bei uns genau richtig! Als zertifizierter Kfz-Meisterbetrieb bieten wir Ihnen Reparaturen
                    aller Art – fachgerecht, transparent und mit 1 Jahr Garantie auf alle ausgeführten Arbeiten. Egal ob Inspektion, Klimaservice, Motoreninstandsetzung oder Reifendienst: Wir kümmern uns um Ihr Fahrzeug – schnell, zuverlässig und mit
                    Leidenschaft fürs Handwerk.
                </p>
                <!-- Online booking (was a WhatsApp link: whatsapp.booking in data/business.ts). -->
                <RouterLink class="btn btn-primary btn-large Termin-btn" :to="{ name: 'termin' }">Termin
                        buchen</RouterLink>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about" id="about">
        <div class="container">
            <div class="about-grid">
                <div class="about-image">
                    <!-- Photo: HNA (article linked on /ueber-uns). -->
                    <img src="https://www.hna.de/asset/khaled-abdo-alkaddour-ist-der-inhaber-eines-kfz-betriebs-in-waldkappel-er-kam-als-fluechtling-nach-deutschland-betrieb-zieht-ab-dem-oktober-2026-nach-2tl138cpk59wtvs6kc7rxjk.webp" alt="Kfz-Meister Khaled Abdo Alkaddour, Inhaber des Kfz-Meisterbetriebs in Waldkappel" loading="lazy" referrerpolicy="no-referrer">
                </div>
                <div class="about-content">
                    <h2 class="section-title">Über uns</h2>
                    <p class="about-text">
                        Ihre Zufriedenheit steht bei mir an erster Stelle. Darum erhalten Sie auf alle Reparaturen eine 1 Jahr Garantie – für absolute Sicherheit und Vertrauen in meinen Service. Mein Name ist Kfz-Meister Khaled. Mit langjähriger Erfahrung und persönlichem Einsatz
                        stehe ich Ihnen jederzeit zuverlässig zur Seite. In meinem zertifizierten Fachbetrieb lege ich größten Wert auf präzise Arbeit, ehrliche Beratung und individuelle Betreuung – damit Sie sich rundum wohl und gut aufgehoben fühlen.

                    </p>
                    <p class="about-text">
                        Ich spreche Deutsch und Arabisch, um Sie klar und verständlich zu beraten, ganz ohne Missverständnisse. Ob kleine Reparatur oder große Instandsetzung – bei mir ist Ihr Fahrzeug in den besten Händen. Überzeugen Sie sich selbst von meinem erstklassigen
                        Service!
                    </p>
                    <RouterLink to="/ueber-uns" class="btn btn-outline more-btn">Mehr erfahren</RouterLink>
                </div>
            </div>
        </div>
    </section>

    <section class="services" id="services">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Unsere Leistungen</h2>
                <p class="section-description">Unsere Werkstatt bietet Ihnen unter anderem</p>
            </div>
            <div class="services-grid" ref="servicesGrid">
                <div v-for="service in services" :key="service.slug" class="service-card">
                    <div class="service-icon">
                        <img :src="`/media/services/${service.icon}`" :alt="service.alt" width="48" height="48">
                    </div>
                    <h3 class="service-title">{{ service.title }}</h3>
                    <p class="service-description">{{ service.description }}</p>
                </div>
            </div>
            <div class="services-more">
                <RouterLink to="/leistungen" class="btn btn-outline">Alle Leistungen</RouterLink>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section class="why-choose">
        <div class="container">
            <div class="why-choose-grid">
                <div class="why-choose-content">
                    <h2 class="section-title">Warum uns wählen?</h2>
                    <p class="why-choose-text">
                        Bei uns ist Ihr Fahrzeug in besten Händen. Wir bieten Ihnen professionelle Beratung, schnelle Reparaturen und transparente Preisgestaltung.
                    </p>
                    <p class="why-choose-text">
                        Vertrauen Sie auf unsere langjährige Erfahrung, moderne Technik und unsere Leidenschaft für Ihr Auto.
                    </p>
                    <ul class="why-choose-list">
                        <li v-for="item in whyChooseList" :key="item">✓ {{ item }}</li>
                    </ul>
                </div>
                <div class="why-choose-image">
                    <img src="/media/home/whyus.jpg" alt="Kfz-Mechaniker mit Schraubenschlüssel an einem zerlegten Motor in der Werkstatt" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- Customer reviews (Google), hidden while resources/js/data/reviews.ts is empty -->
    <section v-if="reviews.length" class="reviews" id="reviews" aria-labelledby="reviews-title">
        <div class="container">
            <div class="section-header">
                <h2 id="reviews-title" class="section-title">Das sagen unsere Kunden</h2>
                <p class="section-description">Ausgewählte Bewertungen unserer Kunden auf Google</p>
                <a :href="reviewsUrl" target="_blank" rel="noopener" class="rating-badge">
                    <span class="rating-badge__value">{{ googleRating.average.toFixed(1).replace('.', ',') }}</span>
                    <span class="rating-badge__stars" role="img" :aria-label="`${googleRating.average.toFixed(1).replace('.', ',')} von 5 Sternen`">
                        <i v-for="n in 5" :key="n" class="fa-solid fa-star" aria-hidden="true"></i>
                    </span>
                    <span class="rating-badge__label">
                        <i class="fa-brands fa-google" aria-hidden="true"></i>
                        Gesamtbewertung auf Google<template v-if="googleRating.count"> · {{ googleRating.count }} Bewertungen</template>
                    </span>
                </a>
            </div>
            <div class="reviews-grid">
                <figure v-for="(review, index) in reviews" :key="review.author" class="review-card">
                    <div class="review-stars" role="img" :aria-label="`${review.rating} von 5 Sternen`">
                        <i v-for="n in 5" :key="n" class="fa-solid fa-star" :class="{ 'is-empty': n > review.rating }" aria-hidden="true"></i>
                    </div>
                    <blockquote :id="`review-${index}`" class="review-text" :class="{ 'is-collapsed': isLongReview(review.text) && !expandedReviews.has(index) }">
                        <p>{{ review.text }}</p>
                    </blockquote>
                    <button
                        v-if="isLongReview(review.text)"
                        type="button"
                        class="review-more"
                        :aria-expanded="expandedReviews.has(index)"
                        :aria-controls="`review-${index}`"
                        @click="toggleReview(index)"
                    >
                        {{ expandedReviews.has(index) ? 'Weniger anzeigen' : 'Weiterlesen' }}
                    </button>
                    <figcaption class="review-author">
                        <span class="review-name">{{ review.author }}</span>
                        <span class="review-meta">
                            <i class="fa-brands fa-google" aria-hidden="true"></i>
                            Google<template v-if="review.date"> · {{ review.date }}</template>
                        </span>
                        <a v-if="review.url" :href="review.url" target="_blank" rel="noopener" class="review-link">Auf Google ansehen</a>
                    </figcaption>
                </figure>
            </div>
            <div class="reviews-cta">
                <a :href="reviewsUrl" target="_blank" rel="noopener" class="btn btn-outline">Alle Bewertungen auf Google</a>
            </div>
            <p class="reviews-note">
                Auszug aus unseren Google-Bewertungen, ausgewählt nach Ausführlichkeit und unverändert übernommen.
                Die Bewertungen werden von Google veröffentlicht; wir prüfen nicht, ob die Verfasser unsere Leistungen in Anspruch genommen haben.
            </p>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <h2 class="cta-title">Kümmern Sie sich um Ihr Fahrzeug</h2>

                <a :href="whatsapp.contact" target="_blank">
                    <button class="btn btn-primary btn-large default-btn">Kontaktieren
                            Sie
                            uns</button>
                </a>
            </div>

        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact" id="contact">
        <div class="container">
            <div class="contact-grid">
                <div class="contact-info">
                    <div class="contact-item">
                        <h3>Standort</h3>
                        <p>{{ business.address.street }}<br>{{ business.address.zipCity }}</p>
                    </div>
                    <div class="contact-item">
                        <h3>Öffnungszeiten</h3>
                        <p>
                            <template v-for="(line, index) in openingHours" :key="line">
                                <br v-if="index > 0">{{ line }}
                            </template>
                        </p>
                    </div>
                    <div class="contact-item">
                        <h3>Kontaktieren Sie uns</h3>
                        <p>Tel.: {{ business.landline }}<br>Handy: {{ business.phone }}<br>Email: {{ business.email }}
                        </p>
                    </div>
                </div>
                <div class="contact-map">
                    <!-- Google Maps sets cookies and contacts Google: blocked until "Marketing" is granted. -->
                    <ConsentGate
                        category="marketing"
                        service="Google Maps"
                        purpose="Hier zeigen wir Ihnen unseren Standort auf einer Karte von Google Maps."
                        action-label="Karte laden"
                    >
                        <iframe :src="business.mapEmbedUrl"
                            width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </ConsentGate>
                </div>

            </div>
        </div>
    </section>

    <!-- Cookie consent pilot: home page only. -->
    <CookieConsent />
    <SitePopup />
</template>
