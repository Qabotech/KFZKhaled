import { readonly, ref } from 'vue';
import {
    acceptAll,
    getChoices,
    grant,
    hasDecided,
    onConsentChange,
    openConsentSettings,
    rejectAll,
    setConsent,
    type ConsentCategory,
} from './consentManager';

// One shared reactive mirror of the consent manager's state.
const choices = ref(getChoices());
const decided = ref(hasDecided());

onConsentChange((next, isDecided) => {
    choices.value = next;
    decided.value = isDecided;
});

/** Reactive access to consent for Vue components. */
export function useConsent() {
    return {
        choices: readonly(choices),
        decided: readonly(decided),
        has: (category: ConsentCategory): boolean => category === 'notwendig' || choices.value[category],
        acceptAll,
        rejectAll,
        setConsent,
        grant,
        openSettings: openConsentSettings,
    };
}
