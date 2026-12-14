<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { business } from '../data/business';
import { useSamePageLink } from '../composables/useSamePageLink';
import { openConsentSettings } from '../consent/consentManager';

// Markup and classes ported 1:1 from legacy/footer.html.
const navigationLinks = [
    { to: '/#home', label: 'Home' },
    { to: '/leistungen', label: 'Leistungen' },
    { to: '/ueber-uns', label: 'Über uns' },
    { to: '/kontakt', label: 'Kontakt' },
] as const;

const resourceLinks = [
    { to: '/impressum', label: 'Impressum' },
    { to: '/agb', label: 'AGB' },
    { to: '/datenschutz', label: 'Datenschutz' },
] as const;

const scrollIfCurrent = useSamePageLink();

// Cookie consent pilot: the banner exists on the home page only, so the
// "Cookie-Einstellungen" link is shown there only. Show it everywhere on rollout.
const route = useRoute();
const consentPilot = computed(() => route.name === 'home');
</script>

<template>
    <div id="footer-container">
        <footer class="footer">
            <div class="container">
                <div class="footer-content">
                    <div class="footer-brand">
                        <div class="nav-brand">
                            <img src="/media/Logo.png" alt="Auto Logo" class="nav-logo">
                        </div>
                        <div class="social-links">
                            <a :href="business.social.instagram" target="_blank" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                            <a :href="`mailto:${business.email}`" class="social-link"><i class="fa fa-envelope"></i></a>
                            <a :href="business.social.facebook" class="social-link" target="_blank"><i class="fa-brands fa-facebook"></i></a>
                        </div>
                    </div>
                    <div class="footer-links">
                        <div class="footer-column">
                            <h4>Navigation</h4>
                            <ul>
                                <li v-for="link in navigationLinks" :key="link.to">
                                    <RouterLink :to="link.to" @click="scrollIfCurrent(link.to)">{{ link.label }}</RouterLink>
                                </li>
                            </ul>
                        </div>
                        <div class="footer-column">
                            <h4>Ressourcen</h4>
                            <ul>
                                <li v-for="link in resourceLinks" :key="link.to">
                                    <RouterLink :to="link.to" @click="scrollIfCurrent(link.to)">{{ link.label }}</RouterLink>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="footer-bottom">
                    <p>&copy; 2026 Kfz Meisterbetrieb Khaled. Alle Rechte vorbehalten.</p>
                    <button v-if="consentPilot" type="button" class="cc-footer-link" @click="openConsentSettings()">Cookie-Einstellungen</button>
                </div>
            </div>
        </footer>
    </div>
</template>
