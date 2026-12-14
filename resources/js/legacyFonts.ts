import type { PageKey } from './seo';

/**
 * Pilot transition helper (fonts).
 *
 * The home page uses self-hosted fonts and the server leaves out the Google
 * Fonts link there. Pages not yet migrated still use Inter from Google Fonts.
 * When a visitor starts on home and navigates within the app to such a page,
 * add the legacy link so that page keeps its font.
 *
 * Remove this file (and its call in router.ts) once every page uses the
 * self-hosted fonts.
 */
// Booking pages also use the self-hosted fonts: no Google request on that
// flow (DSGVO). Keep in sync with SELF_HOSTED_FONT_PAGES in app.blade.php.
const PILOT_PAGES: readonly PageKey[] = ['home', 'termin', 'terminStornieren', 'ueberUns', 'kontakt', 'leistungen'];
const LINK_ID = 'legacy-google-fonts';
const HREF = 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap';

export function ensureLegacyFonts(page: PageKey): void {
    if (PILOT_PAGES.includes(page) || document.getElementById(LINK_ID)) {
        return;
    }

    const link = document.createElement('link');
    link.id = LINK_ID;
    link.rel = 'stylesheet';
    link.href = HREF;
    document.head.appendChild(link);
}
