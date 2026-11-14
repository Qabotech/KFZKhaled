<script setup lang="ts">
import { computed } from 'vue';
import { useConsent } from '../consent/useConsent';
import type { OptionalCategory } from '../consent/consentManager';

/*
 * Renders its slot (e.g. a third-party iframe) only when the category is
 * granted. Until then nothing is requested from the provider; a placeholder
 * explains why and offers a one-click opt-in. Withdrawing consent removes
 * the embed again immediately.
 */
const props = defineProps<{
    category: OptionalCategory;
    /** Name of the provider/service, e.g. "Google Maps". */
    service: string;
    /** What the embed is for, in plain German. */
    purpose: string;
    /** Button label, e.g. "Karte laden". */
    actionLabel: string;
}>();

const categoryLabels: Record<OptionalCategory, string> = {
    statistik: 'Statistik',
    marketing: 'Marketing',
    praeferenzen: 'Präferenzen',
};

const consent = useConsent();
const allowed = computed(() => consent.has(props.category));
</script>

<template>
    <slot v-if="allowed" />
    <div v-else class="cc-gate">
        <p class="cc-gate-title">{{ service }}</p>
        <p class="cc-gate-text">
            {{ purpose }} Beim Laden werden Daten wie Ihre IP-Adresse an den Anbieter übertragen.
            Mit „{{ actionLabel }}“ erlauben Sie die Kategorie „{{ categoryLabels[category] }}“.
        </p>
        <div class="cc-gate-actions">
            <button type="button" class="cc-btn" @click="consent.grant(category)">{{ actionLabel }}</button>
            <button type="button" class="cc-text-button" @click="consent.openSettings()">Cookie-Einstellungen</button>
        </div>
    </div>
</template>
