/** Shapes of the booking API (routes/api.php, BookingApiController). */

export interface Shop {
    name: string;
    address: { street: string; zipCity: string; country: string };
    phone: string;
    email: string;
    timezone: string;
    /** ISO weekday "1"…"7" → list of [open, close] ("HH:MM"). */
    openingHours: Record<string, [string, string][]>;
}

export interface BookingLimits {
    slotStepMinutes: number;
    minLeadMinutes: number;
    /** Fahrzeugschein upload required in step 4. */
    registrationRequired: boolean;
    /** "YYYY-MM-DD" in the shop timezone. */
    today: string;
    lastBookableDay: string;
}

export interface Service {
    id: number;
    name: string;
    description: string | null;
    durationMinutes: number;
    priceFrom: number | null;
}

export interface BootstrapData {
    shop: Shop;
    booking: BookingLimits;
    services: Service[];
    turnstile: { enabled: boolean; siteKey: string | null };
}

export interface Slot {
    time: string;
    available: boolean;
}

export interface DayAvailability {
    date: string;
    bookable: boolean;
}

export interface BookingPayload {
    services: number[];
    vehicle_plate: string;
    vehicle_make: string;
    vehicle_model: string;
    /** Digits only after normalizeMileage(); empty = not given. */
    vehicle_mileage: string;
    starts_at: string;
    customer_name: string;
    email: string;
    phone: string;
    notes: string;
    privacy: boolean;
    website: string;
    /** Only sent when Turnstile is enabled. */
    turnstile_token?: string;
    /** Optional Fahrzeugschein; when present the booking is sent as multipart/form-data. */
    vehicle_registration?: File;
}

export interface BookingResult {
    reference: string;
    status: 'pending' | 'confirmed';
    startsAt: string;
    endsAt: string;
    services: string[];
    vehiclePlate: string;
    cancellationToken: string;
}

export interface CancelRecap {
    reference: string;
    status: 'pending' | 'confirmed' | 'cancelled' | 'completed';
    startsAt: string;
    endsAt: string;
    services: string[];
    cancellable: boolean;
}

export type FieldErrors = Record<string, string>;
