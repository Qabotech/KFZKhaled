import { computed, reactive } from 'vue';
import type { BookingPayload, BookingResult, BootstrapData } from './types';
import { validateContact, validateDateTime, validateRegistration, validateServices, validateVehicle, normalizeMileage, validateNotes } from './validation';

/**
 * Wizard state: one module-level reactive object (no Pinia), so it survives
 * step changes and browser back/forward within the SPA. Kept in memory only
 * (no localStorage): a reload starts over.
 */

export const STEPS = [
    { key: 'leistungen', label: 'Leistungen' },
    { key: 'fahrzeug', label: 'Fahrzeug' },
    { key: 'termin', label: 'Termin' },
    { key: 'kontakt', label: 'Kontakt' },
    { key: 'pruefen', label: 'Prüfen' },
    { key: 'fertig', label: 'Fertig' },
] as const;

export const LAST_STEP = STEPS.length; // 1-based; confirmation

function initialState() {
    return {
        serviceIds: [] as number[],
        vehicle: { plate: '', make: '', model: '', mileage: '' },
        date: null as string | null,
        time: null as string | null,
        contact: { name: '', email: '', phone: '', notes: '', privacy: false },
        /** Optional photo/scan of the Fahrzeugschein (step 4); sent as multipart. */
        vehicleRegistration: null as File | null,
        /** Honeypot; stays empty for humans. */
        website: '',
        /** Cloudflare Turnstile token (only if enabled in config/shop.php). */
        turnstileToken: '',
        result: null as BookingResult | null,
    };
}

const state = reactive(initialState());
const config = reactive({ data: null as BootstrapData | null });

/** Whether step n (1-based) passes client validation. */
function stepIsValid(step: number): boolean {
    switch (step) {
        case 1:
            return Object.keys(validateServices(state.serviceIds)).length === 0;
        case 2:
            return Object.keys({ ...validateVehicle(state.vehicle), ...validateNotes(state.contact.notes) }).length === 0;
        case 3:
            return Object.keys(validateDateTime(state.date, state.time)).length === 0;
        case 4:
            return Object.keys({ ...validateContact(state.contact), ...validateRegistration(state.vehicleRegistration, config.data?.booking.registrationRequired ?? false) }).length === 0;
        default:
            return true;
    }
}

/** Highest step the user may open (no skipping ahead past an incomplete step). */
const maxReachableStep = computed(() => {
    if (state.result) {
        return LAST_STEP;
    }
    let step = 1;
    while (step < LAST_STEP - 1 && stepIsValid(step)) {
        step++;
    }
    return step;
});

const selectedServices = computed(() =>
    (config.data?.services ?? []).filter((service) => state.serviceIds.includes(service.id)),
);

const totalMinutes = computed(() => selectedServices.value.reduce((sum, service) => sum + service.durationMinutes, 0));

function payload(): BookingPayload {
    return {
        services: [...state.serviceIds],
        vehicle_plate: state.vehicle.plate,
        vehicle_make: state.vehicle.make,
        vehicle_model: state.vehicle.model,
        vehicle_mileage: normalizeMileage(state.vehicle.mileage),
        starts_at: `${state.date}T${state.time}`,
        customer_name: state.contact.name,
        email: state.contact.email,
        phone: state.contact.phone,
        notes: state.contact.notes,
        privacy: state.contact.privacy,
        website: state.website,
        ...(config.data?.turnstile.enabled ? { turnstile_token: state.turnstileToken } : {}),
        ...(state.vehicleRegistration ? { vehicle_registration: state.vehicleRegistration } : {}),
    };
}

/** Called when the selected services change: the slot may no longer fit. */
function clearSlot(): void {
    state.date = null;
    state.time = null;
}

function reset(): void {
    Object.assign(state, initialState());
}

export function useBooking() {
    return { state, config, stepIsValid, maxReachableStep, selectedServices, totalMinutes, payload, clearSlot, reset };
}
