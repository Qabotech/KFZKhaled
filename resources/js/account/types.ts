/** Shapes of the customer account API (routes/customer.php). */

export interface Customer {
    name: string;
    email: string;
    phone: string | null;
    emailVerified: boolean;
}

export interface AccountAppointment {
    reference: string;
    status: 'pending' | 'confirmed' | 'cancelled' | 'completed' | string;
    /** ISO 8601 in the shop timezone. */
    startsAt: string;
    endsAt: string;
    services: string[];
    cancellable: boolean;
    vehicle: string;
    /** Relative URL of the cancel page, or null if no longer cancellable. */
    cancelUrl: string | null;
}

export type FieldErrors = Record<string, string>;
