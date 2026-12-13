import { reactive } from 'vue';
import { accountApi, hasAccountSession } from './api';
import type { Customer } from './types';

/**
 * Logged-in customer, shared by the account pages. Loaded lazily, and only on
 * /konto pages: calling the API starts the session (cookie), public pages stay
 * cookie-free.
 */
const state = reactive<{ customer: Customer | null; loaded: boolean }>({ customer: null, loaded: false });

export function useAccount() {
    async function load(force = false): Promise<Customer | null> {
        if (!state.loaded || force) {
            state.customer = await accountApi.me();
            state.loaded = true;
        }
        return state.customer;
    }

    /**
     * Like load(), but never contacts the server for guests: only if this
     * browser already has account cookies. For cookie-free pages like /termin.
     */
    async function loadIfSession(): Promise<Customer | null> {
        if (state.loaded) {
            return state.customer;
        }
        if (!hasAccountSession()) {
            return null;
        }
        return load().catch(() => null);
    }

    function set(customer: Customer | null): void {
        state.customer = customer;
        state.loaded = true;
    }

    return { state, load, loadIfSession, set };
}
