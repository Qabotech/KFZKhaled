/**
 * Client-side mirror of App\Http\Requests\ContactRequest (same German messages).
 */
import { PHONE_PATTERN } from '../booking/validation';

export interface ContactForm {
    name: string;
    email: string;
    phone: string;
    message: string;
    privacy: boolean;
}

export type ContactErrors = Partial<Record<keyof ContactForm | 'submit', string>>;

const phoneRegex = new RegExp(PHONE_PATTERN);
// Pragmatic check; the server validates RFC-compliance.
const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function validateContactForm(form: ContactForm): ContactErrors {
    const errors: ContactErrors = {};
    const name = form.name.trim();
    const email = form.email.trim();
    const phone = form.phone.trim();
    const message = form.message.trim();

    if (name === '') {
        errors.name = 'Bitte geben Sie Ihren Namen ein.';
    } else if (name.length > 120) {
        errors.name = 'Name darf höchstens 120 Zeichen lang sein.';
    }
    if (email === '') {
        errors.email = 'Bitte geben Sie Ihre E-Mail-Adresse ein.';
    } else if (!emailRegex.test(email) || email.length > 190) {
        errors.email = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';
    }
    if (phone !== '' && !phoneRegex.test(phone)) {
        errors.phone = 'Bitte geben Sie eine gültige Telefonnummer ein.';
    }
    if (message === '') {
        errors.message = 'Bitte schreiben Sie uns eine Nachricht.';
    } else if (message.length < 10) {
        errors.message = 'Ihre Nachricht ist etwas kurz – bitte mindestens 10 Zeichen.';
    } else if (message.length > 2000) {
        errors.message = 'Nachricht darf höchstens 2000 Zeichen lang sein.';
    }
    if (!form.privacy) {
        errors.privacy = 'Bitte stimmen Sie der Datenschutzerklärung zu.';
    }
    return errors;
}
