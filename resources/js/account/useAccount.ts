import { reactive } from 'vue';
import { accountApi } from './api';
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

    function set(customer: Customer | null): void {
        state.customer = customer;
        state.loaded = true;
    }

    return { state, load, set };
}
