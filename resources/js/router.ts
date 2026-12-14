import { createRouter, createWebHistory } from 'vue-router';
import { applySeo, type PageKey } from './seo';
import { ensureLegacyFonts } from './legacyFonts';
import HomePage from './pages/HomePage.vue';
import ImpressumPage from './pages/ImpressumPage.vue';
import DatenschutzPage from './pages/DatenschutzPage.vue';
import AgbPage from './pages/AgbPage.vue';
import NotFoundPage from './pages/NotFoundPage.vue';

declare module 'vue-router' {
    interface RouteMeta {
        page: PageKey;
    }
}

// Paths must match routes/web.php.
export const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: HomePage, meta: { page: 'home' } },
        { path: '/impressum', name: 'impressum', component: ImpressumPage, meta: { page: 'impressum' } },
        { path: '/datenschutz', name: 'datenschutz', component: DatenschutzPage, meta: { page: 'datenschutz' } },
        { path: '/agb', name: 'agb', component: AgbPage, meta: { page: 'agb' } },
        { path: '/leistungen', name: 'leistungen', component: () => import('./pages/LeistungenPage.vue'), meta: { page: 'leistungen' } },
        { path: '/kontakt', name: 'kontakt', component: () => import('./pages/KontaktPage.vue'), meta: { page: 'kontakt' } },
        { path: '/ueber-uns', name: 'ueberUns', component: () => import('./pages/UeberUnsPage.vue'), meta: { page: 'ueberUns' } },
        // Lazy-loaded so the booking code is not part of the home bundle.
        { path: '/termin', name: 'termin', component: () => import('./pages/BookingPage.vue'), meta: { page: 'termin' } },
        {
            path: '/termin/:token([0-9a-fA-F-]{36})/stornieren',
            name: 'terminStornieren',
            component: () => import('./pages/CancelBookingPage.vue'),
            meta: { page: 'terminStornieren' },
        },
        // Customer account (lazy-loaded; API in resources/js/account).
        { path: '/konto', name: 'konto', component: () => import('./pages/account/AccountOverviewPage.vue'), meta: { page: 'konto' } },
        { path: '/konto/anmelden', name: 'kontoAnmelden', component: () => import('./pages/account/AccountLoginPage.vue'), meta: { page: 'kontoAnmelden' } },
        { path: '/konto/registrieren', name: 'kontoRegistrieren', component: () => import('./pages/account/AccountRegisterPage.vue'), meta: { page: 'kontoRegistrieren' } },
        { path: '/konto/passwort-vergessen', name: 'kontoPasswortVergessen', component: () => import('./pages/account/AccountForgotPasswordPage.vue'), meta: { page: 'kontoPasswortVergessen' } },
        { path: '/konto/passwort-neu', name: 'kontoPasswortNeu', component: () => import('./pages/account/AccountResetPasswordPage.vue'), meta: { page: 'kontoPasswortNeu' } },
        { path: '/:pathMatch(.*)*', name: 'notFound', component: NotFoundPage, meta: { page: 'notFound' } },
    ],
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) {
            return savedPosition;
        }

        // Smooth scroll within the same page (like the legacy in-page anchors);
        // jump instantly when arriving from another page or on first load.
        const samePage = from.matched.length > 0 && to.path === from.path;

        if (to.hash) {
            return { el: to.hash, behavior: samePage ? 'smooth' : 'instant' };
        }

        return { top: 0, behavior: 'instant' };
    },
});

router.afterEach((to) => {
    applySeo(to.meta.page);
    ensureLegacyFonts(to.meta.page);
});
