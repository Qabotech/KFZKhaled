/**
 * Business details used across the site (single source of truth).
 * Previously duplicated in index.html, impressum.html, datenschutz.html,
 * footer.html, apps.js and script.js.
 */
export const business = {
    name: 'Kfz Meisterbetrieb Khaled',
    owner: 'Khaled Abdo Alkaddour',
    address: {
        street: 'Landstraße 54',
        zipCity: '37284 Waldkappel',
        country: 'Deutschland',
    },
    /** Mobile (also WhatsApp). */
    phone: '0176 23393002',
    /** Workshop landline. */
    landline: '05658 9239324',
    email: 'info@kfzmeisterkhaled.de',
    vatId: 'DE456935055',
    /**
     * Fallback only: the homepage loads the current hours (edited in
     * /admin/oeffnungszeiten) from GET /api/opening-hours, see
     * composables/useOpeningHours.ts.
     */
    openingHours: [
        'Montag - Donnerstag: 09:00 – 19:00',
        'Freitag: 09:00 – 12:30 , 15:00-19:00',
        'Samstag: 10:00 – 19:00',
        'Sonntag: Geschlossen',
    ],
    social: {
        instagram: 'https://www.instagram.com/kfzmeisterbetriebkhaled/',
        facebook: 'https://www.facebook.com/profile.php?id=61580194651874',
    },
    mapEmbedUrl:
        'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d80114.12691165763!2d9.785796733587272!3d51.13490431970442!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x44e0d737c7bb063b%3A0x839a2cda1455dd7e!2sKfz-Meisterbetrieb%20Khaled!5e0!3m2!1sen!2sde!4v1755641045321!5m2!1sen!2sde',
} as const;

/** tel: link in international format, e.g. '05658 9239324' → 'tel:+4956589239324'. */
export function telHref(number: string): string {
    return `tel:+49${number.replace(/\s/g, '').replace(/^0/, '')}`;
}

/** WhatsApp deep links, copied verbatim from the legacy site. */
export const whatsapp = {
    /** "Kontaktieren Sie uns" CTA (plain link, no prefilled text). */
    contact: 'https://api.whatsapp.com/send/?phone=4917623393002&type=phone_number&app_absent=0',
    /** "Termin buchen" button. */
    booking:
        'https://api.whatsapp.com/send/?phone=4917623393002&text=Hallo%2C+ich+w%C3%BCrde+gerne+einen+Termin+f%C3%BCr+mein+Auto+bei+euch+buchen.+K%C3%B6nnt+ihr+mir+bitte+die+verf%C3%BCgbaren+Zeiten+mitteilen%3F+Vielen+Dank%21&type=phone_number&app_absent=0',
    /** "Mehr erfahren" button. */
    moreInfo:
        'https://api.whatsapp.com/send/?phone=4917623393002&text=Hallo%2C+ich+w%C3%BCrde+gerne+mehr+%C3%BCber+Ihre+Firma+und+Ihre+Services+erfahren.+K%C3%B6nnten+Sie+mir+bitte+weitere+Informationen+zusenden%3F+Vielen+Dank%21&type=phone_number&app_absent=0',
} as const;

export function openWhatsApp(url: string): void {
    window.open(url, '_blank');
}
