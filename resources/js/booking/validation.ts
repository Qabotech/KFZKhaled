/**
 * Client-side mirror of App\Http\Requests\Appointments\StoreAppointmentRequest
 * and App\Rules\GermanLicensePlate. Same patterns and German messages; the
 * patterns are compared by tests/Unit/GermanLicensePlateTest.php.
 */
import type { FieldErrors } from './types';

// Keep identical to GermanLicensePlate::PATTERN.
export const PLATE_PATTERN = '^([A-ZÄÖÜ]{1,3})([- ]?)([A-Z]{1,2})[- ]?([1-9][0-9]{0,3})([EH]?)$';
// Keep identical to StoreAppointmentRequest::PHONE_PATTERN.
export const PHONE_PATTERN = '^[+0-9 ()\\/-]{6,40}$';

// Keep identical to StoreAppointmentRequest::REGISTRATION_MIMES / REGISTRATION_MAX_KB.
export const REGISTRATION_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif', 'pdf'];
export const REGISTRATION_MAX_BYTES = 10240 * 1024;

export const PLATE_MESSAGE = 'Bitte geben Sie ein gültiges deutsches Kennzeichen ein (z. B. ESW-AB 123).';

const plateRegex = new RegExp(PLATE_PATTERN, 'u');
const phoneRegex = new RegExp(PHONE_PATTERN);
// Pragmatic check; the server validates RFC-compliance.
const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function cleanPlate(value: string): string {
    return value
        .trim()
        .toUpperCase()
        .replace(/\s*[-‐–—]\s*/gu, '-')
        .replace(/\s+/gu, ' ');
}

function parsePlate(value: string): [string, string, string, string, string] | null {
    const m = plateRegex.exec(cleanPlate(value));
    if (!m) {
        return null;
    }
    const [, district = '', separator = '', letters = '', number = '', suffix = ''] = m;
    return [district, separator, letters, number, suffix];
}

export function isValidPlate(value: string): boolean {
    return parsePlate(value) !== null;
}

/** Same as GermanLicensePlate::normalize(): "esw ab 123" → "ESW-AB 123". */
export function normalizePlate(value: string): string {
    const parts = parsePlate(value);
    if (!parts) {
        return cleanPlate(value);
    }
    const [district, separator, letters, number, suffix] = parts;
    return separator === '' ? `${district}${letters}${number}${suffix}` : `${district}-${letters} ${number}${suffix}`;
}

export function validateServices(serviceIds: number[]): FieldErrors {
    return serviceIds.length === 0 ? { services: 'Bitte wählen Sie mindestens eine Leistung aus.' } : {};
}

export const MAX_MILEAGE = 2_000_000;

/**
 * "123.456 km", "123 456" → "123456"; mirror of
 * StoreAppointmentRequest::normalizeMileage().
 */
export function normalizeMileage(value: string): string {
    return value.trim().replace(/\s*km\.?$/i, '').replace(/[\s.\u00A0\u202F]/g, '');
}

/** Anmerkungen (optional), asked in step 2 with the vehicle. */
export function validateNotes(notes: string): FieldErrors {
    return notes.trim().length > 1000 ? { notes: 'Anmerkungen darf höchstens 1000 Zeichen lang sein.' } : {};
}

export function validateVehicle(vehicle: { plate: string; make: string; model: string; mileage: string }): FieldErrors {
    const errors: FieldErrors = {};
    if (vehicle.plate.trim() === '') {
        errors.vehicle_plate = 'Bitte geben Sie Ihr Kennzeichen ein.';
    } else if (!isValidPlate(vehicle.plate)) {
        errors.vehicle_plate = PLATE_MESSAGE;
    }
    if (vehicle.make.trim() === '') {
        errors.vehicle_make = 'Bitte geben Sie die Fahrzeugmarke ein.';
    } else if (vehicle.make.trim().length > 60) {
        errors.vehicle_make = 'Marke darf höchstens 60 Zeichen lang sein.';
    }
    if (vehicle.model.trim().length > 60) {
        errors.vehicle_model = 'Modell darf höchstens 60 Zeichen lang sein.';
    }
    const mileage = normalizeMileage(vehicle.mileage);
    if (mileage !== '' && !/^\d+$/.test(mileage)) {
        errors.vehicle_mileage = 'Bitte geben Sie den Kilometerstand als ganze Zahl ein (z. B. 123456).';
    } else if (mileage !== '' && Number(mileage) > MAX_MILEAGE) {
        errors.vehicle_mileage = 'Der Kilometerstand darf höchstens 2.000.000 km betragen.';
    }
    return errors;
}

export function validateDateTime(date: string | null, time: string | null): FieldErrors {
    return date && time ? {} : { starts_at: 'Bitte wählen Sie einen Termin.' };
}

export function validateContact(contact: { name: string; email: string; phone: string; privacy: boolean }): FieldErrors {
    const errors: FieldErrors = {};
    const name = contact.name.trim();
    const email = contact.email.trim();
    const phone = contact.phone.trim();

    if (name === '') {
        errors.customer_name = 'Bitte geben Sie Ihren Namen ein.';
    } else if (name.length > 120) {
        errors.customer_name = 'Name darf höchstens 120 Zeichen lang sein.';
    }
    if (email === '') {
        errors.email = 'Bitte geben Sie Ihre E-Mail-Adresse ein.';
    } else if (!emailRegex.test(email) || email.length > 190) {
        errors.email = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';
    }
    if (phone === '') {
        errors.phone = 'Bitte geben Sie Ihre Telefonnummer ein.';
    } else if (!phoneRegex.test(phone)) {
        errors.phone = 'Bitte geben Sie eine gültige Telefonnummer ein.';
    }
    if (!contact.privacy) {
        errors.privacy = 'Bitte stimmen Sie der Datenschutzerklärung zu.';
    }
    return errors;
}

/** Fahrzeugschein upload (step 4); required when the shop config says so. */
export function validateRegistration(file: File | null, required = false): FieldErrors {
    if (!file) {
        return required ? { vehicle_registration: 'Bitte laden Sie Ihren Fahrzeugschein hoch.' } : {};
    }
    const extension = file.name.split('.').pop()?.toLowerCase() ?? '';
    if (!REGISTRATION_EXTENSIONS.includes(extension)) {
        return { vehicle_registration: 'Bitte laden Sie den Fahrzeugschein als Foto (JPG, PNG, HEIC) oder PDF hoch.' };
    }
    if (file.size > REGISTRATION_MAX_BYTES) {
        return { vehicle_registration: 'Der Fahrzeugschein darf höchstens 10 MB groß sein.' };
    }
    return {};
}
