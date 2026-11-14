<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, reactive, ref } from 'vue';
import { useConsent } from '../consent/useConsent';
import { onOpenConsentSettings, type OptionalCategory } from '../consent/consentManager';

/*
 * DSGVO cookie banner.
 * First layer: "Alle akzeptieren", "Alle ablehnen" and "Einstellungen" as three
 * equal buttons. Settings: one switch per optional category, all off unless the
 * visitor already granted it. Styles: resources/css/components/cookie-consent.css
 */

interface CategoryInfo {
    key: 'notwendig' | OptionalCategory;
    label: string;
    description: string;
}

const categories: CategoryInfo[] = [
    {
        key: 'notwendig',
        label: 'Notwendig',
        description:
            'Speichert Ihre Cookie-Auswahl in diesem Browser, damit wir Sie nicht bei jedem Besuch erneut fragen. Diese Speicherung ist für die Einwilligungsverwaltung erforderlich und immer aktiv.',
    },
    {
        key: 'statistik',
        label: 'Statistik',
        description: 'Hilft uns zu verstehen, wie Besucher die Website nutzen. Derzeit setzen wir keine Statistik-Dienste ein.',
    },
    {
        key: 'marketing',
        label: 'Marketing',
        description:
            'Dienste von Drittanbietern, die Daten auch für eigene Zwecke wie Werbung nutzen können. Derzeit: Google Maps (Google Ireland Ltd. / Google LLC) zur Anzeige unseres Standorts. Dabei werden Daten wie Ihre IP-Adresse an Google übertragen, auch in die USA, und Google kann Cookies setzen.',
    },
    {
        key: 'praeferenzen',
        label: 'Präferenzen',
        description: 'Speichert Einstellungen, die Sie auf der Website wählen. Derzeit setzen wir keine Präferenz-Dienste ein.',
    },
];

const consent = useConsent();

const open = ref(!consent.decided.value);
const view = ref<'main' | 'settings'>('main');
const heading = ref<HTMLElement | null>(null);
const draft = reactive<Record<OptionalCategory, boolean>>({ statistik: false, marketing: false, praeferenzen: false });
let returnFocusTo: HTMLElement | null = null;

function resetDraft(): void {
    draft.statistik = consent.choices.value.statistik;
    draft.marketing = consent.choices.value.marketing;
    draft.praeferenzen = consent.choices.value.praeferenzen;
}

async function focusHeading(): Promise<void> {
    await nextTick();
    heading.value?.focus();
}

function show(): void {
    returnFocusTo = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    resetDraft();
    view.value = 'main';
    open.value = true;
    void focusHeading();
}

function close(): void {
    open.value = false;
    returnFocusTo?.focus();
    returnFocusTo = null;
}

function onAcceptAll(): void {
    consent.acceptAll();
    close();
}

function onRejectAll(): void {
    consent.rejectAll();
    close();
}

function onSave(): void {
    consent.setConsent({ ...draft }, 'save');
    close();
}

function showSettings(): void {
    resetDraft();
    view.value = 'settings';
    void focusHeading();
}

function showMain(): void {
    view.value = 'main';
    void focusHeading();
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Escape') {
        return;
    }
    if (view.value === 'settings') {
        showMain();
    } else if (consent.decided.value) {
        close(); // reopened after a decision: closing keeps the existing choice
    }
}

let stopListening: (() => void) | undefined;
onMounted(() => {
    stopListening = onOpenConsentSettings(show);
    if (open.value) {
        void focusHeading();
    }
});
onUnmounted(() => stopListening?.());
</script>

<template>
    <Teleport to="body">
        <Transition name="cc">
            <div
                v-if="open"
                class="cc-banner"
                role="dialog"
                aria-modal="false"
                aria-labelledby="cc-title"
                aria-describedby="cc-description"
                @keydown="onKeydown"
            >
                <div class="cc-panel">
                    <template v-if="view === 'main'">
                        <h2 id="cc-title" ref="heading" class="cc-title" tabindex="-1">Ihre Privatsphäre</h2>
                        <p id="cc-description" class="cc-text">
                            Wir verwenden nur technisch notwendige Speicherungen, solange Sie nicht zustimmen.
                            Mit Ihrer Einwilligung laden wir zusätzlich <strong>Google Maps</strong>, um Ihnen unseren
                            Standort auf einer Karte zu zeigen. Dabei überträgt Ihr Browser Daten wie Ihre IP-Adresse an
                            Google, auch in die USA, und Google kann Cookies setzen (Kategorie Marketing).
                            Statistik- und Präferenz-Dienste setzen wir derzeit nicht ein.
                            Sie können Ihre Auswahl jederzeit über „Cookie-Einstellungen“ unten auf der Seite ändern
                            oder widerrufen. Mehr dazu in unserer
                            <RouterLink to="/datenschutz">Datenschutzerklärung</RouterLink>.
                        </p>
                        <div class="cc-actions">
                            <button type="button" class="cc-btn" @click="onAcceptAll">Alle akzeptieren</button>
                            <button type="button" class="cc-btn" @click="onRejectAll">Alle ablehnen</button>
                            <button type="button" class="cc-btn" @click="showSettings">Einstellungen</button>
                        </div>
                    </template>

                    <template v-else>
                        <h2 id="cc-title" ref="heading" class="cc-title" tabindex="-1">Einstellungen</h2>
                        <p id="cc-description" class="cc-text">
                            Wählen Sie, welche Kategorien Sie erlauben. Nur „Notwendig“ ist voreingestellt.
                            Details in unserer <RouterLink to="/datenschutz">Datenschutzerklärung</RouterLink>.
                        </p>
                        <ul class="cc-categories">
                            <li v-for="category in categories" :key="category.key" class="cc-category">
                                <div class="cc-category-head">
                                    <label :for="`cc-${category.key}`" class="cc-category-name">{{ category.label }}</label>
                                    <span v-if="category.key === 'notwendig'" class="cc-always">Immer aktiv</span>
                                    <input
                                        v-if="category.key === 'notwendig'"
                                        :id="`cc-${category.key}`"
                                        type="checkbox"
                                        role="switch"
                                        class="cc-switch"
                                        checked
                                        disabled
                                        :aria-describedby="`cc-${category.key}-desc`"
                                    >
                                    <input
                                        v-else
                                        :id="`cc-${category.key}`"
                                        v-model="draft[category.key]"
                                        type="checkbox"
                                        role="switch"
                                        class="cc-switch"
                                        :aria-describedby="`cc-${category.key}-desc`"
                                    >
                                </div>
                                <p :id="`cc-${category.key}-desc`" class="cc-category-text">{{ category.description }}</p>
                            </li>
                        </ul>
                        <div class="cc-actions cc-actions--settings">
                            <button type="button" class="cc-btn" @click="onSave">Auswahl speichern</button>
                            <button type="button" class="cc-btn cc-btn--quiet" @click="showMain">Zurück</button>
                        </div>
                    </template>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
